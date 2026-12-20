<?php

namespace App\Http\Controllers;

use Prometheus\CollectorRegistry;
use Prometheus\RenderTextFormat;
use Prometheus\Storage\Redis as RedisAdapter;

class MetricsController extends Controller
{
    public function index()
    {
        $registry = new CollectorRegistry(
            new RedisAdapter([
                'host' => config('database.redis.default.host', 'redis'),
                'port' => (int) config('database.redis.default.port', 6379),
            ])
        );

        $gauge = $registry->getOrRegisterGauge(
            'storelab',
            'metrics_up',
            'StoreLab metrics endpoint status'
        );

        $gauge->set(1);

        $renderer = new RenderTextFormat();

        return response(
            $renderer->render($registry->getMetricFamilySamples()),
            200,
            ['Content-Type' => RenderTextFormat::MIME_TYPE]
        );
    }
}
