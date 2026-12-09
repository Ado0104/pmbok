@extends('layouts.app')

@section('title', 'CMI Portafolio · ' . config('app.name'))

@section('content')
    @php
        $phaseLabels = array_map(static fn ($phase) => $phase->label(), $phases);
        $phaseValues = array_map(static fn ($phase) => $portfolio['by_phase'][$phase->value] ?? 0, $phases);

        $phaseChart = [
            'type' => 'bar',
            'data' => [
                'labels' => $phaseLabels,
                'datasets' => [[
                    'label' => 'Proyectos por fase',
                    'data' => $phaseValues,
                    'backgroundColor' => '#1e40af',
                ]],
            ],
            'options' => [
                'responsive' => true,
                'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
            ],
        ];

        $signalChart = [
            'type' => 'doughnut',
            'data' => [
                'labels' => ['Saludable (Verde)', 'En alerta (Amarillo)', 'Crítico (Rojo)'],
                'datasets' => [[
                    'data' => [
                        $portfolio['by_signal']['verde'] ?? 0,
                        $portfolio['by_signal']['amarillo'] ?? 0,
                        $portfolio['by_signal']['rojo'] ?? 0,
                    ],
                    'backgroundColor' => ['#047857', '#d97706', '#b91c1c'],
                ]],
            ],
            'options' => [
                'responsive' => true,
                'plugins' => ['legend' => ['position' => 'bottom']],
            ],
        ];

        $budgetChart = [
            'type' => 'bar',
            'data' => [
                'labels' => array_map(static fn (array $item): string => $item['project']->code, $portfolio['ranking']),
                'datasets' => [
                    [
                        'label' => 'Presupuesto BAC ($)',
                        'data' => array_map(static fn (array $item): float => (float) $item['financials']['bac'], $portfolio['ranking']),
                        'backgroundColor' => '#1d4ed8',
                    ],
                    [
                        'label' => 'Costo Real AC ($)',
                        'data' => array_map(static fn (array $item): float => (float) $item['financials']['ac'], $portfolio['ranking']),
                        'backgroundColor' => '#d97706',
                    ],
                ],
            ],
            'options' => [
                'responsive' => true,
                'scales' => ['y' => ['beginAtZero' => true]],
            ],
        ];
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Cuadro de Mando Integral del Portafolio
                </h1>
                <p class="mt-1 text-sm text-slate-600">
                    Resumen gerencial PMO con ranking de salud, presupuesto BAC frente a ejecutado y exportación.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('cmi.portfolio.export', 'pdf') }}" class="rounded-lg border border-red-300 bg-red-50 px-3 py-2 text-xs font-semibold text-red-900 hover:bg-red-100">
                    Exportar PDF
                </a>
                <a href="{{ route('cmi.portfolio.export', 'excel') }}" class="rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-900 hover:bg-emerald-100">
                    Exportar Excel
                </a>
                <a href="{{ route('admin.cmi.thresholds.edit') }}" class="rounded-lg border border-blue-300 bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-900 hover:bg-blue-100">
                    Configurar umbrales KPI
                </a>
                <a href="{{ route('projects.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50">
                    Ver listado de portafolio
                </a>
            </div>
        </div>

        <section aria-labelledby="titulo-totales" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <h2 id="titulo-totales" class="sr-only">Totales del portafolio</h2>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">Total de proyectos</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $portfolio['totals']['total_projects'] }}</p>
                <p class="mt-1 text-xs text-slate-600">
                    Activos: {{ $portfolio['totals']['active'] }} · Pausa: {{ $portfolio['totals']['paused'] }} · Cerrados: {{ $portfolio['totals']['closed'] }}
                </p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">Presupuesto BAC vs. Ejecutado (AC)</p>
                <p class="mt-2 text-lg font-bold text-slate-900">
                    ${{ number_format($portfolio['totals']['total_ac'], 2) }} / ${{ number_format($portfolio['totals']['total_bac'], 2) }}
                </p>
                <p class="mt-1 text-xs text-slate-600">Ejecución acumulada: {{ $portfolio['totals']['budget_execution_percent'] }}%</p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">Saludable (Verde)</p>
                <p class="mt-2 text-2xl font-bold text-emerald-800">{{ $portfolio['by_signal']['verde'] ?? 0 }}</p>
                <p class="mt-1 text-xs text-slate-600">Sin alertas activas</p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">Proyectos con alertas</p>
                <p class="mt-2 text-2xl font-bold text-red-800">{{ $portfolio['totals']['alerts_count'] }}</p>
                <p class="mt-1 text-xs text-slate-600">
                    Rojo: {{ $portfolio['by_signal']['rojo'] ?? 0 }} · Amarillo: {{ $portfolio['by_signal']['amarillo'] ?? 0 }}
                </p>
            </div>
        </section>

        @if ($portfolio['totals']['total_projects'] === 0)
            <div class="rounded-xl border border-slate-200 bg-white p-8 text-center shadow-sm">
                <p class="text-sm font-semibold text-slate-900">No hay proyectos registrados en el portafolio todavía.</p>
                <p class="mt-1 text-sm text-slate-600">Registra el primer proyecto desde la gestión de portafolio para ver sus indicadores aquí.</p>
                <a href="{{ route('admin.projects.create') }}" class="mt-4 inline-flex rounded-lg bg-blue-800 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-900">
                    Nuevo proyecto
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <section aria-labelledby="titulo-dist-fase" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 id="titulo-dist-fase" class="text-base font-semibold text-slate-900">Distribución por fase PMBOK 7</h2>
                    <div class="mt-4">
                        <canvas aria-label="Gráfica de barras de proyectos por fase" role="img" data-chart='@json($phaseChart)'></canvas>
                    </div>
                </section>

                <section aria-labelledby="titulo-dist-salud" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 id="titulo-dist-salud" class="text-base font-semibold text-slate-900">Estado de salud del portafolio</h2>
                    <div class="mt-4 mx-auto max-w-xs">
                        <canvas aria-label="Gráfica de salud del portafolio en verde, amarillo y rojo" role="img" data-chart='@json($signalChart)'></canvas>
                    </div>
                </section>

                <section aria-labelledby="titulo-presupuesto-ejecutado" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 id="titulo-presupuesto-ejecutado" class="text-base font-semibold text-slate-900">Presupuesto BAC vs. Ejecutado</h2>
                    <div class="mt-4">
                        <canvas aria-label="Gráfica comparativa de presupuesto planificado frente a ejecutado" role="img" data-chart='@json($budgetChart)'></canvas>
                    </div>
                </section>
            </div>

            <section aria-labelledby="titulo-ranking" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 id="titulo-ranking" class="text-base font-semibold text-slate-900">Ranking de salud del portafolio</h2>
                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-700">
                            <tr>
                                <th scope="col" class="px-3 py-2">#</th>
                                <th scope="col" class="px-3 py-2">Proyecto</th>
                                <th scope="col" class="px-3 py-2">Fase</th>
                                <th scope="col" class="px-3 py-2">Puntaje</th>
                                <th scope="col" class="px-3 py-2">Semáforo</th>
                                <th scope="col" class="px-3 py-2">BAC / AC</th>
                                <th scope="col" class="px-3 py-2 text-right">CMI</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($portfolio['ranking'] as $index => $item)
                                <tr>
                                    <td class="px-3 py-2 font-bold text-slate-800">{{ $index + 1 }}</td>
                                    <td class="px-3 py-2">
                                        <span class="font-mono text-xs text-slate-600">{{ $item['project']->code }}</span>
                                        <p class="font-medium text-slate-900">{{ $item['project']->name }}</p>
                                    </td>
                                    <td class="px-3 py-2 text-xs text-slate-700">{{ $item['phase_label'] }}</td>
                                    <td class="px-3 py-2 text-xs font-bold text-slate-900">{{ $item['health_score'] }}/100</td>
                                    <td class="px-3 py-2 text-xs">
                                        <span class="inline-flex rounded-full border px-2 py-0.5 font-semibold {{ $item['signal']->badgeClasses() }}">
                                            {{ $item['signal']->label() }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-2 text-xs text-slate-700">
                                        ${{ number_format($item['financials']['bac'], 2) }} / ${{ number_format($item['financials']['ac'], 2) }}
                                    </td>
                                    <td class="px-3 py-2 text-right text-xs">
                                        <a href="{{ route('projects.cmi', $item['project']) }}" class="font-semibold text-blue-800 underline hover:text-blue-900">Ver CMI</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <section aria-labelledby="titulo-alertas" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 id="titulo-alertas" class="text-base font-semibold text-slate-900">Proyectos con alertas</h2>
                @if ($portfolio['alerts'] === [])
                    <p class="mt-3 text-sm text-emerald-800">Todos los proyectos se encuentran en estado saludable.</p>
                @else
                    <div class="mt-4 overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-700">
                                <tr>
                                    <th scope="col" class="px-3 py-2">Proyecto</th>
                                    <th scope="col" class="px-3 py-2">Gerente</th>
                                    <th scope="col" class="px-3 py-2">Fase (Días)</th>
                                    <th scope="col" class="px-3 py-2">Semáforo y motivo</th>
                                    <th scope="col" class="px-3 py-2 text-right">Acceso</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @foreach ($portfolio['alerts'] as $alert)
                                    <tr>
                                        <td class="px-3 py-2">
                                            <p class="font-mono text-xs text-slate-600">{{ $alert['project']->code }}</p>
                                            <p class="font-medium text-slate-900">{{ $alert['project']->name }}</p>
                                        </td>
                                        <td class="px-3 py-2 text-xs text-slate-700">{{ $alert['project']->manager?->name ?? 'Sin asignar' }}</td>
                                        <td class="px-3 py-2 text-xs text-slate-700">{{ $alert['phase_label'] }} ({{ $alert['days_in_phase'] }} d)</td>
                                        <td class="px-3 py-2 text-xs">
                                            <span class="inline-flex rounded-full border px-2 py-0.5 font-semibold {{ $alert['signal']->badgeClasses() }}">
                                                {{ $alert['signal']->label() }}
                                            </span>
                                            <p class="mt-1 text-slate-700">{{ implode(' ', $alert['signal_reasons']) }}</p>
                                        </td>
                                        <td class="px-3 py-2 text-right text-xs">
                                            <a href="{{ route('projects.cmi', $alert['project']) }}" class="font-semibold text-blue-800 underline hover:text-blue-900">
                                                Ver CMI
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section aria-labelledby="titulo-dist-gerente" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 id="titulo-dist-gerente" class="text-base font-semibold text-slate-900">Distribución por gerente</h2>
                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-700">
                            <tr>
                                <th scope="col" class="px-3 py-2">Gerente</th>
                                <th scope="col" class="px-3 py-2">Total</th>
                                <th scope="col" class="px-3 py-2">Verde</th>
                                <th scope="col" class="px-3 py-2">Amarillo</th>
                                <th scope="col" class="px-3 py-2">Rojo</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($portfolio['by_manager'] as $row)
                                <tr>
                                    <td class="px-3 py-2 font-medium text-slate-900">{{ $row['manager_name'] }}</td>
                                    <td class="px-3 py-2 text-slate-800">{{ $row['total'] }}</td>
                                    <td class="px-3 py-2 text-emerald-800 font-semibold">{{ $row['verde'] }}</td>
                                    <td class="px-3 py-2 text-amber-900 font-semibold">{{ $row['amarillo'] }}</td>
                                    <td class="px-3 py-2 text-red-800 font-semibold">{{ $row['rojo'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
@endsection
