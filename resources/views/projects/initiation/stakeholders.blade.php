@extends('layouts.app')

@section('title', 'Interesados y Matriz · ' . $project->name)

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="font-mono text-xs font-semibold uppercase tracking-wide text-blue-800">{{ $project->code }} · Fase de Inicio</p>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Registro de Interesados y Matriz de Poder e Interés</h1>
                <p class="mt-1 text-sm text-slate-600">
                    Dominio PMBOK 7: Interesados.
                </p>
            </div>
            @if ($readOnly)
                <span class="inline-flex self-start rounded-full bg-slate-200 px-3 py-1 text-xs font-semibold text-slate-800">
                    Solo lectura
                </span>
            @endif
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-sm text-emerald-900" role="status">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->has('stakeholder'))
            <div class="rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-900" role="alert">
                {{ $errors->first('stakeholder') }}
            </div>
        @endif

        <section aria-labelledby="titulo-matriz" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 id="titulo-matriz" class="text-lg font-semibold text-slate-900">Matriz de Poder e Interés (2×2)</h2>
            <p class="mt-1 text-xs text-slate-600">Clasificación automática según nivel de poder e interés de cada interesado.</p>

            <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                @foreach ($quadrants as $quadrant)
                    @php
                        $items = $matrix[$quadrant->value] ?? [];
                    @endphp
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-sm font-bold text-slate-900">{{ $quadrant->label() }}</h3>
                            <span class="rounded-full bg-white px-2.5 py-0.5 text-xs font-semibold text-slate-800 border border-slate-200">
                                {{ count($items) }}
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-slate-600">{{ $quadrant->guidance() }}</p>

                        @if ($items === [])
                            <p class="mt-3 text-xs italic text-slate-500">Sin interesados en este cuadrante.</p>
                        @else
                            <ul class="mt-3 space-y-2">
                                @foreach ($items as $person)
                                    <li class="rounded border border-slate-200 bg-white p-2.5 text-xs">
                                        <p class="font-semibold text-slate-900">{{ $person->name }} · {{ $person->role }}</p>
                                        <p class="mt-0.5 text-slate-600">{{ $person->engagement_strategy }}</p>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

        @if ($canEdit)
            <section aria-labelledby="titulo-nuevo-interesado" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 id="titulo-nuevo-interesado" class="text-lg font-semibold text-slate-900">Agregar interesado</h2>

                <form method="POST" action="{{ route('projects.initiation.stakeholders.store', $project) }}" class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3" novalidate>
                    @csrf

                    <div>
                        <label for="stk-name" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">Nombre</label>
                        <input id="stk-name" name="name" type="text" value="{{ old('name') }}" required @error('name') aria-invalid="true" aria-describedby="stk-name-err" @enderror class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @error('name')
                            <p id="stk-name-err" class="mt-1 text-xs font-medium text-red-700" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="stk-role" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">Rol</label>
                        <input id="stk-role" name="role" type="text" value="{{ old('role') }}" required @error('role') aria-invalid="true" aria-describedby="stk-role-err" @enderror class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @error('role')
                            <p id="stk-role-err" class="mt-1 text-xs font-medium text-red-700" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="stk-org" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">Organización / Área</label>
                        <input id="stk-org" name="organization" type="text" value="{{ old('organization') }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>

                    <div>
                        <label for="stk-power" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">Nivel de poder</label>
                        <select id="stk-power" name="power_level" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($levels as $level)
                                <option value="{{ $level->value }}" @selected(old('power_level', 'alto') === $level->value)>{{ $level->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="stk-interest" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">Nivel de interés</label>
                        <select id="stk-interest" name="interest_level" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($levels as $level)
                                <option value="{{ $level->value }}" @selected(old('interest_level', 'alto') === $level->value)>{{ $level->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="stk-contact" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">Contacto (opcional)</label>
                        <input id="stk-contact" name="contact_info" type="text" value="{{ old('contact_info') }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>

                    <div class="sm:col-span-2 lg:col-span-3">
                        <label for="stk-strategy" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">Estrategia de involucramiento</label>
                        <input id="stk-strategy" name="engagement_strategy" type="text" value="{{ old('engagement_strategy') }}" required @error('engagement_strategy') aria-invalid="true" aria-describedby="stk-strat-err" @enderror class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @error('engagement_strategy')
                            <p id="stk-strat-err" class="mt-1 text-xs font-medium text-red-700" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2 lg:col-span-3 flex justify-end">
                        <button type="submit" class="rounded-lg bg-blue-800 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-900">
                            Registrar interesado
                        </button>
                    </div>
                </form>
            </section>
        @endif

        <section aria-labelledby="titulo-lista-interesados" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 id="titulo-lista-interesados" class="text-lg font-semibold text-slate-900">Listado de interesados</h2>

            @if ($stakeholders->isEmpty())
                <p class="mt-3 text-sm text-slate-600">Aún no se han registrado interesados en este proyecto.</p>
            @else
                <div class="mt-4 space-y-4">
                    @foreach ($stakeholders as $stakeholder)
                        <div class="rounded-lg border border-slate-200 p-4">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <p class="text-sm font-semibold text-slate-900">
                                        {{ $stakeholder->name }} · <span class="text-slate-600 font-normal">{{ $stakeholder->role }}</span>
                                    </p>
                                    <p class="text-xs text-slate-600">
                                        Poder: {{ $stakeholder->power_level->label() }} · Interés: {{ $stakeholder->interest_level->label() }} · Cuadrante: {{ $stakeholder->quadrant()->label() }}
                                    </p>
                                    <p class="mt-1 text-xs text-slate-700">{{ $stakeholder->engagement_strategy }}</p>
                                </div>

                                @if ($canEdit)
                                    <form
                                        method="POST"
                                        action="{{ route('projects.initiation.stakeholders.destroy', [$project, $stakeholder]) }}"
                                        onsubmit="return confirm('¿Eliminar a {{ $stakeholder->name }} del registro de interesados?');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-red-700 underline hover:text-red-900">
                                            Eliminar
                                        </button>
                                    </form>
                                @endif
                            </div>

                            @if ($canEdit)
                                <details class="mt-3">
                                    <summary class="cursor-pointer text-xs font-semibold text-blue-800">Editar interesado</summary>
                                    <form method="POST" action="{{ route('projects.initiation.stakeholders.update', [$project, $stakeholder]) }}" class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
                                        @csrf
                                        @method('PUT')
                                        <div>
                                            <label for="edit-name-{{ $stakeholder->getKey() }}" class="block text-xs font-semibold text-slate-700">Nombre</label>
                                            <input id="edit-name-{{ $stakeholder->getKey() }}" name="name" type="text" value="{{ $stakeholder->name }}" required class="mt-1 block w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs">
                                        </div>
                                        <div>
                                            <label for="edit-role-{{ $stakeholder->getKey() }}" class="block text-xs font-semibold text-slate-700">Rol</label>
                                            <input id="edit-role-{{ $stakeholder->getKey() }}" name="role" type="text" value="{{ $stakeholder->role }}" required class="mt-1 block w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs">
                                        </div>
                                        <div>
                                            <label for="edit-org-{{ $stakeholder->getKey() }}" class="block text-xs font-semibold text-slate-700">Organización</label>
                                            <input id="edit-org-{{ $stakeholder->getKey() }}" name="organization" type="text" value="{{ $stakeholder->organization }}" class="mt-1 block w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs">
                                        </div>
                                        <div>
                                            <label for="edit-pwr-{{ $stakeholder->getKey() }}" class="block text-xs font-semibold text-slate-700">Poder</label>
                                            <select id="edit-pwr-{{ $stakeholder->getKey() }}" name="power_level" class="mt-1 block w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs">
                                                @foreach ($levels as $level)
                                                    <option value="{{ $level->value }}" @selected($stakeholder->power_level === $level)>{{ $level->label() }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label for="edit-int-{{ $stakeholder->getKey() }}" class="block text-xs font-semibold text-slate-700">Interés</label>
                                            <select id="edit-int-{{ $stakeholder->getKey() }}" name="interest_level" class="mt-1 block w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs">
                                                @foreach ($levels as $level)
                                                    <option value="{{ $level->value }}" @selected($stakeholder->interest_level === $level)>{{ $level->label() }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label for="edit-cnt-{{ $stakeholder->getKey() }}" class="block text-xs font-semibold text-slate-700">Contacto</label>
                                            <input id="edit-cnt-{{ $stakeholder->getKey() }}" name="contact_info" type="text" value="{{ $stakeholder->contact_info }}" class="mt-1 block w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs">
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label for="edit-str-{{ $stakeholder->getKey() }}" class="block text-xs font-semibold text-slate-700">Estrategia</label>
                                            <input id="edit-str-{{ $stakeholder->getKey() }}" name="engagement_strategy" type="text" value="{{ $stakeholder->engagement_strategy }}" required class="mt-1 block w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs">
                                        </div>
                                        <div class="flex items-end">
                                            <button type="submit" class="rounded bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">
                                                Guardar cambios
                                            </button>
                                        </div>
                                    </form>
                                </details>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <p>
            <a href="{{ route('projects.show', $project) }}" class="text-sm font-medium text-blue-800 underline hover:text-blue-900">
                Volver al detalle del proyecto
            </a>
        </p>
    </div>
@endsection
