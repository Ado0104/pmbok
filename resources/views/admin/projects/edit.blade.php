@extends('layouts.app')

@section('title', 'Editar proyecto · ' . config('app.name'))

@section('content')
    <div class="mx-auto max-w-2xl rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Editar proyecto</h1>
        <p class="mt-1 text-sm text-slate-600">Actualiza los datos del portafolio o reasigna al gerente responsable.</p>

        <form method="POST" action="{{ route('admin.projects.update', $project) }}" class="mt-6 space-y-5" novalidate>
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="code" class="block text-sm font-semibold text-slate-800">Código</label>
                    <input id="code" name="code" type="text" value="{{ old('code', $project->code) }}" required @error('code') aria-invalid="true" aria-describedby="code-error" @enderror class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900">
                    @error('code')
                        <p id="code-error" class="mt-1.5 text-sm font-medium text-red-700" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="status" class="block text-sm font-semibold text-slate-800">Estado</label>
                    <select id="status" name="status" required class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900">
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(old('status', $project->status->value) === $status->value)>
                                {{ $status->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="name" class="block text-sm font-semibold text-slate-800">Nombre del proyecto</label>
                <input id="name" name="name" type="text" value="{{ old('name', $project->name) }}" required @error('name') aria-invalid="true" aria-describedby="name-error" @enderror class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900">
                @error('name')
                    <p id="name-error" class="mt-1.5 text-sm font-medium text-red-700" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="sponsor_name" class="block text-sm font-semibold text-slate-800">Sponsor</label>
                <input id="sponsor_name" name="sponsor_name" type="text" value="{{ old('sponsor_name', $project->sponsor_name) }}" required @error('sponsor_name') aria-invalid="true" aria-describedby="sponsor-error" @enderror class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900">
                @error('sponsor_name')
                    <p id="sponsor-error" class="mt-1.5 text-sm font-medium text-red-700" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="description" class="block text-sm font-semibold text-slate-800">Descripción</label>
                <textarea id="description" name="description" rows="3" class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900">{{ old('description', $project->description) }}</textarea>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="manager_id" class="block text-sm font-semibold text-slate-800">Gerente responsable</label>
                    <select id="manager_id" name="manager_id" required @error('manager_id') aria-invalid="true" aria-describedby="manager-error" @enderror class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900">
                        @foreach ($managers as $manager)
                            <option value="{{ $manager->getKey() }}" @selected(old('manager_id', $project->manager_id) === (string) $manager->getKey())>
                                {{ $manager->name }} ({{ $manager->email }})
                            </option>
                        @endforeach
                    </select>
                    @error('manager_id')
                        <p id="manager-error" class="mt-1.5 text-sm font-medium text-red-700" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="budget_preliminary" class="block text-sm font-semibold text-slate-800">Presupuesto preliminar (USD)</label>
                    <input id="budget_preliminary" name="budget_preliminary" type="number" step="0.01" min="0" value="{{ old('budget_preliminary', $project->budget_preliminary) }}" class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="planned_start_date" class="block text-sm font-semibold text-slate-800">Inicio preliminar</label>
                    <input id="planned_start_date" name="planned_start_date" type="date" value="{{ old('planned_start_date', $project->planned_start_date) }}" class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900">
                </div>
                <div>
                    <label for="planned_end_date" class="block text-sm font-semibold text-slate-800">Fin preliminar</label>
                    <input id="planned_end_date" name="planned_end_date" type="date" value="{{ old('planned_end_date', $project->planned_end_date) }}" @error('planned_end_date') aria-invalid="true" aria-describedby="end-error" @enderror class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900">
                    @error('planned_end_date')
                        <p id="end-error" class="mt-1.5 text-sm font-medium text-red-700" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('projects.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Cancelar
                </a>
                <button type="submit" class="rounded-lg bg-blue-800 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-900">
                    Guardar cambios
                </button>
            </div>
        </form>
    </div>
@endsection
