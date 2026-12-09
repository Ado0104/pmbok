@extends('layouts.app')

@section('title', 'Entregables y Aceptación del Cliente - ' . $project->code)

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-800">Fase de Ejecución · {{ $project->code }}</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Entregables y aceptación del cliente: {{ $project->name }}</h1>
            <p class="mt-1 text-sm text-slate-600">Los entregables rechazados regresan automáticamente a estado «En trabajo» conservando el motivo de rechazo.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('projects.execution.kanban.index', $project) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-800 hover:bg-slate-50">Tablero Kanban</a>
            <a href="{{ route('projects.execution.incidents.index', $project) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-800 hover:bg-slate-50">Incidentes</a>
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
        <section aria-labelledby="sec-new-deliv" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 id="sec-new-deliv" class="text-lg font-semibold text-slate-900">Registrar entregable construido</h2>
            <form method="POST" action="{{ route('projects.execution.deliverables.store', $project) }}" class="mt-4 grid gap-4 md:grid-cols-3">
                @csrf
                <div>
                    <label for="del_code" class="block text-xs font-medium text-slate-700">Código</label>
                    <input id="del_code" name="code" type="text" required placeholder="ENT-01" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label for="del_title" class="block text-xs font-medium text-slate-700">Nombre del entregable</label>
                    <input id="del_title" name="title" type="text" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-3">
                    <label for="del_criteria" class="block text-xs font-medium text-slate-700">Criterios de aceptación</label>
                    <input id="del_criteria" name="acceptance_criteria" type="text" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-3">
                    <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Crear entregable</button>
                </div>
            </form>
        </section>
    @endif

    <section aria-labelledby="sec-deliv-list" class="space-y-4">
        <h2 id="sec-deliv-list" class="text-lg font-semibold text-slate-900">Entregables operativos</h2>
        @forelse ($deliverables as $deliverable)
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="text-xs font-semibold text-slate-600">{{ $deliverable->code }}</p>
                        <h3 class="text-base font-semibold text-slate-900">{{ $deliverable->title }}</h3>
                        @if ($deliverable->acceptance_criteria)
                            <p class="text-xs text-slate-600">Criterios: {{ $deliverable->acceptance_criteria }}</p>
                        @endif
                    </div>
                    <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $deliverable->status->value === 'aceptado' ? 'bg-emerald-100 text-emerald-900' : ($deliverable->status->value === 'presentado' ? 'bg-blue-100 text-blue-900' : 'bg-amber-100 text-amber-900') }}">
                        {{ $deliverable->status->label() }}
                    </span>
                </div>

                @if ($deliverable->last_rejection_reason)
                    <div class="mt-3 rounded-lg border border-red-200 bg-red-50 p-3 text-xs text-red-900">
                        <strong>Último rechazo del cliente:</strong> {{ $deliverable->last_rejection_reason }}
                    </div>
                @endif

                @if ($canEdit && $deliverable->status->value === 'en_trabajo')
                    <form method="POST" action="{{ route('projects.execution.deliverables.submit', [$project, $deliverable]) }}" class="mt-3 flex flex-wrap gap-2">
                        @csrf
                        <label for="del_submit_client_{{ $deliverable->getKey() }}" class="sr-only">Nombre del representante del cliente</label>
                        <input id="del_submit_client_{{ $deliverable->getKey() }}" name="client_name" type="text" required placeholder="Nombre del representante del cliente" value="{{ $project->sponsor_name ?? '' }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                        <button type="submit" class="rounded-lg bg-blue-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-800">Presentar al cliente</button>
                    </form>
                @endif

                @if ($canEdit && $deliverable->status->value === 'presentado')
                    <form method="POST" action="{{ route('projects.execution.deliverables.decide', [$project, $deliverable]) }}" class="mt-3 grid gap-2 rounded-lg border border-slate-200 bg-slate-50 p-3 md:grid-cols-4">
                        @csrf
                        <input name="client_name" type="text" required value="{{ $deliverable->client_name ?? $project->sponsor_name ?? '' }}" aria-label="Cliente aprobador" class="rounded border border-slate-300 px-2 py-1 text-xs">
                        <select name="decision" aria-label="Decisión del cliente" class="rounded border border-slate-300 px-2 py-1 text-xs">
                            <option value="aceptado">Aceptar entregable</option>
                            <option value="rechazado">Rechazar (volver a trabajo)</option>
                        </select>
                        <input name="comment" type="text" placeholder="Observación o motivo de rechazo" aria-label="Comentario del cliente" class="rounded border border-slate-300 px-2 py-1 text-xs">
                        <button type="submit" class="rounded bg-emerald-700 px-3 py-1 text-xs font-semibold text-white hover:bg-emerald-800">Registrar decisión</button>
                    </form>
                @endif
            </article>
        @empty
            <p class="text-sm text-slate-600">No hay entregables construidos todavía.</p>
        @endforelse
    </section>
</div>
@endsection
