@extends('layouts.app')

@section('title', 'Editar fase ' . $template->name . ' · ' . config('app.name'))

@section('content')
    <div class="space-y-6">
        <div>
            <p class="text-xs font-bold uppercase tracking-wide text-blue-800">Fase {{ $template->order }} de 5</p>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Entregables de {{ $template->name }}</h1>
            <p class="mt-1 text-sm text-slate-600">
                Los cambios aplicarán a nuevos proyectos sin alterar el historial de proyectos existentes.
            </p>
        </div>

        @if ($errors->any())
            <div class="rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-900" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        @php
            $rows = old('deliverables', $template->deliverables);
        @endphp

        <form method="POST" action="{{ route('admin.phases.update', $template->phase) }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div id="deliverables-list" class="space-y-4">
                @foreach ($rows as $index => $item)
                    <fieldset class="deliverable-row rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <legend class="px-2 text-xs font-semibold uppercase tracking-wide text-slate-700">
                            Entregable #{{ $index + 1 }}
                        </legend>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div>
                                <label for="del-code-{{ $index }}" class="block text-xs font-semibold text-slate-800">Código</label>
                                <input id="del-code-{{ $index }}" name="deliverables[{{ $index }}][code]" type="text" value="{{ $item['code'] ?? '' }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div class="sm:col-span-2">
                                <label for="del-title-{{ $index }}" class="block text-xs font-semibold text-slate-800">Título</label>
                                <input id="del-title-{{ $index }}" name="deliverables[{{ $index }}][title]" type="text" value="{{ $item['title'] ?? '' }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                        </div>

                        <div class="mt-3">
                            <label for="del-desc-{{ $index }}" class="block text-xs font-semibold text-slate-800">Descripción</label>
                            <input id="del-desc-{{ $index }}" name="deliverables[{{ $index }}][description]" type="text" value="{{ $item['description'] ?? '' }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>

                        <div class="mt-4">
                            <p class="text-xs font-semibold text-slate-800">Dominios PMBOK 7</p>
                            <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-4">
                                @foreach ($domains as $domain)
                                    <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                                        <input
                                            type="checkbox"
                                            name="deliverables[{{ $index }}][pmbok_domains][]"
                                            value="{{ $domain->value }}"
                                            @checked(in_array($domain->value, $item['pmbok_domains'] ?? [], true))
                                            class="h-4 w-4 rounded border-slate-300 text-blue-800"
                                        >
                                        {{ $domain->label() }}
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3">
                            <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-800">
                                <input type="hidden" name="deliverables[{{ $index }}][required]" value="0">
                                <input
                                    type="checkbox"
                                    name="deliverables[{{ $index }}][required]"
                                    value="1"
                                    @checked(filter_var($item['required'] ?? false, FILTER_VALIDATE_BOOL))
                                    class="h-4 w-4 rounded border-slate-300 text-blue-800"
                                >
                                Obligatorio para avanzar de fase
                            </label>
                            <button type="button" class="remove-deliverable text-xs font-semibold text-red-700 underline hover:text-red-900">
                                Quitar
                            </button>
                        </div>
                    </fieldset>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <button type="button" id="add-deliverable" class="rounded-lg border border-blue-800 px-4 py-2 text-sm font-semibold text-blue-800 hover:bg-blue-50">
                    + Agregar entregable
                </button>
                <div class="flex items-center gap-3">
                    <a href="{{ route('admin.phases.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Cancelar
                    </a>
                    <button type="submit" class="rounded-lg bg-blue-800 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-900">
                        Guardar configuración
                    </button>
                </div>
            </div>
        </form>
    </div>

    <script>
        (() => {
            const list = document.getElementById('deliverables-list');
            const addBtn = document.getElementById('add-deliverable');
            if (!list || !addBtn) return;

            list.addEventListener('click', (e) => {
                if (e.target.classList.contains('remove-deliverable') && list.querySelectorAll('.deliverable-row').length > 1) {
                    e.target.closest('.deliverable-row').remove();
                }
            });

            addBtn.addEventListener('click', () => {
                const rows = list.querySelectorAll('.deliverable-row');
                const idx = Date.now();
                const clone = rows[0].cloneNode(true);
                clone.querySelector('legend').textContent = 'Nuevo entregable';
                clone.querySelectorAll('input').forEach((input) => {
                    input.name = input.name.replace(/\[\d+\]/, `[${idx}]`);
                    if (input.type === 'checkbox') {
                        input.checked = input.name.endsWith('[required]');
                    } else if (input.type !== 'hidden') {
                        input.value = '';
                    }
                });
                list.appendChild(clone);
            });
        })();
    </script>
@endsection
