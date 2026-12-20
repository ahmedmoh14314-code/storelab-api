<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HttpMetricsTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_requests_are_counted_by_route_and_status(): void
    {
        $this->getJson('/api/products')->assertOk();
        $this->getJson('/api/products')->assertOk();
        $this->getJson('/api/does-not-exist')->assertNotFound();

        $this->get('/metrics')
            ->assertOk()
            ->assertSee('storelab_http_requests_total{method="GET",route="api/products",status="200"} 2', false)
            ->assertSee('storelab_http_requests_total{method="GET",route="unmatched",status="404"} 1', false);
    }

    public function test_api_response_time_is_recorded(): void
    {
        $this->getJson('/api/products')->assertOk();

        $this->get('/metrics')
            ->assertOk()
            ->assertSee('# TYPE storelab_http_request_duration_seconds histogram', false)
            ->assertSee('storelab_http_request_duration_seconds_count{method="GET",route="api/products"} 1', false);
    }

    public function test_metrics_and_health_endpoints_are_not_counted(): void
    {
        $this->get('/up')->assertOk();
        $this->get('/metrics')->assertOk();

        $this->get('/metrics')
            ->assertOk()
            ->assertSee('storelab_metrics_up 1', false)
            ->assertDontSee('storelab_http_requests_total', false);
    }

    public function test_metrics_endpoint_does_not_start_a_session(): void
    {
        $this->get('/metrics')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; version=0.0.4; charset=utf-8')
            ->assertCookieMissing(config('session.cookie'));
    }
}
