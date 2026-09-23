<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\VaultController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/access/{id}', [VaultController::class, 'access']);
