<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\TwoFactor\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private const OLD_PASSWORD = 'kata-sandi-lama-123';

    private const NEW_PASSWORD = 'kata-sandi-baru-456';

    private function userWithToken(): array
    {
        $user = User::factory()->create([
            'password' => self::OLD_PASSWORD,
            'email_verified_at' => now(),
        ]);

        return [$user, $user->createToken('test')->plainTextToken];
    }

    public function test_totp_matches_rfc_6238_vector(): void
    {
        // RFC 6238 SHA-1 test secret "12345678901234567890" (base32), waktu 59 detik.
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

        $this->assertSame('287082', Totp::at($secret, 59));
        $this->assertTrue(Totp::verify($secret, '287082', 59));
        $this->assertFalse(Totp::verify($secret, '000000', 59));
    }

    public function test_password_change_requires_current_password(): void
    {
        [, $token] = $this->userWithToken();

        $this->withToken($token)->patchJson('/api/user/password', [
            'current_password' => 'salah-total',
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ])->assertUnprocessable()->assertJsonValidationErrors('current_password');
    }

    public function test_password_change_revokes_other_sessions_only(): void
    {
        [$user, $token] = $this->userWithToken();
        $other = $user->createToken('perangkat-lain')->plainTextToken;

        $this->withToken($token)->patchJson('/api/user/password', [
            'current_password' => self::OLD_PASSWORD,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ])->assertOk();

        $this->assertSame(1, $user->fresh()->tokens()->count());
        $this->assertDatabaseMissing('personal_access_tokens', ['name' => 'perangkat-lain']);
        $this->app['auth']->forgetGuards();
        $this->withToken($other)->getJson('/api/user')->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/user')->assertOk();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => self::NEW_PASSWORD])->assertOk();
    }

    public function test_two_factor_setup_confirm_and_login_with_totp(): void
    {
        [$user, $token] = $this->userWithToken();

        $setup = $this->withToken($token)->postJson('/api/user/two-factor/setup')->assertOk()->json();
        $this->assertStringStartsWith('otpauth://totp/', $setup['otpauth_url']);

        $this->withToken($token)->postJson('/api/user/two-factor/confirm', ['code' => '000000'])
            ->assertUnprocessable();

        $code = Totp::at($setup['secret'], time());
        $confirm = $this->withToken($token)->postJson('/api/user/two-factor/confirm', ['code' => $code])
            ->assertOk()->json();
        $this->assertCount(8, $confirm['recovery_codes']);

        $this->postJson('/api/login', ['email' => $user->email, 'password' => self::OLD_PASSWORD])
            ->assertStatus(202)
            ->assertJson(['two_factor_required' => true]);

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => self::OLD_PASSWORD,
            'code' => '000000',
        ])->assertUnprocessable();

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => self::OLD_PASSWORD,
            'code' => Totp::at($setup['secret'], time()),
        ])->assertOk()->assertJsonStructure(['token']);
    }

    public function test_recovery_code_works_once(): void
    {
        [$user, $token] = $this->userWithToken();
        $setup = $this->withToken($token)->postJson('/api/user/two-factor/setup')->json();
        $codes = $this->withToken($token)->postJson('/api/user/two-factor/confirm', [
            'code' => Totp::at($setup['secret'], time()),
        ])->json('recovery_codes');

        $login = ['email' => $user->email, 'password' => self::OLD_PASSWORD, 'recovery_code' => $codes[0]];

        $this->postJson('/api/login', $login)->assertOk();
        $this->postJson('/api/login', $login)->assertUnprocessable();
        $this->assertCount(7, json_decode($user->fresh()->two_factor_recovery_codes, true));
    }

    public function test_disable_needs_a_valid_code(): void
    {
        [$user, $token] = $this->userWithToken();
        $setup = $this->withToken($token)->postJson('/api/user/two-factor/setup')->json();
        $this->withToken($token)->postJson('/api/user/two-factor/confirm', [
            'code' => Totp::at($setup['secret'], time()),
        ]);

        $this->withToken($token)->deleteJson('/api/user/two-factor', [
            'current_password' => self::OLD_PASSWORD,
            'code' => '000000',
        ])->assertUnprocessable();

        $this->withToken($token)->deleteJson('/api/user/two-factor', [
            'current_password' => self::OLD_PASSWORD,
            'code' => Totp::at($setup['secret'], time()),
        ])->assertOk();

        $this->assertNull($user->fresh()->two_factor_confirmed_at);
        $this->postJson('/api/login', ['email' => $user->email, 'password' => self::OLD_PASSWORD])->assertOk();
    }

    public function test_two_factor_endpoints_require_login(): void
    {
        $this->getJson('/api/user/two-factor')->assertUnauthorized();
        $this->patchJson('/api/user/password')->assertUnauthorized();
    }
}
