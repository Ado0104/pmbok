@extends('layouts.app')

@section('title', 'Configuración de fases · ' . config('app.name'))

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Configuración de fases y entregables</h1>
            <p class="mt-1 text-sm text-slate-600">
                Define los entregables obligatorios de cada fase y su alineación con los 8 dominios de desempeño del PMBOK 7.
            </p>
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-sm text-emerald-900" role="status">
                {{ session('status') }}
            </div>
        @endif

        <div class="space-y-4">
            @foreach ($templates as $template)
                <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide text-blue-800">Fase {{ $template->order }} de 5</p>
                            <h2 class="text-lg font-semibold text-slate-900">{{ $template->name }}</h2>
                        </div>
                        <a href="{{ route('admin.phases.edit', $template->phase) }}" class="inline-flex self-start rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50">
                            Configurar entregables
                        </a>
                    </div>

                    <ul class="mt-4 divide-y divide-slate-200">
                        @foreach ($template->deliverables as $deliverable)
                            <li class="py-3 flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <p class="text-sm font-medium text-slate-900">
                                        <span class="font-mono text-xs text-slate-600">{{ $deliverable['code'] }}</span>
                                        · {{ $deliverable['title'] }}
                                    </p>
                                    <p class="text-xs text-slate-600">{{ $deliverable['description'] }}</p>
                                    <p class="mt-1 text-xs text-blue-900">
                                        Dominios PMBOK 7:
                                        {{ collect($deliverable['pmbok_domains'])->map(fn ($d) => $domainLabels[$d] ?? $d)->implode(', ') }}
                                    </p>
                                </div>
                                <span class="inline-flex self-start rounded-full px-2.5 py-0.5 text-xs font-semibold {{ ($deliverable['required'] ?? false) ? 'bg-amber-100 text-amber-900' : 'bg-slate-100 text-slate-700' }}">
                                    {{ ($deliverable['required'] ?? false) ? 'Obligatorio' : 'Opcional' }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    </div>
@endsection
