@extends('layouts.field')

@section('title', 'Etapa 1 · Programar tarjeta')

@section('content')
    <div x-data="supervisorApp()" x-init="init(); $dispatch('campo-listo')" class="space-y-4">
        <section class="rounded-2xl border border-green-100 bg-white p-4 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-green-700">Etapa 1</p>
                    <h2 class="text-lg font-black leading-tight text-slate-900">Programación de tarjeta</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        Registre cuadrilla, lote y cédulas de cortadores. Los datos se escriben
                        directamente en la tarjeta NFC; no se requiere internet. Si hay conexión,
                        el registro también aparece en el panel administrativo como pendiente.
                    </p>
                </div>
                <span class="shrink-0 rounded-full bg-green-50 px-3 py-1 text-[10px] font-bold uppercase tracking-widest text-green-700 ring-1 ring-green-200">
                    Supervisor
                </span>
            </div>
        </section>

        <div x-show="exito" x-cloak class="rounded-2xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-800" x-text="exito"></div>
        <div x-show="panelEstado" x-cloak class="rounded-2xl border border-sky-200 bg-sky-50 px-4 py-3 text-xs font-semibold text-sky-800">
            <p x-text="panelEstado"></p>
            <p x-show="codigoPanel" class="mt-1 break-all font-mono text-[10px] font-normal text-sky-700">
                Código único: <span x-text="codigoPanel"></span>
            </p>
        </div>
        <div x-show="error" x-cloak class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800" x-text="error"></div>

        {{-- PASO 1: escanear y validar tarjeta --}}
        {{-- Sin x-cloak: debe verse aunque Alpine no cargue (mejora progresiva). --}}
        <section x-show="!tarjetaValidada" class="rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-sm">
            <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-3xl bg-green-50 text-4xl ring-1 ring-green-100">📡</div>
            <h3 class="mt-4 text-xl font-black text-slate-900">Escanear tarjeta</h3>
            <p class="mx-auto mt-2 max-w-xs text-sm text-slate-600">
                Acerque la tarjeta NFC para verificar. Solo se permite continuar con una
                tarjeta limpia (Estado 0).
            </p>

            <button type="button" @click="escanear()" :disabled="cargando"
                    class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-green-800 px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-green-900/20 transition hover:bg-green-900 disabled:cursor-wait disabled:opacity-70">
                <span x-show="!cargando">Escanear tarjeta</span>
                <span x-show="cargando" x-cloak>Acerque la tarjeta...</span>
            </button>

            <p class="mt-4 text-xs leading-relaxed text-slate-400">
                Web NFC está disponible en Chrome para Android (HTTPS o localhost).
            </p>
            <p class="mt-2 text-xs leading-relaxed text-slate-400">
                Las tarjetas nuevas deben estar formateadas como NDEF. Si no lo están,
                use NFC Tools en Android (NTAG215/216).
            </p>
        </section>

        {{-- PASO 2: formulario desbloqueado --}}
        <section x-show="tarjetaValidada" x-cloak class="space-y-4">
            <div class="flex items-center gap-2 rounded-2xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-800">
                <span class="text-lg">✅</span>
                Tarjeta limpia verificada. Ya puede registrar la cuadrilla.
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="numero_cuadrilla" class="mb-1 block text-sm font-semibold text-slate-700">
                            Número de cuadrilla <span class="text-red-600">*</span>
                        </label>
                        <input id="numero_cuadrilla" x-model="numeroCuadrilla" type="text" inputmode="numeric" maxlength="50"
                               placeholder="Ej. 12"
                               class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm shadow-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
                    </div>

                    <div>
                        <label for="numero_lote" class="mb-1 block text-sm font-semibold text-slate-700">
                            Número de lote <span class="text-red-600">*</span>
                        </label>
                        <input id="numero_lote" x-model="numeroLote" type="text" inputmode="numeric" maxlength="50"
                               placeholder="Ej. 7"
                               class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm shadow-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
                    </div>
                </div>

                <div class="mt-4">
                    <label for="cedula_cortador" class="mb-1 block text-sm font-semibold text-slate-700">
                        Cédulas de cortadores <span class="text-red-600">*</span>
                    </label>
                    <div class="flex gap-2">
                        <input id="cedula_cortador" x-model="cedulaInput" @keydown.enter.prevent="agregarCedula()"
                               type="text" inputmode="numeric" maxlength="30" placeholder="Cédula del cortador"
                               class="min-w-0 flex-1 rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm shadow-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
                        <button type="button" @click="agregarCedula()"
                                class="shrink-0 rounded-xl bg-slate-900 px-4 py-3 text-sm font-bold text-white transition hover:bg-slate-800">
                            Agregar
                        </button>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-2">
                        <template x-for="(cedula, index) in cedulas" :key="cedula">
                            <span class="inline-flex items-center gap-1 rounded-full bg-green-100 px-3 py-1 text-xs font-bold text-green-800 ring-1 ring-green-200">
                                <span x-text="cedula"></span>
                                <button type="button" @click="quitarCedula(index)"
                                        class="ml-1 flex h-4 w-4 items-center justify-center rounded-full bg-green-800 text-[10px] leading-none text-white">
                                    ×
                                </button>
                            </span>
                        </template>
                    </div>

                    <p x-show="cedulas.length === 0" class="mt-2 text-xs text-slate-400">
                        Aún no hay cédulas agregadas.
                    </p>
                    <p class="mt-2 text-xs text-slate-500">
                        La fecha y hora del supervisor se captura automáticamente al guardar.
                    </p>
                </div>

                <button type="button" @click="prepararGuardado()"
                        class="mt-5 w-full rounded-2xl bg-green-800 px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-green-900/20 transition hover:bg-green-900">
                    Guardar en tarjeta NFC
                </button>
            </div>

            <button type="button" @click="cancelar()"
                    class="w-full rounded-2xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                Cancelar y usar otra tarjeta
            </button>
        </section>

        {{-- Cola local del supervisor --}}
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
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-green-50 text-3xl ring-1 ring-green-100">📲</div>
                <h3 class="mt-4 text-center text-xl font-black text-slate-900">Acerque la tarjeta NFC</h3>
                <p class="mt-2 text-center text-sm text-slate-600">
                    Mantenga la tarjeta cerca del teléfono y pulse el botón para escribir los datos.
                </p>

                <div class="mt-3 rounded-xl bg-slate-50 px-3 py-2 text-center text-xs font-semibold text-slate-500">
                    Contenido cifrado: <span x-text="bytesPayload"></span> bytes
                </div>
                <p x-show="datosPendientes" class="mt-2 text-center text-[10px] leading-relaxed text-slate-400">
                    Código único:
                    <span class="break-all font-mono" x-text="datosPendientes ? datosPendientes.batchUuid : ''"></span>
                </p>
                <p x-show="bytesPayload > 480" class="mt-2 text-center text-xs font-semibold text-amber-700">
                    Contenido mayor a 480 bytes: use una tarjeta NTAG216.
                </p>

                <p x-show="error" x-cloak class="mt-3 rounded-xl bg-red-50 px-3 py-2 text-center text-xs font-semibold text-red-700" x-text="error"></p>

                <button type="button" @click="escribirTarjeta()" :disabled="escribiendo"
                        class="mt-4 w-full rounded-2xl bg-green-800 px-5 py-3.5 text-sm font-bold text-white transition hover:bg-green-900 disabled:cursor-wait disabled:opacity-70">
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
        function supervisorApp() {
            return {
                userId: {{ auth()->id() }},
                cargando: false,
                tarjetaValidada: false,
                numeroCuadrilla: '',
                numeroLote: '',
                cedulaInput: '',
                cedulas: [],
                error: '',
                exito: '',
                panelEstado: '',
                codigoPanel: '',
                pendientes: 0,
                sincronizando: false,
                syncMessage: '',
                iniciado: false,
                modalEscritura: false,
                escribiendo: false,
                payloadPendiente: '',
                datosPendientes: null,
                bytesPayload: 0,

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
                        this.pendientes = await window.OfflineSync.countForRole('supervisor');
                    } catch (error) {
                        this.pendientes = 0;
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
                    this.panelEstado = '';
                    this.codigoPanel = '';
                    this.cargando = true;

                    try {
                        const raw = await window.nfcService.read();
                        const tarjeta = window.nfcService.parse(raw);

                        if (tarjeta.status === 1) {
                            throw new Error('Esta tarjeta ya fue programada por un supervisor (Estado 1). Use una tarjeta limpia.');
                        }

                        if (tarjeta.status === 2) {
                            throw new Error('Esta tarjeta ya contiene datos de conductor (Estado 2). Debe limpiarse en báscula antes de reutilizarla.');
                        }

                        this.tarjetaValidada = true;
                    } catch (error) {
                        this.error = error && error.message ? error.message : 'No se pudo leer la tarjeta.';
                    } finally {
                        this.cargando = false;
                    }
                },

                agregarCedula() {
                    this.error = '';
                    const cedula = String(this.cedulaInput || '').replace(/\D/g, '').trim();

                    if (!cedula) {
                        this.error = 'Escriba un número de cédula válido.';
                        return;
                    }

                    if (this.cedulas.includes(cedula)) {
                        this.error = 'La cédula ' + cedula + ' ya fue agregada.';
                        return;
                    }

                    this.cedulas.push(cedula);
                    this.cedulaInput = '';
                },

                quitarCedula(index) {
                    this.cedulas.splice(index, 1);
                },

                prepararGuardado() {
                    this.error = '';
                    this.exito = '';
                    this.panelEstado = '';
                    this.codigoPanel = '';

                    const cuadrilla = String(this.numeroCuadrilla || '').trim();
                    const lote = String(this.numeroLote || '').trim();

                    if (!this.tarjetaValidada) {
                        this.error = 'Primero debe escanear y validar una tarjeta limpia.';
                        return;
                    }

                    if (!cuadrilla || !lote) {
                        this.error = 'Complete el número de cuadrilla y el número de lote.';
                        return;
                    }

                    if (cuadrilla.includes('|') || lote.includes('|')) {
                        this.error = 'Los campos no pueden contener el carácter "|".';
                        return;
                    }

                    if (this.cedulas.length === 0) {
                        this.error = 'Agregue al menos una cédula de cortador.';
                        return;
                    }

                    const datos = {
                        batchUuid: window.NfcService.generateUuid(),
                        supervisorId: this.userId,
                        numeroCuadrilla: cuadrilla,
                        numeroLote: lote,
                        fechaHoraSupervisor: window.NfcService.formatLocalDateTime(new Date()),
                        cedulas: this.cedulas,
                    };

                    const payload = window.NfcService.buildState1(datos);

                    // La tarjeta almacena el contenido encriptado (hex), por lo
                    // que se valida el tamaño real que se escribirá.
                    this.bytesPayload = window.NfcService.estimateEncryptedByteLength(payload);

                    if (this.bytesPayload > 880) {
                        this.error = 'El contenido (' + this.bytesPayload + ' bytes) excede la capacidad de una tarjeta NTAG216. Reduzca la cantidad de cédulas.';
                        return;
                    }

                    this.payloadPendiente = payload;
                    this.datosPendientes = datos;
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

                        // Escribir en la tarjeta (sin bloquearla: debe poder
                        // reutilizarse en las etapas de conductor y báscula).
                        await window.nfcService.write(payloadFinal);

                        const datosPanel = this.datosPendientes;

                        this.codigoPanel = datosPanel ? datosPanel.batchUuid : '';
                        this.modalEscritura = false;
                        this.tarjetaValidada = false;
                        this.numeroCuadrilla = '';
                        this.numeroLote = '';
                        this.cedulaInput = '';
                        this.cedulas = [];
                        this.payloadPendiente = '';
                        this.datosPendientes = null;
                        this.bytesPayload = 0;
                        this.exito = 'Datos guardados en la tarjeta correctamente (encriptados y protegidos).';
                        this.panelEstado = 'Enviando al panel administrativo...';

                        if (datosPanel) {
                            await this.sincronizarPanel(datosPanel);
                        } else {
                            this.panelEstado = 'El panel se actualizará cuando báscula procese la tarjeta.';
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

                async sincronizarPanel(datos) {
                    if (!datos || !window.OfflineSync) {
                        this.panelEstado = 'El panel se actualizará cuando báscula procese la tarjeta.';
                        return;
                    }

                    const payload = {
                        batch_uuid: datos.batchUuid,
                        supervisor_id: datos.supervisorId,
                        numero_cuadrilla: datos.numeroCuadrilla,
                        numero_lote: datos.numeroLote,
                        fecha_hora_supervisor: datos.fechaHoraSupervisor,
                        cedulas_cortadores: datos.cedulas,
                    };

                    const token = window.localStorage.getItem('nfc_api_token');
                    let motivoCola = 'Registro en cola; se enviará al panel cuando haya conexión.';

                    if (!token) {
                        motivoCola = 'No hay token de sesión. El registro quedó en cola; vuelva a iniciar sesión y use "Enviar cola".';
                    } else if (navigator.onLine) {
                        const headers = {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                            Authorization: 'Bearer ' + token,
                        };
                        const controller = new AbortController();
                        const timeoutId = window.setTimeout(() => controller.abort(), 15000);

                        try {
                            const response = await fetch(
                                window.OfflineSync.apiUrl('/api/cosechas/supervisor'),
                                {
                                    method: 'POST',
                                    headers: headers,
                                    body: JSON.stringify(payload),
                                    signal: controller.signal,
                                }
                            );

                            if (response.ok) {
                                this.panelEstado = 'Registro visible en el panel administrativo.';
                                await this.refrescarPendientes();
                                return;
                            }

                            if (response.status === 401) {
                                motivoCola = 'La sesión expiró. El registro quedó en cola; vuelva a iniciar sesión y use "Enviar cola".';
                            } else if (response.status === 403 || response.status === 422) {
                                this.panelEstado = 'La tarjeta quedó guardada. El panel se actualizará al procesar en báscula.';
                                return;
                            }
                        } catch (error) {
                            // Error de red o tiempo de espera: se encola.
                        } finally {
                            window.clearTimeout(timeoutId);
                        }
                    }

                    try {
                        await window.OfflineSync.enqueue(Object.assign({}, payload, {
                            endpoint: '/api/cosechas/supervisor',
                            sync_role: 'supervisor',
                        }));
                        this.panelEstado = motivoCola;
                        await this.refrescarPendientes();
                    } catch (error) {
                        // La tarjeta es la fuente principal; no se bloquea al
                        // supervisor si IndexedDB no está disponible.
                        this.panelEstado = 'La tarjeta quedó guardada. El panel se actualizará al procesar en báscula.';
                    }
                },

                cancelar() {
                    this.error = '';
                    this.exito = '';
                    this.panelEstado = '';
                    this.codigoPanel = '';
                    this.tarjetaValidada = false;
                    this.numeroCuadrilla = '';
                    this.numeroLote = '';
                    this.cedulaInput = '';
                    this.cedulas = [];
                    this.payloadPendiente = '';
                    this.datosPendientes = null;
                    this.bytesPayload = 0;
                },
            };
        }
    </script>
@endpush
