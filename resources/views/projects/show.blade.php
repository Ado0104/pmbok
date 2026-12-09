@extends('layouts.app')

@section('title', $project->name . ' · ' . config('app.name'))

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="font-mono text-xs font-semibold uppercase tracking-wide text-blue-800">{{ $project->code }}</p>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $project->name }}</h1>
            </div>
            <span class="inline-flex self-start rounded-full px-3 py-1 text-xs font-semibold {{ $readOnly ? 'bg-slate-200 text-slate-800' : 'bg-blue-100 text-blue-900' }}">
                {{ $readOnly ? 'Solo lectura (PMO)' : 'Gestión asignada' }}
            </span>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <dl class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-lg bg-slate-50 p-4">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-600">Fase PMBOK actual</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-900">{{ $project->current_phase->label() }}</dd>
                </div>
                <div class="rounded-lg bg-slate-50 p-4">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-600">Estado</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-900">{{ $project->status->label() }}</dd>
                </div>
                <div class="rounded-lg bg-slate-50 p-4">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-600">Descripción</dt>
                    <dd class="mt-1 text-sm text-slate-800">{{ $project->description ?: 'Sin descripción registrada.' }}</dd>
                </div>
            </dl>
        </div>

        <p>
            <a href="{{ route('projects.index') }}" class="text-sm font-medium text-blue-800 underline hover:text-blue-900">
                Volver al listado de proyectos
            </a>
        </p>
    </div>
@endsection
