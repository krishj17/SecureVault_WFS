<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\VaultController;
use App\Http\Controllers\Api\VaultItemController;
use App\Http\Middleware\AuthenticateTokenCookie;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->controller(AuthController::class)->group(function () {
    Route::post('register', 'register');
    Route::post('login', 'login');
    Route::post('logout', 'logout');
    Route::get('me', 'me')->middleware(AuthenticateTokenCookie::class);
});

Route::middleware(AuthenticateTokenCookie::class)->prefix('vault')->group(function () {
    Route::get('/', [VaultController::class, 'index']);
    Route::post('/create', [VaultController::class, 'store']);
    Route::get('/{id}', [VaultController::class, 'show']);
    Route::put('/update/{id}', [VaultController::class, 'update']);
    Route::delete('/delete/{id}', [VaultController::class, 'destroy']);
    Route::post('/{id}/checkin', [VaultController::class, 'checkin']);
    Route::post('/{id}/item/create', [VaultItemController::class, 'store']);
    Route::put('/{id}/item/{itemId}', [VaultItemController::class, 'update']);
    Route::delete('/{id}/item/{itemId}', [VaultItemController::class, 'destroy']);
});
