<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AddressController;
use App\Http\Controllers\Admin\BusinessApplicationController as AdminBusinessApplicationController;
use App\Http\Controllers\Admin\PaymentMethodCategoryController as AdminPaymentMethodCategoryController;
use App\Http\Controllers\Admin\PaymentMethodController as AdminPaymentMethodController;
use App\Http\Controllers\Admin\WalletTransactionController as AdminWalletTransactionController;
use App\Http\Controllers\Admin\WithdrawalBankController as AdminWithdrawalBankController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BusinessApplicationController;
use App\Http\Controllers\DemoRoleController;
use App\Http\Controllers\PaymentMethodCategoryController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\RegionController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\WithdrawalAccountController;
use App\Http\Controllers\WithdrawalBankController;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);
Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
    ->middleware('signed')
    ->name('verification.verify');

Route::get('/health', fn () => response()->json([
    'status' => 'ok',
    'timestamp' => now()->toIso8601String(),
]));

Route::middleware('auth:sanctum')->patch('/demo/role', [DemoRoleController::class, 'update']);

Route::prefix('regions')->group(function () {
    Route::get('/provinces', [RegionController::class, 'provinces']);
    Route::get('/regencies', [RegionController::class, 'regencies']);
    Route::get('/regencies/{code}/districts', [RegionController::class, 'districts']);
    Route::get('/postal-codes/{postalCode}', [RegionController::class, 'postalCode']);
});

Route::get('/user', [AuthController::class, 'getUser'])->middleware('auth:sanctum');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
Route::post('/email/verification-notification', [AuthController::class, 'resendVerification'])->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->prefix('user')->group(function () {
    Route::patch('/password', [SecurityController::class, 'updatePassword']);
    Route::post('/profile', [AccountController::class, 'updateProfile']);
    Route::post('/email', [AccountController::class, 'updateEmail']);

    Route::prefix('sessions')->group(function () {
        Route::get('/', [AccountController::class, 'sessions']);
        Route::delete('/others', [AccountController::class, 'revokeOtherSessions']);
        Route::delete('/{token}', [AccountController::class, 'revokeSession']);
    });

    Route::prefix('two-factor')->group(function () {
        Route::get('/', [SecurityController::class, 'twoFactorStatus']);
        Route::post('/setup', [SecurityController::class, 'twoFactorSetup']);
        Route::post('/confirm', [SecurityController::class, 'twoFactorConfirm']);
        Route::post('/recovery-codes', [SecurityController::class, 'twoFactorRecoveryCodes']);
        Route::delete('/', [SecurityController::class, 'twoFactorDisable']);
    });
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/wallets', [WalletController::class, 'index']);
    Route::get('/wallets/{wallet}', [WalletController::class, 'show']);
    Route::get('/wallets/{wallet}/transactions', [WalletController::class, 'transactions']);
    Route::get('/wallets/{wallet}/transactions/{transaction}', [WalletController::class, 'transaction']);
    Route::post('/wallets/{wallet}/transactions/{transaction}/invoice', [WalletController::class, 'requestInvoice']);
    Route::get('/wallets/{wallet}/transactions/{transaction}/invoice', [WalletController::class, 'invoiceStatus']);
    Route::get('/wallets/{wallet}/transactions/{transaction}/invoice/file', [WalletController::class, 'invoiceFile']);
    Route::post('/wallets/{wallet}/transactions/{transaction}/proof', [WalletController::class, 'proof']);
    Route::post('/wallets/{wallet}/transactions/{transaction}/cancel', [WalletController::class, 'cancel']);
    Route::post('/wallets/{wallet}/topups', [WalletController::class, 'topup']);
    Route::post('/wallets/{wallet}/withdrawals', [WalletController::class, 'withdraw']);

    Route::get('/payment-methods', [PaymentMethodController::class, 'index']);
    Route::get('/payment-method-categories', [PaymentMethodCategoryController::class, 'index']);
    Route::get('/withdrawal-banks', [WithdrawalBankController::class, 'index']);

    Route::get('/business-applications', [BusinessApplicationController::class, 'index']);
    Route::post('/business-applications', [BusinessApplicationController::class, 'store']);
    Route::post('/business-applications/{business}/documents', [BusinessApplicationController::class, 'uploadDocument']);

    Route::get('/withdrawal-accounts', [WithdrawalAccountController::class, 'index']);
    Route::post('/withdrawal-accounts', [WithdrawalAccountController::class, 'store']);
    Route::patch('/withdrawal-accounts/{account}', [WithdrawalAccountController::class, 'update']);
    Route::delete('/withdrawal-accounts/{account}', [WithdrawalAccountController::class, 'destroy']);

    Route::middleware(EnsureUserIsAdmin::class)->prefix('admin')->group(function () {
        Route::get('/wallet-transactions', [AdminWalletTransactionController::class, 'index']);
        Route::patch('/wallet-transactions/{transaction}', [AdminWalletTransactionController::class, 'review']);
        Route::get('/wallet-transactions/{transaction}/proof', [AdminWalletTransactionController::class, 'proof']);

        Route::get('/payment-methods', [AdminPaymentMethodController::class, 'index']);
        Route::post('/payment-methods', [AdminPaymentMethodController::class, 'store']);
        Route::patch('/payment-methods/{paymentMethod}', [AdminPaymentMethodController::class, 'update']);

        Route::get('/payment-method-categories', [AdminPaymentMethodCategoryController::class, 'index']);
        Route::post('/payment-method-categories', [AdminPaymentMethodCategoryController::class, 'store']);
        Route::patch('/payment-method-categories/{category}', [AdminPaymentMethodCategoryController::class, 'update']);

        Route::get('/business-applications', [AdminBusinessApplicationController::class, 'index']);
        Route::get('/business-applications/{business}', [AdminBusinessApplicationController::class, 'show']);
        Route::get('/licensing-documents/{document}/file', [AdminBusinessApplicationController::class, 'download']);
        Route::patch('/licensing-documents/{document}/approve', [AdminBusinessApplicationController::class, 'approve']);
        Route::patch('/licensing-documents/{document}/reject', [AdminBusinessApplicationController::class, 'reject']);

        Route::post('/withdrawal-banks', [AdminWithdrawalBankController::class, 'store']);
        Route::post('/withdrawal-banks/{bank}', [AdminWithdrawalBankController::class, 'update']);
        Route::delete('/withdrawal-banks/{bank}', [AdminWithdrawalBankController::class, 'destroy']);
    });
});

Route::middleware('auth:sanctum')->prefix('addresses')->group(function () {
    Route::get('/', [AddressController::class, 'index']);
    Route::post('/', [AddressController::class, 'store']);
    Route::put('/{address}', [AddressController::class, 'update']);
    Route::delete('/{address}', [AddressController::class, 'destroy']);
    Route::post('/{address}/primary', [AddressController::class, 'setPrimary']);
});
