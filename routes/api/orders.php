<?php

use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\OrderController;
use Illuminate\Support\Facades\Route;

Route::post('/checkout', [CheckoutController::class, 'store'])
    ->middleware('auth:sanctum');

Route::get('/orders', [OrderController::class, 'index'])
    ->middleware('auth:sanctum');

Route::get('/orders/{order}', [OrderController::class, 'show'])
    ->middleware('auth:sanctum');

Route::patch('/admin/orders/{order}/status', [OrderController::class, 'updateStatus'])
    ->middleware(['auth:sanctum', 'can:manage-orders']);

Route::get('/admin/orders', [OrderController::class, 'adminIndex'])
    ->middleware(['auth:sanctum', 'can:manage-orders']);
