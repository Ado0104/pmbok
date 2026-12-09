@extends('layouts.app')

@section('title', 'Proyectos · ' . config('app.name'))

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    {{ $isSuperadmin ? 'Portafolio de proyectos' : 'Mis proyectos asignados' }}
                </h1>
                <p class="mt-1 text-sm text-slate-600">
                    {{ $isSuperadmin ? 'Vista global de la PMO en modo lectura.' : 'Solo visualizas los proyectos bajo tu responsabilidad.' }}
                </p>
            </div>
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
            @if ($projects->isEmpty())
                <div class="p-8 text-center">
                    <p class="text-sm font-medium text-slate-900">No hay proyectos disponibles para tu cuenta.</p>
                    <p class="mt-1 text-sm text-slate-600">
                        {{ $isSuperadmin ? 'El alta de proyectos estará disponible en la siguiente iteración del portafolio.' : 'Cuando el líder de la PMO te asigne un proyecto aparecerá aquí.' }}
                    </p>
                </div>
            @else
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-700">
                        <tr>
                            <th scope="col" class="px-4 py-3">Código</th>
                            <th scope="col" class="px-4 py-3">Nombre</th>
                            <th scope="col" class="px-4 py-3">Fase actual</th>
                            <th scope="col" class="px-4 py-3">Estado</th>
                            <th scope="col" class="px-4 py-3 text-right">Detalle</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($projects as $project)
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-800">{{ $project->code }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $project->name }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $project->current_phase->label() }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $project->status->label() }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('projects.show', $project) }}" class="font-medium text-blue-800 underline hover:text-blue-900">
                                        Abrir proyecto
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <div>
            {{ $projects->links() }}
        </div>
    </div>
@endsection
