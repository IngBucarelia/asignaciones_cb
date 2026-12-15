@extends('layouts.app')
@section('title', 'Registros de cosecha · Asignaciones')
@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.24em] text-green-700">Consolidado para copiar</p>
            <h1 class="text-2xl font-black tracking-tight text-slate-900">Registros por carro (placa)</h1>
            <p class="mt-1 text-sm text-slate-500">Cada carro lleva ~30 tarjetas NFC. Aquí van juntas, en orden, listas para copiar y pegar en el otro sistema.</p>
        </div>
    </div>

    {{-- Filtros --}}
    <form method="GET" action="{{ route('admin.index') }}" x-data="{ periodo: '{{ $periodo ?? 'hoy' }}' }" class="mb-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="periodo" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">📅 Día que copias</label>
                <select id="periodo" name="periodo" x-model="periodo" class="w-full rounded-xl border-2 border-green-700 bg-green-50 px-3 py-2.5 text-sm font-bold outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
                    <option value="hoy" @selected(($periodo ?? 'hoy') === 'hoy')>Solo hoy (por defecto)</option>
                    <option value="personalizado" @selected(($periodo ?? 'hoy') === 'personalizado')>Otra fecha (usa Desde / Hasta)</option>
                    <option value="todos" @selected(($periodo ?? 'hoy') === 'todos')>Todos los días</option>
                </select>
            </div>
            <div>
                <label for="placa" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">🚛 Placa del carro</label>
                <input id="placa" name="placa" type="text" value="{{ request('placa') }}" placeholder="Ej: ABC123" class="w-full rounded-xl border-2 border-green-700 bg-green-50 px-3 py-2.5 text-sm font-bold uppercase outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
            </div>
            <div x-show="periodo === 'personalizado'" x-cloak>
                <label for="fecha_desde" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Desde</label>
                <input id="fecha_desde" name="fecha_desde" type="date" value="{{ request('fecha_desde') }}" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
            </div>
            <div x-show="periodo === 'personalizado'" x-cloak>
                <label for="fecha_hasta" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Hasta</label>
                <input id="fecha_hasta" name="fecha_hasta" type="date" value="{{ request('fecha_hasta') }}" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
            </div>
        </div>
        <div class="mt-4 flex flex-wrap items-center gap-2">
            <button type="submit" class="rounded-xl bg-green-800 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-green-900">Filtrar</button>
            <a href="{{ route('admin.index') }}" class="rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Limpiar filtros (volver a hoy)</a>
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

    {{-- Carros: tarjetas agrupadas por placa, en orden de lectura --}}
    @php
        $placaDe = fn ($r) => strtoupper(trim((string) ($r->placa ?: optional($r->conductor)->placa ?: ''))) ?: null;
        $gruposPagina = $registros->getCollection()
            ->sort(fn ($a, $b) => (($b->fecha_hora_supervisor <=> $a->fecha_hora_supervisor) ?: ($b->id <=> $a->id)))
            ->groupBy(fn ($r) => ($placaDe($r) ?? 'SIN-PLACA').'|'.(optional($r->fecha_hora_supervisor)->format('Y-m-d') ?? 'sin-fecha'));
    @endphp

    @php $sinPlacaAnchorDado = false; @endphp
    @forelse ($gruposPagina as $claveGrupo => $grupo)
        @php
            [$placaGrupo, $fechaGrupoIso] = array_pad(explode('|', $claveGrupo, 2), 2, 'sin-fecha');
            $sinPlacaGrupo = $placaGrupo === 'SIN-PLACA';
            $items = $grupo->values()->sort(fn ($a, $b) => (($b->fecha_hora_supervisor <=> $a->fecha_hora_supervisor) ?: ($b->id <=> $a->id)));
            $fechaGrupo = \Carbon\Carbon::parse($fechaGrupoIso === 'sin-fecha' ? '2000-01-01' : $fechaGrupoIso)->format('d/m/Y');
            $conductoresGrupo = $items->map(fn ($i) => $i->conductor?->name)->filter()->unique()->implode(', ');
            $supervisoresGrupo = $items->map(fn ($i) => $i->supervisor?->name)->filter()->unique()->implode(', ');
            $anchorGrupo = $sinPlacaGrupo
                ? ($sinPlacaAnchorDado ? 'sin-placa-'.$fechaGrupoIso : 'sin-placa')
                : 'placa-'.preg_replace('/[^A-Za-z0-9]+/', '-', $placaGrupo).'-'.$fechaGrupoIso;
            if ($sinPlacaGrupo) { $sinPlacaAnchorDado = true; }
        @endphp

        <section id="{{ $anchorGrupo }}" class="mb-6 scroll-mt-4 overflow-hidden rounded-2xl border {{ $sinPlacaGrupo ? 'border-amber-300' : 'border-slate-300' }} bg-white shadow-sm">
            <header class="flex flex-wrap items-center gap-3 px-4 py-4 {{ $sinPlacaGrupo ? 'bg-amber-100' : 'bg-gradient-to-r from-green-900 via-green-800 to-green-600 text-white' }}">
                <div class="flex items-center gap-3">
                    <span class="text-3xl">{{ $sinPlacaGrupo ? '⚠️' : '🚛' }}</span>
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-widest {{ $sinPlacaGrupo ? 'text-amber-800' : 'text-green-300' }}">{{ $sinPlacaGrupo ? 'Aún sin placa · no es un carro' : 'Carro · placa' }}</p>
                        <p class="font-mono text-2xl font-black tracking-widest {{ $sinPlacaGrupo ? 'text-amber-900' : 'text-white' }}">{{ $sinPlacaGrupo ? 'SIN PLACA' : $placaGrupo }}</p>
                    </div>
                </div>
                <div class="min-w-0 flex-1 text-xs leading-relaxed {{ $sinPlacaGrupo ? 'text-amber-900' : 'text-slate-200' }}">
                    <p><strong>{{ $fechaGrupo }}</strong> · <strong>{{ $items->count() }} tarjeta(s)</strong> · del más reciente al más viejo (#1 es la más reciente){{ $conductoresGrupo ? ' · Conductor: '.$conductoresGrupo : '' }}{{ $supervisoresGrupo ? ' · Supervisor: '.$supervisoresGrupo : '' }}</p>
                    <p class="{{ $sinPlacaGrupo ? 'text-amber-800' : 'text-slate-400' }}">
                        {{ number_format($items->sum(fn ($i) => (int) ($i->numero_racimos ?? 0)), 0, ',', '.') }} racimos ·
                        {{ number_format($items->sum(fn ($i) => (int) ($i->numero_timbos ?? 0)), 0, ',', '.') }} timbos ·
                        {{ number_format($items->sum(fn ($i) => (float) ($i->peso ?? 0)), 2, ',', '.') }} kg ·
                        {{ $items->whereNotNull('fecha_hora_conductor')->count() }} completadas · {{ $items->whereNull('fecha_hora_conductor')->count() }} pendientes
                    </p>
                </div>
                <div class="w-full sm:w-64">
                    <p class="text-xs font-bold {{ $sinPlacaGrupo ? 'text-amber-900' : 'text-white' }}">Ya copiaste <span data-progreso>0</span> de {{ $items->count() }} tarjeta(s)</p>
                    <div class="mt-1.5 h-3 overflow-hidden rounded-full bg-black/20 ring-1 ring-white/20">
                        <div data-barra class="h-full w-0 bg-green-500 transition-all duration-300"></div>
                    </div>
                    <p class="mt-1 text-[11px] {{ $sinPlacaGrupo ? 'text-amber-800' : 'text-slate-300' }}">Cada tarjeta que marques «Terminado» se pone verde.</p>
                </div>
                <button type="button" onclick="alternarCarro(this)" data-total="{{ $items->count() }}" aria-expanded="false"
                        class="rounded-xl px-4 py-3 text-sm font-black transition ring-1 {{ $sinPlacaGrupo ? 'bg-white text-amber-900 ring-amber-400 hover:bg-amber-50' : 'bg-white/15 text-white ring-white/40 hover:bg-white/25' }}">
                    Ver tarjetas ({{ $items->count() }}) ▾
                </button>
            </header>

            <div data-cuerpo-carro class="hidden">
            <div class="overflow-x-auto">
                <table class="min-w-[980px] w-full text-left text-sm">
                    <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-3 py-3 text-center">#</th>
                            <th class="px-3 py-3">Hora · Lote · Cuadrilla</th>
                            <th class="px-3 py-3 text-center">Racimos<br><span class="font-normal normal-case text-green-700">📋 toca para copiar</span></th>
                            <th class="px-3 py-3 text-center">Timbos<br><span class="font-normal normal-case text-green-700">📋 toca para copiar</span></th>
                            <th class="px-3 py-3 text-center">Peso (kg)<br><span class="font-normal normal-case text-green-700">📋 toca para copiar</span></th>
                            <th class="px-3 py-3 text-center">Cortadores<br><span class="font-normal normal-case text-green-700">📋 toca cada cédula para copiarla</span></th>
                            <th class="px-3 py-3 text-center">¿Ya lo copiaste?</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                    @foreach ($items as $indice => $registro)
                        <tr data-fila data-uuid="{{ $registro->batch_uuid }}" class="{{ $indice % 2 ? 'bg-slate-50/70' : 'bg-white' }} hover:bg-green-50/60">
                            <td data-campo="#" class="px-3 py-2.5 text-center"><span data-insignia data-numero="{{ $indice + 1 }}" class="inline-flex h-8 w-8 items-center justify-center rounded-full {{ $sinPlacaGrupo ? 'bg-amber-600' : 'bg-green-800' }} text-sm font-black text-white">{{ $indice + 1 }}</span></td>
                            <td class="whitespace-nowrap px-3 py-2.5">
                                <p class="text-xs text-slate-500">{{ optional($registro->fecha_hora_supervisor)->format('H:i') ?? '—' }} · Cuadrilla {{ $registro->numero_cuadrilla }}@if ($registro->tipo) · {{ $registro->tipo === 'timbo' ? 'Por timbos' : 'Por malla' }}@endif</p>
                                <p class="text-lg font-black text-slate-900">Lote {{ $registro->numero_lote }}</p>
                                <p class="text-[11px] font-bold {{ $registro->fecha_hora_conductor ? 'text-green-700' : 'text-amber-700' }}">{{ $registro->fecha_hora_conductor ? '✓ Completado' : 'Pendiente' }}</p>
                            </td>
                            @foreach ([['Racimos', $registro->numero_racimos, 'racimos'], ['Timbos', $registro->numero_timbos, 'timbos'], ['Peso', $registro->peso, 'peso']] as [$etiqueta, $valor, $tipoValor])
                                <td class="whitespace-nowrap px-3 py-2.5 text-center">
                                    @if (!is_null($valor))
                                        @php $textoValor = $tipoValor === 'peso' ? number_format((float) $valor, 2, ',', '.') : number_format((int) $valor, 0, ',', '.'); @endphp
                                        <button type="button" onclick="copiarTexto(this.dataset.valor, this)" data-valor="{{ $textoValor }}" title="Copiar {{ strtolower($etiqueta) }}: {{ $textoValor }}"
                                                class="min-w-[5.5rem] rounded-2xl border-2 border-green-700 bg-green-50 px-3 py-2 text-center transition hover:bg-green-100 active:bg-green-200">
                                            <span class="block text-xl font-black leading-tight text-green-950">{{ $textoValor }}</span>
                                            <span class="block text-[10px] font-bold text-green-700">📋 copiar</span>
                                        </button>
                                    @else
                                        <span class="text-lg text-slate-300">—</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="px-3 py-2.5">
                                @forelse ($registro->cedulas_cortadores ?? [] as $cedula)
                                    <button type="button" onclick="copiarTexto(this.dataset.valor, this)" data-valor="{{ $cedula }}" data-cedula="{{ $cedula }}" title="Copiar cédula {{ $cedula }}"
                                            class="mb-1 mr-1 inline-flex items-center gap-1.5 rounded-xl border-2 border-green-800 bg-white px-3 py-2 text-base font-bold text-green-950 transition hover:bg-green-50 active:bg-green-100">
                                        {{ $cedula }} <span class="text-[10px] font-bold text-green-700">📋</span>
                                    </button>
                                @empty
                                    <span class="text-slate-400">—</span>
                                @endforelse
                            </td>
                            <td class="whitespace-nowrap px-3 py-2.5 text-center">
                                <button type="button" data-terminado onclick="marcarTerminado(this)" title="Márcala cuando ya copiaste todos sus datos en el otro sistema"
                                        class="rounded-2xl border-2 border-slate-500 bg-white px-4 py-3 text-base font-black text-slate-700 transition hover:bg-slate-100">
                                    ☐ Terminado
                                </button>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <p class="border-t border-slate-100 bg-slate-50 px-4 py-3 text-xs font-semibold text-slate-500">Fin del carro {{ $sinPlacaGrupo ? 'SIN PLACA' : $placaGrupo }} · {{ $items->count() }} tarjeta(s): copia cada número y cada cédula tocándolos, pégalos en el otro sistema y pulsa <strong class="text-slate-800">Terminado</strong> en cada tarjeta que ya hiciste. Las terminadas quedan verdes.</p>
            </div>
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
<style>
    tr.fila-terminada { background-color: #bbf7d0 !important; }
    tr.fila-terminada td { border-top-color: #86efac; }
    tr.fila-terminada [data-terminado] { background-color: #15803d !important; border-color: #15803d !important; color: #fff !important; }
    .cedula-copiada { background-color: #15803d !important; border-color: #15803d !important; color: #fff !important; }
    .cedula-copiada span { color: #fff !important; }
    .cedula-copiada::after { content: ' ✓'; font-weight: 900; }
</style>
<script>
    function copiarTexto(texto, boton) {
        var listo = function () {
            if (!boton) return;
            marcarCedulaCopiada(boton);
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

    var CLAVE_TERMINADOS = 'tarjetas-terminadas-v1';
    var CLAVE_CEDULAS = 'cedulas-copiadas-v1';

    function claveCedula(boton) {
        var fila = boton.closest('tr[data-fila]');
        return (fila ? fila.dataset.uuid : '') + ':' + boton.dataset.cedula;
    }

    function leerCopiadas() {
        try { return JSON.parse(localStorage.getItem(CLAVE_CEDULAS) || '[]'); } catch (e) { return []; }
    }

    function marcarCedulaCopiada(boton) {
        if (!boton || !boton.dataset.cedula) return;
        boton.classList.add('cedula-copiada');
        var clave = claveCedula(boton);
        var lista = leerCopiadas();
        if (lista.indexOf(clave) === -1) {
            lista.push(clave);
            try { localStorage.setItem(CLAVE_CEDULAS, JSON.stringify(lista)); } catch (e) {}
        }
    }

    function leerTerminados() {
        try { return JSON.parse(localStorage.getItem(CLAVE_TERMINADOS) || '[]'); } catch (e) { return []; }
    }

    function guardarTerminados(lista) {
        try { localStorage.setItem(CLAVE_TERMINADOS, JSON.stringify(lista)); } catch (e) {}
    }

    function aplicarTerminado(fila, terminado) {
        fila.classList.toggle('fila-terminada', terminado);
        var boton = fila.querySelector('[data-terminado]');
        if (boton) {
            boton.innerHTML = terminado ? '✓ Terminado' : '☐ Terminado';
            boton.title = terminado ? 'Ya la copiaste. Tócame si fue por error, para desmarcarla.' : 'Márcala cuando ya copiaste todos sus datos en el otro sistema';
        }
        var insignia = fila.querySelector('[data-insignia]');
        if (insignia) { insignia.textContent = terminado ? '✓' : insignia.dataset.numero; }
    }

    function actualizarProgreso(seccion) {
        if (!seccion) return;
        var filas = seccion.querySelectorAll('tr[data-fila]');
        var hechas = seccion.querySelectorAll('tr.fila-terminada').length;
        var etiqueta = seccion.querySelector('[data-progreso]');
        var barra = seccion.querySelector('[data-barra]');
        if (etiqueta) etiqueta.textContent = hechas;
        if (barra) barra.style.width = filas.length ? Math.round((hechas / filas.length) * 100) + '%' : '0%';
    }

    function alternarCarro(boton) {
        var seccion = boton.closest('section');
        var cuerpo = seccion ? seccion.querySelector('[data-cuerpo-carro]') : null;
        if (!cuerpo) return;
        var cerrado = cuerpo.classList.toggle('hidden');
        boton.setAttribute('aria-expanded', String(!cerrado));
        boton.innerHTML = cerrado ? ('Ver tarjetas (' + boton.dataset.total + ') ▾') : 'Ocultar tarjetas ▴';
    }

    function marcarTerminado(boton) {
        var fila = boton.closest('tr[data-fila]');
        if (!fila) return;
        var terminados = leerTerminados();
        var uuid = fila.dataset.uuid;
        var estaba = terminados.indexOf(uuid) !== -1;
        if (estaba) {
            terminados = terminados.filter(function (u) { return u !== uuid; });
        } else {
            terminados.push(uuid);
        }
        guardarTerminados(terminados);
        aplicarTerminado(fila, !estaba);
        actualizarProgreso(boton.closest('section'));
    }

    document.addEventListener('DOMContentLoaded', function () {
        var copiadas = leerCopiadas();
        document.querySelectorAll('[data-cedula]').forEach(function (boton) {
            if (copiadas.indexOf(claveCedula(boton)) !== -1) {
                boton.classList.add('cedula-copiada');
            }
        });

        var terminados = leerTerminados();
        document.querySelectorAll('tr[data-fila]').forEach(function (fila) {
            if (terminados.indexOf(fila.dataset.uuid) !== -1) {
                aplicarTerminado(fila, true);
            }
            actualizarProgreso(fila.closest('section'));
        });
    });
</script>
@endpush

