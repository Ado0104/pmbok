@extends('layouts.app')

@section('title', 'Repositorio Organizacional de Lecciones Aprendidas')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-blue-800">PMBOK 7 · Aprendizaje organizacional</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Lecciones aprendidas del portafolio</h1>
            <p class="mt-1 text-sm text-slate-600">Base de conocimiento compartida disponible para consulta de todos los proyectos.</p>
        </div>
        <a href="{{ route('projects.index') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-800 hover:bg-slate-50">Volver a proyectos</a>
    </div>

    @if ($lessons->isEmpty())
        <p class="rounded-2xl border border-slate-200 bg-white p-6 text-sm text-slate-600">No existen lecciones aprendidas registradas aún.</p>
    @else
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($lessons as $lesson)
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-semibold text-blue-800">
                        {{ $lesson->project?->code ?? 'Portafolio' }} · {{ $lesson->category }} · {{ $lesson->phase }}
                    </p>
                    <p class="mt-2 text-sm text-slate-900"><strong>Situación:</strong> {{ $lesson->situation }}</p>
                    <p class="mt-1 text-sm text-slate-800"><strong>Lección:</strong> {{ $lesson->lesson }}</p>
                    <p class="mt-1 text-xs text-slate-600"><strong>Recomendación:</strong> {{ $lesson->recommendation }}</p>
                    <p class="mt-2 text-[11px] text-slate-500">Registrado por {{ $lesson->author_name }}</p>
                </article>
            @endforeach
        </div>
    @endif
</div>
@endsection
