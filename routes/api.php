<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BusinessOrderController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DiscountController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductImageController;
use App\Http\Controllers\ProductVariantController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\SuperAdminPaymentMethodController;
use App\Http\Controllers\UserAddressController;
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

// Public marketplace browse (30 requests/minute per IP).
Route::middleware('throttle:30,1')->group(function (): void {
    Route::get('/categories', [CatalogController::class, 'categories']);
    Route::get('/products', [CatalogController::class, 'products']);
    Route::get('/products/{slug}', [CatalogController::class, 'product'])->where('slug', '[A-Za-z0-9\-]+');
    Route::get('/couriers', [CatalogController::class, 'couriers']);
    Route::get('/search', [SearchController::class, 'search']);
});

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

    // Business catalog. business.staff resolves the slug (404 unknown) and
    // requires an OWNER or WAREHOUSE membership (403 otherwise); Service Ride
    // staff accounts pass for moderation. The create routes additionally require
    // a business account so new rows always belong to a real business.
    Route::prefix('business/{slug}')
        ->where(['slug' => '[A-Za-z0-9\-]+'])
        ->middleware('business.staff')
        ->group(function (): void {
            Route::get('/categories', [CategoryController::class, 'index']);
            Route::post('/categories', [CategoryController::class, 'store'])
                ->middleware(['account:business', 'throttle:5,1']);
            Route::get('/categories/{category}', [CategoryController::class, 'show']);
            Route::patch('/categories/{category}', [CategoryController::class, 'update'])->middleware('throttle:5,1');
            Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->middleware('throttle:5,1');

            Route::get('/products', [ProductController::class, 'index']);
            Route::post('/products', [ProductController::class, 'store'])
                ->middleware(['account:business', 'throttle:5,1']);
            Route::get('/products/{product}', [ProductController::class, 'show']);
            Route::patch('/products/{product}', [ProductController::class, 'update'])->middleware('throttle:5,1');
            Route::delete('/products/{product}', [ProductController::class, 'destroy'])->middleware('throttle:5,1');

            Route::post('/products/{product}/images', [ProductImageController::class, 'store'])
                ->middleware(['account:business', 'throttle:10,1']);
            Route::delete('/products/{product}/images/{image}', [ProductImageController::class, 'destroy'])->middleware('throttle:10,1');

            Route::post('/products/{product}/variants', [ProductVariantController::class, 'store'])
                ->middleware(['account:business', 'throttle:5,1']);
            Route::patch('/products/{product}/variants/{variant}', [ProductVariantController::class, 'update'])->middleware('throttle:5,1');
            Route::delete('/products/{product}/variants/{variant}', [ProductVariantController::class, 'destroy'])->middleware('throttle:5,1');

            Route::get('/orders', [BusinessOrderController::class, 'index']);
            Route::get('/orders/{shop}', [BusinessOrderController::class, 'show']);
            Route::patch('/orders/{shop}/status', [BusinessOrderController::class, 'updateStatus'])->middleware('throttle:30,1');

            Route::get('/discounts', [DiscountController::class, 'index']);
            Route::post('/discounts', [DiscountController::class, 'store'])
                ->middleware(['account:business', 'throttle:5,1']);
            Route::get('/discounts/{discount}', [DiscountController::class, 'show']);
            Route::patch('/discounts/{discount}', [DiscountController::class, 'update'])->middleware('throttle:5,1');
            Route::delete('/discounts/{discount}', [DiscountController::class, 'destroy'])->middleware('throttle:5,1');
        });

    // Shopping flows: regular user accounts only.
    Route::middleware('account:user')->group(function (): void {
        Route::get('/cart', [CartController::class, 'index']);
        Route::post('/cart/items', [CartController::class, 'store'])->middleware('throttle:5,1');
        Route::patch('/cart/items/{item}', [CartController::class, 'update'])->middleware('throttle:5,1');
        Route::delete('/cart/items/{item}', [CartController::class, 'destroy'])->middleware('throttle:5,1');
        Route::delete('/cart', [CartController::class, 'clear'])->middleware('throttle:5,1');

        Route::get('/addresses', [UserAddressController::class, 'index']);
        Route::post('/addresses', [UserAddressController::class, 'store'])->middleware('throttle:5,1');
        Route::patch('/addresses/{address}', [UserAddressController::class, 'update'])->middleware('throttle:5,1');
        Route::delete('/addresses/{address}', [UserAddressController::class, 'destroy'])->middleware('throttle:5,1');

        Route::post('/orders/checkout', [OrderController::class, 'checkout'])->middleware('throttle:5,1');
        Route::get('/orders', [OrderController::class, 'index']);
        Route::get('/orders/{order}', [OrderController::class, 'show']);
        Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->middleware('throttle:5,1');
    });

    // Platform administration: super admin accounts only.
    Route::prefix('super-admin')
        ->middleware('account:super_admin')
        ->group(function (): void {
            Route::get('/payment-methods', [SuperAdminPaymentMethodController::class, 'index']);
            Route::post('/payment-methods', [SuperAdminPaymentMethodController::class, 'store'])->middleware('throttle:10,1');
            Route::patch('/payment-methods/{method}', [SuperAdminPaymentMethodController::class, 'update'])->middleware('throttle:10,1');
        });

    Route::get('/user', function (Request $request) {
        return $request->user();
    });
});
