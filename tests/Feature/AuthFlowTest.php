<?php

use App\Jobs\SendForgotPasswordEmail;
use App\Jobs\SendVerifyEmail;
use App\Mail\ForgotPasswordMail;
use App\Mail\VerifyEmailMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

it('queues a reset email for an existing account and gives the same answer for an unknown one', function () {
    Queue::fake();
    User::factory()->create(['email' => 'reset@example.test']);

    $this->postJson('/api/forgot-password', ['email' => 'reset@example.test'])
        ->assertOk()
        ->assertJsonStructure(['message']);

    Queue::assertPushed(SendForgotPasswordEmail::class, fn (SendForgotPasswordEmail $job) => $job->email === 'reset@example.test');

    $this->postJson('/api/forgot-password', ['email' => 'nobody@example.test'])->assertOk();

    Queue::assertPushed(SendForgotPasswordEmail::class, 1);
});

it('builds the reset email with a frontend link that carries the token and email', function () {
    Mail::fake();
    $user = User::factory()->create(['email' => 'link@example.test']);

    (new SendForgotPasswordEmail($user->email, $user->name, 'TOKEN123'))->handle();

    Mail::assertSent(ForgotPasswordMail::class, function (ForgotPasswordMail $mail) {
        return str_contains($mail->resetUrl, '/atur-ulang-password?')
            && str_contains($mail->resetUrl, 'token=TOKEN123')
            && str_contains($mail->resetUrl, 'email=link%40example.test');
    });
});

it('resets the password with a valid token and revokes existing API tokens', function () {
    $user = User::factory()->create(['email' => 'reset-ok@example.test', 'password' => Hash::make('old-password')]);
    $user->createToken('device');
    $token = Password::broker()->createToken($user);

    $this->postJson('/api/reset-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'NewPassword123',
        'password_confirmation' => 'NewPassword123',
    ])->assertOk();

    $user->refresh();
    expect(Hash::check('NewPassword123', $user->password))->toBeTrue()
        ->and($user->tokens()->count())->toBe(0);
});

it('rejects a reset with an invalid token', function () {
    $user = User::factory()->create(['email' => 'reset-bad@example.test']);

    $this->postJson('/api/reset-password', [
        'token' => 'wrong-token',
        'email' => $user->email,
        'password' => 'NewPassword123',
        'password_confirmation' => 'NewPassword123',
    ])->assertStatus(422);
});

it('revokes the current token on logout', function () {
    $user = User::factory()->create();
    $plain = $user->createToken('web')->plainTextToken;

    $this->withToken($plain)->postJson('/api/logout')->assertOk();

    expect($user->tokens()->count())->toBe(0);
});

it('marks the email as verified through a signed link', function () {
    $user = User::factory()->unverified()->create(['email' => 'verify@example.test']);

    $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
        'id' => $user->getKey(),
        'hash' => sha1($user->getEmailForVerification()),
    ]);

    $this->get($url)->assertRedirect();

    expect($user->fresh()->email_verified_at)->not->toBeNull();
});

it('rejects a verification link without a valid signature', function () {
    $user = User::factory()->unverified()->create();

    $this->get('/api/email/verify/'.$user->getKey().'/'.sha1($user->email))->assertForbidden();

    expect($user->fresh()->email_verified_at)->toBeNull();
});

it('queues a verification email when a user registers', function () {
    Queue::fake();

    $this->postJson('/api/register', [
        'name' => 'Pengguna Baru',
        'email' => 'baru@example.test',
        'password' => 'Password123',
        'password_confirmation' => 'Password123',
    ])->assertCreated();

    Queue::assertPushed(SendVerifyEmail::class);

    expect(User::where('email', 'baru@example.test')->first()->email_verified_at)->toBeNull();
});

it('builds the verification email with a signed API link', function () {
    Mail::fake();
    $user = User::factory()->unverified()->create(['email' => 'mail-verify@example.test']);

    (new SendVerifyEmail($user))->handle();

    Mail::assertSent(VerifyEmailMail::class, fn (VerifyEmailMail $mail) => str_contains($mail->verifyUrl, '/api/email/verify/'));
});

it('answers validation errors in Indonesian when asked', function () {
    $this->postJson('/api/forgot-password', ['email' => 'bukan-email'], ['Accept-Language' => 'id'])
        ->assertStatus(422)
        ->assertJsonPath('errors.email.0', 'Email harus berupa alamat email yang valid.');
});
