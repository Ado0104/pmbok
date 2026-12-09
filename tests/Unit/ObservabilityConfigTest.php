<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class ObservabilityConfigTest extends TestCase
{
    public function test_prometheus_and_grafana_artifacts_are_valid(): void
    {
        $root = dirname(__DIR__, 2);

        $prom = (string) file_get_contents($root.'/monitoring/prometheus/prometheus.yml');
        $alerts = (string) file_get_contents($root.'/monitoring/prometheus/alert-rules.yml');
        $dashboardJson = (string) file_get_contents($root.'/monitoring/grafana/dashboards/pmbok-observability.json');

        $this->assertStringContainsString('metrics_path: /metrics', $prom);
        $this->assertStringContainsString('HighErrorRate', $alerts);
        $this->assertStringContainsString('HighP95Latency', $alerts);

        /** @var array<string, mixed> $dashboard */
        $dashboard = json_decode($dashboardJson, true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('pmbok-observability', $dashboard['uid']);
        $this->assertNotEmpty($dashboard['panels']);
    }
}
