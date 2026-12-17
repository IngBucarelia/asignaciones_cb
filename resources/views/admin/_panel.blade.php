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
                                <p class="text-xs text-slate-500">{{ optional($registro->fecha_hora_supervisor)->format('H:i') ?? '—' }} · Cuadrilla {{ $registro->numero_cuadrilla }}@if ($registro->tipo) · {{ $registro->tipo === 'timbo' ? 'Por racimos' : 'Por malla' }}@endif</p>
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
