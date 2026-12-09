@extends('layouts.app')

@section('title', 'Tablero Kanban y Costos Reales - ' . $project->code)

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-blue-800">Fase de Ejecución · {{ $project->code }}</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Tablero Kanban y horas/costos reales: {{ $project->name }}</h1>
            <p class="mt-1 text-sm text-slate-600">
                Tareas: <strong>{{ $summary['completed_tasks'] }}/{{ $summary['total_tasks'] }}</strong> ·
                Avance promedio: <strong>{{ number_format($summary['average_progress_percent'], 1) }}%</strong> ·
                Horas reales: <strong>{{ number_format($summary['actual_hours'], 2) }} h</strong> ·
                Costo real acumulado (AC): <strong>${{ number_format($summary['actual_cost'], 2) }}</strong>
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('projects.execution.incidents.index', $project) }}" class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-900 hover:bg-amber-100">Incidentes</a>
            <a href="{{ route('projects.execution.deliverables.index', $project) }}" class="rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-2 text-sm font-semibold text-emerald-900 hover:bg-emerald-100">Entregables al cliente</a>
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
        <section aria-labelledby="sec-new-task" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 id="sec-new-task" class="text-lg font-semibold text-slate-900">Nueva tarea Kanban</h2>
            <form method="POST" action="{{ route('projects.execution.kanban.store', $project) }}" class="mt-4 grid gap-4 md:grid-cols-4">
                @csrf
                <div>
                    <label for="task_code" class="block text-xs font-medium text-slate-700">Código</label>
                    <input id="task_code" name="code" type="text" required placeholder="TSK-01" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label for="task_title" class="block text-xs font-medium text-slate-700">Título de la tarea</label>
                    <input id="task_title" name="title" type="text" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="task_assignee" class="block text-xs font-medium text-slate-700">Responsable</label>
                    <input id="task_assignee" name="assignee_name" type="text" required value="{{ $project->manager?->name ?? '' }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="task_scope" class="block text-xs font-medium text-slate-700">Ítem de alcance (opcional)</label>
                    <input id="task_scope" name="scope_item_code" type="text" placeholder="EDT-1 / ST-1" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="task_act" class="block text-xs font-medium text-slate-700">Actividad Gantt (opcional)</label>
                    <input id="task_act" name="schedule_activity_code" type="text" placeholder="ACT-1" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="task_est" class="block text-xs font-medium text-slate-700">Costo estimado ($)</label>
                    <input id="task_est" name="estimated_cost" type="number" step="0.01" min="0" value="0" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                        Agregar tarea
                    </button>
                </div>
            </form>
        </section>
    @endif

    <section aria-labelledby="sec-kanban" class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
        <h2 id="sec-kanban" class="sr-only">Columnas del tablero Kanban</h2>
        @foreach ($statuses as $colStatus)
            @php $tasks = $board[$colStatus->value] ?? []; @endphp
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <div class="flex items-center justify-between border-b border-slate-200 pb-2">
                    <h3 class="text-sm font-bold text-slate-900">{{ $colStatus->label() }}</h3>
                    <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-800">{{ count($tasks) }}</span>
                </div>

                <div class="mt-3 space-y-3">
                    @forelse ($tasks as $task)
                        <article class="rounded-xl border border-slate-200 bg-white p-3 shadow-xs">
                            <p class="text-xs font-semibold text-blue-800">{{ $task->code }} · {{ $task->progress_percent }}%</p>
                            <h4 class="mt-0.5 text-sm font-semibold text-slate-900">{{ $task->title }}</h4>
                            <p class="mt-1 text-xs text-slate-600">Resp.: {{ $task->assignee_name }}</p>
                            <p class="text-xs text-slate-700">Real: <strong>{{ number_format($task->actual_hours, 1) }} h</strong> · <strong>${{ number_format($task->actual_cost, 2) }}</strong></p>

                            @if ($canEdit)
                                <form method="POST" action="{{ route('projects.execution.kanban.update', [$project, $task]) }}" class="mt-2 space-y-1.5 border-t border-slate-100 pt-2">
                                    @csrf
                                    @method('PATCH')
                                    <div class="flex gap-1">
                                        <select name="status" aria-label="Estado de {{ $task->code }}" class="w-full rounded border border-slate-300 px-2 py-1 text-xs">
                                            @foreach ($statuses as $opt)
                                                <option value="{{ $opt->value }}" @selected($task->status === $opt)>{{ $opt->label() }}</option>
                                            @endforeach
                                        </select>
                                        <input type="number" name="progress_percent" min="0" max="100" value="{{ $task->progress_percent }}" aria-label="Avance de {{ $task->code }}" class="w-16 rounded border border-slate-300 px-2 py-1 text-xs">
                                    </div>
                                    <button type="submit" class="w-full rounded bg-slate-800 px-2 py-1 text-xs font-medium text-white hover:bg-slate-900">Actualizar estado</button>
                                </form>

                                <form method="POST" action="{{ route('projects.execution.kanban.log-work', [$project, $task]) }}" class="mt-2 space-y-1.5 border-t border-slate-100 pt-2">
                                    @csrf
                                    <input type="hidden" name="worker_name" value="{{ $task->assignee_name }}">
                                    <div class="grid grid-cols-2 gap-1">
                                        <input type="number" step="0.5" min="0.5" name="hours" placeholder="Horas" required aria-label="Horas para {{ $task->code }}" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                        <input type="number" step="0.01" min="0" name="cost" placeholder="Costo $" required aria-label="Costo real para {{ $task->code }}" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                    </div>
                                    <button type="submit" class="w-full rounded border border-emerald-300 bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-900 hover:bg-emerald-100">+ Registrar horas/AC</button>
                                </form>
                            @endif
                        </article>
                    @empty
                        <p class="text-xs text-slate-500">Sin tareas en esta columna.</p>
                    @endforelse
                </div>
            </div>
        @endforeach
    </section>
</div>
@endsection
