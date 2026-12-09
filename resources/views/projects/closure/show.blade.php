@extends('layouts.app')

@section('title', 'Cierre Formal del Proyecto - ' . $project->code)

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-blue-800">Fase de Cierre · {{ $project->code }}</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Cierre formal e informe final: {{ $project->name }}</h1>
            <p class="mt-1 text-sm text-slate-600">
                Estado del proyecto: <strong>{{ $project->status->label() }}</strong>
                @if ($baseline)
                    · Línea base vigente: <strong>v{{ $baseline->version }} (BAC ${{ number_format((float) ($baseline->cost_snapshot['total_bac'] ?? 0), 2) }})</strong>
                @endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('lessons.organizational') }}" class="rounded-lg border border-blue-300 bg-blue-50 px-3 py-2 text-sm font-semibold text-blue-900 hover:bg-blue-100">Repositorio de lecciones</a>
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

    <section aria-labelledby="sec-readiness" class="rounded-2xl border p-5 {{ $readiness['ready'] ? 'border-emerald-300 bg-emerald-50' : 'border-amber-300 bg-amber-50' }}">
        <h2 id="sec-readiness" class="text-base font-semibold text-slate-900">Verificación de precondiciones de cierre</h2>
        @if ($readiness['ready'])
            <p class="mt-1 text-sm text-emerald-950">Todos los entregables operativos han sido aceptados y no existen solicitudes de cambio pendientes.</p>
        @else
            <ul class="mt-2 list-disc pl-5 text-sm text-amber-950">
                @foreach ($readiness['blockers'] as $blocker)
                    <li>{{ $blocker }}</li>
                @endforeach
            </ul>
        @endif
    </section>

    <section aria-labelledby="sec-closure-report" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 id="sec-closure-report" class="text-lg font-semibold text-slate-900">Informe final frente a líneas base</h2>
        <form method="POST" action="{{ route('projects.closure.save', $project) }}" class="mt-4 space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label for="executive_summary" class="block text-xs font-medium text-slate-700">Resumen ejecutivo de entrega</label>
                <textarea id="executive_summary" name="executive_summary" rows="2" required @disabled(! $canEdit) class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('executive_summary', $closure?->executive_summary ?? '') }}</textarea>
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="scope_comparison" class="block text-xs font-medium text-slate-700">Comparativa de alcance vs. línea base</label>
                    <textarea id="scope_comparison" name="scope_comparison" rows="2" required @disabled(! $canEdit) class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('scope_comparison', $closure?->scope_comparison ?? '') }}</textarea>
                </div>
                <div>
                    <label for="schedule_comparison" class="block text-xs font-medium text-slate-700">Comparativa de cronograma vs. línea base</label>
                    <textarea id="schedule_comparison" name="schedule_comparison" rows="2" required @disabled(! $canEdit) class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('schedule_comparison', $closure?->schedule_comparison ?? '') }}</textarea>
                </div>
                <div>
                    <label for="cost_comparison" class="block text-xs font-medium text-slate-700">Comparativa de costo vs. BAC</label>
                    <textarea id="cost_comparison" name="cost_comparison" rows="2" required @disabled(! $canEdit) class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('cost_comparison', $closure?->cost_comparison ?? '') }}</textarea>
                </div>
                <div>
                    <label for="quality_comparison" class="block text-xs font-medium text-slate-700">Cumplimiento de calidad y aceptación</label>
                    <textarea id="quality_comparison" name="quality_comparison" rows="2" required @disabled(! $canEdit) class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('quality_comparison', $closure?->quality_comparison ?? '') }}</textarea>
                </div>
            </div>
            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <label for="client_satisfaction_score" class="block text-xs font-medium text-slate-700">Satisfacción del cliente / sponsor (1-5)</label>
                    <input id="client_satisfaction_score" name="client_satisfaction_score" type="number" min="1" max="5" required @disabled(! $canEdit) value="{{ old('client_satisfaction_score', $closure?->client_satisfaction_score ?? 5) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label for="lessons_consolidated" class="block text-xs font-medium text-slate-700">Lecciones aprendidas consolidadas</label>
                    <textarea id="lessons_consolidated" name="lessons_consolidated" rows="2" required @disabled(! $canEdit) class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('lessons_consolidated', $closure?->lessons_consolidated ?? '') }}</textarea>
                </div>
            </div>
            @if ($canEdit)
                <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Guardar informe final</button>
            @endif
        </form>
    </section>

    @if ($canApprove)
        <section aria-labelledby="sec-approve-closure" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 id="sec-approve-closure" class="text-lg font-semibold text-slate-900">Aprobación formal y archivado en solo lectura (PMO)</h2>
            <form method="POST" action="{{ route('projects.closure.approve', $project) }}" class="mt-4 flex flex-wrap items-end gap-3" onsubmit="return confirm('¿Aprobar el cierre formal? El proyecto pasará a estado Cerrado en modo solo lectura.')">
                @csrf
                <div class="flex-1 min-w-[240px]">
                    <label for="formal_acceptance_by" class="block text-xs font-medium text-slate-700">Sponsor / cliente que firma aceptación formal</label>
                    <input id="formal_acceptance_by" name="formal_acceptance_by" type="text" required value="{{ old('formal_acceptance_by', $project->sponsor_name ?? '') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Aprobar cierre y archivar proyecto</button>
            </form>
        </section>
    @elseif ($project->status->value === 'cerrado')
        <section class="rounded-2xl border border-emerald-300 bg-emerald-50 p-5 text-sm text-emerald-950">
            <strong>Proyecto cerrado y archivado:</strong> aceptación formal registrada por <strong>{{ $closure?->formal_acceptance_by ?? $project->sponsor_name }}</strong>. Toda edición permanece bloqueada.
        </section>
    @endif
</div>
@endsection
