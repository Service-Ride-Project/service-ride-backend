<?php

use App\Enums\OtpPurposeEnum;
use App\Mail\OtpMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Development-only preview of the one-time code email, no database required.
// Usage: /dev/email-preview/otp?purpose=verify_email|password_reset&locale=en|id&name=...&code=...
Route::get('/dev/email-preview/otp', function (Request $request) {
    abort_if(app()->isProduction(), 404);

    $purposes = array_map(fn (OtpPurposeEnum $case) => $case->wire(), OtpPurposeEnum::cases());
    $purpose = $request->query('purpose', $purposes[0]);
    abort_unless(in_array($purpose, $purposes, true), 400, 'Invalid "purpose". Allowed: ' . implode(', ', $purposes));

    $locale = $request->query('locale', config('app.locale'));
    abort_unless(in_array($locale, ['en', 'id'], true), 400, 'Invalid "locale". Allowed: en, id');
    App::setLocale($locale);

    // Unsaved model instance only; nothing is persisted.
    $user = new User();
    $user->setAttribute('name', $request->query('name', 'John Doe'));

    $case = collect(OtpPurposeEnum::cases())->first(fn (OtpPurposeEnum $c) => $c->wire() === $purpose);

    return response((new OtpMail($user, $case, (string) $request->query('code', '123456')))->render());
});
