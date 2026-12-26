<?php

use App\Http\Controllers\BusinessController;
use App\Http\Controllers\VerificationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/business/register', [BusinessController::class, 'register']);

Route::post('/verify/email', [VerificationController::class, 'verifyEmail']);
Route::post('/verify/check', [VerificationController::class, 'checkToken']);
Route::post('/forgot-password/reset', [VerificationController::class, 'resetPassword']);
Route::post('/change-email/confirm', [VerificationController::class, 'confirmChangeEmail']);

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:api');
