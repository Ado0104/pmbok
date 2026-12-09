@extends('layouts.app')

@section('title', 'Valor Ganado (EVM) - ' . $project->code)

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-blue-800">Seguimiento y control · {{ $project->code }}</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Valor Ganado (EVM): {{ $project->name }}</h1>
            <p class="mt-1 text-sm text-slate-600">
                Avance Kanban actual: <strong>{{ number_format($execSummary['average_progress_percent'], 1) }}%</strong> ·
                Costo real acumulado (AC): <strong>${{ number_format($execSummary['actual_cost'], 2) }}</strong>
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('projects.monitoring.changes.index', $project) }}" class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-900 hover:bg-amber-100">Control de cambios</a>
            <a href="{{ route('projects.monitoring.lessons.index', $project) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-800 hover:bg-slate-50">Lecciones aprendidas</a>
            <a href="{{ route('projects.show', $project) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-800 hover:bg-slate-50">Volver al proyecto</a>
        </div>
    </div>

    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-red-300 bg-red-50 p-4 text-sm text-red-900">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($latest)
        <section aria-labelledby="sec-evm-kpis" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <h2 id="sec-evm-kpis" class="sr-only">Indicadores EVM del último corte</h2>
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-xs font-semibold text-slate-600">PV / EV / AC</p>
                <p class="mt-1 text-sm font-bold text-slate-900">${{ number_format($latest->pv, 2) }} / ${{ number_format($latest->ev, 2) }} / ${{ number_format($latest->ac, 2) }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-xs font-semibold text-slate-600">CPI (Costo)</p>
                <p class="mt-1 text-xl font-bold text-slate-900">{{ number_format($latest->cpi, 2) }}</p>
                <p class="text-xs font-medium text-slate-700">{{ $latest->cost_signal->label() }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-xs font-semibold text-slate-600">SPI (Cronograma)</p>
                <p class="mt-1 text-xl font-bold text-slate-900">{{ number_format($latest->spi, 2) }}</p>
                <p class="text-xs font-medium text-slate-700">{{ $latest->schedule_signal->label() }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-xs font-semibold text-slate-600">EAC / ETC / VAC</p>
                <p class="mt-1 text-sm font-bold text-slate-900">${{ number_format($latest->eac, 2) }}</p>
                <p class="text-xs text-slate-600">ETC ${{ number_format($latest->etc, 2) }} · VAC ${{ number_format($latest->vac, 2) }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-xs font-semibold text-slate-600">Salud EVM ({{ $latest->cutoff_date }})</p>
                <p class="mt-1 text-base font-bold text-slate-900">{{ $latest->overall_signal->label() }}</p>
                <p class="text-xs text-slate-600">CV ${{ number_format($latest->cv, 2) }} · SV ${{ number_format($latest->sv, 2) }}</p>
            </div>
        </section>
    @endif

    @if ($canEdit)
        <section aria-labelledby="sec-new-evm" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 id="sec-new-evm" class="text-lg font-semibold text-slate-900">Registrar nueva medición de Valor Ganado</h2>
            <form method="POST" action="{{ route('projects.monitoring.evm.store', $project) }}" class="mt-4 grid gap-4 md:grid-cols-4">
                @csrf
                <div>
                    <label for="cutoff_date" class="block text-xs font-medium text-slate-700">Fecha de corte</label>
                    <input id="cutoff_date" name="cutoff_date" type="date" required value="{{ old('cutoff_date', now()->toDateString()) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="planned_percent" class="block text-xs font-medium text-slate-700">% Planificado (PV)</label>
                    <input id="planned_percent" name="planned_percent" type="number" step="0.1" min="0" max="100" required value="{{ old('planned_percent', 50) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="earned_percent" class="block text-xs font-medium text-slate-700">% Ganado (EV)</label>
                    <input id="earned_percent" name="earned_percent" type="number" step="0.1" min="0" max="100" value="{{ old('earned_percent', $execSummary['average_progress_percent']) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="ac" class="block text-xs font-medium text-slate-700">Costo real AC ($)</label>
                    <input id="ac" name="ac" type="number" step="0.01" min="0" value="{{ old('ac', $execSummary['actual_cost']) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-3">
                    <label for="evm_notes" class="block text-xs font-medium text-slate-700">Observaciones del corte</label>
                    <input id="evm_notes" name="notes" type="text" value="{{ old('notes') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Calcular y guardar corte</button>
                </div>
            </form>
        </section>
    @endif

    <section aria-labelledby="sec-evm-history" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 id="sec-evm-history" class="text-lg font-semibold text-slate-900">Historial de cortes EVM</h2>
        @if ($history->isEmpty())
            <p class="mt-3 text-sm text-slate-600">No hay mediciones EVM registradas todavía.</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 font-semibold text-slate-700">
                        <tr>
                            <th class="px-3 py-2">Corte</th>
                            <th class="px-3 py-2">LB</th>
                            <th class="px-3 py-2">BAC</th>
                            <th class="px-3 py-2">PV</th>
                            <th class="px-3 py-2">EV</th>
                            <th class="px-3 py-2">AC</th>
                            <th class="px-3 py-2">CPI</th>
                            <th class="px-3 py-2">SPI</th>
                            <th class="px-3 py-2">EAC</th>
                            <th class="px-3 py-2">Semáforo</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($history as $item)
                            <tr>
                                <td class="px-3 py-2 font-semibold">{{ $item->cutoff_date }}</td>
                                <td class="px-3 py-2">v{{ $item->baseline_version }}</td>
                                <td class="px-3 py-2">${{ number_format($item->bac, 2) }}</td>
                                <td class="px-3 py-2">${{ number_format($item->pv, 2) }}</td>
                                <td class="px-3 py-2">${{ number_format($item->ev, 2) }}</td>
                                <td class="px-3 py-2">${{ number_format($item->ac, 2) }}</td>
                                <td class="px-3 py-2 font-semibold">{{ number_format($item->cpi, 2) }}</td>
                                <td class="px-3 py-2 font-semibold">{{ number_format($item->spi, 2) }}</td>
                                <td class="px-3 py-2">${{ number_format($item->eac, 2) }}</td>
                                <td class="px-3 py-2">{{ $item->overall_signal->label() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
@endsection
