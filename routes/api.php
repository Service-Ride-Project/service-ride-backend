<?php

use App\Http\Controllers\Api\V1\Auth\ChangePasswordController;
use App\Http\Controllers\Api\V1\Auth\DeviceController;
use App\Http\Controllers\Api\V1\Auth\ForgotPasswordController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\LogoutAllController;
use App\Http\Controllers\Api\V1\Auth\LogoutController;
use App\Http\Controllers\Api\V1\Auth\MeController;
use App\Http\Controllers\Api\V1\Auth\RefreshTokenController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\Api\V1\Auth\ResendEmailVerificationController;
use App\Http\Controllers\Api\V1\Auth\ResetPasswordController;
use App\Http\Controllers\Api\V1\Auth\UpdateProfileController;
use App\Http\Controllers\Api\V1\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('register', RegisterController::class)->middleware('throttle:auth');
        Route::post('login', LoginController::class)->middleware('throttle:auth');
        Route::post('refresh', RefreshTokenController::class)->middleware('throttle:auth');

        Route::post('verify-email', VerifyEmailController::class)->middleware('throttle:otp');
        Route::post('email/verification-notification', ResendEmailVerificationController::class)->middleware('throttle:otp');
        Route::post('forgot-password', ForgotPasswordController::class)->middleware('throttle:otp');
        Route::post('reset-password', ResetPasswordController::class)->middleware('throttle:otp');

        Route::middleware('auth.access')->group(function () {
            Route::get('me', MeController::class);
            Route::patch('me', UpdateProfileController::class);
            Route::post('change-password', ChangePasswordController::class);
            Route::post('logout', LogoutController::class);
            Route::post('logout-all', LogoutAllController::class);

            Route::get('devices', [DeviceController::class, 'index']);
            Route::delete('devices/{device}', [DeviceController::class, 'destroy']);
        });
    });
});
