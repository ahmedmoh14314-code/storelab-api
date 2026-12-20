<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Prometheus\CollectorRegistry;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Records request count, response time and status code for every API request.
 * Only /api paths are measured, so Prometheus scrapes (/metrics) and
 * container health checks (/up) never count as user traffic.
 */
class RecordHttpMetrics
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('api', 'api/*')) {
            return $next($request);
        }

        $start = hrtime(true);

        $response = $next($request);

        $this->record($request, $response->getStatusCode(), (hrtime(true) - $start) / 1e9);

        return $response;
    }

    private function record(Request $request, int $status, float $seconds): void
    {
        $method = $request->method();
        // Use the route pattern (e.g. api/products/{product}), never the raw URL,
        // so IDs do not create a new time series for every product.
        $route = $request->route()?->uri() ?? 'unmatched';
        $namespace = config('metrics.namespace');

        try {
            // Resolved here (not in the constructor) so a Redis outage is caught below.
            $registry = app(CollectorRegistry::class);

            $registry->getOrRegisterCounter(
                $namespace,
                'http_requests_total',
                'Total number of HTTP requests to the StoreLab API.',
                ['method', 'route', 'status']
            )->inc([$method, $route, (string) $status]);

            $registry->getOrRegisterHistogram(
                $namespace,
                'http_request_duration_seconds',
                'Time taken to handle StoreLab API requests, in seconds.',
                ['method', 'route'],
                config('metrics.duration_buckets')
            )->observe($seconds, [$method, $route]);
        } catch (Throwable $e) {
            // Monitoring must never break the API itself.
            Log::warning('Could not record HTTP metrics.', ['error' => $e->getMessage()]);
        }
    }
}
