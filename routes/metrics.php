<?php

use App\Http\Controllers\MetricsController;
use Illuminate\Support\Facades\Route;

// Prometheus scrape endpoint. Loaded without the "web" middleware group
// (bootstrap/app.php), so scrapes do not create sessions or cookies.
Route::get('/metrics', [MetricsController::class, 'index']);
