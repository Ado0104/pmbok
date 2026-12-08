@extends('layouts.app')

@section('title', 'Recuperar contraseña · ' . config('app.name'))

@section('content')
    <div class="mx-auto max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Recuperar contraseña</h1>
        <p class="mt-1 text-sm text-slate-600">
            Ingresa tu correo registrado para generar un enlace de restablecimiento.
        </p>

        @if (session('status'))
            <div class="mt-4 rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-sm text-emerald-900" role="status">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-5" novalidate>
            @csrf

            <div>
                <label for="email" class="block text-sm font-semibold text-slate-800">
                    Correo electrónico
                </label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    autocomplete="email"
                    @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                    class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 shadow-sm focus:border-blue-700"
                >
                @error('email')
                    <p id="email-error" class="mt-1.5 text-sm font-medium text-red-700" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                class="w-full rounded-lg bg-blue-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-900"
            >
                Enviar enlace de recuperación
            </button>

            <p class="text-center text-sm">
                <a href="{{ route('login') }}" class="font-medium text-blue-800 underline hover:text-blue-900">
                    Volver a iniciar sesión
                </a>
            </p>
        </form>
    </div>
@endsection
