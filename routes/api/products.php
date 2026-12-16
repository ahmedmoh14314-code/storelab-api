<?php

use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

// Public products
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{id}', [ProductController::class, 'show']);

// categorys

// Public categories
Route::get('/categories', [CategoryController::class, 'index']);

// Admin: Products
Route::post('/products', [ProductController::class, 'store'])
    ->middleware(['auth:sanctum', 'can:manage-products']);

Route::patch('/products/{product}', [ProductController::class, 'update'])
    ->middleware(['auth:sanctum', 'can:manage-products']);

// put
Route::put('/products/{product}/categories', [ProductController::class, 'syncCategories'])
    ->middleware(['auth:sanctum', 'can:manage-products']);

// Admin: Categories
Route::post('/categories', [CategoryController::class, 'store'])
    ->middleware(['auth:sanctum', 'can:manage-categories']);
