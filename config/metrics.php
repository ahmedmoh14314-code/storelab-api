<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Prometheus Metrics
    |--------------------------------------------------------------------------
    |
    | "storage" decides where metrics are kept between requests:
    |   redis  - shared by all PHP-FPM workers (default)
    |   memory - per request only, used by the automated tests
    |
    */

    'storage' => env('METRICS_STORAGE', 'redis'),

    'namespace' => 'storelab',

    // Histogram buckets (seconds) for API response times.
    'duration_buckets' => [0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1, 2.5, 5, 10],

];
