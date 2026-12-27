<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\VerificationController;
use App\Http\Controllers\WalletController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public auth endpoints: max 5 attempts per minute per IP.
Route::post('/register', [AuthController::class, 'registerUser'])->middleware('throttle:5,1');
Route::post('/login', [AuthController::class, 'loginUser'])->middleware('throttle:5,1');
Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
Route::post('/business/{slug}/login', [BusinessController::class, 'login'])
    ->middleware('throttle:5,1')
    ->where('slug', '[A-Za-z0-9\-]+');
Route::post('/super-admin/login', [SuperAdminController::class, 'login'])->middleware('throttle:5,1');

Route::post('/business/register', [BusinessController::class, 'register']);

Route::post('/verify/email', [VerificationController::class, 'verifyEmail']);
Route::post('/verify/check', [VerificationController::class, 'checkToken']);
Route::post('/forgot-password/reset', [VerificationController::class, 'resetPassword']);
Route::post('/change-email/confirm', [VerificationController::class, 'confirmChangeEmail']);

// Authenticated (bearer token required; unverified accounts may still call).
Route::middleware('auth:api')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('throttle:5,1');
    Route::post('/verify/email/resend', [AuthController::class, 'resendVerificationEmail'])->middleware('throttle:5,1');

    // Personal wallet (regular users only; business accounts use the
    // /business/{slug}/wallet routes below).
    Route::get('/wallet', [WalletController::class, 'show']);
    Route::get('/wallet/transactions', [WalletController::class, 'transactions']);
    Route::post('/wallet/topup', [WalletController::class, 'topup'])->middleware('throttle:5,1');
    Route::post('/wallet/withdraw', [WalletController::class, 'withdraw'])->middleware('throttle:5,1');

    Route::get('/payment-methods', [PaymentMethodController::class, 'index']);

    // Business wallet, OWNER-only per business.
    Route::prefix('business/{slug}')
        ->where(['slug' => '[A-Za-z0-9\-]+'])
        ->group(function (): void {
            Route::get('/wallet', [WalletController::class, 'businessShow']);
            Route::get('/wallet/transactions', [WalletController::class, 'businessTransactions']);
            Route::post('/wallet/topup', [WalletController::class, 'businessTopup'])->middleware('throttle:5,1');
            Route::post('/wallet/withdraw', [WalletController::class, 'businessWithdraw'])->middleware('throttle:5,1');
        });

    Route::get('/user', function (Request $request) {
        return $request->user();
    });
});
