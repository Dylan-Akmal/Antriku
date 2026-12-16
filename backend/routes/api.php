<?php

use App\Http\Controllers\Api\Auth\LoginController;
use App\Http\Controllers\Api\Auth\LogoutController;
use App\Http\Controllers\Api\Auth\RegisterController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\Me\ShowProfileController;
use App\Http\Controllers\Api\Me\UpdatePasswordController;
use App\Http\Controllers\Api\Me\UpdateProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::prefix('auth')->group(function () {
    Route::post('/register', RegisterController::class);
    Route::post('/login', LoginController::class)->middleware('throttle:login');
});

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', LogoutController::class);

    Route::get('/me', ShowProfileController::class);
    Route::put('/me', UpdateProfileController::class);
    Route::put('/me/password', UpdatePasswordController::class);
});