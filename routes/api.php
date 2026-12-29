<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\RegionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::prefix('regions')->group(function () {
    Route::get('/provinces', [RegionController::class, 'provinces']);
    Route::get('/regencies', [RegionController::class, 'regencies']);
    Route::get('/regencies/{code}/districts', [RegionController::class, 'districts']);
    Route::get('/postal-codes/{postalCode}', [RegionController::class, 'postalCode']);
    Route::post('/validate/region', [RegionController::class, 'validateRegion']);
    Route::post('/validate/postal-code', [RegionController::class, 'validatePostalCode']);
});

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
