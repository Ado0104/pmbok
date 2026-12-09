@extends('layouts.app')

@section('title', 'Registro de Riesgos - ' . $project->code)

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-amber-800">Dominio Incertidumbre · {{ $project->code }}</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Registro de riesgos: {{ $project->name }}</h1>
            <p class="mt-1 text-sm text-slate-600">Severidad calculada automáticamente (<code class="rounded bg-slate-100 px-1">probabilidad × impacto</code>, escala 1 a 25).</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('projects.planning.show', $project) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-800 hover:bg-slate-50">
                Volver a Planificación
            </a>
            <a href="{{ route('projects.show', $project) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-800 hover:bg-slate-50">
                Detalle del proyecto
            </a>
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
        <section aria-labelledby="sec-new-risk" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 id="sec-new-risk" class="text-lg font-semibold text-slate-900">Registrar nuevo riesgo</h2>
            <form method="POST" action="{{ route('projects.planning.risks.store', $project) }}" class="mt-4 grid gap-4 md:grid-cols-4">
                @csrf
                <div>
                    <label for="risk_code" class="block text-xs font-medium text-slate-700">Código</label>
                    <input id="risk_code" name="code" type="text" required value="{{ old('code') }}" placeholder="RSK-01" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label for="risk_title" class="block text-xs font-medium text-slate-700">Título del riesgo</label>
                    <input id="risk_title" name="title" type="text" required value="{{ old('title') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="risk_category" class="block text-xs font-medium text-slate-700">Categoría</label>
                    <input id="risk_category" name="category" type="text" required value="{{ old('category', 'Técnico') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="risk_probability" class="block text-xs font-medium text-slate-700">Probabilidad (1-5)</label>
                    <input id="risk_probability" name="probability" type="number" min="1" max="5" required value="{{ old('probability', 3) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="risk_impact" class="block text-xs font-medium text-slate-700">Impacto (1-5)</label>
                    <input id="risk_impact" name="impact" type="number" min="1" max="5" required value="{{ old('impact', 3) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="risk_owner" class="block text-xs font-medium text-slate-700">Responsable</label>
                    <input id="risk_owner" name="owner_name" type="text" required value="{{ old('owner_name', $project->manager?->name ?? '') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="risk_triggers" class="block text-xs font-medium text-slate-700">Disparador (trigger)</label>
                    <input id="risk_triggers" name="triggers" type="text" value="{{ old('triggers') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-4">
                    <label for="risk_response" class="block text-xs font-medium text-slate-700">Estrategia y plan de respuesta</label>
                    <input id="risk_response" name="response_strategy" type="text" required value="{{ old('response_strategy') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-4">
                    <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                        Registrar riesgo
                    </button>
                </div>
            </form>
        </section>
    @endif

    <section aria-labelledby="sec-risk-list" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 id="sec-risk-list" class="text-lg font-semibold text-slate-900">Matriz y listado de riesgos</h2>

        @if ($risks->isEmpty())
            <p class="mt-3 text-sm text-slate-600">No hay riesgos registrados aún. Agrega al menos un riesgo para completar el dominio de Incertidumbre.</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-700">
                        <tr>
                            <th class="px-3 py-2">Código</th>
                            <th class="px-3 py-2">Riesgo y respuesta</th>
                            <th class="px-3 py-2">P × I</th>
                            <th class="px-3 py-2">Severidad</th>
                            <th class="px-3 py-2">Estado</th>
                            @if ($canEdit)
                                <th class="px-3 py-2">Acciones</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($risks as $risk)
                            <tr>
                                <td class="px-3 py-3 font-semibold text-slate-900">{{ $risk->code }}</td>
                                <td class="px-3 py-3">
                                    <p class="font-medium text-slate-900">{{ $risk->title }}</p>
                                    <p class="text-xs text-slate-600">{{ $risk->category }} · Resp: {{ $risk->owner_name }} · {{ $risk->response_strategy }}</p>
                                </td>
                                <td class="px-3 py-3">{{ $risk->probability }} × {{ $risk->impact }}</td>
                                <td class="px-3 py-3">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $risk->severity >= 16 ? 'bg-red-100 text-red-900' : ($risk->severity >= 10 ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-900') }}">
                                        {{ $risk->severity }} ({{ $risk->severityBand() }})
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-xs">{{ $risk->status->label() }}</td>
                                @if ($canEdit)
                                    <td class="px-3 py-3">
                                        <form method="POST" action="{{ route('projects.planning.risks.destroy', [$project, $risk]) }}" onsubmit="return confirm('¿Eliminar el riesgo {{ $risk->code }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded border border-red-300 px-2 py-1 text-xs font-medium text-red-800 hover:bg-red-50">Eliminar</button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
@endsection
