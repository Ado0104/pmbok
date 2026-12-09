@extends('layouts.app')

@section('title', $project->name . ' · ' . config('app.name'))

@section('content')
    @php
        $currentOrder = $project->current_phase->order();
        $nextPhase = $project->current_phase->next();
        $nextLabel = $nextPhase ? $nextPhase->label() : 'Cierre formal del proyecto';
        $isClosed = $project->status === \App\Enums\ProjectStatus::Cerrado;
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="font-mono text-xs font-semibold uppercase tracking-wide text-blue-800">{{ $project->code }}</p>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $project->name }}</h1>
                <p class="mt-1 text-xs text-slate-600">
                    Gerente: {{ $project->manager?->name ?? 'Sin asignar' }} · Sponsor: {{ $project->sponsor_name ?? 'No definido' }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('projects.cmi', $project) }}" class="inline-flex rounded-lg bg-blue-800 px-3 py-1 text-xs font-semibold text-white hover:bg-blue-900">
                    Ver CMI del proyecto
                </a>
                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $readOnly ? 'bg-slate-200 text-slate-800' : 'bg-blue-100 text-blue-900' }}">
                    {{ $readOnly ? 'Solo lectura (PMO)' : 'Gestión asignada' }}
                </span>
                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $isClosed ? 'bg-slate-900 text-white' : 'bg-emerald-100 text-emerald-900' }}">
                    {{ $project->status->label() }}
                </span>
            </div>
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-sm text-emerald-900" role="status">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-900" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <section aria-labelledby="titulo-stepper" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <h2 id="titulo-stepper" class="text-lg font-semibold text-slate-900">
                    Progreso del ciclo de vida (PMBOK 7.ª edición)
                </h2>
                <p class="text-xs font-medium text-slate-600">
                    Fase actual: <span class="font-bold text-blue-900">{{ $project->current_phase->label() }}</span> ({{ $currentOrder }}/5)
                </p>
            </div>

            <ol class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                @foreach ($orderedPhases as $phase)
                    @php
                        $order = $phase->order();
                        $isCurrent = $phase === $project->current_phase && ! $isClosed;
                        $isDone = $order < $currentOrder || $isClosed;
                    @endphp
                    <li
                        @if ($isCurrent) aria-current="step" @endif
                        class="rounded-lg border p-3.5 {{ $isCurrent ? 'border-blue-700 bg-blue-50' : ($isDone ? 'border-emerald-300 bg-emerald-50' : 'border-slate-200 bg-slate-50') }}"
                    >
                        <p class="text-xs font-bold uppercase tracking-wide {{ $isCurrent ? 'text-blue-900' : ($isDone ? 'text-emerald-900' : 'text-slate-600') }}">
                            Paso {{ $order }}
                        </p>
                        <p class="mt-1 text-sm font-semibold text-slate-900">{{ $phase->label() }}</p>
                        <p class="mt-1 text-xs {{ $isCurrent ? 'text-blue-800' : ($isDone ? 'text-emerald-800' : 'text-slate-600') }}">
                            {{ $isDone ? 'Completada' : ($isCurrent ? 'En curso' : 'Pendiente') }}
                        </p>
                    </li>
                @endforeach
            </ol>

            <div class="mt-5 rounded-lg border p-4 {{ count($pendingRequired) === 0 ? 'border-emerald-200 bg-emerald-50' : 'border-amber-200 bg-amber-50' }}">
                @if ($isClosed)
                    <p class="text-sm font-semibold text-slate-900">Este proyecto completó su cierre formal y está archivado.</p>
                @elseif ($pendingTransition)
                    <p class="text-sm font-semibold text-blue-900">
                        Solicitud enviada hacia «{{ $phaseLabels[$pendingTransition['to_phase']] ?? $pendingTransition['to_phase'] }}» por {{ $pendingTransition['requested_by_name'] }}. Esperando aprobación del líder PMO.
                    </p>
                @elseif (count($pendingRequired) === 0)
                    <p class="text-sm font-semibold text-emerald-900">
                        Todos los entregables obligatorios de {{ $project->current_phase->label() }} están completos. Ya se puede solicitar el paso a «{{ $nextLabel }}».
                    </p>
                @else
                    <p class="text-sm font-semibold text-amber-900">
                        Qué falta para avanzar a «{{ $nextLabel }}» ({{ count($pendingRequired) }} obligatorios pendientes):
                    </p>
                    <ul class="mt-2 list-disc space-y-1 pl-5 text-xs text-amber-950">
                        @foreach ($pendingRequired as $missing)
                            <li>{{ $missing['code'] }} · {{ $missing['title'] }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>

        <section aria-labelledby="titulo-herramientas-inicio" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 id="titulo-herramientas-inicio" class="text-lg font-semibold text-slate-900">
                Artefactos de la fase de Inicio (PMBOK 7)
            </h2>
            <p class="mt-1 text-sm text-slate-600">
                Gestiona el Acta de Constitución, la aprobación del sponsor y la Matriz de Poder e Interés.
            </p>
            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <a href="{{ route('projects.initiation.charter.show', $project) }}" class="rounded-lg border border-slate-200 bg-slate-50 p-4 hover:border-blue-700 hover:bg-blue-50">
                    <p class="text-sm font-semibold text-blue-900">Acta de Constitución y Sponsor</p>
                    <p class="mt-1 text-xs text-slate-600">Objetivo, alcance preliminar, presupuesto y registro de conformidad.</p>
                </a>
                <a href="{{ route('projects.initiation.stakeholders.index', $project) }}" class="rounded-lg border border-slate-200 bg-slate-50 p-4 hover:border-blue-700 hover:bg-blue-50">
                    <p class="text-sm font-semibold text-blue-900">Interesados y Matriz Poder/Interés</p>
                    <p class="mt-1 text-xs text-slate-600">Registro de roles, cuadrantes 2×2 y estrategia de involucramiento.</p>
                </a>
                <a href="{{ route('projects.planning.show', $project) }}" class="rounded-lg border border-slate-200 bg-slate-50 p-4 hover:border-blue-700 hover:bg-blue-50">
                    <p class="text-sm font-semibold text-blue-900">Planificación y líneas base (Gantt / BAC)</p>
                    <p class="mt-1 text-xs text-slate-600">Enfoque, EDT/Backlog, Gantt, presupuesto, RACI, comunicaciones y calidad.</p>
                </a>
                <a href="{{ route('projects.planning.risks.index', $project) }}" class="rounded-lg border border-slate-200 bg-slate-50 p-4 hover:border-blue-700 hover:bg-blue-50">
                    <p class="text-sm font-semibold text-blue-900">Registro de riesgos</p>
                    <p class="mt-1 text-xs text-slate-600">Matriz de probabilidad, impacto, severidad y plan de respuesta.</p>
                </a>
                <a href="{{ route('projects.execution.kanban.index', $project) }}" class="rounded-lg border border-slate-200 bg-slate-50 p-4 hover:border-blue-700 hover:bg-blue-50">
                    <p class="text-sm font-semibold text-blue-900">Tablero Kanban y AC</p>
                    <p class="mt-1 text-xs text-slate-600">Tareas operativas, porcentaje de avance, horas trabajadas y costo real.</p>
                </a>
                <a href="{{ route('projects.execution.incidents.index', $project) }}" class="rounded-lg border border-slate-200 bg-slate-50 p-4 hover:border-blue-700 hover:bg-blue-50">
                    <p class="text-sm font-semibold text-blue-900">Incidentes</p>
                    <p class="mt-1 text-xs text-slate-600">Bloqueos por prioridad, origen cliente/interno y resolución.</p>
                </a>
                <a href="{{ route('projects.execution.deliverables.index', $project) }}" class="rounded-lg border border-slate-200 bg-slate-50 p-4 hover:border-blue-700 hover:bg-blue-50">
                    <p class="text-sm font-semibold text-blue-900">Entregables al cliente</p>
                    <p class="mt-1 text-xs text-slate-600">Presentación formal y registro de aceptación o rechazo.</p>
                </a>
                <a href="{{ route('projects.monitoring.evm.index', $project) }}" class="rounded-lg border border-slate-200 bg-slate-50 p-4 hover:border-blue-700 hover:bg-blue-50">
                    <p class="text-sm font-semibold text-blue-900">Valor Ganado (EVM)</p>
                    <p class="mt-1 text-xs text-slate-600">PV, EV, AC, CPI, SPI, EAC y semáforos de corte.</p>
                </a>
                <a href="{{ route('projects.monitoring.changes.index', $project) }}" class="rounded-lg border border-slate-200 bg-slate-50 p-4 hover:border-blue-700 hover:bg-blue-50">
                    <p class="text-sm font-semibold text-blue-900">Control de cambios</p>
                    <p class="mt-1 text-xs text-slate-600">Solicitudes con impacto y versionado de líneas base.</p>
                </a>
                <a href="{{ route('projects.monitoring.lessons.index', $project) }}" class="rounded-lg border border-slate-200 bg-slate-50 p-4 hover:border-blue-700 hover:bg-blue-50">
                    <p class="text-sm font-semibold text-blue-900">Lecciones aprendidas</p>
                    <p class="mt-1 text-xs text-slate-600">Aprendizajes y recomendaciones registradas en curso.</p>
                </a>
                <a href="{{ route('projects.closure.show', $project) }}" class="rounded-lg border border-slate-200 bg-slate-50 p-4 hover:border-blue-700 hover:bg-blue-50">
                    <p class="text-sm font-semibold text-blue-900">Cierre formal e informe final</p>
                    <p class="mt-1 text-xs text-slate-600">Validación de entregables, comparativa con líneas base y archivo.</p>
                </a>
            </div>
        </section>

        <section aria-labelledby="titulo-entregables" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 id="titulo-entregables" class="text-lg font-semibold text-slate-900">
                Entregables de la fase actual: {{ $project->current_phase->label() }}
            </h2>

            <ul class="mt-4 divide-y divide-slate-200">
                @foreach ($deliverables as $deliverable)
                    @php
                        $completed = (bool) ($deliverable['completed'] ?? false);
                        $required = (bool) ($deliverable['required'] ?? false);
                    @endphp
                    <li class="py-4">
                        <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-semibold text-slate-700">{{ $deliverable['code'] }}</span>
                                    <h3 class="text-sm font-semibold text-slate-900">{{ $deliverable['title'] }}</h3>
                                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $required ? 'bg-amber-100 text-amber-900' : 'bg-slate-100 text-slate-700' }}">
                                        {{ $required ? 'Obligatorio' : 'Opcional' }}
                                    </span>
                                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $completed ? 'bg-emerald-100 text-emerald-900' : 'bg-slate-200 text-slate-800' }}">
                                        {{ $completed ? 'Completado' : 'Pendiente' }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-600">{{ $deliverable['description'] }}</p>
                                <p class="text-xs text-blue-900">
                                    Dominios PMBOK 7:
                                    {{ collect($deliverable['pmbok_domains'] ?? [])->map(fn ($d) => $domainLabels[$d] ?? $d)->implode(', ') }}
                                </p>
                                @if (! empty($deliverable['evidence_note']))
                                    <p class="text-xs text-slate-700">
                                        <span class="font-semibold">Evidencia:</span> {{ $deliverable['evidence_note'] }}
                                    </p>
                                @endif
                            </div>

                            @if ($canManage && ! $isClosed && ! $pendingTransition)
                                <form method="POST" action="{{ route('projects.deliverables.toggle', [$project, $deliverable['code']]) }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="completed" value="{{ $completed ? '0' : '1' }}">
                                    <label for="note-{{ $deliverable['code'] }}" class="sr-only">Nota de evidencia para {{ $deliverable['code'] }}</label>
                                    <input
                                        id="note-{{ $deliverable['code'] }}"
                                        name="evidence_note"
                                        type="text"
                                        value="{{ $deliverable['evidence_note'] ?? '' }}"
                                        placeholder="Nota o referencia de evidencia"
                                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs text-slate-900"
                                    >
                                    <button
                                        type="submit"
                                        class="rounded-lg px-3 py-1.5 text-xs font-semibold {{ $completed ? 'border border-slate-300 text-slate-800 hover:bg-slate-50' : 'bg-blue-800 text-white hover:bg-blue-900' }}"
                                    >
                                        {{ $completed ? 'Marcar pendiente' : 'Marcar completo' }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>

            @if ($canManage && ! $isClosed && ! $pendingTransition)
                <form method="POST" action="{{ route('projects.phase.request', $project) }}" class="mt-6 border-t border-slate-200 pt-5 space-y-3">
                    @csrf
                    <div>
                        <label for="request-comment" class="block text-sm font-semibold text-slate-800">
                            Solicitar paso a «{{ $nextLabel }}»
                        </label>
                        <input
                            id="request-comment"
                            name="comment"
                            type="text"
                            placeholder="Resumen para la aprobación de la PMO"
                            class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900"
                        >
                    </div>
                    <button
                        type="submit"
                        @disabled(! $canRequestTransition)
                        class="rounded-lg px-4 py-2 text-sm font-semibold {{ $canRequestTransition ? 'bg-blue-800 text-white hover:bg-blue-900' : 'cursor-not-allowed bg-slate-200 text-slate-600' }}"
                    >
                        Solicitar paso de fase
                    </button>
                </form>
            @endif

            @if ($canApprove)
                <div class="mt-6 space-y-4 border-t border-slate-200 pt-5">
                    @if ($pendingTransition)
                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                            <form method="POST" action="{{ route('projects.phase.approve', $project) }}" class="rounded-lg border border-emerald-200 bg-emerald-50 p-4 space-y-3">
                                @csrf
                                <label for="approve-comment" class="block text-sm font-semibold text-emerald-950">Aprobar paso de fase</label>
                                <input id="approve-comment" name="comment" type="text" required placeholder="Comentario de aprobación PMO" class="block w-full rounded-lg border border-emerald-300 bg-white px-3 py-2 text-sm">
                                <button type="submit" class="rounded-lg bg-emerald-800 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-900">
                                    Aprobar avance
                                </button>
                            </form>

                            <form method="POST" action="{{ route('projects.phase.reject', $project) }}" class="rounded-lg border border-red-200 bg-red-50 p-4 space-y-3">
                                @csrf
                                <label for="reject-comment" class="block text-sm font-semibold text-red-950">Rechazar solicitud</label>
                                <input id="reject-comment" name="comment" type="text" required placeholder="Motivo del rechazo" class="block w-full rounded-lg border border-red-300 bg-white px-3 py-2 text-sm">
                                <button type="submit" class="rounded-lg bg-red-800 px-4 py-2 text-xs font-semibold text-white hover:bg-red-900">
                                    Rechazar solicitud
                                </button>
                            </form>
                        </div>
                    @endif

                    @if ($project->current_phase->previous() !== null)
                        <form method="POST" action="{{ route('projects.phase.reopen', $project) }}" class="rounded-lg border border-slate-200 bg-slate-50 p-4 space-y-3">
                            @csrf
                            <label for="reopen-comment" class="block text-xs font-semibold uppercase tracking-wide text-slate-800">
                                Reabrir fase anterior ({{ $project->current_phase->previous()->label() }})
                            </label>
                            <div class="flex flex-col gap-2 sm:flex-row">
                                <input id="reopen-comment" name="comment" type="text" required placeholder="Motivo obligatorio para registrar la reapertura" class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                <button type="submit" class="rounded-lg border border-slate-400 px-4 py-2 text-xs font-semibold text-slate-900 hover:bg-slate-200">
                                    Reabrir fase anterior
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            @endif
        </section>

        <section aria-labelledby="titulo-historial" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 id="titulo-historial" class="text-lg font-semibold text-slate-900">Historial de aprobaciones y transiciones</h2>

            @if ($transitions === [])
                <p class="mt-3 text-sm text-slate-600">Aún no se han registrado aprobaciones ni rechazos de fase en este proyecto.</p>
            @else
                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-700">
                            <tr>
                                <th scope="col" class="px-3 py-2">Fecha (UTC)</th>
                                <th scope="col" class="px-3 py-2">Transición</th>
                                <th scope="col" class="px-3 py-2">Decisión</th>
                                <th scope="col" class="px-3 py-2">Responsable</th>
                                <th scope="col" class="px-3 py-2">Comentario</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($transitions as $item)
                                <tr>
                                    <td class="whitespace-nowrap px-3 py-2 text-xs text-slate-700">{{ $item['decided_at'] ?? '' }}</td>
                                    <td class="px-3 py-2 text-xs font-medium text-slate-900">
                                        {{ $phaseLabels[$item['from_phase'] ?? ''] ?? ($item['from_phase'] ?? '') }}
                                        →
                                        {{ $phaseLabels[$item['to_phase'] ?? ''] ?? ($item['to_phase'] ?? '') }}
                                    </td>
                                    <td class="px-3 py-2 text-xs font-semibold text-slate-800">{{ $item['action'] ?? '' }}</td>
                                    <td class="px-3 py-2 text-xs text-slate-700">{{ $item['decided_by_name'] ?? '' }}</td>
                                    <td class="px-3 py-2 text-xs text-slate-700">{{ $item['comment'] ?? '' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <p>
            <a href="{{ route('projects.index') }}" class="text-sm font-medium text-blue-800 underline hover:text-blue-900">
                Volver al listado de proyectos
            </a>
        </p>
    </div>
@endsection
