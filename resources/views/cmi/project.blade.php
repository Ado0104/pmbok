@extends('layouts.app')

@section('title', 'CMI · ' . $project->name)

@section('content')
    @php
        $deliverablesChart = [
            'type' => 'doughnut',
            'data' => [
                'labels' => ['Obligatorios completos', 'Obligatorios pendientes'],
                'datasets' => [[
                    'data' => [
                        $summary['deliverables']['required_completed'],
                        $summary['deliverables']['required_pending'],
                    ],
                    'backgroundColor' => ['#047857', '#d97706'],
                ]],
            ],
            'options' => [
                'responsive' => true,
                'plugins' => [
                    'legend' => ['position' => 'bottom'],
                ],
            ],
        ];

        $trendLabels = array_map(static fn (array $t): string => $t['cutoff_date'], $summary['trends']);
        $trendChart = [
            'type' => 'line',
            'data' => [
                'labels' => $trendLabels,
                'datasets' => [
                    [
                        'label' => 'CPI',
                        'data' => array_map(static fn (array $t): float => $t['cpi'], $summary['trends']),
                        'borderColor' => '#1d4ed8',
                        'backgroundColor' => 'rgba(29, 78, 216, 0.1)',
                        'tension' => 0.25,
                    ],
                    [
                        'label' => 'SPI',
                        'data' => array_map(static fn (array $t): float => $t['spi'], $summary['trends']),
                        'borderColor' => '#047857',
                        'backgroundColor' => 'rgba(4, 120, 87, 0.1)',
                        'tension' => 0.25,
                    ],
                ],
            ],
            'options' => [
                'responsive' => true,
                'scales' => ['y' => ['beginAtZero' => true]],
            ],
        ];

        $perspectiveTitles = [
            'financiera' => 'Financiera',
            'cliente' => 'Cliente / Interesados',
            'procesos' => 'Procesos internos',
            'aprendizaje' => 'Aprendizaje y crecimiento',
        ];
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="font-mono text-xs font-semibold uppercase tracking-wide text-blue-800">{{ $project->code }}</p>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Cuadro de Mando Integral del Proyecto: {{ $project->name }}
                </h1>
                <p class="mt-1 text-sm text-slate-600">
                    Gerente: {{ $project->manager?->name ?? 'Sin asignar' }} · Ingreso a fase actual: {{ $summary['entered_phase_at'] }} · Puntaje salud: <strong>{{ $summary['health_score'] }}/100</strong>
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex rounded-full border px-3.5 py-1 text-xs font-bold {{ $summary['signal']->badgeClasses() }}" role="status">
                    Semáforo: {{ $summary['signal']->label() }}
                </span>
                <a href="{{ route('projects.cmi.export', [$project, 'pdf']) }}" class="rounded-lg border border-red-300 bg-red-50 px-3 py-2 text-xs font-semibold text-red-900 hover:bg-red-100">
                    Exportar PDF
                </a>
                <a href="{{ route('projects.cmi.export', [$project, 'excel']) }}" class="rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-900 hover:bg-emerald-100">
                    Exportar Excel
                </a>
                <a href="{{ route('projects.show', $project) }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50">
                    Ir al detalle del proyecto
                </a>
            </div>
        </div>

        <section aria-labelledby="titulo-indicadores" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <h2 id="titulo-indicadores" class="sr-only">Indicadores clave de la fase actual</h2>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">Fase PMBOK actual</p>
                <p class="mt-2 text-xl font-bold text-slate-900">{{ $summary['phase_label'] }}</p>
                <p class="mt-1 text-xs text-slate-600">Paso {{ $summary['phase_order'] }} de 5</p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">Días en fase actual</p>
                <p class="mt-2 text-xl font-bold text-slate-900">{{ $summary['days_in_phase'] }} días</p>
                <p class="mt-1 text-xs text-slate-600">Umbral alerta: {{ $summary['thresholds']->days_yellow_min }} d · Crítico: &gt; {{ $summary['thresholds']->days_red_min }} d</p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">BAC vs. Costo Real (AC)</p>
                <p class="mt-2 text-lg font-bold text-slate-900">
                    ${{ number_format($summary['financials']['ac'], 2) }} / ${{ number_format($summary['financials']['bac'], 2) }}
                </p>
                <p class="mt-1 text-xs text-slate-600">Entregables fase: {{ $summary['deliverables']['completion_percent'] }}% ({{ $summary['deliverables']['required_completed'] }}/{{ $summary['deliverables']['required_total'] }})</p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">Motivo del semáforo</p>
                <ul class="mt-2 space-y-1 text-xs text-slate-800">
                    @foreach ($summary['signal_reasons'] as $reason)
                        <li>{{ $reason }}</li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section aria-labelledby="titulo-perspectivas" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 id="titulo-perspectivas" class="text-base font-semibold text-slate-900">
                Balanced Scorecard — 4 Perspectivas y Metas KPI
            </h2>
            <div class="mt-4 grid grid-cols-1 gap-5 lg:grid-cols-2">
                @foreach ($summary['bsc'] as $key => $kpis)
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <h3 class="text-sm font-bold uppercase tracking-wide text-blue-900">{{ $perspectiveTitles[$key] ?? $key }}</h3>
                        <ul class="mt-3 space-y-2.5">
                            @foreach ($kpis as $kpi)
                                <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2">
                                    <div>
                                        <p class="text-xs font-semibold text-slate-900">{{ $kpi['name'] }}</p>
                                        <p class="text-[11px] text-slate-600">Meta: {{ $kpi['target'] }}</p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-sm font-bold text-slate-900">{{ $kpi['value'] }}</p>
                                        <span class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold {{ $kpi['signal']->badgeClasses() }}">
                                            {{ $kpi['signal']->label() }}
                                        </span>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </section>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <section aria-labelledby="titulo-grafica-entregables" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 id="titulo-grafica-entregables" class="text-base font-semibold text-slate-900">
                    Estado de entregables obligatorios
                </h2>
                <div class="mt-4 mx-auto max-w-xs">
                    <canvas
                        aria-label="Gráfica de entregables obligatorios completos frente a pendientes"
                        role="img"
                        data-chart='@json($deliverablesChart)'
                    ></canvas>
                </div>
            </section>

            <section aria-labelledby="titulo-tendencia-evm" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 id="titulo-tendencia-evm" class="text-base font-semibold text-slate-900">
                    Tendencia en el tiempo (CPI y SPI)
                </h2>
                @if ($summary['trends'] === [])
                    <p class="mt-3 text-sm text-slate-600">Aún no existen cortes EVM históricos registrados para trazar tendencia.</p>
                @else
                    <div class="mt-4">
                        <canvas aria-label="Tendencia histórica de CPI y SPI por fecha de corte" role="img" data-chart='@json($trendChart)'></canvas>
                    </div>
                @endif
            </section>
        </div>

        <section aria-labelledby="titulo-tabla-entregables" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 id="titulo-tabla-entregables" class="text-base font-semibold text-slate-900">
                Detalle de entregables de {{ $summary['phase_label'] }}
            </h2>
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-700">
                        <tr>
                            <th scope="col" class="px-3 py-2">Código</th>
                            <th scope="col" class="px-3 py-2">Entregable</th>
                            <th scope="col" class="px-3 py-2">Tipo</th>
                            <th scope="col" class="px-3 py-2">Estado</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($summary['deliverables']['items'] as $item)
                            <tr>
                                <td class="px-3 py-2 font-mono text-xs text-slate-700">{{ $item['code'] }}</td>
                                <td class="px-3 py-2 font-medium text-slate-900">{{ $item['title'] }}</td>
                                <td class="px-3 py-2 text-xs text-slate-700">{{ ($item['required'] ?? false) ? 'Obligatorio' : 'Opcional' }}</td>
                                <td class="px-3 py-2 text-xs font-semibold {{ ($item['completed'] ?? false) ? 'text-emerald-800' : 'text-amber-900' }}">
                                    {{ ($item['completed'] ?? false) ? 'Completo' : 'Pendiente' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
