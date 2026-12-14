@extends('layouts.field')

@section('title', 'Etapa 3 · Báscula')
@section('shell_class', 'max-w-2xl')

@section('content')
    <div x-data="basculaApp()" x-init="init(); $dispatch('campo-listo')" class="space-y-4">
        <section class="rounded-2xl border border-sky-100 bg-white p-4 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-sky-700">Etapa 3</p>
                    <h2 class="text-lg font-black leading-tight text-slate-900">Recepción en báscula</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        Lea la tarjeta, registre la cosecha en el sistema y limpiela solo después
                        de confirmar el guardado.
                    </p>
                </div>
                <span class="shrink-0 rounded-full bg-sky-50 px-3 py-1 text-[10px] font-bold uppercase tracking-widest text-sky-700 ring-1 ring-sky-200">
                    Báscula
                </span>
            </div>

            <div class="mt-3 flex flex-wrap items-center gap-2 text-[10px] font-bold uppercase tracking-wider">
                <span x-show="webNfc" class="rounded-full bg-green-50 px-2.5 py-1 text-green-700 ring-1 ring-green-200">Web NFC disponible</span>
                <span x-show="!webNfc" x-cloak class="rounded-full bg-slate-100 px-2.5 py-1 text-slate-600 ring-1 ring-slate-200">Web NFC no disponible</span>
                <span class="rounded-full bg-sky-50 px-2.5 py-1 text-sky-700 ring-1 ring-sky-200">
                    Cola local: <span x-text="pendientes"></span>
                </span>
                <a href="{{ route('admin.index') }}" class="rounded-full bg-slate-900 px-2.5 py-1 text-white transition hover:bg-slate-800">
                    Ver registros consolidados
                </a>
            </div>
        </section>

        <div x-show="exito" x-cloak class="rounded-2xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-800" x-text="exito"></div>
        <div x-show="error" x-cloak class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800" x-text="error"></div>
        <div x-show="advertencia" x-cloak class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-800" x-text="advertencia"></div>

        {{-- Lectura de tarjeta --}}
        {{-- Sin x-cloak: debe verse aunque Alpine no cargue (mejora progresiva). --}}
        <section x-show="!datos" class="rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-sm">
            <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-3xl bg-sky-50 text-4xl ring-1 ring-sky-100">⚖️</div>
            <h3 class="mt-4 text-xl font-black text-slate-900">Leer tarjeta en báscula</h3>
            <p class="mx-auto mt-2 max-w-xs text-sm text-slate-600">
                Acerque la tarjeta con datos completos (Estado 2). El registro se enviará
                automáticamente. La tarjeta se limpia al pulsar "Limpiar tarjeta y finalizar".
            </p>

            <button type="button" @click="escanear()" :disabled="cargando || enviando"
                    class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-sky-800 px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-sky-900/20 transition hover:bg-sky-900 disabled:cursor-wait disabled:opacity-70">
                <span x-show="!cargando">Leer tarjeta en báscula</span>
                <span x-show="cargando" x-cloak>Acerque la tarjeta...</span>
            </button>

            <details class="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-3 text-left">
                <summary class="cursor-pointer text-xs font-bold uppercase tracking-wider text-slate-500">
                    Lector USB / ingreso manual (PC)
                </summary>
                <p class="mt-2 text-xs leading-relaxed text-slate-500">
                    Si su lector USB emula teclado, haga clic en el campo, escanee la tarjeta
                    y presione Enter. También puede pegar la cadena NDEF manualmente.
                </p>
                <div class="mt-2 flex gap-2">
                    <input x-ref="usbInput" type="text" @keydown.enter.prevent="procesarManual()"
                           placeholder="Cadena NDEF de la tarjeta"
                           class="min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-sky-600 focus:ring-2 focus:ring-sky-600/30">
                    <button type="button" @click="procesarManual()"
                            class="shrink-0 rounded-lg bg-slate-900 px-3 py-2 text-xs font-bold text-white transition hover:bg-slate-800">
                        Procesar
                    </button>
                </div>
            </details>
        </section>

        {{-- Datos leídos + resultado del registro --}}
        <section x-show="datos" x-cloak class="space-y-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-sky-700">Tarjeta Estado 2</p>
                        <h3 class="text-base font-black text-slate-900">Información completa de la cosecha</h3>
                    </div>
                    <span x-show="registroConfirmado" class="shrink-0 rounded-full bg-green-100 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-green-800">
                        Guardado
                    </span>
                    <span x-show="!registroConfirmado" class="shrink-0 rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-amber-800">
                        Sin guardar
                    </span>
                </div>

                <div class="mt-3 rounded-xl bg-slate-50 px-3 py-2">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Código único de asignación</p>
                    <p class="mt-1 break-all font-mono text-[11px] text-slate-700" x-text="datos ? datos.batch_uuid : ''"></p>
                </div>

                <dl class="mt-3 grid grid-cols-2 gap-3 text-sm">
                    <div class="rounded-xl bg-slate-50 px-3 py-2">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Cuadrilla</dt>
                        <dd class="mt-1 font-bold text-slate-900" x-text="datos ? datos.numero_cuadrilla : '—'"></dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 px-3 py-2">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Lote</dt>
                        <dd class="mt-1 font-bold text-slate-900" x-text="datos ? datos.numero_lote : '—'"></dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 px-3 py-2">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Supervisor (ID)</dt>
                        <dd class="mt-1 font-bold text-slate-900" x-text="datos ? datos.supervisor_id : '—'"></dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 px-3 py-2">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Conductor (ID)</dt>
                        <dd class="mt-1 font-bold text-slate-900" x-text="datos ? datos.conductor_id : '—'"></dd>
                    </div>
                    <div class="col-span-2 rounded-xl bg-slate-50 px-3 py-2">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Fecha / hora del corte (supervisor)</dt>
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
                        </dd>
                    </div>
                    <div class="rounded-xl bg-sky-50 px-3 py-2 ring-1 ring-sky-100">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-sky-500">Tipo de registro</dt>
                        <dd class="mt-1 text-lg font-black text-sky-900" x-text="datos && datos.tipo === 'timbo' ? 'Por timbos' : 'Por malla'"></dd>
                    </div>
                    <div class="rounded-xl bg-sky-50 px-3 py-2 ring-1 ring-sky-100">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-sky-500"
                            x-text="datos && datos.tipo === 'timbo' ? 'Número de timbos' : 'Número de racimos'"></dt>
                        <dd class="mt-1 text-lg font-black text-sky-900"
                            x-text="datos ? (datos.tipo === 'timbo' ? datos.numero_timbos : datos.numero_racimos) : '—'"></dd>
                    </div>
                    <div class="rounded-xl bg-sky-50 px-3 py-2 ring-1 ring-sky-100">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-sky-500">Kilos de fruta (kg)</dt>
                        <dd class="mt-1 text-lg font-black text-sky-900" x-text="datos ? datos.peso : '—'"></dd>
                    </div>
                    <div class="col-span-2 rounded-xl bg-sky-50 px-3 py-2 ring-1 ring-sky-100">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-sky-500">Placa</dt>
                        <dd class="mt-1 font-bold text-sky-900" x-text="datos ? (datos.placa || '—') : '—'"></dd>
                    </div>
                    <div class="col-span-2 rounded-xl bg-slate-50 px-3 py-2">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Fecha / hora del conductor</dt>
                        <dd class="mt-1 font-bold text-slate-900" x-text="datos ? datos.fecha_hora_conductor : '—'"></dd>
                    </div>
                </dl>

                <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs leading-relaxed text-slate-500">
                    La tarjeta se limpia únicamente después de confirmar el guardado en el
                    servidor o en la cola segura de IndexedDB.
                </div>

                <p x-show="enviando" x-cloak class="mt-3 rounded-xl bg-sky-50 px-3 py-2 text-center text-xs font-semibold text-sky-700">
                    Registrando en el servidor... espere un momento.
                </p>

                <p x-show="error" x-cloak class="mt-3 rounded-xl bg-red-50 px-3 py-2 text-center text-xs font-semibold text-red-700" x-text="error"></p>

                <button x-show="tarjetaPendienteLimpieza" x-cloak type="button" @click="limpiarTarjeta()"
                        :disabled="limpiando"
                        class="mt-3 w-full rounded-2xl bg-red-700 px-5 py-3.5 text-sm font-bold text-white transition hover:bg-red-800 disabled:cursor-wait disabled:opacity-70">
                    <span x-show="!limpiando">Limpiar tarjeta y finalizar</span>
                    <span x-show="limpiando" x-cloak>Limpiando...</span>
                </button>

                <button x-show="!registroConfirmado && !tarjetaPendienteLimpieza && !enviando" x-cloak type="button" @click="cancelar()"
                        :disabled="enviando || limpiando"
                        class="mt-3 w-full rounded-2xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">
                    Descartar y leer otra tarjeta
                </button>
            </div>
        </section>

        {{-- Cola local --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-slate-400">Sincronización</p>
                    <p class="mt-1 text-sm font-bold text-slate-900">
                        Cola local:
                        <span x-text="pendientes"></span>
                        pendiente(s)
                    </p>
                    <p class="mt-1 text-xs text-slate-500">Se reintenta al recuperar conexión y cada 60 segundos.</p>
                </div>
                <button type="button" @click="sincronizar()" :disabled="sincronizando || pendientes === 0"
                        class="shrink-0 rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-40">
                    <span x-show="!sincronizando">Sincronizar</span>
                    <span x-show="sincronizando" x-cloak>Sincronizando...</span>
                </button>
            </div>
            <p x-show="syncMessage" x-cloak class="mt-3 rounded-xl bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-600" x-text="syncMessage"></p>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        function basculaApp() {
            return {
                webNfc: window.NfcService.isWebNfcSupported(),
                cargando: false,
                enviando: false,
                limpiando: false,
                datos: null,
                error: '',
                exito: '',
                advertencia: '',
                registroConfirmado: false,
                guardadoEn: '',
                tarjetaPendienteLimpieza: false,
                operacion: 0,
                pendientes: 0,
                sincronizando: false,
                syncMessage: '',

                async init() {
                    await this.refrescarPendientes();

                    window.addEventListener('offline-sync:finished', (event) => {
                        const detail = event.detail || {};
                        this.pendientes = detail.pending || 0;

                        if (detail.synced > 0) {
                            this.advertencia = 'Se sincronizaron ' + detail.synced + ' registro(s) de la cola local.';
                        }

                        this.refrescarPendientes();
                    });
                },

                async refrescarPendientes() {
                    try {
                        this.pendientes = await window.OfflineSync.countForRole('bascula');
                    } catch (error) {
                        this.pendientes = 0;
                    }
                },

                resetMensajes() {
                    this.error = '';
                    this.exito = '';
                    this.advertencia = '';
                    this.syncMessage = '';
                },

                async escanear() {
                    if (this.tarjetaPendienteLimpieza) {
                        this.error = 'Primero limpie la tarjeta anterior antes de leer una nueva.';
                        return;
                    }

                    this.resetMensajes();
                    this.datos = null;
                    this.registroConfirmado = false;
                    this.tarjetaPendienteLimpieza = false;
                    const operacion = ++this.operacion;
                    this.cargando = true;

                    try {
                        const raw = await window.nfcService.read();

                        if (operacion !== this.operacion) {
                            return;
                        }

                        await this.procesarPayload(raw, operacion);
                    } catch (error) {
                        this.error = error && error.message ? error.message : 'No se pudo leer la tarjeta.';
                    } finally {
                        this.cargando = false;
                    }
                },

                procesarManual() {
                    const input = this.$refs.usbInput;
                    const raw = input ? input.value : '';

                    if (input) {
                        input.value = '';
                    }

                    if (!raw || !raw.trim()) {
                        this.error = 'No se recibieron datos del lector USB o del campo manual.';
                        return;
                    }

                    this.resetMensajes();
                    const operacion = ++this.operacion;
                    this.cargando = true;

                    this.procesarPayload(raw, operacion)
                        .catch((error) => {
                            this.error = error && error.message ? error.message : 'No se pudo procesar la tarjeta.';
                        })
                        .finally(() => {
                            this.cargando = false;
                        });
                },

                async procesarPayload(raw, operacion = this.operacion) {
                    const tarjeta = window.nfcService.parse(raw);

                    if (operacion !== this.operacion) {
                        return;
                    }

                    if (tarjeta.status === 0) {
                        throw new Error('La tarjeta está vacía (Estado 0). No tiene datos de cosecha para registrar.');
                    }

                    if (tarjeta.status === 1) {
                        throw new Error('La tarjeta solo tiene datos del supervisor (Estado 1). Falta la recolección del conductor.');
                    }

                    this.datos = tarjeta.data;
                    this.registroConfirmado = false;
                    this.tarjetaPendienteLimpieza = false;

                    await this.registrar(operacion);
                },

                async registrar(operacion = this.operacion) {
                    if (!this.datos || operacion !== this.operacion) {
                        return;
                    }

                    const payload = {
                        batch_uuid: this.datos.batch_uuid,
                        supervisor_id: this.datos.supervisor_id,
                        numero_cuadrilla: this.datos.numero_cuadrilla,
                        numero_lote: this.datos.numero_lote,
                        fecha_hora_supervisor: this.datos.fecha_hora_supervisor,
                        cedulas_cortadores: this.datos.cedulas_cortadores,
                        conductor_id: this.datos.conductor_id,
                        tipo: this.datos.tipo || 'malla',
                        numero_racimos: this.datos.numero_racimos,
                        numero_timbos: this.datos.numero_timbos,
                        peso: this.datos.peso,
                        fecha_hora_conductor: this.datos.fecha_hora_conductor,
                    };

                    const token = window.localStorage.getItem('nfc_api_token');

                    if (!token) {
                        this.error = 'No hay token de sincronización en este dispositivo. Cierre sesión, vuelva a entrar y lea la tarjeta nuevamente.';
                        return;
                    }

                    const headers = {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        Authorization: 'Bearer ' + token,
                    };

                    let guardado = false;
                    let destino = '';
                    let duplicado = false;
                    this.enviando = true;

                    try {
                        if (navigator.onLine) {
                            const controller = new AbortController();
                            const timeoutId = window.setTimeout(() => controller.abort(), 15000);

                            try {
                                const response = await fetch(
                                    window.OfflineSync.apiUrl('/api/cosechas/registrar'),
                                    {
                                        method: 'POST',
                                        headers: headers,
                                        body: JSON.stringify(payload),
                                        signal: controller.signal,
                                    }
                                );

                                if (response.status === 422) {
                                    const body = await response.json().catch(() => ({}));
                                    const errores = body && body.errors ? body.errors : {};
                                    const primero = Object.keys(errores).length
                                        ? errores[Object.keys(errores)[0]][0]
                                        : 'Los datos no pasaron la validación del servidor.';
                                    const validationError = new Error('El servidor rechazó el registro: ' + primero);
                                    validationError.code = 'validation';
                                    throw validationError;
                                }

                                if (response.status === 401 || response.status === 403) {
                                    const authError = new Error('La sesión de sincronización expiró (HTTP ' + response.status + '). Cierre sesión, vuelva a entrar y lea la tarjeta nuevamente.');
                                    authError.code = 'auth';
                                    throw authError;
                                }

                                if (!response.ok) {
                                    const networkError = new Error('network');
                                    networkError.code = 'network';
                                    throw networkError;
                                }

                                const body = await response.json().catch(() => ({}));
                                guardado = true;
                                destino = 'servidor';
                                duplicado = Boolean(body && body.duplicado);
                            } catch (error) {
                                if (error && (error.code === 'validation' || error.code === 'auth')) {
                                    this.error = error.message;
                                    return;
                                }

                                // Error de red o tiempo de espera: se encola en IndexedDB.
                            } finally {
                                window.clearTimeout(timeoutId);
                            }
                        }

                        if (operacion !== this.operacion) {
                            return;
                        }

                        if (!guardado) {
                            await window.OfflineSync.enqueue(Object.assign({}, payload, {
                                endpoint: '/api/cosechas/registrar',
                                sync_role: 'bascula',
                            }));

                            if (operacion !== this.operacion) {
                                return;
                            }

                            guardado = true;
                            destino = 'cola';
                        }

                        if (guardado) {
                            this.registroConfirmado = true;
                            this.guardadoEn = destino;
                            this.tarjetaPendienteLimpieza = true;

                            if (duplicado) {
                                this.advertencia = 'Este código único ya estaba registrado. No se subió información duplicada; puede limpiar la tarjeta.';
                            } else if (destino === 'cola') {
                                this.advertencia = 'Registro guardado en la cola local. Toque "Limpiar tarjeta y finalizar".';
                            } else {
                                this.advertencia = 'Registro guardado en el sistema. Toque "Limpiar tarjeta y finalizar".';
                            }

                            await this.refrescarPendientes();
                        }
                    } catch (error) {
                        this.error = 'No se pudo guardar el registro en la cola local: ' + (error.message || 'error desconocido');
                    } finally {
                        this.enviando = false;
                    }
                },

                async limpiarTarjeta() {
                    if (!this.registroConfirmado) {
                        return;
                    }

                    this.error = '';
                    this.limpiando = true;

                    try {
                        await window.nfcService.write('0');

                        this.tarjetaPendienteLimpieza = false;
                        this.registroConfirmado = false;
                        this.datos = null;
                        this.advertencia = '';

                        this.exito = this.guardadoEn === 'cola'
                            ? 'Registro guardado en la cola local (se sincronizará al recuperar conexión) y tarjeta NFC limpiada con éxito.'
                            : 'Registro guardado en el sistema y tarjeta NFC limpiada con éxito.';

                        this.guardadoEn = '';
                        this.operacion++;
                        await this.refrescarPendientes();
                    } catch (error) {
                        this.tarjetaPendienteLimpieza = true;
                        this.error = 'El registro quedó guardado, pero no se pudo limpiar la tarjeta: '
                            + (error && error.message ? error.message : 'acerque la tarjeta e intente de nuevo.');
                    } finally {
                        this.limpiando = false;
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
                            this.syncMessage = 'La sesión expiró. Cierre sesión, vuelva a entrar y use "Sincronizar".';
                        } else if (result.synced > 0) {
                            this.syncMessage = 'Se sincronizaron ' + result.synced + ' registro(s).'
                                + (result.failed > 0 ? ' ' + result.failed + ' quedaron pendientes.' : '');
                        } else if (result.failed > 0) {
                            this.syncMessage = 'No se pudieron enviar ' + result.failed + ' registro(s). Verifique la sesión y la conexión.';
                        } else {
                            this.syncMessage = 'No había registros nuevos para sincronizar.';
                        }
                    } catch (error) {
                        this.syncMessage = 'No se pudo sincronizar: ' + (error.message || 'error desconocido');
                    } finally {
                        this.sincronizando = false;
                    }
                },

                cancelar() {
                    this.error = '';
                    this.exito = '';
                    this.advertencia = '';
                    this.datos = null;
                    this.registroConfirmado = false;
                    this.guardadoEn = '';
                    this.tarjetaPendienteLimpieza = false;
                },
            };
        }
    </script>
@endpush
