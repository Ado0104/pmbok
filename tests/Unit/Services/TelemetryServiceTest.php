<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\TelemetryService;
use Tests\TestCase;

class TelemetryServiceTest extends TestCase
{
    private TelemetryService $telemetry;

    protected function setUp(): void
    {
        parent::setUp();
        $this->telemetry = new TelemetryService;
        $this->telemetry->reset();
    }

    public function test_records_requests_renders_prometheus_metrics_and_evaluates_alerts(): void
    {
        for ($i = 0; $i < 18; $i++) {
            $this->telemetry->recordRequest(0.04, 200);
        }
        $this->telemetry->recordRequest(0.20, 200);
        $this->telemetry->recordRequest(1.20, 500);

        $snap = $this->telemetry->snapshot();
        $this->assertSame(20, $snap['requests_total']);
        $this->assertSame(1, $snap['errors_total']);
        $this->assertSame(0.05, $snap['error_rate']);
        $this->assertSame(0.25, $snap['p95_seconds']);

        $text = $this->telemetry->renderPrometheusText();
        $this->assertStringContainsString('pmbok_http_requests_total 20', $text);
        $this->assertStringContainsString('pmbok_http_errors_total 1', $text);
        $this->assertStringContainsString('pmbok_http_request_duration_seconds_bucket{le="0.05"} 18', $text);

        // Si baja umbral a 2% o forzamos un 500 extra (> 5%), dispara alerta HighErrorRate
        $this->telemetry->recordRequest(1.50, 500);
        $alerts = $this->telemetry->evaluateAlerts(0.05, 0.80);
        $names = array_column($alerts, 'name');
        $this->assertContains('HighErrorRate', $names);
        $this->assertContains('HighP95Latency', $names);
    }
}
