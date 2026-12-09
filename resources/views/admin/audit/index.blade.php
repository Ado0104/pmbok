@extends('layouts.app')

@section('title', 'Bitácora de auditoría · ' . config('app.name'))

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Bitácora de auditoría</h1>
            <p class="mt-1 text-sm text-slate-600">
                Registro cronológico inmutable de eventos de autenticación, usuarios y cambios en el sistema.
            </p>
        </div>

        <form method="GET" action="{{ route('admin.audit.index') }}" class="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-3 lg:grid-cols-6">
            <div>
                <label for="action" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">Acción</label>
                <select id="action" name="action" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
                    <option value="">Todas</option>
                    @foreach ($actions as $action)
                        <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>{{ $action }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="entity_type" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">Entidad</label>
                <select id="entity_type" name="entity_type" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
                    <option value="">Todas</option>
                    @foreach ($entityTypes as $type)
                        <option value="{{ $type }}" @selected(($filters['entity_type'] ?? '') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="actor_email" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">Correo del actor</label>
                <input
                    id="actor_email"
                    name="actor_email"
                    type="text"
                    value="{{ $filters['actor_email'] ?? '' }}"
                    placeholder="usuario@utpl.edu.ec"
                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900"
                >
            </div>

            <div>
                <label for="from" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">Desde</label>
                <input
                    id="from"
                    name="from"
                    type="date"
                    value="{{ $filters['from'] ?? '' }}"
                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900"
                >
            </div>

            <div>
                <label for="to" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">Hasta</label>
                <input
                    id="to"
                    name="to"
                    type="date"
                    value="{{ $filters['to'] ?? '' }}"
                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900"
                >
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    Filtrar
                </button>
                <a href="{{ route('admin.audit.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Limpiar
                </a>
            </div>
        </form>

        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
            @if ($logs->isEmpty())
                <div class="p-8 text-center">
                    <p class="text-sm font-medium text-slate-900">No existen eventos registrados para esos filtros.</p>
                </div>
            @else
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-700">
                        <tr>
                            <th scope="col" class="px-4 py-3">Fecha (UTC)</th>
                            <th scope="col" class="px-4 py-3">Actor</th>
                            <th scope="col" class="px-4 py-3">Acción</th>
                            <th scope="col" class="px-4 py-3">Entidad</th>
                            <th scope="col" class="px-4 py-3">Antes / Después</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($logs as $log)
                            <tr class="align-top">
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-700">
                                    {{ $log->created_at->format('Y-m-d H:i:s') }}
                                </td>
                                <td class="px-4 py-3 text-slate-800">
                                    <p class="font-medium">{{ $log->actor_name ?? 'Anónimo' }}</p>
                                    <p class="text-xs text-slate-600">{{ $log->actor_email ?? 'N/D' }}</p>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs font-semibold text-blue-900">{{ $log->action }}</td>
                                <td class="px-4 py-3 text-xs text-slate-700">
                                    {{ $log->entity_type }} {{ $log->entity_id ? '#' . $log->entity_id : '' }}
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-700">
                                    @if ($log->old_values)
                                        <p><span class="font-semibold">Anterior:</span> {{ json_encode($log->old_values, JSON_UNESCAPED_UNICODE) }}</p>
                                    @endif
                                    @if ($log->new_values)
                                        <p><span class="font-semibold">Nuevo:</span> {{ json_encode($log->new_values, JSON_UNESCAPED_UNICODE) }}</p>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <div>
            {{ $logs->links() }}
        </div>
    </div>
@endsection
