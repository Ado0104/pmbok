<?php

declare(strict_types=1);

/**
 * Prueba de carga corta contra entorno efímero/local y recolección de métricas Prometheus.
 * Uso: php scripts/load-test.php [base_url] [total_requests]
 */
$baseUrl = rtrim($argv[1] ?? 'http://127.0.0.1:8000', '/');
$totalRequests = max(10, (int) ($argv[2] ?? 60));
$outputFile = __DIR__.'/../build/logs/observability-summary.json';

$endpoints = ['/health', '/', '/login'];
$latencies = [];
$errors = 0;
$startedAt = microtime(true);

for ($i = 0; $i < $totalRequests; $i++) {
    $path = $endpoints[$i % count($endpoints)];
    $reqStart = microtime(true);

    $ctx = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => 5,
            'ignore_errors' => true,
        ],
    ]);

    $body = @file_get_contents($baseUrl.$path, false, $ctx);
    $elapsedMs = (microtime(true) - $reqStart) * 1000.0;
    $latencies[] = $elapsedMs;

    $statusLine = $http_response_header[0] ?? 'HTTP/1.1 500';
    preg_match('/\s(\d{3})\s/', $statusLine, $match);
    $status = (int) ($match[1] ?? 500);

    if ($body === false || $status >= 500) {
        $errors++;
    }
}

$totalDurationSec = max(0.001, microtime(true) - $startedAt);
sort($latencies);
$p95Index = (int) max(0, min(count($latencies) - 1, (int) ceil(0.95 * count($latencies)) - 1));
$p95Ms = round($latencies[$p95Index] ?? 0.0, 2);
$rps = round($totalRequests / $totalDurationSec, 2);
$errorRatePercent = round(($errors / $totalRequests) * 100, 2);

$metricsRaw = @file_get_contents($baseUrl.'/metrics') ?: '';
$memoryMb = round(memory_get_usage(true) / 1048576, 2);
if (preg_match('/pmbok_process_memory_bytes\s+(\d+)/', $metricsRaw, $memMatch)) {
    $memoryMb = round(((float) $memMatch[1]) / 1048576, 2);
}

@mkdir(dirname($outputFile), 0777, true);
$summary = [
    'base_url' => $baseUrl,
    'requests_total' => $totalRequests,
    'errors' => $errors,
    'error_rate_percent' => $errorRatePercent,
    'p95_ms' => $p95Ms,
    'rps' => $rps,
    'memory_mb' => $memoryMb,
    'dashboard_path' => 'monitoring/grafana/dashboards/pmbok-observability.json',
];

file_put_contents($outputFile, json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL);

fwrite(STDOUT, sprintf(
    "Carga completada: %d req | p95=%.2fms | errores=%.2f%% | rps=%.2f | mem=%.2fMB\n",
    $totalRequests,
    $p95Ms,
    $errorRatePercent,
    $rps,
    $memoryMb,
));

if ($errorRatePercent > 5.0) {
    fwrite(STDERR, "Tasa de errores superior al 5% durante la prueba de carga.\n");
    exit(1);
}
