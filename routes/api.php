<?php

use App\Http\Controllers\BusinessController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/business/register', [BusinessController::class, 'register']);

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:api');
