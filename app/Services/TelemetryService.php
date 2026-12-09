<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Project;
use Illuminate\Support\Facades\Cache;
use Throwable;

class TelemetryService
{
    private const CACHE_KEY = 'pmbok:telemetry:http:v1';

    /**
     * @var list<float>
     */
    private const BUCKETS = [0.05, 0.1, 0.25, 0.5, 1.0, 2.5, 5.0];

    public function recordRequest(float $durationSeconds, int $statusCode): void
    {
        $state = $this->readState();
        $cleanDuration = max(0.0, $durationSeconds);

        $state['requests_total']++;
        if ($statusCode >= 500) {
            $state['errors_total']++;
        }

        $statusKey = 'code_'.$statusCode;
        $state['by_status'][$statusKey] = ($state['by_status'][$statusKey] ?? 0) + 1;
        $state['duration_sum_seconds'] = round($state['duration_sum_seconds'] + $cleanDuration, 6);

        foreach (self::BUCKETS as $bound) {
            if ($cleanDuration <= $bound) {
                $bKey = number_format($bound, 2, '.', '');
                $state['buckets'][$bKey] = ($state['buckets'][$bKey] ?? 0) + 1;
            }
        }
        $state['buckets']['+Inf'] = ($state['buckets']['+Inf'] ?? 0) + 1;

        Cache::forever(self::CACHE_KEY, $state);
    }

    /**
     * @return array{
     *     requests_total: int,
     *     errors_total: int,
     *     error_rate: float,
     *     p95_seconds: float,
     *     duration_sum_seconds: float,
     *     buckets: array<string, int>,
     *     by_status: array<string, int>,
     *     memory_bytes: int,
     *     projects_total: int
     * }
     */
    public function snapshot(): array
    {
        $state = $this->readState();
        $total = $state['requests_total'];
        $errors = $state['errors_total'];
        $errorRate = $total > 0 ? round($errors / $total, 4) : 0.0;
        $p95 = $this->estimateP95($state['buckets'], $total);

        $projectsTotal = 0;
        try {
            $projectsTotal = Project::query()->count();
        } catch (Throwable) {
            $projectsTotal = 0;
        }

        return [
            'requests_total' => $total,
            'errors_total' => $errors,
            'error_rate' => $errorRate,
            'p95_seconds' => $p95,
            'duration_sum_seconds' => $state['duration_sum_seconds'],
            'buckets' => $state['buckets'],
            'by_status' => $state['by_status'],
            'memory_bytes' => memory_get_usage(true),
            'projects_total' => $projectsTotal,
        ];
    }

    /**
     * Evalúa umbrales de alerta de producción y retorna alertas disparadas.
     *
     * @return list<array{name: string, severity: string, summary: string, value: float, threshold: float}>
     */
    public function evaluateAlerts(float $maxErrorRate = 0.05, float $maxP95Seconds = 0.80): array
    {
        $snap = $this->snapshot();
        $alerts = [];

        if ($snap['error_rate'] > $maxErrorRate) {
            $alerts[] = [
                'name' => 'HighErrorRate',
                'severity' => 'critical',
                'summary' => sprintf('Tasa de errores %.2f%% supera umbral %.2f%%.', $snap['error_rate'] * 100, $maxErrorRate * 100),
                'value' => $snap['error_rate'],
                'threshold' => $maxErrorRate,
            ];
        }

        if ($snap['p95_seconds'] > $maxP95Seconds) {
            $alerts[] = [
                'name' => 'HighP95Latency',
                'severity' => 'warning',
                'summary' => sprintf('Latencia p95 %.3fs supera umbral %.3fs.', $snap['p95_seconds'], $maxP95Seconds),
                'value' => $snap['p95_seconds'],
                'threshold' => $maxP95Seconds,
            ];
        }

        return $alerts;
    }

    public function renderPrometheusText(): string
    {
        $snap = $this->snapshot();
        $lines = [
            '# HELP pmbok_http_requests_total Total de peticiones HTTP procesadas.',
            '# TYPE pmbok_http_requests_total counter',
            "pmbok_http_requests_total {$snap['requests_total']}",
            '# HELP pmbok_http_errors_total Total de respuestas HTTP 5xx.',
            '# TYPE pmbok_http_errors_total counter',
            "pmbok_http_errors_total {$snap['errors_total']}",
            '# HELP pmbok_http_error_rate Procentaje decimal de errores 5xx.',
            '# TYPE pmbok_http_error_rate gauge',
            sprintf('pmbok_http_error_rate %.4f', $snap['error_rate']),
            '# HELP pmbok_http_latency_p95_seconds Latencia estimada percentil 95 en segundos.',
            '# TYPE pmbok_http_latency_p95_seconds gauge',
            sprintf('pmbok_http_latency_p95_seconds %.4f', $snap['p95_seconds']),
            '# HELP pmbok_http_request_duration_seconds Histograma de duración de peticiones HTTP.',
            '# TYPE pmbok_http_request_duration_seconds histogram',
        ];

        foreach (self::BUCKETS as $bound) {
            $bKey = number_format($bound, 2, '.', '');
            $count = $snap['buckets'][$bKey] ?? 0;
            $lines[] = "pmbok_http_request_duration_seconds_bucket{le=\"{$bKey}\"} {$count}";
        }
        $infCount = $snap['buckets']['+Inf'] ?? $snap['requests_total'];
        $lines[] = "pmbok_http_request_duration_seconds_bucket{le=\"+Inf\"} {$infCount}";
        $lines[] = sprintf('pmbok_http_request_duration_seconds_sum %.6f', $snap['duration_sum_seconds']);
        $lines[] = "pmbok_http_request_duration_seconds_count {$snap['requests_total']}";

        foreach ($snap['by_status'] as $statusKey => $count) {
            $status = str_replace('code_', '', (string) $statusKey);
            $lines[] = "pmbok_http_responses_by_status_total{status=\"{$status}\"} {$count}";
        }

        $lines[] = '# HELP pmbok_process_memory_bytes Memoria asignada al proceso PHP en bytes.';
        $lines[] = '# TYPE pmbok_process_memory_bytes gauge';
        $lines[] = "pmbok_process_memory_bytes {$snap['memory_bytes']}";

        $lines[] = '# HELP pmbok_projects_total Total de proyectos registrados en MongoDB.';
        $lines[] = '# TYPE pmbok_projects_total gauge';
        $lines[] = "pmbok_projects_total {$snap['projects_total']}";

        return implode("\n", $lines)."\n";
    }

    public function reset(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array{
     *     requests_total: int,
     *     errors_total: int,
     *     duration_sum_seconds: float,
     *     buckets: array<string, int>,
     *     by_status: array<string, int>
     * }
     */
    private function readState(): array
    {
        $defaultBuckets = [];
        foreach (self::BUCKETS as $bound) {
            $defaultBuckets[number_format($bound, 2, '.', '')] = 0;
        }
        $defaultBuckets['+Inf'] = 0;

        /** @var mixed $raw */
        $raw = Cache::get(self::CACHE_KEY);
        if (! is_array($raw)) {
            return [
                'requests_total' => 0,
                'errors_total' => 0,
                'duration_sum_seconds' => 0.0,
                'buckets' => $defaultBuckets,
                'by_status' => [],
            ];
        }

        /** @var array<string, int> $buckets */
        $buckets = is_array($raw['buckets'] ?? null) ? $raw['buckets'] : $defaultBuckets;
        /** @var array<string, int> $byStatus */
        $byStatus = is_array($raw['by_status'] ?? null) ? $raw['by_status'] : [];

        return [
            'requests_total' => (int) ($raw['requests_total'] ?? 0),
            'errors_total' => (int) ($raw['errors_total'] ?? 0),
            'duration_sum_seconds' => (float) ($raw['duration_sum_seconds'] ?? 0.0),
            'buckets' => $buckets,
            'by_status' => $byStatus,
        ];
    }

    /**
     * @param  array<string, int>  $buckets
     */
    private function estimateP95(array $buckets, int $total): float
    {
        if ($total === 0) {
            return 0.0;
        }

        $target = (int) ceil(0.95 * $total);
        foreach (self::BUCKETS as $bound) {
            $count = (int) ($buckets[number_format($bound, 2, '.', '')] ?? 0);
            if ($count >= $target) {
                return $bound;
            }
        }

        return 5.0;
    }
}
