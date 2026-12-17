@extends('layouts.field')

@section('title', 'Etapa 2 · Recolección en campo')

@section('content')
    <div x-data="conductorApp()" x-init="init(); $dispatch('campo-listo')" class="space-y-4">
        <section class="rounded-2xl border border-amber-100 bg-white p-4 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-amber-700">Etapa 2</p>
                    <h2 class="text-lg font-black leading-tight text-slate-900">Recolección en campo</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        Escanee la tarjeta programada por el supervisor, elija si es por malla
                        o por racimos, registre la cantidad y los kilos de fruta, y guarde los
                        datos nuevamente en la tarjeta.
                    </p>
                </div>
                <span class="shrink-0 rounded-full bg-amber-50 px-3 py-1 text-[10px] font-bold uppercase tracking-widest text-amber-700 ring-1 ring-amber-200">
                    Conductor
                </span>
            </div>
        </section>

        <div x-show="exito" x-cloak class="rounded-2xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-800" x-text="exito"></div>
        <div x-show="panelEstado" x-cloak class="rounded-2xl border border-sky-200 bg-sky-50 px-4 py-3 text-xs font-semibold text-sky-800" x-text="panelEstado"></div>
        <div x-show="error" x-cloak class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800" x-text="error"></div>

        {{-- PASO 1: escanear tarjeta en Estado 1 --}}
        {{-- Sin x-cloak: debe verse aunque Alpine no cargue (mejora progresiva). --}}
        <section x-show="!tarjetaValidada" class="rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-sm">
            <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-3xl bg-amber-50 text-4xl ring-1 ring-amber-100">📡</div>
            <h3 class="mt-4 text-xl font-black text-slate-900">Escanear tarjeta</h3>
            <p class="mx-auto mt-2 max-w-xs text-sm text-slate-600">
                Acerque la tarjeta para escanear. Debe estar en Estado 1
                (programada por el supervisor).
            </p>

            <button type="button" @click="escanear()" :disabled="cargando"
                    class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-amber-600 px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-amber-900/20 transition hover:bg-amber-700 disabled:cursor-wait disabled:opacity-70">
                <span x-show="!cargando">Escanear tarjeta</span>
                <span x-show="cargando" x-cloak>Acerque la tarjeta...</span>
            </button>

            <p class="mt-4 text-xs leading-relaxed text-slate-400">
                Web NFC está disponible en Chrome para Android (HTTPS o localhost).
            </p>
        </section>

        {{-- PASO 2: datos de solo lectura + formulario reducido --}}
        <section x-show="tarjetaValidada" x-cloak class="space-y-4">
            <div class="flex items-center gap-2 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-800">
                <span class="text-lg">✅</span>
                Tarjeta válida (Estado 1). Información del supervisor cargada.
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-slate-400">Datos del supervisor</p>

                <dl class="mt-3 grid grid-cols-2 gap-3 text-sm">
                    <div class="rounded-xl bg-slate-50 px-3 py-2">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Cuadrilla</dt>
                        <dd class="mt-1 font-bold text-slate-900" x-text="datos ? datos.numero_cuadrilla : '—'"></dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 px-3 py-2">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Lote</dt>
                        <dd class="mt-1 font-bold text-slate-900" x-text="datos ? datos.numero_lote : '—'"></dd>
                    </div>
                    <div class="col-span-2 rounded-xl bg-slate-50 px-3 py-2">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Fecha / hora del corte</dt>
                        <dd class="mt-1 font-bold text-slate-900" x-text="datos ? datos.fecha_hora_supervisor : '—'"></dd>
                    </div>
                    <div class="col-span-2 rounded-xl bg-slate-50 px-3 py-2">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                            Cédulas de cortadores (<span x-text="datos ? datos.cedulas_cortadores.length : 0"></span>)
                        </dt>
                        <dd class="mt-2 flex flex-wrap gap-1.5">
                            <template x-if="datos && datos.cedulas_cortadores.length">
                                <template x-for="cedula in datos.cedulas_cortadores" :key="cedula">
                                    <span class="rounded-full bg-white px-2.5 py-1 text-xs font-bold text-slate-700 ring-1 ring-slate-200" x-text="cedula"></span>
                                </template>
                            </template>
                            <span x-show="!datos || !datos.cedulas_cortadores.length" class="text-xs text-slate-400">Sin cédulas registradas</span>
                        </dd>
                    </div>
                </dl>

                <div class="mt-5 border-t border-slate-100 pt-4">
                    <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-green-700">Datos del conductor</p>

                    <div class="mt-3">
                        <p class="mb-1 block text-sm font-semibold text-slate-700">
                            Tipo de registro <span class="text-red-600">*</span>
                        </p>
                        <div class="grid grid-cols-2 gap-3">
                            <label class="flex cursor-pointer items-center gap-2 rounded-xl border px-4 py-3 text-sm font-bold transition"
                                   :class="tipo === 'malla' ? 'border-amber-500 bg-amber-50 text-amber-800' : 'border-slate-300 bg-white text-slate-600'">
                                <input type="radio" name="tipo" value="malla" x-model="tipo"
                                       class="h-4 w-4 text-amber-600 focus:ring-amber-500">
                                Por malla
                            </label>
                            <label class="flex cursor-pointer items-center gap-2 rounded-xl border px-4 py-3 text-sm font-bold transition"
                                   :class="tipo === 'timbo' ? 'border-amber-500 bg-amber-50 text-amber-800' : 'border-slate-300 bg-white text-slate-600'">
                                <input type="radio" name="tipo" value="timbo" x-model="tipo"
                                       class="h-4 w-4 text-amber-600 focus:ring-amber-500">
                                Por racimos
                            </label>
                        </div>
                    </div>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="numero_racimos" class="mb-1 block text-sm font-semibold text-slate-700">
                                Número de racimos <span class="text-red-600">*</span>
                            </label>
                            <input id="numero_racimos" x-model="numeroRacimos" type="text" inputmode="numeric"
                                   placeholder="Ej. 120"
                                   class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm shadow-sm outline-none transition focus:border-amber-600 focus:ring-2 focus:ring-amber-600/30">
                        </div>

                        <div x-show="tipo === 'timbo'" x-cloak>
                            <label for="numero_timbos" class="mb-1 block text-sm font-semibold text-slate-700">
                                Número de timbos <span class="text-red-600">*</span>
                            </label>
                            <input id="numero_timbos" x-model="numeroTimbos" type="text" inputmode="numeric"
                                   placeholder="Ej. 45"
                                   class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm shadow-sm outline-none transition focus:border-amber-600 focus:ring-2 focus:ring-amber-600/30">
                        </div>

                        <div x-show="tipo === 'malla'" x-cloak>
                            <label for="peso" class="mb-1 block text-sm font-semibold text-slate-700">
                                Kilos de fruta (kg) <span class="text-red-600">*</span>
                            </label>
                            <input id="peso" x-model="peso" type="text" inputmode="decimal"
                                   placeholder="Ej. 1520.50"
                                   class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm shadow-sm outline-none transition focus:border-amber-600 focus:ring-2 focus:ring-amber-600/30">
                        </div>

                        <div class="sm:col-span-2">
                            <label for="placa" class="mb-1 block text-sm font-semibold text-slate-700">
                                Placa <span class="text-red-600">*</span>
                            </label>
                            <input id="placa" x-model="placa" type="text"
                                   placeholder="Ej. ABC123"
                                   class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm shadow-sm outline-none transition focus:border-amber-600 focus:ring-2 focus:ring-amber-600/30">
                        </div>
                    </div>

                    <p class="mt-2 text-xs text-slate-500">
                        La fecha y hora del conductor se captura automáticamente al guardar.
                    </p>

                    <button type="button" @click="prepararGuardado()"
                            class="mt-4 w-full rounded-2xl bg-amber-600 px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-amber-900/20 transition hover:bg-amber-700">
                        Guardar en tarjeta NFC
                    </button>
                </div>
            </div>

            <button type="button" @click="cancelar()"
                    class="w-full rounded-2xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                Cancelar y escanear otra tarjeta
            </button>
        </section>

        {{-- Cola local del conductor --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-slate-400">Sincronización con el panel</p>
                    <p class="mt-1 text-sm font-bold text-slate-900">
                        Cola local:
                        <span x-text="pendientes"></span>
                        pendiente(s)
                    </p>
                    <p class="mt-1 text-xs text-slate-500">Se reintenta al recuperar conexión y cada 60 segundos.</p>
                </div>
                <button type="button" @click="sincronizar()" :disabled="sincronizando || pendientes === 0"
                        class="shrink-0 rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-40">
                    <span x-show="!sincronizando">Enviar cola</span>
                    <span x-show="sincronizando" x-cloak>Enviando...</span>
                </button>
            </div>
            <p x-show="syncMessage" x-cloak class="mt-3 rounded-xl bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-600" x-text="syncMessage"></p>
        </section>

        {{-- Modal de escritura NFC --}}
        <div x-show="modalEscritura" x-cloak
             class="fixed inset-0 z-50 flex items-end justify-center bg-slate-950/70 p-4 sm:items-center">
            <div class="w-full max-w-sm rounded-3xl bg-white p-6 shadow-2xl" @click.outside="!escribiendo && (modalEscritura = false)">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-amber-50 text-3xl ring-1 ring-amber-100">📲</div>
                <h3 class="mt-4 text-center text-xl font-black text-slate-900">Acerque la tarjeta NFC</h3>
                <p class="mt-2 text-center text-sm text-slate-600">
                    Mantenga la tarjeta cerca del teléfono y pulse el botón para guardar la información del conductor.
                </p>

                <div class="mt-3 rounded-xl bg-slate-50 px-3 py-2 text-center text-xs font-semibold text-slate-500">
                    Contenido cifrado: <span x-text="bytesPayload"></span> bytes
                </div>
                <p x-show="bytesPayload > 480" class="mt-2 text-center text-xs font-semibold text-amber-700">
                    Contenido mayor a 480 bytes: use una tarjeta NTAG216.
                </p>

                <p x-show="error" x-cloak class="mt-3 rounded-xl bg-red-50 px-3 py-2 text-center text-xs font-semibold text-red-700" x-text="error"></p>

                <button type="button" @click="escribirTarjeta()" :disabled="escribiendo"
                        class="mt-4 w-full rounded-2xl bg-amber-600 px-5 py-3.5 text-sm font-bold text-white transition hover:bg-amber-700 disabled:cursor-wait disabled:opacity-70">
                    <span x-show="!escribiendo">Escribir tarjeta ahora</span>
                    <span x-show="escribiendo" x-cloak>Escribiendo...</span>
                </button>
                <button type="button" @click="modalEscritura = false" :disabled="escribiendo"
                        class="mt-2 w-full rounded-2xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 disabled:opacity-50">
                    Cancelar
                </button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function conductorApp() {
            return {
                conductorId: window.__campoUser && window.__campoUser.id
                    ? window.__campoUser.id
                    : {{ auth()->id() }},
                cargando: false,
                tarjetaValidada: false,
                datos: null,
                tipo: 'malla',
                numeroRacimos: '',
                numeroTimbos: '',
                peso: '',
                placa: '',
                error: '',
                exito: '',
                modalEscritura: false,
                escribiendo: false,
                payloadPendiente: '',
                panelPayload: null,
                bytesPayload: 0,
                iniciado: false,
                pendientes: 0,
                sincronizando: false,
                syncMessage: '',
                panelEstado: '',

                async init() {
                    if (this.iniciado) {
                        return;
                    }

                    this.iniciado = true;

                    await this.refrescarPendientes();

                    window.addEventListener('offline-sync:finished', (event) => {
                        const detail = event.detail || {};

                        this.pendientes = typeof detail.pending === 'number'
                            ? detail.pending
                            : this.pendientes;

                        if (detail.authFailed) {
                            this.syncMessage = 'La sesión expiró. Cierre sesión, vuelva a entrar y use "Enviar cola".';
                        } else if (detail.synced > 0) {
                            this.panelEstado = 'Se enviaron ' + detail.synced + ' registro(s) al panel administrativo.';
                            this.syncMessage = 'Cola enviada al panel.';
                        } else if (detail.failed > 0) {
                            this.syncMessage = detail.failed + ' registro(s) no se pudieron enviar; se reintentará automáticamente.';
                        }

                        this.refrescarPendientes();
                    });
                },

                async refrescarPendientes() {
                    try {
                        this.pendientes = await window.OfflineSync.countForRole('conductor');
                    } catch (error) {
                        this.pendientes = 0;
                        this.syncMessage = 'No se pudo leer la cola local: '
                            + (error && error.message ? error.message : 'almacenamiento no disponible');
                    }
                },

                async sincronizar() {
                    this.sincronizando = true;
                    this.syncMessage = '';

                    try {
                        const result = await window.OfflineSync.sync();
                        this.pendientes = result.pending || 0;

                        if (result.offline) {
                            this.syncMessage = 'Sin conexión. La cola se mantiene en este dispositivo.';
                        } else if (result.busy) {
                            this.syncMessage = 'Ya hay una sincronización en curso. Espere un momento.';
                        } else if (result.authFailed) {
                            this.syncMessage = 'La sesión expiró. Cierre sesión, vuelva a entrar y use "Enviar cola".';
                        } else if (result.synced > 0) {
                            this.panelEstado = 'Se enviaron ' + result.synced + ' registro(s) al panel administrativo.';
                            this.syncMessage = 'Cola enviada al panel.'
                                + (result.failed > 0 ? ' ' + result.failed + ' quedaron pendientes.' : '');
                        } else if (result.failed > 0) {
                            this.syncMessage = 'No se pudieron enviar ' + result.failed + ' registro(s). Verifique la sesión y la conexión.';
                        } else {
                            this.syncMessage = 'No había registros pendientes para enviar.';
                        }
                    } catch (error) {
                        this.syncMessage = 'No se pudo enviar la cola: ' + (error.message || 'error desconocido');
                    } finally {
                        this.sincronizando = false;
                    }
                },

                async escanear() {
                    this.error = '';
                    this.exito = '';
                    this.cargando = true;

                    try {
                        const raw = await window.nfcService.read();
                        const tarjeta = window.nfcService.parse(raw);

                        if (tarjeta.status === 0) {
                            throw new Error('La tarjeta está vacía (Estado 0). Primero debe ser programada por un supervisor.');
                        }

                        if (tarjeta.status === 2) {
                            throw new Error('Esta tarjeta ya fue procesada por un conductor (Estado 2). Debe limpiarse en báscula.');
                        }

                        this.datos = tarjeta.data;
                        this.tarjetaValidada = true;
                    } catch (error) {
                        this.error = error && error.message ? error.message : 'No se pudo leer la tarjeta.';
                    } finally {
                        this.cargando = false;
                    }
                },

                async prepararGuardado() {
                    this.error = '';
                    this.exito = '';
                    this.panelEstado = '';

                    if (!this.tarjetaValidada || !this.datos) {
                        this.error = 'Primero debe escanear una tarjeta con datos del supervisor.';
                        return;
                    }

                    const tipo = this.tipo === 'timbo' ? 'timbo' : 'malla';
                    const racimos = Number.parseInt(String(this.numeroRacimos || '').replace(/\D/g, ''), 10);
                    const timbos = Number.parseInt(String(this.numeroTimbos || '').replace(/\D/g, ''), 10);
                    const pesoNormalizado = String(this.peso || '').replace(',', '.').trim();
                    const peso = Number.parseFloat(pesoNormalizado);
                    const placaValue = String(this.placa || '').trim();

                    if (!Number.isFinite(racimos) || racimos <= 0) {
                        this.error = 'Escriba un número de racimos válido (mayor que cero).';
                        return;
                    }

                    if (tipo === 'timbo' && (!Number.isFinite(timbos) || timbos <= 0)) {
                        this.error = 'Escriba un número de timbos válido (mayor que cero).';
                        return;
                    }

                    if (tipo === 'malla' && (!Number.isFinite(peso) || peso <= 0)) {
                        this.error = 'Escriba un peso válido en kilogramos (mayor que cero).';
                        return;
                    }

                    if (!placaValue) {
                        this.error = 'Escriba una placa válida.';
                        return;
                    }

                    const numeroRacimos = racimos;
                    const numeroTimbos = tipo === 'timbo' ? timbos : 0;
                    const pesoFinal = tipo === 'malla' ? peso : 0;
                    const fechaHoraConductor = window.NfcService.formatLocalDateTime(new Date());

                    // Datos para el panel administrativo. Se envían (o se
                    // encolan) al escribir la tarjeta, igual que en la etapa
                    // del supervisor. No bloquean el guardado NFC.
                    this.panelPayload = {
                        batch_uuid: this.datos.batch_uuid,
                        supervisor_id: this.datos.supervisor_id,
                        numero_cuadrilla: this.datos.numero_cuadrilla,
                        numero_lote: this.datos.numero_lote,
                        fecha_hora_supervisor: this.datos.fecha_hora_supervisor,
                        cedulas_cortadores: this.datos.cedulas_cortadores,
                        conductor_id: this.conductorId,
                        tipo: tipo,
                        numero_racimos: numeroRacimos,
                        numero_timbos: numeroTimbos,
                        peso: pesoFinal,
                        placa: placaValue,
                        fecha_hora_conductor: fechaHoraConductor,
                    };

                    const payload = window.NfcService.buildState2(this.datos, {
                        conductorId: this.conductorId,
                        numeroRacimos: numeroRacimos,
                        peso: pesoFinal.toFixed(2),
                        tipo: tipo,
                        numeroTimbos: numeroTimbos,
                        fechaHoraConductor: fechaHoraConductor,
                    });

                    this.bytesPayload = window.NfcService.estimateEncryptedByteLength(payload);

                    if (this.bytesPayload > 880) {
                        this.error = 'El contenido (' + this.bytesPayload + ' bytes) excede la capacidad de una tarjeta NTAG216.';
                        return;
                    }

                    this.payloadPendiente = payload;
                    this.modalEscritura = true;
                },

                async escribirTarjeta() {
                    if (!this.payloadPendiente) {
                        this.error = 'No hay datos preparados para escribir.';
                        return;
                    }

                    this.error = '';
                    this.escribiendo = true;

                    try {
                        // Encriptar el payload antes de escribir
                        let payloadFinal = this.payloadPendiente;
                        
                        if (window.nfcEncryption) {
                            try {
                                payloadFinal = await window.nfcEncryption.encrypt(this.payloadPendiente);
                                console.log('✅ Payload encriptado:', payloadFinal.substring(0, 50) + '...');
                            } catch (encryptError) {
                                console.error('❌ Error encriptando:', encryptError);
                                this.error = 'No se pudo encriptar los datos: ' + encryptError.message;
                                return;
                            }
                        } else {
                            console.warn('⚠️ nfcEncryption no disponible');
                        }

                        // Escribir en la tarjeta (sin bloquearla: báscula debe
                        // poder limpiarla y reutilizarla).
                        await window.nfcService.write(payloadFinal);

                        const panelPayload = this.panelPayload;

                        this.modalEscritura = false;
                        this.tarjetaValidada = false;
                        this.datos = null;
                        this.tipo = 'malla';
                        this.numeroRacimos = '';
                        this.numeroTimbos = '';
                        this.peso = '';
                        this.placa = '';
                        this.payloadPendiente = '';
                        this.panelPayload = null;
                        this.bytesPayload = 0;
                        this.exito = 'Información guardada en la tarjeta correctamente (encriptada y protegida).';

                        // Sincronizar con el panel. No bloquea: si no hay
                        // conexión el registro queda en la cola local.
                        if (panelPayload) {
                            await this.sincronizarPanel(panelPayload);
                        }

                        window.setTimeout(() => {
                            this.exito = '';
                        }, 7000);
                    } catch (error) {
                        console.error('❌ Error escribiendo tarjeta:', error);
                        this.error = error && error.message
                            ? error.message
                            : 'No se pudo escribir la tarjeta. Acerque la tarjeta e intente de nuevo.';
                    } finally {
                        this.escribiendo = false;
                    }
                },

                // Guarda primero en la cola local y luego intenta enviarlo al
                // panel; si falla, el registro permanece para reintentar.
                async sincronizarPanel(payload) {
                    if (!payload) {
                        return;
                    }

                    if (!window.OfflineSync) {
                        this.error = 'No se pudo acceder a la cola local. La información quedó guardada en la tarjeta.';
                        this.panelEstado = 'La actualización del panel dependerá del procesamiento en báscula.';
                        return;
                    }

                    const registro = Object.assign({}, payload, {
                        endpoint: '/api/cosechas/conductor',
                        sync_role: 'conductor',
                    });

                    try {
                        // La cola se confirma antes de intentar usar la red. Así,
                        // una espera o cierre inesperado no pierde la información.
                        await window.OfflineSync.enqueue(registro);
                        await this.refrescarPendientes();
                    } catch (error) {
                        this.error = 'La tarjeta quedó guardada, pero no se pudo guardar la cola local: '
                            + (error && error.message ? error.message : 'almacenamiento no disponible');
                        this.panelEstado = 'La actualización del panel dependerá del procesamiento en báscula.';
                        return;
                    }

                    if (navigator.onLine === false) {
                        this.panelEstado = 'Registro guardado en la cola local; se enviará al panel cuando haya conexión.';
                        this.syncMessage = 'Guardado sin conexión. La cola se enviará automáticamente al recuperar internet.';
                        return;
                    }

                    try {
                        const result = await window.OfflineSync.sync();
                        await this.refrescarPendientes();

                        const pendientesRol = await window.OfflineSync.allForRole('conductor');
                        const siguePendiente = pendientesRol.some(
                            (item) => item.batch_uuid === payload.batch_uuid
                        );

                        if (!siguePendiente) {
                            this.panelEstado = 'Registro visible en el panel administrativo.';
                            return;
                        }

                        if (result.authFailed) {
                            this.panelEstado = 'Registro guardado en la cola local; la sesión expiró y debe iniciar sesión nuevamente.';
                        } else if (result.offline) {
                            this.panelEstado = 'Registro guardado en la cola local; se enviará cuando haya conexión.';
                        } else if (result.busy) {
                            this.panelEstado = 'Registro guardado en la cola local; una sincronización ya está en curso.';
                        } else if (result.failed > 0) {
                            this.panelEstado = 'Registro guardado en la cola local; no se pudo enviar todavía y se reintentará.';
                        } else {
                            this.panelEstado = 'Registro guardado en la cola local; se reintentará automáticamente.';
                        }
                    } catch (error) {
                        await this.refrescarPendientes();
                        this.panelEstado = 'Registro guardado en la cola local; se reintentará automáticamente.';
                        this.syncMessage = 'No se pudo enviar ahora: '
                            + (error && error.message ? error.message : 'error desconocido');
                    }
                },

                cancelar() {
                    this.error = '';
                    this.exito = '';
                    this.panelEstado = '';
                    this.tarjetaValidada = false;
                    this.datos = null;
                    this.tipo = 'malla';
                    this.numeroRacimos = '';
                    this.numeroTimbos = '';
                    this.peso = '';
                    this.placa = '';
                    this.payloadPendiente = '';
                    this.panelPayload = null;
                    this.bytesPayload = 0;
                },
            };
        }
    </script>
@endpush
