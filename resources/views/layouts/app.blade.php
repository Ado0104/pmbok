<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name'))</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased flex flex-col">
    <a
        href="#contenido-principal"
        class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-blue-800 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white"
    >
        Saltar al contenido principal
    </a>

    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
            <div class="flex items-center gap-3">
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-blue-800 text-sm font-bold text-white" aria-hidden="true">
                    P7
                </span>
                <div>
                    <p class="text-base font-bold text-slate-900">{{ config('app.name') }}</p>
                    <p class="text-xs text-slate-600">Marco PMBOK 7.ª edición · Cuadro de Mando Integral</p>
                </div>
            </div>

            <nav aria-label="Navegación principal" class="flex flex-wrap items-center gap-4 text-sm font-medium">
                <a href="{{ url('/') }}" class="rounded px-2 py-1 text-slate-800 hover:text-blue-800">Estado</a>

                @auth
                    <a href="{{ route('projects.index') }}" class="rounded px-2 py-1 text-slate-800 hover:text-blue-800">Proyectos</a>
                    <a href="{{ route('lessons.organizational') }}" class="rounded px-2 py-1 text-slate-800 hover:text-blue-800">Lecciones</a>

                    @if (auth()->user()->isSuperadmin())
                        <a href="{{ route('cmi.portfolio') }}" class="rounded px-2 py-1 text-slate-800 hover:text-blue-800">CMI Portafolio</a>
                        <a href="{{ route('admin.cmi.thresholds.edit') }}" class="rounded px-2 py-1 text-slate-800 hover:text-blue-800">Umbrales CMI</a>
                        <a href="{{ route('admin.phases.index') }}" class="rounded px-2 py-1 text-slate-800 hover:text-blue-800">Fases PMBOK</a>
                        <a href="{{ route('admin.users.index') }}" class="rounded px-2 py-1 text-slate-800 hover:text-blue-800">Usuarios</a>
                        <a href="{{ route('admin.audit.index') }}" class="rounded px-2 py-1 text-slate-800 hover:text-blue-800">Auditoría</a>
                    @endif

                    <span class="text-xs text-slate-600">{{ auth()->user()->name }}</span>

                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="rounded-md border border-slate-300 px-3 py-1 text-xs font-semibold text-slate-800 hover:bg-slate-100">
                            Cerrar sesión
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="rounded-md bg-blue-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-900">
                        Iniciar sesión
                    </a>
                @endauth
            </nav>
        </div>
    </header>

    <main id="contenido-principal" tabindex="-1" class="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:px-6 lg:px-8">
        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-4 text-xs text-slate-600 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <p>Gestor de Proyectos de Software · UTPL</p>
            <p>Versión {{ config('app.version', '0.1.0') }}</p>
        </div>
    </footer>
</body>
</html>
