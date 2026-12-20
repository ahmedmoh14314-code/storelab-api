<?php

namespace App\Http\Controllers;

use Prometheus\CollectorRegistry;
use Prometheus\RenderTextFormat;

class MetricsController extends Controller
{
    public function index(CollectorRegistry $registry)
    {
        $gauge = $registry->getOrRegisterGauge(
            config('metrics.namespace'),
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
