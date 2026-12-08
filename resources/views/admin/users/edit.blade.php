@extends('layouts.app')

@section('title', 'Editar usuario · ' . config('app.name'))

@section('content')
    <div class="mx-auto max-w-xl rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Editar usuario</h1>
        <p class="mt-1 text-sm text-slate-600">Actualiza los datos o el rol de {{ $targetUser->name }}.</p>

        <form method="POST" action="{{ route('admin.users.update', $targetUser) }}" class="mt-6 space-y-5" novalidate>
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="block text-sm font-semibold text-slate-800">Nombre completo</label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name', $targetUser->name) }}"
                    required
                    @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                    class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900"
                >
                @error('name')
                    <p id="name-error" class="mt-1.5 text-sm font-medium text-red-700" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="block text-sm font-semibold text-slate-800">Correo electrónico</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email', $targetUser->email) }}"
                    required
                    @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                    class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900"
                >
                @error('email')
                    <p id="email-error" class="mt-1.5 text-sm font-medium text-red-700" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="role" class="block text-sm font-semibold text-slate-800">Rol</label>
                <select
                    id="role"
                    name="role"
                    required
                    @error('role') aria-invalid="true" aria-describedby="role-error" @enderror
                    class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900"
                >
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected(old('role', $targetUser->role->value) === $role->value)>
                            {{ $role->label() }}
                        </option>
                    @endforeach
                </select>
                @error('role')
                    <p id="role-error" class="mt-1.5 text-sm font-medium text-red-700" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold text-slate-800">Nueva contraseña (opcional)</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                    class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900"
                >
                @error('password')
                    <p id="password-error" class="mt-1.5 text-sm font-medium text-red-700" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-semibold text-slate-800">Confirmar nueva contraseña</label>
                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900"
                >
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('admin.users.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Cancelar
                </a>
                <button type="submit" class="rounded-lg bg-blue-800 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-900">
                    Guardar cambios
                </button>
            </div>
        </form>
    </div>
@endsection
