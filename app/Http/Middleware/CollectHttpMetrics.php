<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\TelemetryService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class CollectHttpMetrics
{
    public function __construct(
        private readonly TelemetryService $telemetry,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('metrics')) {
            return $next($request);
        }

        $start = microtime(true);
        /** @var Response $response */
        $response = $next($request);
        $elapsed = max(0.0, microtime(true) - $start);

        try {
            $this->telemetry->recordRequest($elapsed, $response->getStatusCode());
        } catch (Throwable) {
            // Nunca interrumpir peticiones funcionales por un fallo de telemetría
        }

        return $response;
    }
}
