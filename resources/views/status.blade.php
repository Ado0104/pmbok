@extends('layouts.app')

@section('title', 'Estado del sistema · ' . config('app.name'))

@section('content')
    @php
        $isHealthy = ($health['status'] ?? 'degraded') === 'ok';
        $dbHealthy = ($health['checks']['database']['status'] ?? 'error') === 'ok';
    @endphp

    <section aria-labelledby="titulo-estado" class="space-y-6">
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 id="titulo-estado" class="text-2xl font-bold tracking-tight text-slate-900">
                        Estado del sistema
                    </h1>
                    <p class="mt-1 text-sm text-slate-600">
                        Base técnica para la gestión de portafolios y proyectos bajo la 7.ª edición del PMBOK.
                    </p>
                </div>
                <span
                    class="inline-flex items-center gap-2 self-start rounded-full px-3.5 py-1.5 text-sm font-semibold {{ $isHealthy ? 'bg-emerald-100 text-emerald-900' : 'bg-red-100 text-red-900' }}"
                    role="status"
                    aria-live="polite"
                >
                    <span class="h-2.5 w-2.5 rounded-full {{ $isHealthy ? 'bg-emerald-600' : 'bg-red-600' }}" aria-hidden="true"></span>
                    {{ $isHealthy ? 'Operativo' : 'Degradado' }}
                </span>
            </div>

            <dl class="mt-6 grid grid-cols-1 gap-4 border-t border-slate-200 pt-6 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-lg bg-slate-50 p-4">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-600">Aplicación</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-900">{{ $health['app_name'] }}</dd>
                </div>
                <div class="rounded-lg bg-slate-50 p-4">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-600">Entorno</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-900">{{ $health['environment'] }}</dd>
                </div>
                <div class="rounded-lg bg-slate-50 p-4">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-600">Base de datos</dt>
                    <dd class="mt-1 text-sm font-medium {{ $dbHealthy ? 'text-emerald-900' : 'text-red-900' }}">
                        {{ $health['checks']['database']['driver'] }} · {{ $dbHealthy ? 'Conectada' : 'Sin conexión' }}
                    </dd>
                </div>
                <div class="rounded-lg bg-slate-50 p-4">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-600">Última verificación (UTC)</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-900">{{ $health['checked_at'] }}</dd>
                </div>
            </dl>

            <p class="mt-4 text-sm text-slate-700">
                Detalle de conexión: {{ $health['checks']['database']['message'] }}
            </p>
        </div>

        <section aria-labelledby="titulo-ciclo" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 id="titulo-ciclo" class="text-lg font-semibold text-slate-900">
                Ciclo de vida del proyecto (PMBOK 7.ª edición)
            </h2>
            <p class="mt-1 text-sm text-slate-600">
                Cada fase exige entregables obligatorios y aprobación registrada antes de avanzar.
            </p>

            <ol class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                @foreach ($phases as $index => $phase)
                    <li class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-bold uppercase tracking-wide text-blue-800">
                            Fase {{ $index + 1 }}
                        </p>
                        <p class="mt-1 text-sm font-semibold text-slate-900">
                            {{ $phase['name'] }}
                        </p>
                        <p class="mt-1 text-xs text-slate-600">
                            {{ $phase['domains'] }}
                        </p>
                    </li>
                @endforeach
            </ol>
        </section>
    </section>
@endsection
