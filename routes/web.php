<?php

use App\Enums\VerificationCodeForEnum;
use App\Mail\VerificationCodeMail;
use App\Models\User;
use App\Models\VerificationCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::get('/', function () {
    return view('welcome');
});

// Development-only preview of the verification code email, no database required.
// Usage: /dev/email-preview/verification-code?for=verify_email|forgot_password&locale=en|id&name=...&code=...
Route::get('/dev/email-preview/verification-code', function (Request $request) {
    abort_if(app()->isProduction(), 404);

    $purposes = array_column(VerificationCodeForEnum::cases(), 'value');
    $for = $request->query('for', $purposes[0]);
    abort_unless(in_array($for, $purposes, true), 400, 'Invalid "for". Allowed: ' . implode(', ', $purposes));

    $locale = $request->query('locale', config('app.locale'));
    abort_unless(in_array($locale, ['en', 'id'], true), 400, 'Invalid "locale". Allowed: en, id');
    App::setLocale($locale);

    // Unsaved model instances only; nothing is persisted.
    $user = new User();
    $user->setAttribute('name', $request->query('name', 'John Doe'));

    $verificationCode = new VerificationCode();
    $verificationCode->setAttribute('uuid', Str::uuid7()->toString());
    $verificationCode->setAttribute('code', $request->query('code', Str::random(8)));
    $verificationCode->setAttribute('for', $for);
    $verificationCode->setAttribute('expires_at', now()->addMinutes(5));

    return response((new VerificationCodeMail($user, $verificationCode))->render());
});

