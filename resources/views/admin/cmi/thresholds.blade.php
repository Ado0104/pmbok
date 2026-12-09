@extends('layouts.app')

@section('title', 'Configuración de Umbrales KPI - CMI')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-blue-800">Administración PMO · CMI</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Umbrales y metas de semáforo KPI</h1>
        </div>
        <a href="{{ route('cmi.portfolio') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-800 hover:bg-slate-50">Volver al CMI Portafolio</a>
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

    <form method="POST" action="{{ route('admin.cmi.thresholds.update') }}" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">
        @csrf
        @method('PUT')

        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            <div>
                <label for="cpi_green_min" class="block text-xs font-medium text-slate-700">CPI verde mínimo</label>
                <input id="cpi_green_min" name="cpi_green_min" type="number" step="0.01" required value="{{ old('cpi_green_min', $thresholds->cpi_green_min) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="cpi_yellow_min" class="block text-xs font-medium text-slate-700">CPI amarillo mínimo</label>
                <input id="cpi_yellow_min" name="cpi_yellow_min" type="number" step="0.01" required value="{{ old('cpi_yellow_min', $thresholds->cpi_yellow_min) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="spi_green_min" class="block text-xs font-medium text-slate-700">SPI verde mínimo</label>
                <input id="spi_green_min" name="spi_green_min" type="number" step="0.01" required value="{{ old('spi_green_min', $thresholds->spi_green_min) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="spi_yellow_min" class="block text-xs font-medium text-slate-700">SPI amarillo mínimo</label>
                <input id="spi_yellow_min" name="spi_yellow_min" type="number" step="0.01" required value="{{ old('spi_yellow_min', $thresholds->spi_yellow_min) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="days_yellow_min" class="block text-xs font-medium text-slate-700">Días en fase (amarillo)</label>
                <input id="days_yellow_min" name="days_yellow_min" type="number" required value="{{ old('days_yellow_min', $thresholds->days_yellow_min) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="days_red_min" class="block text-xs font-medium text-slate-700">Días en fase (rojo)</label>
                <input id="days_red_min" name="days_red_min" type="number" required value="{{ old('days_red_min', $thresholds->days_red_min) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="high_risks_yellow_min" class="block text-xs font-medium text-slate-700">Riesgos altos (amarillo)</label>
                <input id="high_risks_yellow_min" name="high_risks_yellow_min" type="number" required value="{{ old('high_risks_yellow_min', $thresholds->high_risks_yellow_min) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="high_risks_red_min" class="block text-xs font-medium text-slate-700">Riesgos altos (rojo)</label>
                <input id="high_risks_red_min" name="high_risks_red_min" type="number" required value="{{ old('high_risks_red_min', $thresholds->high_risks_red_min) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="client_incidents_yellow_min" class="block text-xs font-medium text-slate-700">Incidentes cliente (amarillo)</label>
                <input id="client_incidents_yellow_min" name="client_incidents_yellow_min" type="number" required value="{{ old('client_incidents_yellow_min', $thresholds->client_incidents_yellow_min) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="client_incidents_red_min" class="block text-xs font-medium text-slate-700">Incidentes cliente (rojo)</label>
                <input id="client_incidents_red_min" name="client_incidents_red_min" type="number" required value="{{ old('client_incidents_red_min', $thresholds->client_incidents_red_min) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="satisfaction_green_min" class="block text-xs font-medium text-slate-700">Satisfacción verde mínima (1-5)</label>
                <input id="satisfaction_green_min" name="satisfaction_green_min" type="number" step="0.1" required value="{{ old('satisfaction_green_min', $thresholds->satisfaction_green_min) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="satisfaction_yellow_min" class="block text-xs font-medium text-slate-700">Satisfacción amarilla mínima (1-5)</label>
                <input id="satisfaction_yellow_min" name="satisfaction_yellow_min" type="number" step="0.1" required value="{{ old('satisfaction_yellow_min', $thresholds->satisfaction_yellow_min) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
            Guardar umbrales KPI
        </button>
    </form>
</div>
@endsection
