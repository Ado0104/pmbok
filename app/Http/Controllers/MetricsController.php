<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\TelemetryService;
use Illuminate\Http\Response;

class MetricsController extends Controller
{
    public function __construct(
        private readonly TelemetryService $telemetry,
    ) {}

    public function __invoke(): Response
    {
        return response($this->telemetry->renderPrometheusText(), 200, [
            'Content-Type' => 'text/plain; version=0.0.4; charset=utf-8',
        ]);
    }
}
