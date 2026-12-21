<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\SaleController;
use Illuminate\Support\Facades\Route;

// Untuk tamu
Route::post('/login', [AuthController::class, 'login']);

// Untuk kasir yang sudah masuk
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/ringkasan', [SaleController::class, 'ringkasan']);
    Route::apiResource('products', ProductController::class);
    Route::get('/sales/export', [SaleController::class, 'ekspor']);
    Route::apiResource('sales', SaleController::class)->only(['index', 'store', 'show']);
});
