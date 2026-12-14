@extends('layouts.app')

@section('title', 'Registros de cosecha · Asignaciones')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.24em] text-green-700">Consolidado</p>
            <h1 class="text-2xl font-black tracking-tight text-slate-900">Registros de cosecha</h1>
            <p class="mt-1 text-sm text-slate-500">
                Consulta los registros enviados por supervisores y los completados en báscula.
            </p>
        </div>

        @if (auth()->user()->isAdmin())
            <a href="{{ route('admin.usuarios.index') }}"
               class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-slate-800">
                Gestionar usuarios
            </a>
        @endif
    </div>

    {{-- Filtros --}}
    <form method="GET" action="{{ route('admin.index') }}"
          class="mb-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="fecha_desde" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Desde</label>
                <input id="fecha_desde" name="fecha_desde" type="date" value="{{ request('fecha_desde') }}"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
            </div>

            <div>
                <label for="fecha_hasta" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Hasta</label>
                <input id="fecha_hasta" name="fecha_hasta" type="date" value="{{ request('fecha_hasta') }}"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
            </div>

            <div>
                <label for="numero_lote" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Lote</label>
                <input id="numero_lote" name="numero_lote" type="text" value="{{ request('numero_lote') }}" placeholder="Todos"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
            </div>

            <div>
                <label for="numero_cuadrilla" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Cuadrilla</label>
                <input id="numero_cuadrilla" name="numero_cuadrilla" type="text" value="{{ request('numero_cuadrilla') }}" placeholder="Todas"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
            </div>

            <div>
                <label for="estado" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Estado</label>
                <select id="estado" name="estado"
                        class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
                    <option value="">Todos</option>
                    <option value="pendiente" @selected(request('estado') === 'pendiente')>Pendiente de báscula</option>
                    <option value="completado" @selected(request('estado') === 'completado')>Completado</option>
                </select>
            </div>

            <div>
                <label for="supervisor_id" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Supervisor</label>
                <select id="supervisor_id" name="supervisor_id"
                        class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
                    <option value="">Todos</option>
                    @foreach ($supervisores as $supervisor)
                        <option value="{{ $supervisor->id }}" @selected((string) request('supervisor_id') === (string) $supervisor->id)>
                            {{ $supervisor->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="conductor_id" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Conductor</label>
                <select id="conductor_id" name="conductor_id"
                        class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
                    <option value="">Todos</option>
                    @foreach ($conductores as $conductor)
                        <option value="{{ $conductor->id }}" @selected((string) request('conductor_id') === (string) $conductor->id)>
                            {{ $conductor->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="por_pagina" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Registros por página</label>
                <select id="por_pagina" name="por_pagina"
                        class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
                    @foreach ([15, 30, 50, 100] as $opcion)
                        <option value="{{ $opcion }}" @selected((int) $porPagina === $opcion)>{{ $opcion }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-2">
            <button type="submit"
                    class="rounded-xl bg-green-800 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-green-900">
                Filtrar
            </button>
            <a href="{{ route('admin.index') }}"
               class="rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                Limpiar filtros
            </a>
        </div>
    </form>

    {{-- Totales --}}
    <div class="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Registros</p>
            <p class="mt-1 text-2xl font-black text-slate-900">{{ number_format((int) ($totales->total_registros ?? 0), 0, ',', '.') }}</p>
            <p class="mt-0.5 text-xs text-slate-400">{{ $registros->total() }} encontrados · página {{ $registros->currentPage() }} de {{ $registros->lastPage() }}</p>
        </div>
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 shadow-sm">
            <p class="text-[10px] font-bold uppercase tracking-wider text-amber-700">Pendientes</p>
            <p class="mt-1 text-2xl font-black text-amber-900">{{ number_format((int) ($totales->pendientes_total ?? 0), 0, ',', '.') }}</p>
            <p class="mt-0.5 text-xs text-amber-700">Esperando báscula</p>
        </div>
        <div class="rounded-2xl border border-green-200 bg-green-50 p-4 shadow-sm">
            <p class="text-[10px] font-bold uppercase tracking-wider text-green-700">Completados</p>
            <p class="mt-1 text-2xl font-black text-green-900">{{ number_format((int) ($totales->completados_total ?? 0), 0, ',', '.') }}</p>
            <p class="mt-0.5 text-xs text-green-700">Registrados en báscula</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Racimos</p>
            <p class="mt-1 text-2xl font-black text-slate-900">{{ number_format((int) ($totales->racimos_total ?? 0), 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Timbos</p>
            <p class="mt-1 text-2xl font-black text-slate-900">{{ number_format((int) ($totales->timbos_total ?? 0), 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Peso total (kg)</p>
            <p class="mt-1 text-2xl font-black text-slate-900">{{ number_format((float) ($totales->peso_total ?? 0), 2, ',', '.') }}</p>
        </div>
    </div>

    {{-- Resumen agrupado por supervisor --}}
    @if ($resumenSupervisores->isNotEmpty())
        <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-green-700">Resumen</p>
                    <h2 class="text-lg font-black text-slate-900">Registros agrupados por supervisor</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Totales de todos los filtros activos. Un supervisor puede tener muchas asignaciones en el mismo día.
                    </p>
                </div>
                <p class="text-xs text-slate-400">Mostrando {{ $registros->count() }} de {{ $registros->total() }} en esta página</p>
            </div>

            <div class="mt-4 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($resumenSupervisores as $grupo)
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-sm font-black text-slate-900">{{ $nombresSupervisores[$grupo->supervisor_id] ?? 'Supervisor N/D' }}</p>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ number_format((int) $grupo->total_registros, 0, ',', '.') }} asignación(es)
                        </p>

                        <div class="mt-3 flex flex-wrap gap-1.5 text-[10px] font-bold uppercase tracking-wider">
                            <span class="rounded-full bg-amber-100 px-2.5 py-1 text-amber-800 ring-1 ring-amber-200">
                                Pendientes {{ number_format((int) $grupo->pendientes_total, 0, ',', '.') }}
                            </span>
                            <span class="rounded-full bg-green-100 px-2.5 py-1 text-green-800 ring-1 ring-green-200">
                                Completados {{ number_format((int) $grupo->completados_total, 0, ',', '.') }}
                            </span>
                        </div>

                        <div class="mt-3 grid grid-cols-3 gap-2 text-xs">
                            <div class="rounded-lg bg-white px-2.5 py-2 ring-1 ring-slate-200">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Racimos</p>
                                <p class="mt-0.5 font-black text-slate-900">{{ number_format((int) $grupo->racimos_total, 0, ',', '.') }}</p>
                            </div>
                            <div class="rounded-lg bg-white px-2.5 py-2 ring-1 ring-slate-200">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Timbos</p>
                                <p class="mt-0.5 font-black text-slate-900">{{ number_format((int) $grupo->timbos_total, 0, ',', '.') }}</p>
                            </div>
                            <div class="rounded-lg bg-white px-2.5 py-2 ring-1 ring-slate-200">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Peso (kg)</p>
                                <p class="mt-0.5 font-black text-slate-900">{{ number_format((float) $grupo->peso_total, 2, ',', '.') }}</p>
                            </div>
                        </div>

                        @php
                            $filtrosSupervisor = request()->query();
                            unset($filtrosSupervisor['estado'], $filtrosSupervisor['page']);
                        @endphp
                        <a href="{{ route('admin.index', array_merge($filtrosSupervisor, ['supervisor_id' => $grupo->supervisor_id, 'por_pagina' => 100])) }}"
                           class="mt-3 inline-flex w-full items-center justify-center rounded-lg bg-slate-900 px-3 py-2 text-xs font-bold text-white transition hover:bg-slate-800">
                            Ver sus registros
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Tabla --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="whitespace-nowrap px-4 py-3">Fecha supervisor</th>
                        <th class="whitespace-nowrap px-4 py-3">Estado</th>
                        <th class="whitespace-nowrap px-4 py-3">Lote / Cuadrilla</th>
                        <th class="whitespace-nowrap px-4 py-3">Supervisor</th>
                        <th class="whitespace-nowrap px-4 py-3">Conductor</th>
                        <th class="whitespace-nowrap px-4 py-3">Tipo</th>
                        <th class="whitespace-nowrap px-4 py-3 text-right">Racimos</th>
                        <th class="whitespace-nowrap px-4 py-3 text-right">Timbos</th>
                        <th class="whitespace-nowrap px-4 py-3 text-right">Peso (kg)</th>
                        <th class="whitespace-nowrap px-4 py-3 text-center">Cortadores</th>
                        <th class="whitespace-nowrap px-4 py-3 text-right">Detalle</th>
                    </tr>
                </thead>

                @php
                    $gruposPagina = $registros->getCollection()->groupBy(function ($registro) {
                        return $registro->supervisor_id.'|'.(optional($registro->fecha_hora_supervisor)->format('Y-m-d') ?? 'sin-fecha');
                    });
                @endphp

                @forelse ($gruposPagina as $grupo)
                    @php
                        $primero = $grupo->first();
                        $fechaGrupo = optional($primero->fecha_hora_supervisor)->format('d/m/Y') ?? 'Sin fecha';
                        $pendientesGrupo = $grupo->whereNull('fecha_hora_conductor')->count();
                        $completadosGrupo = $grupo->whereNotNull('fecha_hora_conductor')->count();
                        $racimosGrupo = $grupo->sum(fn ($item) => (int) ($item->numero_racimos ?? 0));
                        $timbosGrupo = $grupo->sum(fn ($item) => (int) ($item->numero_timbos ?? 0));
                        $pesoGrupo = $grupo->sum(fn ($item) => (float) ($item->peso ?? 0));
                    @endphp

                    <tbody class="bg-slate-100/80">
                        <tr>
                            <td colspan="11" class="px-4 py-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <p class="text-xs font-black uppercase tracking-wider text-slate-700">
                                            {{ $primero->supervisor?->name ?? 'Supervisor N/D' }}
                                            <span class="font-normal text-slate-400">· {{ $fechaGrupo }}</span>
                                        </p>
                                        <p class="text-[11px] text-slate-500">
                                            {{ $grupo->count() }} asignación(es) en esta página
                                        </p>
                                    </div>
                                    <div class="flex flex-wrap gap-1.5 text-[10px] font-bold uppercase tracking-wider">
                                        <span class="rounded-full bg-amber-100 px-2.5 py-1 text-amber-800 ring-1 ring-amber-200">
                                            Pendientes {{ $pendientesGrupo }}
                                        </span>
                                        <span class="rounded-full bg-green-100 px-2.5 py-1 text-green-800 ring-1 ring-green-200">
                                            Completados {{ $completadosGrupo }}
                                        </span>
                                        <span class="rounded-full bg-white px-2.5 py-1 text-slate-600 ring-1 ring-slate-200">
                                            Racimos {{ number_format($racimosGrupo, 0, ',', '.') }}
                                        </span>
                                        <span class="rounded-full bg-white px-2.5 py-1 text-slate-600 ring-1 ring-slate-200">
                                            Timbos {{ number_format($timbosGrupo, 0, ',', '.') }}
                                        </span>
                                        <span class="rounded-full bg-white px-2.5 py-1 text-slate-600 ring-1 ring-slate-200">
                                            Peso {{ number_format($pesoGrupo, 2, ',', '.') }} kg
                                        </span>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </tbody>

                    @foreach ($grupo as $registro)
                        <tbody x-data="{ detalle: false }" class="divide-y divide-slate-100">
                            <tr class="align-top transition hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">
                                    {{ optional($registro->fecha_hora_supervisor)->format('d/m/Y H:i') ?? '—' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    @if ($registro->fecha_hora_conductor)
                                        <span class="inline-flex rounded-full bg-green-100 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-green-800 ring-1 ring-green-200">
                                            Completado
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-amber-800 ring-1 ring-amber-200">
                                            Pendiente
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-bold text-slate-900">Lote {{ $registro->numero_lote }}</p>
                                    <p class="text-xs text-slate-500">Cuadrilla {{ $registro->numero_cuadrilla }}</p>
                                    <p class="mt-1 break-all font-mono text-[10px] text-slate-400">{{ $registro->batch_uuid }}</p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <p class="font-semibold text-slate-800">{{ $registro->supervisor?->name ?? 'N/D' }}</p>
                                    <p class="text-xs text-slate-400">ID {{ $registro->supervisor_id }}</p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    @if ($registro->conductor_id)
                                        <p class="font-semibold text-slate-800">{{ $registro->conductor?->name ?? 'N/D' }}</p>
                                        <p class="text-xs text-slate-400">ID {{ $registro->conductor_id }}</p>
                                    @else
                                        <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-700 ring-1 ring-amber-200">
                                            Pendiente
                                        </span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    @if ($registro->tipo === 'timbo')
                                        <span class="inline-flex rounded-full bg-purple-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-purple-700 ring-1 ring-purple-200">
                                            Por timbos
                                        </span>
                                    @elseif ($registro->tipo === 'malla')
                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-600 ring-1 ring-slate-200">
                                            Por malla
                                        </span>
                                    @else
                                        <span class="font-normal text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-bold text-slate-900">
                                    @if (! is_null($registro->numero_racimos))
                                        {{ number_format((int) $registro->numero_racimos, 0, ',', '.') }}
                                    @else
                                        <span class="font-normal text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-bold text-slate-900">
                                    @if (! is_null($registro->numero_timbos))
                                        {{ number_format((int) $registro->numero_timbos, 0, ',', '.') }}
                                    @else
                                        <span class="font-normal text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-bold text-slate-900">
                                    @if (! is_null($registro->peso))
                                        {{ number_format((float) $registro->peso, 2, ',', '.') }}
                                    @else
                                        <span class="font-normal text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-center">
                                    <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700">
                                        {{ count($registro->cedulas_cortadores ?? []) }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <button type="button" @click="detalle = !detalle"
                                            class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50"
                                            x-text="detalle ? 'Ocultar' : 'Ver'">
                                    </button>
                                </td>
                            </tr>

                            <tr x-show="detalle" x-cloak class="bg-slate-50">
                                <td colspan="11" class="px-4 py-4">
                                    <div class="grid gap-4 lg:grid-cols-3">
                                        <div class="lg:col-span-2">
                                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                                Cédulas de cortadores ({{ count($registro->cedulas_cortadores ?? []) }})
                                            </p>
                                            <div class="mt-2 flex flex-wrap gap-1.5">
                                                @forelse ($registro->cedulas_cortadores ?? [] as $cedula)
                                                    <span class="rounded-full bg-white px-2.5 py-1 text-xs font-bold text-slate-700 ring-1 ring-slate-200">
                                                        {{ $cedula }}
                                                    </span>
                                                @empty
                                                    <span class="text-xs text-slate-400">Sin cédulas registradas.</span>
                                                @endforelse
                                            </div>
                                        </div>

                                        <div class="space-y-1 text-xs text-slate-600">
                                            <p>
                                                <span class="font-bold text-slate-800">Estado:</span>
                                                @if ($registro->fecha_hora_conductor)
                                                    <span class="font-bold text-green-700">Completado en báscula</span>
                                                @else
                                                    <span class="font-bold text-amber-700">Pendiente de báscula</span>
                                                @endif
                                            </p>
                                            <p><span class="font-bold text-slate-800">Código único:</span> <span class="break-all font-mono">{{ $registro->batch_uuid }}</span></p>
                                            <p>
                                                <span class="font-bold text-slate-800">Tipo de registro:</span>
                                                {{ $registro->tipo === 'timbo' ? 'Por timbos' : ($registro->tipo === 'malla' ? 'Por malla' : '—') }}
                                                @if ($registro->tipo === 'timbo' && ! is_null($registro->numero_timbos))
                                                    ({{ number_format((int) $registro->numero_timbos, 0, ',', '.') }} timbos)
                                                @endif
                                            </p>
                                            <p><span class="font-bold text-slate-800">Corte supervisor:</span> {{ optional($registro->fecha_hora_supervisor)->format('d/m/Y H:i:s') ?? '—' }}</p>
                                            <p><span class="font-bold text-slate-800">Registro conductor:</span> {{ optional($registro->fecha_hora_conductor)->format('d/m/Y H:i:s') ?? '—' }}</p>
                                            @if ($registro->placa)
                                                <p><span class="font-bold text-slate-800">Placa:</span> {{ $registro->placa }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    @endforeach
                @empty
                    <tbody>
                        <tr>
                            <td colspan="11" class="px-4 py-14 text-center">
                                <p class="text-4xl">📭</p>
                                <p class="mt-3 font-bold text-slate-700">No hay registros con los filtros actuales.</p>
                                <p class="mt-1 text-sm text-slate-500">Los registros aparecerán aquí cuando el supervisor los envíe o cuando se procesen en báscula.</p>
                            </td>
                        </tr>
                    </tbody>
                @endforelse
            </table>
        </div>

        @if ($registros->hasPages())
            <div class="border-t border-slate-200 bg-white px-4 py-3">
                {{ $registros->links() }}
            </div>
        @endif
    </div>
@endsection
