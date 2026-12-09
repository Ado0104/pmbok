@extends('layouts.app')

@section('title', 'Control de Cambios - ' . $project->code)

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-amber-800">Seguimiento y control · {{ $project->code }}</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Solicitudes de cambio y versiones de línea base</h1>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('projects.monitoring.evm.index', $project) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-800 hover:bg-slate-50">Valor Ganado (EVM)</a>
            <a href="{{ route('projects.monitoring.lessons.index', $project) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-800 hover:bg-slate-50">Lecciones aprendidas</a>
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

    @if ($canRequest)
        <section aria-labelledby="sec-new-cr" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 id="sec-new-cr" class="text-lg font-semibold text-slate-900">Registrar solicitud de cambio</h2>
            <form method="POST" action="{{ route('projects.monitoring.changes.store', $project) }}" class="mt-4 grid gap-4 md:grid-cols-3">
                @csrf
                <div>
                    <label for="cr_code" class="block text-xs font-medium text-slate-700">Código</label>
                    <input id="cr_code" name="code" type="text" required placeholder="SC-01" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label for="cr_title" class="block text-xs font-medium text-slate-700">Título del cambio</label>
                    <input id="cr_title" name="title" type="text" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-3">
                    <label for="cr_desc" class="block text-xs font-medium text-slate-700">Descripción detallada</label>
                    <textarea id="cr_desc" name="description" rows="2" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
                <div>
                    <label for="cr_just" class="block text-xs font-medium text-slate-700">Justificación</label>
                    <input id="cr_just" name="justification" type="text" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="cr_scope" class="block text-xs font-medium text-slate-700">Impacto en alcance</label>
                    <input id="cr_scope" name="impact_scope" type="text" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="cr_days" class="block text-xs font-medium text-slate-700">Impacto plazo (días)</label>
                        <input id="cr_days" name="impact_schedule_days" type="number" required value="0" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="cr_cost" class="block text-xs font-medium text-slate-700">Impacto costo ($)</label>
                        <input id="cr_cost" name="impact_cost" type="number" step="0.01" required value="0" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="md:col-span-3">
                    <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Enviar solicitud de cambio</button>
                </div>
            </form>
        </section>
    @endif

    <section aria-labelledby="sec-cr-list" class="space-y-3">
        <h2 id="sec-cr-list" class="text-lg font-semibold text-slate-900">Solicitudes registradas</h2>
        @forelse ($changes as $cr)
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="text-xs font-semibold text-slate-600">{{ $cr->code }} · Solicitado por {{ $cr->requested_by_name }}</p>
                        <h3 class="text-base font-semibold text-slate-900">{{ $cr->title }}</h3>
                        <p class="mt-1 text-xs text-slate-700">{{ $cr->description }}</p>
                        <p class="mt-1 text-xs text-slate-600">
                            Impacto plazo: <strong>{{ $cr->impact_schedule_days }} d</strong> ·
                            Impacto costo: <strong>${{ number_format($cr->impact_cost, 2) }}</strong>
                            @if ($cr->resulting_baseline_version)
                                · Generó línea base <strong>v{{ $cr->resulting_baseline_version }}</strong>
                            @endif
                        </p>
                    </div>
                    <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $cr->status->value === 'aprobada' ? 'bg-emerald-100 text-emerald-900' : ($cr->status->value === 'rechazada' ? 'bg-red-100 text-red-900' : 'bg-amber-100 text-amber-900') }}">
                        {{ $cr->status->label() }}
                    </span>
                </div>

                @if ($canApprove && $cr->status->value === 'pendiente')
                    <div class="mt-3 grid gap-2 border-t border-slate-100 pt-3 md:grid-cols-2">
                        <form method="POST" action="{{ route('projects.monitoring.changes.approve', [$project, $cr]) }}" class="flex gap-2">
                            @csrf
                            <label for="cr_approve_comment_{{ $cr->getKey() }}" class="sr-only">Comentario de aprobación</label>
                            <input id="cr_approve_comment_{{ $cr->getKey() }}" name="decision_comment" type="text" placeholder="Comentario de aprobación" class="w-full rounded border border-slate-300 px-2 py-1 text-xs">
                            <button type="submit" class="rounded bg-emerald-700 px-3 py-1 text-xs font-semibold text-white hover:bg-emerald-800">Aprobar cambio</button>
                        </form>
                        <form method="POST" action="{{ route('projects.monitoring.changes.reject', [$project, $cr]) }}" class="flex gap-2">
                            @csrf
                            <label for="cr_reject_comment_{{ $cr->getKey() }}" class="sr-only">Motivo de rechazo</label>
                            <input id="cr_reject_comment_{{ $cr->getKey() }}" name="decision_comment" type="text" required placeholder="Motivo de rechazo" class="w-full rounded border border-slate-300 px-2 py-1 text-xs">
                            <button type="submit" class="rounded border border-red-300 px-3 py-1 text-xs font-semibold text-red-800 hover:bg-red-50">Rechazar</button>
                        </form>
                    </div>
                @endif
            </article>
        @empty
            <p class="text-sm text-slate-600">No hay solicitudes de cambio registradas.</p>
        @endforelse
    </section>

    <section aria-labelledby="sec-versions" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 id="sec-versions" class="text-lg font-semibold text-slate-900">Historial de versiones de línea base</h2>
        <div class="mt-3 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 font-semibold text-slate-700">
                    <tr>
                        <th class="px-3 py-2">Versión</th>
                        <th class="px-3 py-2">Motivo</th>
                        <th class="px-3 py-2">Fecha</th>
                        <th class="px-3 py-2">BAC</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($versions as $v)
                        <tr>
                            <td class="px-3 py-2 font-semibold">v{{ $v->version }}</td>
                            <td class="px-3 py-2">{{ $v->reason }}</td>
                            <td class="px-3 py-2">{{ $v->approved_at }}</td>
                            <td class="px-3 py-2 font-semibold">${{ number_format((float) ($v->cost_snapshot['total_bac'] ?? 0), 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
