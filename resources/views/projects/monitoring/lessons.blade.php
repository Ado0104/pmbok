@extends('layouts.app')

@section('title', 'Lecciones Aprendidas - ' . $project->code)

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-blue-800">Conocimiento organizacional · {{ $project->code }}</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Lecciones aprendidas: {{ $project->name }}</h1>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('projects.monitoring.evm.index', $project) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-800 hover:bg-slate-50">Valor Ganado (EVM)</a>
            <a href="{{ route('projects.monitoring.changes.index', $project) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-800 hover:bg-slate-50">Control de cambios</a>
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
        <section aria-labelledby="sec-new-lesson" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 id="sec-new-lesson" class="text-lg font-semibold text-slate-900">Registrar lección aprendida</h2>
            <form method="POST" action="{{ route('projects.monitoring.lessons.store', $project) }}" class="mt-4 grid gap-4 md:grid-cols-2">
                @csrf
                <div>
                    <label for="lesson_category" class="block text-xs font-medium text-slate-700">Categoría</label>
                    <input id="lesson_category" name="category" type="text" required placeholder="Proceso / Técnica / Equipo" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="lesson_situation" class="block text-xs font-medium text-slate-700">Situación observada</label>
                    <input id="lesson_situation" name="situation" type="text" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="lesson_text" class="block text-xs font-medium text-slate-700">Aprendizaje clave</label>
                    <input id="lesson_text" name="lesson" type="text" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="lesson_rec" class="block text-xs font-medium text-slate-700">Recomendación futura</label>
                    <input id="lesson_rec" name="recommendation" type="text" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-2">
                    <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Guardar lección aprendida</button>
                </div>
            </form>
        </section>
    @endif

    <section aria-labelledby="sec-lessons-list" class="space-y-3">
        <h2 id="sec-lessons-list" class="text-lg font-semibold text-slate-900">Registro histórico de lecciones</h2>
        @forelse ($lessons as $item)
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold text-blue-800">{{ $item->category }} · Fase {{ $item->phase }} · Autor: {{ $item->author_name }}</p>
                <p class="mt-1 text-sm text-slate-900"><strong>Situación:</strong> {{ $item->situation }}</p>
                <p class="mt-1 text-sm text-slate-800"><strong>Lección:</strong> {{ $item->lesson }}</p>
                <p class="mt-1 text-xs text-slate-600"><strong>Recomendación:</strong> {{ $item->recommendation }}</p>
            </article>
        @empty
            <p class="text-sm text-slate-600">Aún no se han registrado lecciones aprendidas.</p>
        @endforelse
    </section>
</div>
@endsection
