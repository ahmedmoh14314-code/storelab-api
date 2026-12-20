<?php

use App\Http\Middleware\RecordHttpMetrics;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::group([], __DIR__.'/../routes/metrics.php');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Global (first in the stack) so response time covers the whole request,
        // including 404s for unknown API routes.
        $middleware->prepend(RecordHttpMetrics::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
