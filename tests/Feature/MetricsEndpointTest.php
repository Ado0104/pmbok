<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\TelemetryService;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class MetricsEndpointTest extends TestCase
{
    use RefreshesMongoDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refreshMongoDatabase();
        app(TelemetryService::class)->reset();
    }

    public function test_metrics_endpoint_exposes_prometheus_format_after_requests(): void
    {
        $this->get('/health')->assertStatus(200);

        $response = $this->get('/metrics');
        $response->assertStatus(200);
        $this->assertStringContainsString('text/plain', (string) $response->headers->get('Content-Type'));
        $response->assertSee('pmbok_http_requests_total 1', false);
        $response->assertSee('pmbok_http_latency_p95_seconds', false);
        $response->assertSee('pmbok_process_memory_bytes', false);
    }
}
