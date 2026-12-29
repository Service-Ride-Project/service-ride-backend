<?php

namespace Tests\Feature;

use App\Enums\Gender;
use App\Jobs\SendVerifyEmail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;
    use WithFaker;

    private const PASSWORD = 'kata-sandi-akun-123';

    private function userWithToken(): array
    {
        $user = User::factory()->create([
            'password' => self::PASSWORD,
            'email_verified_at' => now(),
        ]);

        return [$user, $user->createToken('test')->plainTextToken];
    }

    public function test_profile_name_and_photo_can_be_updated(): void
    {
        Storage::fake('public');
        [$user, $token] = $this->userWithToken();

        $this->withToken($token)->postJson('/api/user/profile', ['name' => 'Nama Baru'])
            ->assertOk()
            ->assertJsonPath('user.name', 'Nama Baru');

        $this->withToken($token)->post('/api/user/profile', [
            'profile' => UploadedFile::fake()->image('avatar.png', 200, 200),
        ], ['Accept' => 'application/json'])->assertOk();

        $photo = $user->fresh()->profile;
        $this->assertStringContainsString('/storage/profiles/', $photo);
        $stored = str_replace(Storage::disk('public')->url(''), '', $photo);
        Storage::disk('public')->assertExists($stored);
    }

    public function test_profile_saves_date_of_birth_and_gender(): void
    {
        [$user, $token] = $this->userWithToken();

        $this->withToken($token)->postJson('/api/user/profile', [
            'name' => $user->name,
            'date_of_birth' => '1995-08-17',
            'gender' => 'female',
        ])->assertOk()
            ->assertJsonPath('user.gender', 'female');

        $this->assertStringStartsWith('1995-08-17', $this->withToken($token)->getJson('/api/user')->json('date_of_birth'));

        $fresh = $user->fresh();
        $this->assertSame('1995-08-17', $fresh->date_of_birth->format('Y-m-d'));
        $this->assertSame(Gender::Female, $fresh->gender);
    }

    public function test_profile_can_clear_date_of_birth_and_gender(): void
    {
        [$user, $token] = $this->userWithToken();
        $user->forceFill(['date_of_birth' => '1995-08-17', 'gender' => 'male'])->save();

        $this->withToken($token)->postJson('/api/user/profile', [
            'name' => $user->name,
            'date_of_birth' => null,
            'gender' => null,
        ])->assertOk();

        $this->assertNull($user->fresh()->date_of_birth);
        $this->assertNull($user->fresh()->gender);
    }

    public function test_profile_rejects_future_birth_date_and_unknown_gender(): void
    {
        [, $token] = $this->userWithToken();

        $this->withToken($token)->postJson('/api/user/profile', [
            'name' => 'Nama',
            'date_of_birth' => now()->addDay()->format('Y-m-d'),
        ])->assertUnprocessable()->assertJsonValidationErrors('date_of_birth');

        $this->withToken($token)->postJson('/api/user/profile', [
            'name' => 'Nama',
            'gender' => 'lainnya',
        ])->assertUnprocessable()->assertJsonValidationErrors('gender');
    }

    public function test_profile_photo_must_be_an_image(): void
    {
        Storage::fake('public');
        [, $token] = $this->userWithToken();

        $this->withToken($token)->post('/api/user/profile', [
            'profile' => UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('profile');
    }

    public function test_email_change_needs_password_and_reverifies(): void
    {
        Queue::fake();
        [$user, $token] = $this->userWithToken();
        $newEmail = 'email-baru@example.com';

        $this->withToken($token)->postJson('/api/user/email', [
            'current_password' => 'salah-total',
            'email' => $newEmail,
        ])->assertUnprocessable()->assertJsonValidationErrors('current_password');

        $this->withToken($token)->postJson('/api/user/email', [
            'current_password' => self::PASSWORD,
            'email' => $newEmail,
        ])->assertOk();

        $fresh = $user->fresh();
        $this->assertSame($newEmail, $fresh->email);
        $this->assertNull($fresh->email_verified_at);
        Queue::assertPushed(SendVerifyEmail::class);
    }

    public function test_email_change_rejects_an_address_already_in_use(): void
    {
        [$user, $token] = $this->userWithToken();
        $other = User::factory()->create();

        $this->withToken($token)->postJson('/api/user/email', [
            'current_password' => self::PASSWORD,
            'email' => $other->email,
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_login_records_device_and_sessions_are_listed_with_current_flag(): void
    {
        $user = User::factory()->create(['password' => self::PASSWORD]);

        $login = $this->withHeaders(['User-Agent' => 'UjiPerangkat/1.0'])
            ->postJson('/api/login', ['email' => $user->email, 'password' => self::PASSWORD])
            ->assertOk();
        $current = $login->json('token');

        $user->createToken('perangkat-lain');

        $this->withToken($current)->getJson('/api/user/sessions')->assertOk()
            ->assertJsonCount(2, 'sessions')
            ->assertJsonFragment(['user_agent' => 'UjiPerangkat/1.0'])
            ->assertJsonFragment(['current' => true])
            ->assertJsonFragment(['current' => false]);
    }

    public function test_revoke_other_sessions_keeps_current_session(): void
    {
        [$user, $token] = $this->userWithToken();
        $user->createToken('perangkat-lain');
        $user->createToken('perangkat-ketiga');

        $this->withToken($token)->deleteJson('/api/user/sessions/others')->assertOk();

        $this->assertSame(1, $user->fresh()->tokens()->count());
        $this->withToken($token)->getJson('/api/user')->assertOk();
    }

    public function test_cannot_revoke_another_users_session(): void
    {
        [, $token] = $this->userWithToken();
        $otherUser = User::factory()->create();
        $otherToken = $otherUser->createToken('milik-orang-lain');

        $this->withToken($token)->deleteJson('/api/user/sessions/'.$otherToken->accessToken->getKey())
            ->assertNotFound();

        $this->assertSame(1, $otherUser->tokens()->count());
    }

    public function test_revoke_one_of_my_sessions(): void
    {
        [$user, $token] = $this->userWithToken();
        $second = $user->createToken('perangkat-lain');

        $this->withToken($token)->deleteJson('/api/user/sessions/'.$second->accessToken->getKey())->assertOk();

        $this->assertSame(1, $user->fresh()->tokens()->count());
    }

    public function test_account_endpoints_require_login(): void
    {
        $this->getJson('/api/user/sessions')->assertUnauthorized();
        $this->postJson('/api/user/profile', ['name' => 'x'])->assertUnauthorized();
        $this->postJson('/api/user/email', [])->assertUnauthorized();
    }
}
