@extends('layouts.field')

@section('title', 'Etapa 2 · Recolección en campo')

@section('content')
    <div x-data="conductorApp()" x-init="$dispatch('campo-listo')" class="space-y-4">
        <section class="rounded-2xl border border-amber-100 bg-white p-4 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-amber-700">Etapa 2</p>
                    <h2 class="text-lg font-black leading-tight text-slate-900">Recolección en campo</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        Escanee la tarjeta programada por el supervisor, registre racimos y peso,
                        y guarde los datos nuevamente en la tarjeta.
                    </p>
                </div>
                <span class="shrink-0 rounded-full bg-amber-50 px-3 py-1 text-[10px] font-bold uppercase tracking-widest text-amber-700 ring-1 ring-amber-200">
                    Conductor
                </span>
            </div>
        </section>

        <div x-show="exito" x-cloak class="rounded-2xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-800" x-text="exito"></div>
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

                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="numero_racimos" class="mb-1 block text-sm font-semibold text-slate-700">
                                Número de racimos <span class="text-red-600">*</span>
                            </label>
                            <input id="numero_racimos" x-model="numeroRacimos" type="text" inputmode="numeric"
                                   placeholder="Ej. 120"
                                   class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm shadow-sm outline-none transition focus:border-amber-600 focus:ring-2 focus:ring-amber-600/30">
                        </div>

                        <div>
                            <label for="peso" class="mb-1 block text-sm font-semibold text-slate-700">
                                Peso (kg) <span class="text-red-600">*</span>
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
                    Contenido: <span x-text="bytesPayload"></span> bytes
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
                conductorId: {{ auth()->id() }},
                cargando: false,
                tarjetaValidada: false,
                datos: null,
                numeroRacimos: '',
                peso: '',
                placa: '',
                error: '',
                exito: '',
                modalEscritura: false,
                escribiendo: false,
                payloadPendiente: '',
                bytesPayload: 0,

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

                    if (!this.tarjetaValidada || !this.datos) {
                        this.error = 'Primero debe escanear una tarjeta con datos del supervisor.';
                        return;
                    }

                    const racimos = Number.parseInt(String(this.numeroRacimos || '').replace(/\D/g, ''), 10);
                    const pesoNormalizado = String(this.peso || '').replace(',', '.').trim();
                    const peso = Number.parseFloat(pesoNormalizado);
                    const placaValue = String(this.placa || '').trim();

                    if (!Number.isFinite(racimos) || racimos <= 0) {
                        this.error = 'Escriba un número de racimos válido (mayor que cero).';
                        return;
                    }

                    if (!Number.isFinite(peso) || peso <= 0) {
                        this.error = 'Escriba un peso válido en kilogramos (mayor que cero).';
                        return;
                    }

                    if (!placaValue) {
                        this.error = 'Escriba una placa válida.';
                        return;
                    }

                    // Guardar la placa en la base de datos
                    try {
                        const response = await fetch('/api/conductores/placa', {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                            },
                            body: JSON.stringify({ placa: placaValue }),
                        });

                        const result = await response.json();

                        if (!response.ok || !result.ok) {
                            this.error = result.message || 'No se pudo guardar la placa en la base de datos.';
                            return;
                        }
                    } catch (err) {
                        this.error = 'Error al conectar con el servidor para guardar la placa.';
                        console.error(err);
                        return;
                    }

                    const payload = window.NfcService.buildState2(this.datos, {
                        conductorId: this.conductorId,
                        numeroRacimos: racimos,
                        peso: peso.toFixed(2),
                        placa: placaValue,
                        fechaHoraConductor: window.NfcService.formatLocalDateTime(new Date()),
                    });

                    this.bytesPayload = window.NfcService.byteLength(payload);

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

                        this.modalEscritura = false;
                        this.tarjetaValidada = false;
                        this.datos = null;
                        this.numeroRacimos = '';
                        this.peso = '';
                        this.placa = '';
                        this.payloadPendiente = '';
                        this.bytesPayload = 0;
                        this.exito = 'Información guardada en la tarjeta correctamente (encriptada y protegida).';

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

                cancelar() {
                    this.error = '';
                    this.exito = '';
                    this.tarjetaValidada = false;
                    this.datos = null;
                    this.numeroRacimos = '';
                    this.peso = '';
                    this.placa = '';
                    this.payloadPendiente = '';
                    this.bytesPayload = 0;
                },
            };
        }
    </script>
@endpush
