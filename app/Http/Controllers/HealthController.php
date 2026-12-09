<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\HealthCheckService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

class HealthController extends Controller
{
    public function __construct(
        private readonly HealthCheckService $healthCheck,
    ) {}

    public function index(): View
    {
        $health = $this->healthCheck->check();

        return view('status', [
            'health' => $health,
            'phases' => [
                ['name' => 'Inicio', 'domains' => 'Interesados · Enfoque y ciclo de vida'],
                ['name' => 'Planificación', 'domains' => 'Planificación · Equipo · Incertidumbre'],
                ['name' => 'Ejecución', 'domains' => 'Trabajo del proyecto · Entrega · Equipo'],
                ['name' => 'Seguimiento y control', 'domains' => 'Medición · Incertidumbre'],
                ['name' => 'Cierre', 'domains' => 'Entrega · Medición'],
            ],
        ]);
    }

    public function health(): JsonResponse
    {
        $health = $this->healthCheck->check();
        $statusCode = $health['status'] === 'ok' ? 200 : 503;

        return response()->json($health, $statusCode);
    }
}
