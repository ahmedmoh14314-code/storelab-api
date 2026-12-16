<?php

use App\Http\Controllers\Api\CartController;
use Illuminate\Support\Facades\Route;

// cart
Route::get('/cart', [CartController::class, 'show'])
    ->middleware('auth:sanctum');

Route::post('/cart/items', [CartController::class, 'addItem'])
    ->middleware('auth:sanctum');

Route::patch('/cart/items/{item}', [CartController::class, 'updateItem'])
    ->middleware('auth:sanctum');

Route::delete('/cart/items/{item}', [CartController::class, 'removeItem'])
    ->middleware('auth:sanctum');
