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
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="font-mono text-xs font-semibold uppercase tracking-wide text-blue-800">{{ $project->code }}</p>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Cuadro de Mando Integral del Proyecto: {{ $project->name }}
                </h1>
                <p class="mt-1 text-sm text-slate-600">
                    Gerente: {{ $project->manager?->name ?? 'Sin asignar' }} · Ingreso a fase actual: {{ $summary['entered_phase_at'] }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <span class="inline-flex rounded-full border px-3.5 py-1 text-xs font-bold {{ $summary['signal']->badgeClasses() }}" role="status">
                    Semáforo: {{ $summary['signal']->label() }}
                </span>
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
                <p class="mt-1 text-xs text-slate-600">Umbral alerta: 15 d · Crítico: &gt; 30 d</p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">Entregables obligatorios</p>
                <p class="mt-2 text-xl font-bold text-slate-900">
                    {{ $summary['deliverables']['required_completed'] }} / {{ $summary['deliverables']['required_total'] }}
                </p>
                <p class="mt-1 text-xs text-slate-600">{{ $summary['deliverables']['completion_percent'] }}% completado ({{ $summary['deliverables']['required_pending'] }} pendiente/s)</p>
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

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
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

            <section aria-labelledby="titulo-perspectivas" class="lg:col-span-2 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 id="titulo-perspectivas" class="text-base font-semibold text-slate-900">
                    Perspectivas del Cuadro de Mando Integral (MVP)
                </h2>
                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @foreach ($summary['perspectives'] as $perspective)
                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                            <p class="text-xs font-bold uppercase tracking-wide text-blue-900">{{ $perspective['title'] }}</p>
                            <p class="mt-1 text-xs font-medium text-slate-600">{{ $perspective['indicator'] }}</p>
                            <p class="mt-1 text-lg font-bold text-slate-900">{{ $perspective['value'] }}</p>
                            <p class="mt-1 text-xs text-slate-600">{{ $perspective['detail'] }}</p>
                        </div>
                    @endforeach
                </div>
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
