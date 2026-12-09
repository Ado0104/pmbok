@extends('layouts.app')

@section('title', 'Gestión de usuarios · ' . config('app.name'))

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Gestión de usuarios</h1>
                <p class="mt-1 text-sm text-slate-600">
                    Administra cuentas de líderes PMO (Superadmin) y gerentes de proyecto (Administrador).
                </p>
            </div>
            <a
                href="{{ route('admin.users.create') }}"
                class="inline-flex items-center justify-center rounded-lg bg-blue-800 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-900"
            >
                Nuevo usuario
            </a>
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

        <form method="GET" action="{{ route('admin.users.index') }}" class="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-4">
            <div>
                <label for="search" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">Buscar</label>
                <input
                    id="search"
                    name="search"
                    type="text"
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="Nombre o correo"
                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900"
                >
            </div>

            <div>
                <label for="role" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">Rol</label>
                <select id="role" name="role" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
                    <option value="">Todos</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected(($filters['role'] ?? '') === $role->value)>
                            {{ $role->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="status" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">Estado</label>
                <select id="status" name="status" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
                    <option value="">Todos</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>Activos</option>
                    <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Desactivados</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    Filtrar
                </button>
                <a href="{{ route('admin.users.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Limpiar
                </a>
            </div>
        </form>

        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
            @if ($users->isEmpty())
                <div class="p-8 text-center">
                    <p class="text-sm font-medium text-slate-900">No se encontraron usuarios con esos criterios.</p>
                    <p class="mt-1 text-sm text-slate-600">Ajusta los filtros o registra un nuevo usuario.</p>
                </div>
            @else
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-700">
                        <tr>
                            <th scope="col" class="px-4 py-3">Nombre</th>
                            <th scope="col" class="px-4 py-3">Correo</th>
                            <th scope="col" class="px-4 py-3">Rol</th>
                            <th scope="col" class="px-4 py-3">Estado</th>
                            <th scope="col" class="px-4 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($users as $item)
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $item->name }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $item->email }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $item->role->label() }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $item->is_active ? 'bg-emerald-100 text-emerald-900' : 'bg-red-100 text-red-900' }}">
                                        {{ $item->is_active ? 'Activo' : 'Desactivado' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-3">
                                        <a href="{{ route('admin.users.edit', $item) }}" class="font-medium text-blue-800 underline hover:text-blue-900">
                                            Editar
                                        </a>
                                        @if ((string) auth()->id() !== (string) $item->getKey())
                                            <form
                                                method="POST"
                                                action="{{ route('admin.users.toggle-active', $item) }}"
                                                onsubmit="return confirm('¿Confirmas {{ $item->is_active ? 'desactivar' : 'activar' }} a {{ $item->name }}?');"
                                            >
                                                @csrf
                                                @method('PATCH')
                                                <button
                                                    type="submit"
                                                    class="font-medium {{ $item->is_active ? 'text-red-700 hover:text-red-900' : 'text-emerald-800 hover:text-emerald-950' }} underline"
                                                >
                                                    {{ $item->is_active ? 'Desactivar' : 'Activar' }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <div>
            {{ $users->links() }}
        </div>
    </div>
@endsection
