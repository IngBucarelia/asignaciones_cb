@extends('layouts.app')
@section('title', 'Registros de cosecha · Asignaciones')
@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.24em] text-green-700">Consolidado para copiar</p>
            <h1 class="text-2xl font-black tracking-tight text-slate-900">Registros por carro (placa)</h1>
            <p class="mt-1 text-sm text-slate-500">Cada carro lleva ~30 tarjetas NFC. Aquí van juntas, en orden, listas para copiar y pegar en el otro sistema.</p>
        </div>
        @if (auth()->user()->isAdmin())
            <a href="{{ route('admin.usuarios.index') }}" class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-slate-800">Gestionar usuarios</a>
        @endif
    </div>

    {{-- Guía rápida --}}
    <div class="mb-6 grid gap-3 md:grid-cols-3">
        <div class="flex gap-3 rounded-2xl border border-green-200 bg-green-50 p-4">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-green-700 text-sm font-black text-white">1</span>
            <p class="text-xs leading-relaxed text-green-950"><strong class="block text-sm">Busca la placa del carro</strong>Usa el filtro «Placa» o las tarjetas de resumen de abajo.</p>
        </div>
        <div class="flex gap-3 rounded-2xl border border-slate-200 bg-white p-4">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-900 text-sm font-black text-white">2</span>
            <p class="text-xs leading-relaxed text-slate-600"><strong class="block text-sm text-slate-900">Lee las tarjetas en orden #1, #2, #3…</strong>La numeración de la izquierda es el orden en que van pegadas las tarjetas de ese carro.</p>
        </div>
        <div class="flex gap-3 rounded-2xl border border-slate-200 bg-white p-4">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-900 text-sm font-black text-white">3</span>
            <p class="text-xs leading-relaxed text-slate-600"><strong class="block text-sm text-slate-900">Copia TODO el carro con 1 clic</strong>Usa el botón verde del carro y pega (Ctrl+V) en el otro sistema. No copies arrastrando el mouse: se puede saltar una fila.</p>
        </div>
    </div>

    {{-- Filtros --}}
    <form method="GET" action="{{ route('admin.index') }}" class="mb-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="placa" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">🚛 Placa del carro</label>
                <input id="placa" name="placa" type="text" value="{{ request('placa') }}" placeholder="Ej: ABC123" class="w-full rounded-xl border-2 border-green-700 bg-green-50 px-3 py-2.5 text-sm font-bold uppercase outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
            </div>
            <div>
                <label for="fecha_desde" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Desde</label>
                <input id="fecha_desde" name="fecha_desde" type="date" value="{{ request('fecha_desde') }}" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
            </div>
            <div>
                <label for="fecha_hasta" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Hasta</label>
                <input id="fecha_hasta" name="fecha_hasta" type="date" value="{{ request('fecha_hasta') }}" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
            </div>
            <div>
                <label for="numero_lote" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Lote</label>
                <input id="numero_lote" name="numero_lote" type="text" value="{{ request('numero_lote') }}" placeholder="Todos" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
            </div>
            <div>
                <label for="numero_cuadrilla" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Cuadrilla</label>
                <input id="numero_cuadrilla" name="numero_cuadrilla" type="text" value="{{ request('numero_cuadrilla') }}" placeholder="Todas" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
            </div>
            <div>
                <label for="estado" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Estado</label>
                <select id="estado" name="estado" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
                    <option value="">Todos</option>
                    <option value="pendiente" @selected(request('estado') === 'pendiente')>Pendiente de báscula</option>
                    <option value="completado" @selected(request('estado') === 'completado')>Completado</option>
                </select>
            </div>
            <div>
                <label for="supervisor_id" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Supervisor</label>
                <select id="supervisor_id" name="supervisor_id" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
                    <option value="">Todos</option>
                    @foreach ($supervisores as $supervisor)
                        <option value="{{ $supervisor->id }}" @selected((string) request('supervisor_id') === (string) $supervisor->id)>{{ $supervisor->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="conductor_id" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Conductor</label>
                <select id="conductor_id" name="conductor_id" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
                    <option value="">Todos</option>
                    @foreach ($conductores as $conductor)
                        <option value="{{ $conductor->id }}" @selected((string) request('conductor_id') === (string) $conductor->id)>{{ $conductor->name }}@if ($conductor->placa) — {{ $conductor->placa }}@endif</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="por_pagina" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Tarjetas por página</label>
                <select id="por_pagina" name="por_pagina" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
                    @foreach ([30, 50, 100, 200] as $opcion)
                        <option value="{{ $opcion }}" @selected((int) $porPagina === $opcion)>{{ $opcion }}@if ($opcion === 100) (recomendado: carro completo)@endif</option>
                    @endforeach
                </select>
                <p class="mt-1 text-[11px] text-slate-400">Un carro ≈ 30 tarjetas. Con 100 ves varios carros completos sin partirlos entre páginas.</p>
            </div>
        </div>
        <div class="mt-4 flex flex-wrap items-center gap-2">
            <button type="submit" class="rounded-xl bg-green-800 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-green-900">Filtrar</button>
            <a href="{{ route('admin.index') }}" class="rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Limpiar filtros</a>
        </div>
    </form>

    {{-- Totales --}}
    <div class="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Tarjetas (registros)</p>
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

    {{-- Resumen por carro (placa) --}}
    @if (!empty($resumenPlacas) && $resumenPlacas->isNotEmpty())
        <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-green-700">Ir directo a un carro</p>
            <h2 class="text-lg font-black text-slate-900">Carros en estos filtros</h2>
            <p class="mt-1 text-xs text-slate-500">Toca un carro para ver solo sus tarjetas, completas y en orden. Los totales son de todos los filtros, no solo de esta página.</p>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($resumenPlacas as $grupoPlaca)
                    @php $placaResumen = strtoupper(trim((string) ($grupoPlaca->placa ?? ''))); $sinPlaca = $placaResumen === ''; @endphp
                    <a href="{{ $sinPlaca ? '#sin-placa' : route('admin.index', array_merge(request()->query(), ['placa' => $placaResumen, 'por_pagina' => 100, 'page' => 1])) }}"
                       class="rounded-xl border {{ $sinPlaca ? 'border-amber-300 bg-amber-50' : 'border-slate-200 bg-slate-50 hover:border-green-600' }} p-4 transition">
                        <p class="flex items-center justify-between gap-2">
                            <span class="rounded-md border-2 {{ $sinPlaca ? 'border-amber-600 text-amber-800' : 'border-slate-900 text-slate-900' }} bg-white px-2.5 py-1 font-mono text-base font-black tracking-widest">{{ $sinPlaca ? 'SIN PLACA' : $placaResumen }}</span>
                            <span class="text-xs font-bold text-slate-500">{{ number_format((int) $grupoPlaca->total_registros, 0, ',', '.') }} tarjetas</span>
                        </p>
                        <p class="mt-2 text-xs text-slate-500">{{ number_format((int) $grupoPlaca->completados_total, 0, ',', '.') }} completadas · {{ number_format((int) $grupoPlaca->pendientes_total, 0, ',', '.') }} pendientes</p>
                        <div class="mt-3 grid grid-cols-3 gap-2 text-center text-xs">
                            <div class="rounded-lg bg-white px-2 py-2 ring-1 ring-slate-200"><p class="text-[9px] font-bold uppercase text-slate-400">Racimos</p><p class="font-black">{{ number_format((int) $grupoPlaca->racimos_total, 0, ',', '.') }}</p></div>
                            <div class="rounded-lg bg-white px-2 py-2 ring-1 ring-slate-200"><p class="text-[9px] font-bold uppercase text-slate-400">Timbos</p><p class="font-black">{{ number_format((int) $grupoPlaca->timbos_total, 0, ',', '.') }}</p></div>
                            <div class="rounded-lg bg-white px-2 py-2 ring-1 ring-slate-200"><p class="text-[9px] font-bold uppercase text-slate-400">Peso kg</p><p class="font-black">{{ number_format((float) $grupoPlaca->peso_total, 2, ',', '.') }}</p></div>
                        </div>
                        <p class="mt-3 text-xs font-bold {{ $sinPlaca ? 'text-amber-800' : 'text-green-800' }}">{{ $sinPlaca ? 'Ver pendientes sin carro →' : 'Ver y copiar este carro →' }}</p>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Carros: tarjetas agrupadas por placa, en orden de lectura --}}
    @php
        $placaDe = fn ($r) => strtoupper(trim((string) ($r->placa ?: optional($r->conductor)->placa ?: ''))) ?: null;
        $gruposPagina = $registros->getCollection()
            ->sort(fn ($a, $b) => (($a->fecha_hora_supervisor <=> $b->fecha_hora_supervisor) ?: ($a->id <=> $b->id)))
            ->groupBy(fn ($r) => ($placaDe($r) ?? 'SIN-PLACA').'|'.(optional($r->fecha_hora_supervisor)->format('Y-m-d') ?? 'sin-fecha'));
    @endphp

    @php $sinPlacaAnchorDado = false; @endphp
    @forelse ($gruposPagina as $claveGrupo => $grupo)
        @php
            [$placaGrupo, $fechaGrupoIso] = array_pad(explode('|', $claveGrupo, 2), 2, 'sin-fecha');
            $sinPlacaGrupo = $placaGrupo === 'SIN-PLACA';
            $items = $grupo->values()->sort(fn ($a, $b) => (($a->fecha_hora_supervisor <=> $b->fecha_hora_supervisor) ?: ($a->id <=> $b->id)));
            $fechaGrupo = \Carbon\Carbon::parse($fechaGrupoIso === 'sin-fecha' ? '2000-01-01' : $fechaGrupoIso)->format('d/m/Y');
            $conductoresGrupo = $items->map(fn ($i) => $i->conductor?->name)->filter()->unique()->implode(', ');
            $supervisoresGrupo = $items->map(fn ($i) => $i->supervisor?->name)->filter()->unique()->implode(', ');
            $anchorGrupo = $sinPlacaGrupo
                ? ($sinPlacaAnchorDado ? 'sin-placa-'.$fechaGrupoIso : 'sin-placa')
                : 'placa-'.preg_replace('/[^A-Za-z0-9]+/', '-', $placaGrupo).'-'.$fechaGrupoIso;
            if ($sinPlacaGrupo) { $sinPlacaAnchorDado = true; }
        @endphp

        <section id="{{ $anchorGrupo }}" class="mb-6 scroll-mt-4 overflow-hidden rounded-2xl border {{ $sinPlacaGrupo ? 'border-amber-300' : 'border-slate-300' }} bg-white shadow-sm">
            <header class="flex flex-wrap items-center gap-3 px-4 py-4 {{ $sinPlacaGrupo ? 'bg-amber-100' : 'bg-slate-900 text-white' }}">
                <div class="flex items-center gap-3">
                    <span class="text-3xl">{{ $sinPlacaGrupo ? '⚠️' : '🚛' }}</span>
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-widest {{ $sinPlacaGrupo ? 'text-amber-800' : 'text-green-300' }}">{{ $sinPlacaGrupo ? 'Aún sin placa · no es un carro' : 'Carro · placa' }}</p>
                        <p class="font-mono text-2xl font-black tracking-widest {{ $sinPlacaGrupo ? 'text-amber-900' : 'text-white' }}">{{ $sinPlacaGrupo ? 'SIN PLACA' : $placaGrupo }}</p>
                    </div>
                </div>
                <div class="min-w-0 flex-1 text-xs leading-relaxed {{ $sinPlacaGrupo ? 'text-amber-900' : 'text-slate-200' }}">
                    <p><strong>{{ $fechaGrupo }}</strong> · <strong>{{ $items->count() }} tarjeta(s) NFC</strong> · #1 a #{{ $items->count() }} en orden de lectura{{ $conductoresGrupo ? ' · Conductor: '.$conductoresGrupo : '' }}{{ $supervisoresGrupo ? ' · Supervisor: '.$supervisoresGrupo : '' }}</p>
                    <p class="{{ $sinPlacaGrupo ? 'text-amber-800' : 'text-slate-400' }}">
                        {{ number_format($items->sum(fn ($i) => (int) ($i->numero_racimos ?? 0)), 0, ',', '.') }} racimos ·
                        {{ number_format($items->sum(fn ($i) => (int) ($i->numero_timbos ?? 0)), 0, ',', '.') }} timbos ·
                        {{ number_format($items->sum(fn ($i) => (float) ($i->peso ?? 0)), 2, ',', '.') }} kg ·
                        {{ $items->whereNotNull('fecha_hora_conductor')->count() }} completadas · {{ $items->whereNull('fecha_hora_conductor')->count() }} pendientes
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" onclick="copiarCarro(this, 'codigos')" class="{{ $sinPlacaGrupo ? 'bg-amber-600 hover:bg-amber-700' : 'bg-green-600 hover:bg-green-500' }} rounded-xl px-4 py-2.5 text-sm font-black text-white transition">📋 Copiar códigos NFC<br><span class="text-[10px] font-semibold text-white/80">1 código por línea, en orden #1…#{{ $items->count() }}</span></button>
                    <button type="button" onclick="copiarCarro(this, 'tabla')" class="rounded-xl px-4 py-2.5 text-sm font-bold transition ring-1 {{ $sinPlacaGrupo ? 'bg-white text-amber-900 ring-amber-400 hover:bg-amber-50' : 'bg-white/10 text-white ring-white/30 hover:bg-white/20' }}">Copiar tabla completa<br><span class="text-[10px] font-semibold opacity-70">para pegar en Excel / otra hoja (columnas)</span></button>
                </div>
            </header>

            <div class="overflow-x-auto">
                <table class="min-w-[980px] w-full text-left text-sm">
                    <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-3 py-2.5 text-center">#<br><span class="font-normal normal-case">orden</span></th>
                            <th class="px-3 py-2.5">Hora</th><th class="px-3 py-2.5">Lote</th><th class="px-3 py-2.5">Cuadrilla</th>
                            <th class="px-3 py-2.5">Tipo</th><th class="px-3 py-2.5 text-right">Racimos</th><th class="px-3 py-2.5 text-right">Timbos</th>
                            <th class="px-3 py-2.5 text-right">Peso (kg)</th><th class="px-3 py-2.5 text-center">Cortadores</th>
                            <th class="px-3 py-2.5">Estado</th><th class="px-3 py-2.5">Código NFC (tarjeta)</th><th class="px-3 py-2.5 text-right">Detalle</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                    @foreach ($items as $indice => $registro)
                        <tr data-fila data-uuid="{{ $registro->batch_uuid }}" class="{{ $indice % 2 ? 'bg-slate-50/70' : 'bg-white' }} hover:bg-green-50/60">
                            <td data-campo="#" class="px-3 py-2.5 text-center"><span class="inline-flex h-7 w-7 items-center justify-center rounded-full {{ $sinPlacaGrupo ? 'bg-amber-600' : 'bg-slate-900' }} text-xs font-black text-white">{{ $indice + 1 }}</span></td>
                            <td data-campo="Hora" class="whitespace-nowrap px-3 py-2.5 text-xs text-slate-600">{{ optional($registro->fecha_hora_supervisor)->format('H:i') ?? '—' }}</td>
                            <td data-campo="Lote" class="whitespace-nowrap px-3 py-2.5 font-bold text-slate-900">{{ $registro->numero_lote }}</td>
                            <td data-campo="Cuadrilla" class="whitespace-nowrap px-3 py-2.5 text-slate-700">{{ $registro->numero_cuadrilla }}</td>
                            <td data-campo="Tipo" class="whitespace-nowrap px-3 py-2.5 text-xs text-slate-600">{{ $registro->tipo === 'timbo' ? 'Por timbos' : ($registro->tipo === 'malla' ? 'Por malla' : '—') }}</td>
                            <td data-campo="Racimos" class="whitespace-nowrap px-3 py-2.5 text-right font-bold">{{ !is_null($registro->numero_racimos) ? number_format((int) $registro->numero_racimos, 0, ',', '.') : '—' }}</td>
                            <td data-campo="Timbos" class="whitespace-nowrap px-3 py-2.5 text-right font-bold">{{ !is_null($registro->numero_timbos) ? number_format((int) $registro->numero_timbos, 0, ',', '.') : '—' }}</td>
                            <td data-campo="Peso" class="whitespace-nowrap px-3 py-2.5 text-right font-bold">{{ !is_null($registro->peso) ? number_format((float) $registro->peso, 2, ',', '.') : '—' }}</td>
                            <td data-campo="Cortadores" class="px-3 py-2.5 text-center"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold">{{ count($registro->cedulas_cortadores ?? []) }}</span></td>
                            <td data-campo="Estado" class="whitespace-nowrap px-3 py-2.5 text-xs font-bold {{ $registro->fecha_hora_conductor ? 'text-green-700' : 'text-amber-700' }}">{{ $registro->fecha_hora_conductor ? '✓ Completado' : 'Pendiente' }}</td>
                            <td class="whitespace-nowrap px-3 py-2.5">
                                <span class="font-mono text-[11px] text-slate-500" title="{{ $registro->batch_uuid }}">{{ substr((string) $registro->batch_uuid, 0, 13) }}…</span>
                                <button type="button" onclick="copiarTexto(this.dataset.uuid, this)" data-uuid="{{ $registro->batch_uuid }}" title="Copiar código completo de esta tarjeta" class="ml-1 rounded-lg border border-slate-300 bg-white px-2 py-1 text-[11px] font-bold text-slate-600 hover:bg-slate-50">📋 Copiar</button>
                            </td>
                            <td class="whitespace-nowrap px-3 py-2.5 text-right">
                                <button type="button" onclick="var d=this.closest('tr').nextElementSibling; d.classList.toggle('hidden'); this.textContent=d.classList.contains('hidden')?'Ver':'Ocultar';" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-bold text-slate-600 hover:bg-slate-50">Ver</button>
                            </td>
                        </tr>
                        <tr class="hidden bg-green-50/50">
                            <td colspan="12" class="px-4 py-0 text-xs text-slate-600">
                                <span class="block py-2"><strong class="text-slate-800">Cortadores:</strong> {{ implode(', ', $registro->cedulas_cortadores ?? []) ?: 'Sin cédulas' }} · <strong class="text-slate-800">Código completo:</strong> <span class="break-all font-mono">{{ $registro->batch_uuid }}</span> · <strong class="text-slate-800">Supervisor:</strong> {{ $registro->supervisor?->name ?? 'N/D' }} · <strong class="text-slate-800">Conductor:</strong> {{ $registro->conductor?->name ?? 'Pendiente' }} · <strong class="text-slate-800">Báscula:</strong> {{ optional($registro->fecha_hora_conductor)->format('d/m/Y H:i:s') ?? '—' }}</span>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <p class="border-t border-slate-100 bg-slate-50 px-4 py-2 text-[11px] text-slate-400">Fin del carro {{ $sinPlacaGrupo ? 'SIN PLACA' : $placaGrupo }} · {{ $items->count() }} tarjeta(s) · último #{{ $items->count() }}. Si el otro sistema pide los códigos, usa «Copiar códigos NFC» (queda mejor que seleccionar con el mouse).</p>
        </section>
    @empty
        <div class="rounded-2xl border border-slate-200 bg-white px-4 py-14 text-center shadow-sm">
            <p class="text-4xl">📭</p>
            <p class="mt-3 font-bold text-slate-700">No hay registros con los filtros actuales.</p>
            <p class="mt-1 text-sm text-slate-500">Los registros aparecerán aquí cuando el supervisor los envíe o cuando se procesen en báscula.</p>
        </div>
    @endforelse

    @if ($registros->hasPages())
        <div class="rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
            <p class="mb-2 text-[11px] text-slate-400">Ojo: cambiar de página parte la lista. Para copiar un carro completo, filtra por su placa (arriba) en vez de paginar.</p>
            {{ $registros->links() }}
        </div>
    @endif
@endsection

@push('scripts')
<script>
    function copiarTexto(texto, boton) {
        var listo = function () {
            if (!boton) return;
            var original = boton.dataset.original || boton.innerHTML;
            boton.dataset.original = original;
            boton.innerHTML = '¡Copiado! ✓';
            setTimeout(function () { boton.innerHTML = original; }, 1800);
        };
        function fallback() {
            var ta = document.createElement('textarea');
            ta.value = texto; ta.style.position = 'fixed'; ta.style.opacity = '0';
            document.body.appendChild(ta); ta.select();
            try { document.execCommand('copy'); } catch (e) {}
            document.body.removeChild(ta); listo();
        }
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(texto).then(listo).catch(fallback);
        } else { fallback(); }
    }

    function copiarCarro(boton, modo) {
        var seccion = boton.closest('section');
        var filas = Array.prototype.slice.call(seccion.querySelectorAll('tr[data-fila]'));
        var texto;
        if (modo === 'codigos') {
            texto = filas.map(function (f) { return f.dataset.uuid; }).join('\n');
        } else {
            var campos = ['#', 'Hora', 'Lote', 'Cuadrilla', 'Tipo', 'Racimos', 'Timbos', 'Peso', 'Cortadores', 'Estado'];
            var lineas = [campos.concat(['CodigoNFC']).join('\t')];
            filas.forEach(function (f) {
                var vals = campos.map(function (c) {
                    var td = f.querySelector('[data-campo="' + c + '"]');
                    return td ? td.textContent.trim().replace(/\s+/g, ' ') : '';
                });
                vals.push(f.dataset.uuid);
                lineas.push(vals.join('\t'));
            });
            texto = lineas.join('\n');
        }
        copiarTexto(texto, boton);
    }
</script>
@endpush

