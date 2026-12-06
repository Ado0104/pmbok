<?php

declare(strict_types=1);

$threshold = isset($argv[1]) ? (float) $argv[1] : 80.0;
$cloverPath = __DIR__.'/../build/logs/clover.xml';
$junitPath = __DIR__.'/../build/logs/junit.xml';
$summaryPath = __DIR__.'/../build/logs/ci-summary.json';

if (! is_file($cloverPath)) {
    fwrite(STDERR, "No se encontró el archivo de cobertura: {$cloverPath}\n");
    exit(1);
}

$clover = simplexml_load_file($cloverPath);
if ($clover === false) {
    fwrite(STDERR, "No se pudo parsear {$cloverPath}\n");
    exit(1);
}

$totalStatements = 0;
$totalCovered = 0;
$criticalStatements = 0;
$criticalCovered = 0;

foreach ($clover->xpath('//file') ?: [] as $file) {
    $name = str_replace('\\', '/', (string) $file['name']);
    $metrics = $file->metrics;
    if ($metrics === null) {
        continue;
    }

    $statements = (int) $metrics['statements'];
    $covered = (int) $metrics['coveredstatements'];

    $totalStatements += $statements;
    $totalCovered += $covered;

    if (str_contains($name, '/app/Services/') || str_contains($name, '/app/Policies/')) {
        $criticalStatements += $statements;
        $criticalCovered += $covered;
    }
}

$globalCoverage = $totalStatements > 0 ? round(($totalCovered / $totalStatements) * 100, 2) : 0.0;
$criticalCoverage = $criticalStatements > 0 ? round(($criticalCovered / $criticalStatements) * 100, 2) : 0.0;

$tests = 0;
$failures = 0;
$errors = 0;
$skipped = 0;

if (is_file($junitPath)) {
    $junit = simplexml_load_file($junitPath);
    if ($junit !== false) {
        foreach ($junit->xpath('/testsuites/testsuite') ?: [] as $suite) {
            $tests += (int) $suite['tests'];
            $failures += (int) $suite['failures'];
            $errors += (int) $suite['errors'];
            $skipped += (int) $suite['skipped'];
        }
    }
}

$passed = max(0, $tests - $failures - $errors - $skipped);

$summary = [
    'tests' => [
        'total' => $tests,
        'passed' => $passed,
        'failures' => $failures,
        'errors' => $errors,
        'skipped' => $skipped,
    ],
    'coverage' => [
        'global_percent' => $globalCoverage,
        'critical_percent' => $criticalCoverage,
        'threshold_percent' => $threshold,
        'critical_statements' => $criticalStatements,
        'critical_covered' => $criticalCovered,
    ],
];

$dir = dirname($summaryPath);
if (! is_dir($dir)) {
    mkdir($dir, 0777, true);
}
file_put_contents($summaryPath, json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

echo "Pruebas: {$passed}/{$tests} aprobadas (fallos: {$failures}, errores: {$errors}, omitidas: {$skipped})\n";
echo "Cobertura global: {$globalCoverage}%\n";
echo "Cobertura Services/Policies: {$criticalCoverage}% (mínimo exigido: {$threshold}%)\n";

if ($criticalStatements === 0) {
    fwrite(STDERR, "Error: No se encontraron sentencias cubiertas en app/Services o app/Policies.\n");
    exit(1);
}

if ($criticalCoverage < $threshold) {
    fwrite(STDERR, "Error: La cobertura en Services/Policies ({$criticalCoverage}%) es inferior al {$threshold}%.\n");
    exit(1);
}
