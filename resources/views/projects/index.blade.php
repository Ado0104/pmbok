@extends('layouts.app')

@section('title', 'Proyectos · ' . config('app.name'))

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    {{ $isSuperadmin ? 'Portafolio de proyectos' : 'Mis proyectos asignados' }}
                </h1>
                <p class="mt-1 text-sm text-slate-600">
                    {{ $isSuperadmin ? 'Vista global de la PMO en modo lectura con administración de portafolio.' : 'Solo visualizas y gestionas los proyectos bajo tu responsabilidad.' }}
                </p>
            </div>
            @if ($isSuperadmin)
                <a
                    href="{{ route('admin.projects.create') }}"
                    class="inline-flex items-center justify-center rounded-lg bg-blue-800 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-900"
                >
                    Nuevo proyecto
                </a>
            @endif
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-sm text-emerald-900" role="status">
                {{ session('status') }}
            </div>
        @endif

        <form method="GET" action="{{ route('projects.index') }}" class="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <label for="search" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">Buscar</label>
                <input
                    id="search"
                    name="search"
                    type="text"
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="Código o nombre"
                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900"
                >
            </div>

            <div>
                <label for="phase" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">Fase PMBOK</label>
                <select id="phase" name="phase" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
                    <option value="">Todas</option>
                    @foreach ($phases as $phase)
                        <option value="{{ $phase->value }}" @selected(($filters['phase'] ?? '') === $phase->value)>
                            {{ $phase->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="status" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">Estado</label>
                <select id="status" name="status" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
                    <option value="">Todos</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>
                            {{ $status->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            @if ($isSuperadmin)
                <div>
                    <label for="manager_id" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">Gerente</label>
                    <select id="manager_id" name="manager_id" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
                        <option value="">Todos</option>
                        @foreach ($managers as $manager)
                            <option value="{{ $manager->getKey() }}" @selected(($filters['manager_id'] ?? '') === (string) $manager->getKey())>
                                {{ $manager->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="flex items-end gap-2">
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    Filtrar
                </button>
                <a href="{{ route('projects.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Limpiar
                </a>
            </div>
        </form>

        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
            @if ($projects->isEmpty())
                <div class="p-8 text-center">
                    <p class="text-sm font-medium text-slate-900">No hay proyectos disponibles con los filtros seleccionados.</p>
                    <p class="mt-1 text-sm text-slate-600">
                        {{ $isSuperadmin ? 'Registra un proyecto nuevo o ajusta los filtros.' : 'Cuando el líder de la PMO te asigne un proyecto aparecerá aquí.' }}
                    </p>
                </div>
            @else
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-700">
                        <tr>
                            <th scope="col" class="px-4 py-3">Código</th>
                            <th scope="col" class="px-4 py-3">Nombre</th>
                            <th scope="col" class="px-4 py-3">Gerente</th>
                            <th scope="col" class="px-4 py-3">Fase actual</th>
                            <th scope="col" class="px-4 py-3">Estado</th>
                            <th scope="col" class="px-4 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($projects as $project)
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-800">{{ $project->code }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $project->name }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $project->manager?->name ?? 'Sin asignar' }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $project->current_phase->label() }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $project->status->label() }}</td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-3">
                                        <a href="{{ route('projects.show', $project) }}" class="font-medium text-blue-800 underline hover:text-blue-900">
                                            Abrir proyecto
                                        </a>
                                        <a href="{{ route('projects.cmi', $project) }}" class="font-medium text-emerald-800 underline hover:text-emerald-950">
                                            CMI
                                        </a>
                                        @if ($isSuperadmin)
                                            <a href="{{ route('admin.projects.edit', $project) }}" class="font-medium text-slate-700 underline hover:text-slate-900">
                                                Editar
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <div>
            {{ $projects->links() }}
        </div>
    </div>
@endsection
