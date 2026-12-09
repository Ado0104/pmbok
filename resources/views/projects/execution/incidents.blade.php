@extends('layouts.app')

@section('title', 'Incidentes de Ejecución - ' . $project->code)

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-amber-800">Fase de Ejecución · {{ $project->code }}</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Registro de incidentes: {{ $project->name }}</h1>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('projects.execution.kanban.index', $project) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-800 hover:bg-slate-50">Tablero Kanban</a>
            <a href="{{ route('projects.execution.deliverables.index', $project) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-800 hover:bg-slate-50">Entregables al cliente</a>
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

    @if ($canEdit)
        <section aria-labelledby="sec-new-inc" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 id="sec-new-inc" class="text-lg font-semibold text-slate-900">Registrar incidente</h2>
            <form method="POST" action="{{ route('projects.execution.incidents.store', $project) }}" class="mt-4 grid gap-4 md:grid-cols-4">
                @csrf
                <div>
                    <label for="inc_code" class="block text-xs font-medium text-slate-700">Código</label>
                    <input id="inc_code" name="code" type="text" required placeholder="INC-01" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label for="inc_title" class="block text-xs font-medium text-slate-700">Título del incidente</label>
                    <input id="inc_title" name="title" type="text" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="inc_assignee" class="block text-xs font-medium text-slate-700">Responsable</label>
                    <input id="inc_assignee" name="assignee_name" type="text" required value="{{ $project->manager?->name ?? '' }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="inc_priority" class="block text-xs font-medium text-slate-700">Prioridad</label>
                    <select id="inc_priority" name="priority" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($priorities as $priority)
                            <option value="{{ $priority->value }}">{{ $priority->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="inc_origin" class="block text-xs font-medium text-slate-700">Origen</label>
                    <select id="inc_origin" name="origin" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($origins as $origin)
                            <option value="{{ $origin->value }}">{{ $origin->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label for="inc_desc" class="block text-xs font-medium text-slate-700">Descripción</label>
                    <input id="inc_desc" name="description" type="text" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-4">
                    <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Registrar incidente</button>
                </div>
            </form>
        </section>
    @endif

    <section aria-labelledby="sec-inc-list" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 id="sec-inc-list" class="text-lg font-semibold text-slate-900">Listado de incidentes</h2>
        @if ($incidents->isEmpty())
            <p class="mt-3 text-sm text-slate-600">No hay incidentes registrados para este proyecto.</p>
        @else
            <div class="mt-4 space-y-3">
                @foreach ($incidents as $incident)
                    <div class="rounded-xl border border-slate-200 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="text-xs font-semibold text-slate-700">{{ $incident->code }} · {{ $incident->priority->label() }} · {{ $incident->origin->label() }}</span>
                                <h3 class="text-sm font-semibold text-slate-900">{{ $incident->title }}</h3>
                                <p class="text-xs text-slate-600">Responsable: {{ $incident->assignee_name }} · Estado: <strong>{{ $incident->status->label() }}</strong></p>
                                @if ($incident->resolution)
                                    <p class="mt-1 text-xs text-emerald-900"><strong>Resolución:</strong> {{ $incident->resolution }}</p>
                                @endif
                            </div>
                        </div>

                        @if ($canEdit)
                            <form method="POST" action="{{ route('projects.execution.incidents.update', [$project, $incident]) }}" class="mt-3 grid gap-2 border-t border-slate-100 pt-3 md:grid-cols-4">
                                @csrf
                                @method('PUT')
                                <select name="status" aria-label="Estado de {{ $incident->code }}" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                    @foreach ($statuses as $st)
                                        <option value="{{ $st->value }}" @selected($incident->status === $st)>{{ $st->label() }}</option>
                                    @endforeach
                                </select>
                                <input name="resolution" type="text" value="{{ $incident->resolution ?? '' }}" placeholder="Resolución (obligatoria al resolver/cerrar)" aria-label="Resolución de {{ $incident->code }}" class="md:col-span-2 rounded border border-slate-300 px-2 py-1 text-xs">
                                <button type="submit" class="rounded bg-slate-800 px-3 py-1 text-xs font-semibold text-white hover:bg-slate-900">Actualizar</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection
