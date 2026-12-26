<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\VerificationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public auth endpoints: max 5 attempts per minute per IP.
Route::post('/register', [AuthController::class, 'registerUser'])->middleware('throttle:5,1');
Route::post('/login', [AuthController::class, 'loginUser'])->middleware('throttle:5,1');
Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
Route::post('/business/{slug}/login', [BusinessController::class, 'login'])
    ->middleware('throttle:5,1')
    ->where('slug', '[A-Za-z0-9\-]+');

Route::post('/business/register', [BusinessController::class, 'register']);

Route::post('/verify/email', [VerificationController::class, 'verifyEmail']);
Route::post('/verify/check', [VerificationController::class, 'checkToken']);
Route::post('/forgot-password/reset', [VerificationController::class, 'resetPassword']);
Route::post('/change-email/confirm', [VerificationController::class, 'confirmChangeEmail']);

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:api');
