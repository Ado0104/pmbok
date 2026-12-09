@extends('layouts.app')

@section('title', 'Planificación y Líneas Base - ' . $project->code)

@section('content')
@php
    $scopeItems = old('scope_items', $plan?->scope_items ?? [
        ['code' => 'EDT-1', 'title' => '', 'type' => 'wbs', 'parent_code' => '', 'estimated_hours' => 0, 'planned_cost' => 0],
    ]);
    $activities = old('schedule_activities', $plan?->schedule_activities ?? [
        ['code' => 'ACT-1', 'name' => '', 'start_date' => '', 'end_date' => '', 'dependency_code' => '', 'is_milestone' => false, 'scope_item_code' => ''],
    ]);
    $budgetItems = old('budget_items', $plan?->budget_items ?? [
        ['code' => 'PRE-01', 'category' => 'Talento humano', 'description' => '', 'planned_amount' => 0],
    ]);
    $raciEntries = old('raci_entries', $plan?->raci_entries ?? [
        ['deliverable_or_activity' => '', 'role_name' => '', 'responsible_name' => '', 'raci' => 'R'],
    ]);
    $commPlans = old('communication_plans', $plan?->communication_plans ?? [
        ['audience' => '', 'channel' => '', 'frequency' => '', 'owner' => '', 'content_purpose' => ''],
    ]);
    $qualityCriteria = old('quality_criteria', $plan?->quality_criteria ?? [
        ['deliverable_name' => '', 'metric' => '', 'acceptance_criteria' => '', 'verification_method' => ''],
    ]);
    $bac = $plan?->totalBudgetAtCompletion() ?? 0.0;
@endphp

<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-blue-800">
                Fase de Planificación · {{ $project->code }}
            </p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Planificación y líneas base: {{ $project->name }}</h1>
            <p class="mt-1 text-sm text-slate-600">
                Dominios PMBOK 7: <strong>Enfoque de desarrollo</strong>, <strong>Planificación</strong>, <strong>Equipo</strong> e <strong>Incertidumbre</strong>.
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('projects.planning.risks.index', $project) }}" class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-900 hover:bg-amber-100">
                Registro de riesgos ({{ $risks->count() }})
            </a>
            <a href="{{ route('projects.show', $project) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-800 hover:bg-slate-50">
                Volver al proyecto
            </a>
        </div>
    </div>

    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-red-300 bg-red-50 p-4 text-sm text-red-900">
            <p class="font-semibold">Revisa los siguientes mensajes:</p>
            <ul class="mt-2 list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($readOnly)
        <div class="rounded-xl border border-slate-300 bg-slate-50 p-4 text-sm text-slate-800">
            <strong>Modo solo lectura:</strong> la edición de planificación solo está habilitada para el gerente asignado mientras el proyecto cursa la fase Planificación sin transición pendiente.
        </div>
    @endif

    @if ($isFrozen)
        <div class="rounded-xl border border-emerald-300 bg-emerald-50 p-4 text-sm text-emerald-950">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <strong>Líneas base congeladas (v{{ $plan?->current_baseline_version }})</strong> ·
                    Presupuesto total aprobado (BAC): <strong>${{ number_format($bac, 2) }}</strong>.
                    Las líneas base de alcance, cronograma y costo no admiten edición directa; cualquier cambio futuro se gestiona mediante solicitud de cambio aprobada.
                </div>
                <span class="rounded-full bg-emerald-800 px-3 py-1 text-xs font-semibold text-white">Congelada</span>
            </div>
        </div>
    @endif

    <section aria-labelledby="sec-enfoque" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 id="sec-enfoque" class="text-lg font-semibold text-slate-900">1. Enfoque de desarrollo y alcance (EDT / Backlog)</h2>
            <span class="text-xs font-medium text-slate-600">Entregable: PLA-ENFOQUE</span>
        </div>

        <form method="POST" action="{{ route('projects.planning.scope.save', $project) }}" class="mt-4 space-y-4">
            @csrf
            @method('PUT')

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="development_approach" class="block text-sm font-medium text-slate-800">Enfoque de desarrollo</label>
                    <select id="development_approach" name="development_approach" @disabled(! $canEditBaselines) class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($approaches as $approach)
                            <option value="{{ $approach->value }}" @selected(old('development_approach', $plan?->development_approach?->value) === $approach->value)>
                                {{ $approach->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="approach_rationale" class="block text-sm font-medium text-slate-800">Justificación del enfoque</label>
                    <input id="approach_rationale" name="approach_rationale" type="text" required @disabled(! $canEditBaselines) value="{{ old('approach_rationale', $plan?->approach_rationale ?? '') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="space-y-3" data-repeater="scope_items">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-slate-800">Ítems de alcance (EDT / Épicas / Historias)</h3>
                    @if ($canEditBaselines)
                        <button type="button" data-add-row="scope_items" class="rounded-lg border border-blue-300 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-900 hover:bg-blue-100">+ Agregar ítem de alcance</button>
                    @endif
                </div>
                <div class="space-y-2" data-rows>
                    @foreach ($scopeItems as $i => $item)
                        <div class="grid gap-2 rounded-lg border border-slate-200 bg-slate-50 p-3 md:grid-cols-6" data-row>
                            <div>
                                <label for="scope_code_{{ $i }}" class="block text-xs font-medium text-slate-700">Código</label>
                                <input id="scope_code_{{ $i }}" name="scope_items[{{ $i }}][code]" type="text" required @disabled(! $canEditBaselines) value="{{ $item['code'] ?? '' }}" class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs">
                            </div>
                            <div class="md:col-span-2">
                                <label for="scope_title_{{ $i }}" class="block text-xs font-medium text-slate-700">Título</label>
                                <input id="scope_title_{{ $i }}" name="scope_items[{{ $i }}][title]" type="text" required @disabled(! $canEditBaselines) value="{{ $item['title'] ?? '' }}" class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs">
                            </div>
                            <div>
                                <label for="scope_type_{{ $i }}" class="block text-xs font-medium text-slate-700">Tipo</label>
                                <select id="scope_type_{{ $i }}" name="scope_items[{{ $i }}][type]" @disabled(! $canEditBaselines) class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs">
                                    <option value="wbs" @selected(($item['type'] ?? 'wbs') === 'wbs')>Paquete EDT</option>
                                    <option value="epic" @selected(($item['type'] ?? '') === 'epic')>Épica</option>
                                    <option value="story" @selected(($item['type'] ?? '') === 'story')>Historia</option>
                                </select>
                            </div>
                            <div>
                                <label for="scope_hours_{{ $i }}" class="block text-xs font-medium text-slate-700">Horas est.</label>
                                <input id="scope_hours_{{ $i }}" name="scope_items[{{ $i }}][estimated_hours]" type="number" step="0.5" min="0" @disabled(! $canEditBaselines) value="{{ $item['estimated_hours'] ?? 0 }}" class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs">
                            </div>
                            <div>
                                <label for="scope_cost_{{ $i }}" class="block text-xs font-medium text-slate-700">Costo plan.</label>
                                <input id="scope_cost_{{ $i }}" name="scope_items[{{ $i }}][planned_cost]" type="number" step="0.01" min="0" @disabled(! $canEditBaselines) value="{{ $item['planned_cost'] ?? 0 }}" class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs">
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            @if ($canEditBaselines)
                <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                    Guardar enfoque y alcance
                </button>
            @endif
        </form>
    </section>

    <section aria-labelledby="sec-gantt" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 id="sec-gantt" class="text-lg font-semibold text-slate-900">2. Cronograma con hitos (Diagrama de Gantt) y presupuesto BAC</h2>
                <p class="text-xs text-slate-600">
                    Presupuesto total acumulado (BAC): <strong>${{ number_format($bac, 2) }}</strong>
                    @if ($gantt['min_date'])
                        · Horizonte: {{ $gantt['min_date'] }} al {{ $gantt['max_date'] }} ({{ $gantt['total_days'] }} días)
                    @endif
                </p>
            </div>
            <span class="text-xs font-medium text-slate-600">Entregable: PLA-CRONOGRAMA-COSTOS</span>
        </div>

        @if ($gantt['bars'] !== [])
            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-4">
                <h3 class="text-sm font-semibold text-slate-900">Diagrama de Gantt</h3>
                <div class="mt-3 space-y-2" role="region" aria-label="Diagrama de Gantt del cronograma planificado">
                    @foreach ($gantt['bars'] as $bar)
                        <div class="grid grid-cols-12 items-center gap-2 text-xs">
                            <div class="col-span-4 truncate font-medium text-slate-800">
                                @if ($bar['is_milestone'])
                                    <span class="mr-1 inline-block rounded bg-amber-100 px-1.5 py-0.5 text-[11px] font-semibold text-amber-900">Hito</span>
                                @endif
                                {{ $bar['code'] }} · {{ $bar['name'] }}
                            </div>
                            <div class="col-span-6 relative h-5 rounded bg-slate-200">
                                <div
                                    class="absolute top-0.5 bottom-0.5 rounded {{ $bar['is_milestone'] ? 'bg-amber-600' : 'bg-blue-700' }}"
                                    style="left: {{ $bar['offset_percent'] }}%; width: {{ $bar['width_percent'] }}%;"
                                    aria-label="{{ $bar['code'] }} del {{ $bar['start_date'] }} al {{ $bar['end_date'] }} ({{ $bar['duration_days'] }} días)"
                                ></div>
                            </div>
                            <div class="col-span-2 text-right text-slate-600">{{ $bar['start_date'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('projects.planning.schedule-budget.save', $project) }}" class="mt-4 space-y-5">
            @csrf
            @method('PUT')

            <div class="space-y-2" data-repeater="schedule_activities">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-slate-800">Actividades e hitos del cronograma</h3>
                    @if ($canEditBaselines)
                        <button type="button" data-add-row="schedule_activities" class="rounded-lg border border-blue-300 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-900 hover:bg-blue-100">+ Agregar actividad</button>
                    @endif
                </div>
                <div class="space-y-2" data-rows>
                    @foreach ($activities as $i => $act)
                        <div class="grid gap-2 rounded-lg border border-slate-200 bg-slate-50 p-3 md:grid-cols-6" data-row>
                            <div>
                                <label for="act_code_{{ $i }}" class="block text-xs font-medium text-slate-700">Código</label>
                                <input id="act_code_{{ $i }}" name="schedule_activities[{{ $i }}][code]" type="text" required @disabled(! $canEditBaselines) value="{{ $act['code'] ?? '' }}" class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs">
                            </div>
                            <div>
                                <label for="act_name_{{ $i }}" class="block text-xs font-medium text-slate-700">Actividad / hito</label>
                                <input id="act_name_{{ $i }}" name="schedule_activities[{{ $i }}][name]" type="text" required @disabled(! $canEditBaselines) value="{{ $act['name'] ?? '' }}" class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs">
                            </div>
                            <div>
                                <label for="act_start_{{ $i }}" class="block text-xs font-medium text-slate-700">Inicio</label>
                                <input id="act_start_{{ $i }}" name="schedule_activities[{{ $i }}][start_date]" type="date" required @disabled(! $canEditBaselines) value="{{ $act['start_date'] ?? '' }}" class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs">
                            </div>
                            <div>
                                <label for="act_end_{{ $i }}" class="block text-xs font-medium text-slate-700">Fin</label>
                                <input id="act_end_{{ $i }}" name="schedule_activities[{{ $i }}][end_date]" type="date" required @disabled(! $canEditBaselines) value="{{ $act['end_date'] ?? '' }}" class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs">
                            </div>
                            <div>
                                <label for="act_dep_{{ $i }}" class="block text-xs font-medium text-slate-700">Dependencia</label>
                                <input id="act_dep_{{ $i }}" name="schedule_activities[{{ $i }}][dependency_code]" type="text" @disabled(! $canEditBaselines) value="{{ $act['dependency_code'] ?? '' }}" placeholder="Ej. ACT-1" class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs">
                            </div>
                            <div class="flex items-end pb-1">
                                <label for="act_mile_{{ $i }}" class="inline-flex items-center gap-2 text-xs font-medium text-slate-800">
                                    <input id="act_mile_{{ $i }}" type="checkbox" name="schedule_activities[{{ $i }}][is_milestone]" value="1" @checked((bool) ($act['is_milestone'] ?? false)) @disabled(! $canEditBaselines)>
                                    Es hito
                                </label>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="space-y-2" data-repeater="budget_items">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-slate-800">Presupuesto por partidas (Línea base de costos)</h3>
                    @if ($canEditBaselines)
                        <button type="button" data-add-row="budget_items" class="rounded-lg border border-blue-300 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-900 hover:bg-blue-100">+ Agregar partida</button>
                    @endif
                </div>
                <div class="space-y-2" data-rows>
                    @foreach ($budgetItems as $i => $item)
                        <div class="grid gap-2 rounded-lg border border-slate-200 bg-slate-50 p-3 md:grid-cols-4" data-row>
                            <div>
                                <label for="bud_code_{{ $i }}" class="block text-xs font-medium text-slate-700">Código</label>
                                <input id="bud_code_{{ $i }}" name="budget_items[{{ $i }}][code]" type="text" required @disabled(! $canEditBaselines) value="{{ $item['code'] ?? '' }}" class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs">
                            </div>
                            <div>
                                <label for="bud_cat_{{ $i }}" class="block text-xs font-medium text-slate-700">Categoría</label>
                                <input id="bud_cat_{{ $i }}" name="budget_items[{{ $i }}][category]" type="text" required @disabled(! $canEditBaselines) value="{{ $item['category'] ?? '' }}" class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs">
                            </div>
                            <div>
                                <label for="bud_desc_{{ $i }}" class="block text-xs font-medium text-slate-700">Descripción</label>
                                <input id="bud_desc_{{ $i }}" name="budget_items[{{ $i }}][description]" type="text" required @disabled(! $canEditBaselines) value="{{ $item['description'] ?? '' }}" class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs">
                            </div>
                            <div>
                                <label for="bud_amt_{{ $i }}" class="block text-xs font-medium text-slate-700">Monto planificado ($)</label>
                                <input id="bud_amt_{{ $i }}" name="budget_items[{{ $i }}][planned_amount]" type="number" step="0.01" min="0" required @disabled(! $canEditBaselines) value="{{ $item['planned_amount'] ?? 0 }}" class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs">
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            @if ($canEditBaselines)
                <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                    Guardar cronograma y presupuesto
                </button>
            @endif
        </form>
    </section>

    <section aria-labelledby="sec-gob" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 id="sec-gob" class="text-lg font-semibold text-slate-900">3. Matriz RACI, plan de comunicaciones y criterios de calidad</h2>
            <span class="text-xs font-medium text-slate-600">Entregable: PLA-RACI-RIESGOS</span>
        </div>

        <form method="POST" action="{{ route('projects.planning.governance.save', $project) }}" class="mt-4 space-y-5">
            @csrf
            @method('PUT')

            <div class="space-y-2" data-repeater="raci_entries">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-slate-800">Matriz de responsabilidades (RACI)</h3>
                    @if ($canEditPhase)
                        <button type="button" data-add-row="raci_entries" class="rounded-lg border border-blue-300 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-900 hover:bg-blue-100">+ Agregar fila RACI</button>
                    @endif
                </div>
                <div class="space-y-2" data-rows>
                    @foreach ($raciEntries as $i => $row)
                        <div class="grid gap-2 rounded-lg border border-slate-200 bg-slate-50 p-3 md:grid-cols-4" data-row>
                            <div>
                                <label for="raci_del_{{ $i }}" class="block text-xs font-medium text-slate-700">Entregable / actividad</label>
                                <input id="raci_del_{{ $i }}" name="raci_entries[{{ $i }}][deliverable_or_activity]" type="text" required @disabled(! $canEditPhase) value="{{ $row['deliverable_or_activity'] ?? '' }}" class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs">
                            </div>
                            <div>
                                <label for="raci_role_{{ $i }}" class="block text-xs font-medium text-slate-700">Rol en equipo</label>
                                <input id="raci_role_{{ $i }}" name="raci_entries[{{ $i }}][role_name]" type="text" required @disabled(! $canEditPhase) value="{{ $row['role_name'] ?? '' }}" class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs">
                            </div>
                            <div>
                                <label for="raci_resp_{{ $i }}" class="block text-xs font-medium text-slate-700">Persona responsable</label>
                                <input id="raci_resp_{{ $i }}" name="raci_entries[{{ $i }}][responsible_name]" type="text" required @disabled(! $canEditPhase) value="{{ $row['responsible_name'] ?? '' }}" class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs">
                            </div>
                            <div>
                                <label for="raci_lvl_{{ $i }}" class="block text-xs font-medium text-slate-700">Nivel RACI</label>
                                <select id="raci_lvl_{{ $i }}" name="raci_entries[{{ $i }}][raci]" @disabled(! $canEditPhase) class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs">
                                    @foreach ($raciRoles as $role)
                                        <option value="{{ $role->value }}" @selected(($row['raci'] ?? 'R') === $role->value)>{{ $role->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="space-y-2" data-repeater="communication_plans">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-slate-800">Plan de comunicaciones</h3>
                    @if ($canEditPhase)
                        <button type="button" data-add-row="communication_plans" class="rounded-lg border border-blue-300 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-900 hover:bg-blue-100">+ Agregar comunicación</button>
                    @endif
                </div>
                <div class="space-y-2" data-rows>
                    @foreach ($commPlans as $i => $comm)
                        <div class="grid gap-2 rounded-lg border border-slate-200 bg-slate-50 p-3 md:grid-cols-5" data-row>
                            <div>
                                <label for="comm_aud_{{ $i }}" class="block text-xs font-medium text-slate-700">Audiencia</label>
                                <input id="comm_aud_{{ $i }}" name="communication_plans[{{ $i }}][audience]" type="text" required @disabled(! $canEditPhase) value="{{ $comm['audience'] ?? '' }}" class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs">
                            </div>
                            <div>
                                <label for="comm_chan_{{ $i }}" class="block text-xs font-medium text-slate-700">Canal</label>
                                <input id="comm_chan_{{ $i }}" name="communication_plans[{{ $i }}][channel]" type="text" required @disabled(! $canEditPhase) value="{{ $comm['channel'] ?? '' }}" class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs">
                            </div>
                            <div>
                                <label for="comm_freq_{{ $i }}" class="block text-xs font-medium text-slate-700">Frecuencia</label>
                                <input id="comm_freq_{{ $i }}" name="communication_plans[{{ $i }}][frequency]" type="text" required @disabled(! $canEditPhase) value="{{ $comm['frequency'] ?? '' }}" class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs">
                            </div>
                            <div>
                                <label for="comm_owner_{{ $i }}" class="block text-xs font-medium text-slate-700">Responsable</label>
                                <input id="comm_owner_{{ $i }}" name="communication_plans[{{ $i }}][owner]" type="text" required @disabled(! $canEditPhase) value="{{ $comm['owner'] ?? '' }}" class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs">
                            </div>
                            <div>
                                <label for="comm_purp_{{ $i }}" class="block text-xs font-medium text-slate-700">Propósito</label>
                                <input id="comm_purp_{{ $i }}" name="communication_plans[{{ $i }}][content_purpose]" type="text" required @disabled(! $canEditPhase) value="{{ $comm['content_purpose'] ?? '' }}" class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs">
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="space-y-2" data-repeater="quality_criteria">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-slate-800">Criterios de calidad y aceptación</h3>
                    @if ($canEditPhase)
                        <button type="button" data-add-row="quality_criteria" class="rounded-lg border border-blue-300 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-900 hover:bg-blue-100">+ Agregar criterio</button>
                    @endif
                </div>
                <div class="space-y-2" data-rows>
                    @foreach ($qualityCriteria as $i => $crit)
                        <div class="grid gap-2 rounded-lg border border-slate-200 bg-slate-50 p-3 md:grid-cols-4" data-row>
                            <div>
                                <label for="qual_del_{{ $i }}" class="block text-xs font-medium text-slate-700">Entregable</label>
                                <input id="qual_del_{{ $i }}" name="quality_criteria[{{ $i }}][deliverable_name]" type="text" required @disabled(! $canEditPhase) value="{{ $crit['deliverable_name'] ?? '' }}" class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs">
                            </div>
                            <div>
                                <label for="qual_met_{{ $i }}" class="block text-xs font-medium text-slate-700">Métrica</label>
                                <input id="qual_met_{{ $i }}" name="quality_criteria[{{ $i }}][metric]" type="text" required @disabled(! $canEditPhase) value="{{ $crit['metric'] ?? '' }}" class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs">
                            </div>
                            <div>
                                <label for="qual_acc_{{ $i }}" class="block text-xs font-medium text-slate-700">Criterio de aceptación</label>
                                <input id="qual_acc_{{ $i }}" name="quality_criteria[{{ $i }}][acceptance_criteria]" type="text" required @disabled(! $canEditPhase) value="{{ $crit['acceptance_criteria'] ?? '' }}" class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs">
                            </div>
                            <div>
                                <label for="qual_ver_{{ $i }}" class="block text-xs font-medium text-slate-700">Método de verificación</label>
                                <input id="qual_ver_{{ $i }}" name="quality_criteria[{{ $i }}][verification_method]" type="text" required @disabled(! $canEditPhase) value="{{ $crit['verification_method'] ?? '' }}" class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs">
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            @if ($canEditPhase)
                <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                    Guardar RACI, comunicaciones y calidad
                </button>
            @endif
        </form>
    </section>

    <section aria-labelledby="sec-baseline" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 id="sec-baseline" class="text-lg font-semibold text-slate-900">4. Aprobación y congelación de líneas base</h2>

        @if ($canEditBaselines)
            <form method="POST" action="{{ route('projects.planning.baseline.approve', $project) }}" class="mt-4 space-y-3" onsubmit="return confirm('¿Aprobar y congelar las líneas base de alcance, cronograma y costo como v1? No podrás editarlas directamente después.')">
                @csrf
                <div>
                    <label for="approval_comment" class="block text-sm font-medium text-slate-800">Comentario de aprobación de líneas base</label>
                    <input id="approval_comment" name="approval_comment" type="text" placeholder="Ej. Líneas base validadas con patrocinador y PMO." class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                    Aprobar y congelar líneas base (v1)
                </button>
            </form>
        @endif

        @if ($versions->isNotEmpty())
            <div class="mt-4 overflow-x-auto">
                <h3 class="text-sm font-semibold text-slate-800">Historial de versiones de línea base</h3>
                <table class="mt-2 min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 text-slate-700">
                        <tr>
                            <th class="px-3 py-2">Versión</th>
                            <th class="px-3 py-2">Motivo</th>
                            <th class="px-3 py-2">Fecha</th>
                            <th class="px-3 py-2">BAC aprobado</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($versions as $version)
                            <tr>
                                <td class="px-3 py-2 font-semibold">v{{ $version->version }}</td>
                                <td class="px-3 py-2">{{ $version->reason }}</td>
                                <td class="px-3 py-2">{{ $version->approved_at }}</td>
                                <td class="px-3 py-2 font-semibold">${{ number_format((float) ($version->cost_snapshot['total_bac'] ?? 0), 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
@endsection
