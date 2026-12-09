@extends('layouts.app')

@section('title', 'Acta de Constitución · ' . $project->name)

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="font-mono text-xs font-semibold uppercase tracking-wide text-blue-800">{{ $project->code }} · Fase de Inicio</p>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Acta de Constitución del Proyecto</h1>
                <p class="mt-1 text-sm text-slate-600">
                    Dominios PMBOK 7: Enfoque de desarrollo y ciclo de vida · Interesados.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($charter)
                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $charter->status === \App\Enums\CharterStatus::Aprobada ? 'bg-emerald-100 text-emerald-900' : 'bg-amber-100 text-amber-900' }}">
                        {{ $charter->status->label() }}
                    </span>
                @else
                    <span class="inline-flex rounded-full bg-slate-200 px-3 py-1 text-xs font-semibold text-slate-800">
                        Sin elaborar
                    </span>
                @endif
                @if ($readOnly)
                    <span class="inline-flex rounded-full bg-slate-200 px-3 py-1 text-xs font-semibold text-slate-800">
                        Solo lectura
                    </span>
                @endif
            </div>
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-sm text-emerald-900" role="status">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->has('charter'))
            <div class="rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-900" role="alert">
                {{ $errors->first('charter') }}
            </div>
        @endif

        <form method="POST" action="{{ route('projects.initiation.charter.save', $project) }}" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm space-y-5" novalidate>
            @csrf
            @method('PUT')

            <div>
                <label for="objective" class="block text-sm font-semibold text-slate-800">Objetivo del proyecto</label>
                <textarea id="objective" name="objective" rows="3" @disabled(! $canEdit) @error('objective') aria-invalid="true" aria-describedby="objective-error" @enderror class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 disabled:bg-slate-100">{{ old('objective', $charter?->objective) }}</textarea>
                @error('objective')
                    <p id="objective-error" class="mt-1 text-sm font-medium text-red-700" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="business_justification" class="block text-sm font-semibold text-slate-800">Justificación de negocio</label>
                <textarea id="business_justification" name="business_justification" rows="3" @disabled(! $canEdit) @error('business_justification') aria-invalid="true" aria-describedby="justification-error" @enderror class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 disabled:bg-slate-100">{{ old('business_justification', $charter?->business_justification) }}</textarea>
                @error('business_justification')
                    <p id="justification-error" class="mt-1 text-sm font-medium text-red-700" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="high_level_scope" class="block text-sm font-semibold text-slate-800">Alcance de alto nivel</label>
                <textarea id="high_level_scope" name="high_level_scope" rows="3" @disabled(! $canEdit) @error('high_level_scope') aria-invalid="true" aria-describedby="scope-error" @enderror class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 disabled:bg-slate-100">{{ old('high_level_scope', $charter?->high_level_scope) }}</textarea>
                @error('high_level_scope')
                    <p id="scope-error" class="mt-1 text-sm font-medium text-red-700" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="sponsor_name" class="block text-sm font-semibold text-slate-800">Sponsor</label>
                    <input id="sponsor_name" name="sponsor_name" type="text" value="{{ old('sponsor_name', $charter?->sponsor_name ?? $project->sponsor_name) }}" @disabled(! $canEdit) @error('sponsor_name') aria-invalid="true" aria-describedby="sponsor-error" @enderror class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 disabled:bg-slate-100">
                    @error('sponsor_name')
                        <p id="sponsor-error" class="mt-1 text-sm font-medium text-red-700" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="preliminary_budget" class="block text-sm font-semibold text-slate-800">Presupuesto preliminar (USD)</label>
                    <input id="preliminary_budget" name="preliminary_budget" type="number" step="0.01" min="0" value="{{ old('preliminary_budget', $charter?->preliminary_budget ?? $project->budget_preliminary) }}" @disabled(! $canEdit) @error('preliminary_budget') aria-invalid="true" aria-describedby="budget-error" @enderror class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 disabled:bg-slate-100">
                    @error('preliminary_budget')
                        <p id="budget-error" class="mt-1 text-sm font-medium text-red-700" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="preliminary_start_date" class="block text-sm font-semibold text-slate-800">Fecha preliminar inicio</label>
                    <input id="preliminary_start_date" name="preliminary_start_date" type="date" value="{{ old('preliminary_start_date', $charter?->preliminary_start_date ?? $project->planned_start_date) }}" @disabled(! $canEdit) @error('preliminary_start_date') aria-invalid="true" aria-describedby="start-error" @enderror class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 disabled:bg-slate-100">
                    @error('preliminary_start_date')
                        <p id="start-error" class="mt-1 text-sm font-medium text-red-700" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="preliminary_end_date" class="block text-sm font-semibold text-slate-800">Fecha preliminar fin</label>
                    <input id="preliminary_end_date" name="preliminary_end_date" type="date" value="{{ old('preliminary_end_date', $charter?->preliminary_end_date ?? $project->planned_end_date) }}" @disabled(! $canEdit) @error('preliminary_end_date') aria-invalid="true" aria-describedby="end-error" @enderror class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 disabled:bg-slate-100">
                    @error('preliminary_end_date')
                        <p id="end-error" class="mt-1 text-sm font-medium text-red-700" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="assumptions" class="block text-sm font-semibold text-slate-800">Supuestos</label>
                    <textarea id="assumptions" name="assumptions" rows="2" @disabled(! $canEdit) class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 disabled:bg-slate-100">{{ old('assumptions', $charter?->assumptions) }}</textarea>
                </div>

                <div>
                    <label for="constraints" class="block text-sm font-semibold text-slate-800">Restricciones</label>
                    <textarea id="constraints" name="constraints" rows="2" @disabled(! $canEdit) class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 disabled:bg-slate-100">{{ old('constraints', $charter?->constraints) }}</textarea>
                </div>
            </div>

            @if ($canEdit)
                <div class="flex justify-end">
                    <button type="submit" class="rounded-lg bg-blue-800 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-900">
                        Guardar Acta de Constitución
                    </button>
                </div>
            @endif
        </form>

        <section aria-labelledby="titulo-sponsor" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
            <h2 id="titulo-sponsor" class="text-lg font-semibold text-slate-900">Aprobación del Sponsor</h2>

            @if ($charter && $charter->status === \App\Enums\CharterStatus::Aprobada)
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-950">
                    <p class="font-semibold">Aprobada por {{ $charter->approved_by_sponsor_name }} el {{ $charter->approved_at }}</p>
                    <p class="mt-1">{{ $charter->approval_comment }}</p>
                </div>
            @elseif (! $charter)
                <p class="text-sm text-slate-600">Guarda primero el Acta de Constitución para habilitar el registro de aprobación del sponsor.</p>
            @endif

            @if ($canEdit && $charter)
                <form method="POST" action="{{ route('projects.initiation.charter.approve', $project) }}" class="grid grid-cols-1 gap-4 sm:grid-cols-3" novalidate>
                    @csrf
                    <div>
                        <label for="approved_by_sponsor_name" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">Nombre del sponsor</label>
                        <input id="approved_by_sponsor_name" name="approved_by_sponsor_name" type="text" value="{{ old('approved_by_sponsor_name', $charter->sponsor_name) }}" required @error('approved_by_sponsor_name') aria-invalid="true" aria-describedby="app-name-err" @enderror class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @error('approved_by_sponsor_name')
                            <p id="app-name-err" class="mt-1 text-xs font-medium text-red-700" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="approved_at" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">Fecha de aprobación</label>
                        <input id="approved_at" name="approved_at" type="date" value="{{ old('approved_at', now('UTC')->toDateString()) }}" required @error('approved_at') aria-invalid="true" aria-describedby="app-date-err" @enderror class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @error('approved_at')
                            <p id="app-date-err" class="mt-1 text-xs font-medium text-red-700" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="approval_comment" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">Comentario de conformidad</label>
                        <input id="approval_comment" name="approval_comment" type="text" value="{{ old('approval_comment') }}" required placeholder="Acta revisada y aprobada" @error('approval_comment') aria-invalid="true" aria-describedby="app-com-err" @enderror class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @error('approval_comment')
                            <p id="app-com-err" class="mt-1 text-xs font-medium text-red-700" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-3 flex justify-end">
                        <button type="submit" class="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900">
                            Registrar aprobación del sponsor
                        </button>
                    </div>
                </form>
            @endif
        </section>

        <p>
            <a href="{{ route('projects.show', $project) }}" class="text-sm font-medium text-blue-800 underline hover:text-blue-900">
                Volver al detalle del proyecto
            </a>
        </p>
    </div>
@endsection
