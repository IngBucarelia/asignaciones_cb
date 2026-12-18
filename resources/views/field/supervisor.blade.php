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
                        Registre cuadrilla, lote y cortadores. Los datos se escriben
                        directamente en la tarjeta NFC; no se requiere internet. Si hay conexión,
                        el registro también aparece en el panel administrativo como pendiente.
                    </p>
                </div>
                <span class="shrink-0 rounded-full bg-green-50 px-3 py-1 text-[10px] font-bold uppercase tracking-widest text-green-700 ring-1 ring-green-200">
                    Supervisor
                </span>
            </div>
        </section>

        {{-- Catálogo de lotes: disponible sin leer tarjeta y sin conexión --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-slate-400">Lotes</p>
                    <p class="mt-1 text-sm font-bold text-slate-900">Catálogo de lotes</p>
                    <p class="mt-1 text-xs text-slate-500">
                        Disponible sin conexión. Los cambios se guardan en el dispositivo y se
                        sincronizan cuando recupere internet.
                    </p>
                </div>
                <button type="button" @click="abrirModalLotes()"
                        class="shrink-0 rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-slate-800">
                    Registrar nuevo lote
                </button>
            </div>
            <p x-show="lotesPendientes > 0" x-cloak
               class="mt-3 rounded-xl bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800">
                <span x-text="lotesPendientes"></span> cambio(s) de lotes pendientes de sincronizar.
            </p>
            <p x-show="lotesSyncMessage" x-cloak
               class="mt-2 text-xs font-semibold text-slate-500" x-text="lotesSyncMessage"></p>
        </section>

        {{-- Catálogo de cortadores: disponible sin leer tarjeta y sin conexión --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-slate-400">Cortadores</p>
                    <p class="mt-1 text-sm font-bold text-slate-900">Catálogo de cortadores</p>
                    <p class="mt-1 text-xs text-slate-500">
                        Disponible sin conexión. Los cambios se guardan en el dispositivo y se
                        sincronizan cuando recupere internet.
                    </p>
                </div>
                <button type="button" @click="abrirModalCortadores()"
                        class="shrink-0 rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-slate-800">
                    Registrar nuevo cortador
                </button>
            </div>
            <p x-show="cortadoresPendientes > 0" x-cloak
               class="mt-3 rounded-xl bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800">
                <span x-text="cortadoresPendientes"></span> cambio(s) de cortadores pendientes de sincronizar.
            </p>
            <p x-show="cortadoresSyncMessage" x-cloak
               class="mt-2 text-xs font-semibold text-slate-500" x-text="cortadoresSyncMessage"></p>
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

                    <div class="relative" @click.outside="loteListaAbierta = false">
                        <label for="numero_lote" class="mb-1 block text-sm font-semibold text-slate-700">
                            Número de lote <span class="text-red-600">*</span>
                        </label>
                        <div class="relative">
                            <input id="numero_lote" x-model="loteBusqueda" type="text" maxlength="50"
                                   @focus="abrirListaLote($event)"
                                   @input="alEscribirLote()"
                                   @keydown.enter.prevent="seleccionarPrimerLote()"
                                   @keydown.escape="loteListaAbierta = false"
                                   placeholder="Buscar y seleccionar lote" autocomplete="off"
                                   role="combobox"
                                   :aria-expanded="loteListaAbierta ? 'true' : 'false'"
                                   aria-controls="lista-lotes-supervisor"
                                   class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 pr-10 text-sm shadow-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
                            <button type="button" x-show="loteBusqueda !== '' || numeroLote !== ''"
                                    @click="limpiarLote()" aria-label="Limpiar lote seleccionado"
                                    class="absolute right-2 top-1/2 flex h-7 w-7 -translate-y-1/2 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                                ×
                            </button>
                        </div>
                        <template x-if="loteListaAbierta">
                            <div id="lista-lotes-supervisor" role="listbox"
                                 class="absolute z-20 mt-1 max-h-56 w-full overflow-auto rounded-xl border border-slate-200 bg-white py-1 shadow-xl">
                                <template x-for="lote in lotesFiltrados()" :key="lote">
                                    <button type="button" role="option"
                                            :aria-selected="numeroLote === lote ? 'true' : 'false'"
                                            @click="seleccionarLote(lote)"
                                            class="flex w-full items-center justify-between px-4 py-2 text-left text-sm text-slate-700 transition hover:bg-green-50"
                                            :class="numeroLote === lote ? 'bg-green-50 font-bold text-green-800' : ''">
                                        <span x-text="lote"></span>
                                        <span x-show="numeroLote === lote" class="text-xs">✓</span>
                                    </button>
                                </template>
                                <p x-show="lotesFiltrados().length === 0"
                                   class="px-4 py-2 text-xs text-slate-400">
                                    No se encontraron lotes.
                                </p>
                            </div>
                        </template>
                        <p x-show="numeroLote === '' && loteBusqueda !== ''" x-cloak
                           class="mt-1 text-xs text-slate-500">
                            Seleccione un lote de la lista.
                        </p>
                    </div>
                </div>

                <div class="mt-4" @click.outside="cortadorListaAbierta = false">
                    <label for="cortador_select" class="mb-1 block text-sm font-semibold text-slate-700">
                        Cortadores <span class="text-red-600">*</span>
                    </label>
                    <div class="flex gap-2">
                        <div class="relative min-w-0 flex-1">
                            <input id="cortador_select" x-model="cortadorBusqueda" type="text" maxlength="150"
                                   @focus="abrirListaCortador($event)"
                                   @input="alEscribirCortador()"
                                   @keydown.enter.prevent="agregarCedula()"
                                   @keydown.escape="cortadorListaAbierta = false"
                                   placeholder="Buscar y seleccionar cédula" autocomplete="off"
                                   role="combobox"
                                   :aria-expanded="cortadorListaAbierta ? 'true' : 'false'"
                                   aria-controls="lista-cortadores-supervisor"
                                   class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 pr-10 text-sm shadow-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
                            <button type="button" x-show="cortadorBusqueda !== '' || cortadorSeleccionado !== ''"
                                    @click="limpiarCortador()" aria-label="Limpiar cortador seleccionado"
                                    class="absolute right-2 top-1/2 flex h-7 w-7 -translate-y-1/2 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                                ×
                            </button>
                            <template x-if="cortadorListaAbierta">
                                <div id="lista-cortadores-supervisor" role="listbox"
                                     class="absolute z-20 mt-1 max-h-56 w-full overflow-auto rounded-xl border border-slate-200 bg-white py-1 shadow-xl">
                                    <template x-for="cortador in cortadoresFiltrados()" :key="cortador.cedula">
                                        <button type="button" role="option"
                                                :aria-selected="cortadorSeleccionado === cortador.cedula ? 'true' : 'false'"
                                                @click="seleccionarCortador(cortador)"
                                                class="flex w-full items-center justify-between px-4 py-2 text-left text-sm text-slate-700 transition hover:bg-green-50"
                                                :class="cortadorSeleccionado === cortador.cedula ? 'bg-green-50 font-bold text-green-800' : ''">
                                            <span x-text="cortador.cedula"></span>
                                            <span x-show="cortadorSeleccionado === cortador.cedula" class="text-xs">✓</span>
                                        </button>
                                    </template>
                                    <p x-show="cortadoresFiltrados().length === 0"
                                       class="px-4 py-2 text-xs text-slate-400">
                                        No se encontraron cortadores.
                                    </p>
                                </div>
                            </template>
                        </div>
                        <button type="button" @click="agregarCedula()"
                                class="shrink-0 rounded-xl bg-slate-900 px-4 py-3 text-sm font-bold text-white transition hover:bg-slate-800">
                            Agregar
                        </button>
                    </div>
                    <p x-show="cortadorBusqueda !== '' && cortadorSeleccionado === ''" x-cloak
                       class="mt-1 text-xs text-slate-500">
                        Seleccione una cédula de la lista.
                    </p>

                    <div class="mt-3 flex flex-wrap gap-2">
                        <template x-for="(cedula, index) in cedulas" :key="cedula">
                            <span class="inline-flex max-w-full min-w-0 items-center gap-1 rounded-full bg-green-100 px-3 py-1 text-xs font-bold text-green-800 ring-1 ring-green-200">
                                <span class="break-words" x-text="textoCortador(cedula)"></span>
                                <button type="button" @click="quitarCedula(index)"
                                        class="ml-1 flex h-4 w-4 items-center justify-center rounded-full bg-green-800 text-[10px] leading-none text-white">
                                    ×
                                </button>
                            </span>
                        </template>
                    </div>

                    <p x-show="cedulas.length === 0" class="mt-2 text-xs text-slate-400">
                        Aún no hay cortadores agregados.
                    </p>
                    <p class="mt-2 text-xs text-slate-500">
                        En la lista solo se muestra la cédula; al agregar verá cédula y nombre.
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

        {{-- Modal para registrar o eliminar lotes del catálogo --}}
        <div x-show="modalLotes" x-cloak
             class="fixed inset-0 z-50 flex items-end justify-center bg-slate-950/70 p-4 sm:items-center">
            <div class="w-full max-w-md rounded-3xl bg-white p-5 shadow-2xl" @click.outside="modalLotes = false">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-black text-slate-900">Registrar o eliminar lotes</h3>
                        <p class="mt-1 text-xs text-slate-500">
                            Los cambios quedan guardados en este dispositivo y se sincronizan
                            con el servidor cuando haya conexión.
                        </p>
                    </div>
                    <button type="button" @click="modalLotes = false" aria-label="Cerrar"
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-lg leading-none text-slate-600 transition hover:bg-slate-200">
                        ×
                    </button>
                </div>

                <div class="mt-4">
                    <label for="nuevo_lote" class="mb-1 block text-sm font-semibold text-slate-700">
                        Nuevo número de lote
                    </label>
                    <div class="flex gap-2">
                        <input id="nuevo_lote" x-model="nuevoLote" @keydown.enter.prevent="registrarLote()"
                               type="text" maxlength="50" placeholder="Ej. 7-2026" autocomplete="off"
                               class="min-w-0 flex-1 rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm shadow-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
                        <button type="button" @click="registrarLote()"
                                class="shrink-0 rounded-xl bg-green-800 px-4 py-3 text-sm font-bold text-white transition hover:bg-green-900">
                            Registrar
                        </button>
                    </div>
                    <p x-show="loteError" x-cloak class="mt-2 text-xs font-semibold text-red-700" x-text="loteError"></p>
                    <p x-show="loteMensaje" x-cloak class="mt-2 text-xs font-semibold text-green-700" x-text="loteMensaje"></p>
                </div>

                <div class="mt-4">
                    <div class="flex items-center justify-between gap-2">
                        <label for="buscar_lote_modal" class="text-xs font-semibold text-slate-600">
                            Lotes registrados (<span x-text="lotes.length"></span>)
                        </label>
                        <button type="button" x-show="lotesPendientes > 0" @click="sincronizarLotes(true)"
                                :disabled="sincronizandoLotes"
                                class="text-[11px] font-bold text-sky-700 underline disabled:opacity-50">
                            <span x-show="!sincronizandoLotes">Sincronizar ahora</span>
                            <span x-show="sincronizandoLotes" x-cloak>Sincronizando...</span>
                        </button>
                    </div>
                    <input id="buscar_lote_modal" x-model="busquedaLotesModal" type="text"
                           placeholder="Buscar lote..." autocomplete="off"
                           class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm shadow-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
                    <div class="mt-2 max-h-56 overflow-auto rounded-xl border border-slate-200">
                        <template x-for="lote in lotesModalFiltrados()" :key="lote">
                            <div class="flex items-center justify-between gap-2 border-b border-slate-100 px-3 py-2 last:border-b-0">
                                <span class="truncate text-sm font-semibold text-slate-700" x-text="lote"></span>
                                <button type="button" @click="eliminarLote(lote)"
                                        class="shrink-0 rounded-lg bg-red-50 px-2.5 py-1 text-[11px] font-bold text-red-700 transition hover:bg-red-100">
                                    Eliminar
                                </button>
                            </div>
                        </template>
                        <p x-show="lotesModalFiltrados().length === 0"
                           class="px-3 py-4 text-center text-xs text-slate-400">
                            No hay lotes para mostrar.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Modal para registrar o eliminar cortadores del catálogo --}}
        <div x-show="modalCortadores" x-cloak
             class="fixed inset-0 z-50 flex items-end justify-center bg-slate-950/70 p-4 sm:items-center">
            <div class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-3xl bg-white p-5 shadow-2xl" @click.outside="modalCortadores = false">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-black text-slate-900">Registrar o eliminar cortadores</h3>
                        <p class="mt-1 text-xs text-slate-500">
                            Los cambios quedan guardados en este dispositivo y se sincronizan
                            con el servidor cuando haya conexión.
                        </p>
                    </div>
                    <button type="button" @click="modalCortadores = false" aria-label="Cerrar"
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-lg leading-none text-slate-600 transition hover:bg-slate-200">
                        ×
                    </button>
                </div>

                <div class="mt-4 space-y-3">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="nuevo_cortador_cedula" class="mb-1 block text-sm font-semibold text-slate-700">
                                Cédula
                            </label>
                            <input id="nuevo_cortador_cedula" x-model="nuevoCortadorCedula"
                                   @keydown.enter.prevent="registrarCortador()"
                                   type="text" inputmode="numeric" maxlength="30" placeholder="Ej. 1096214673"
                                   autocomplete="off"
                                   class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm shadow-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
                        </div>
                        <div>
                            <label for="nuevo_cortador_nombre" class="mb-1 block text-sm font-semibold text-slate-700">
                                Nombre del cortador
                            </label>
                            <input id="nuevo_cortador_nombre" x-model="nuevoCortadorNombre"
                                   @keydown.enter.prevent="registrarCortador()"
                                   type="text" maxlength="150" placeholder="Nombre y apellidos"
                                   autocomplete="off"
                                   class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm shadow-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
                        </div>
                    </div>
                    <button type="button" @click="registrarCortador()"
                            class="w-full rounded-xl bg-green-800 px-4 py-3 text-sm font-bold text-white transition hover:bg-green-900">
                        Registrar cortador
                    </button>
                    <p x-show="cortadorError" x-cloak class="text-xs font-semibold text-red-700" x-text="cortadorError"></p>
                    <p x-show="cortadorMensaje" x-cloak class="text-xs font-semibold text-green-700" x-text="cortadorMensaje"></p>
                </div>

                <div class="mt-4">
                    <div class="flex items-center justify-between gap-2">
                        <label for="buscar_cortador_modal" class="text-xs font-semibold text-slate-600">
                            Cortadores registrados (<span x-text="cortadores.length"></span>)
                        </label>
                        <button type="button" x-show="cortadoresPendientes > 0" @click="sincronizarCortadores(true)"
                                :disabled="sincronizandoCortadores"
                                class="text-[11px] font-bold text-sky-700 underline disabled:opacity-50">
                            <span x-show="!sincronizandoCortadores">Sincronizar ahora</span>
                            <span x-show="sincronizandoCortadores" x-cloak>Sincronizando...</span>
                        </button>
                    </div>
                    <input id="buscar_cortador_modal" x-model="busquedaCortadoresModal" type="text"
                           placeholder="Buscar por cédula o nombre..." autocomplete="off"
                           class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm shadow-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
                    <div class="mt-2 max-h-56 overflow-auto rounded-xl border border-slate-200">
                        <template x-for="cortador in cortadoresModalFiltrados()" :key="cortador.cedula">
                            <div class="flex items-center justify-between gap-2 border-b border-slate-100 px-3 py-2 last:border-b-0">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-700" x-text="cortador.cedula"></p>
                                    <p class="break-words text-[11px] text-slate-500" x-text="cortador.nombre"></p>
                                </div>
                                <button type="button" @click="eliminarCortador(cortador)"
                                        class="shrink-0 rounded-lg bg-red-50 px-2.5 py-1 text-[11px] font-bold text-red-700 transition hover:bg-red-100">
                                    Eliminar
                                </button>
                            </div>
                        </template>
                        <p x-show="cortadoresModalFiltrados().length === 0"
                           class="px-3 py-4 text-center text-xs text-slate-400">
                            No hay cortadores para mostrar.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="/js/offline-lotes.js?v=15"></script>
    <script src="/js/offline-cortadores.js?v=19"></script>
    <script>
        function supervisorApp() {
            return {
                userId: window.__campoUser && window.__campoUser.id
                    ? window.__campoUser.id
                    : {{ auth()->id() }},
                cargando: false,
                tarjetaValidada: false,
                numeroCuadrilla: '',
                numeroLote: '',
                lotes: @json($lotes ?? []),
                lotesPendientes: 0,
                loteBusqueda: '',
                loteListaAbierta: false,
                modalLotes: false,
                nuevoLote: '',
                busquedaLotesModal: '',
                loteError: '',
                loteMensaje: '',
                lotesSyncMessage: '',
                sincronizandoLotes: false,
                cortadores: @json($cortadores ?? []),
                cortadoresPendientes: 0,
                cortadorBusqueda: '',
                cortadorSeleccionado: '',
                cortadorListaAbierta: false,
                modalCortadores: false,
                nuevoCortadorCedula: '',
                nuevoCortadorNombre: '',
                busquedaCortadoresModal: '',
                cortadorError: '',
                cortadorMensaje: '',
                cortadoresSyncMessage: '',
                sincronizandoCortadores: false,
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

                    window.addEventListener('offline-lotes:updated', (event) => {
                        this.aplicarEstadoLotes(event.detail || {});
                    });

                    window.addEventListener('offline-cortadores:updated', (event) => {
                        this.aplicarEstadoCortadores(event.detail || {});
                    });

                    this.inicializarLotes();
                    this.inicializarCortadores();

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

                inicializarLotes() {
                    if (!window.OfflineLotes) {
                        this.lotesSyncMessage = 'El catálogo de lotes offline no está disponible.';
                        return;
                    }

                    this.aplicarEstadoLotes(window.OfflineLotes.cargar(this.lotes));
                    window.OfflineLotes.activarAutoSync();
                    this.sincronizarLotes(false);
                },

                aplicarEstadoLotes(estado) {
                    if (Array.isArray(estado.lotes)) {
                        this.lotes = estado.lotes;
                    }

                    if (typeof estado.pendientes === 'number') {
                        this.lotesPendientes = estado.pendientes;
                    }

                    if (this.numeroLote && !this.lotes.includes(this.numeroLote)) {
                        this.numeroLote = '';
                        this.loteBusqueda = '';
                    }
                },

                async sincronizarLotes(mostrarEstado = false) {
                    if (!window.OfflineLotes) {
                        return null;
                    }

                    this.sincronizandoLotes = true;

                    try {
                        const resultado = await window.OfflineLotes.sincronizar();
                        this.aplicarEstadoLotes(resultado);

                        if (resultado.offline) {
                            if (mostrarEstado) {
                                this.lotesSyncMessage = 'Sin conexión. Los cambios de lotes quedan guardados en este dispositivo.';
                            }
                        } else if (resultado.authFailed) {
                            if (mostrarEstado) {
                                this.lotesSyncMessage = 'La sesión expiró. Vuelva a iniciar sesión para sincronizar los lotes.';
                            }
                        } else if (resultado.failed > 0) {
                            if (mostrarEstado) {
                                this.lotesSyncMessage = resultado.failed + ' cambio(s) de lotes no se pudieron enviar; se reintentará automáticamente.';
                            }
                        } else {
                            this.lotesSyncMessage = '';

                            if (mostrarEstado) {
                                this.loteMensaje = 'Lotes sincronizados.';
                            }
                        }

                        return resultado;
                    } catch (error) {
                        if (mostrarEstado) {
                            this.lotesSyncMessage = 'No se pudo sincronizar el catálogo de lotes.';
                        }

                        return null;
                    } finally {
                        this.sincronizandoLotes = false;
                    }
                },

                abrirModalLotes() {
                    this.modalLotes = true;
                    this.busquedaLotesModal = '';
                    this.loteError = '';
                    this.loteMensaje = '';
                },

                abrirListaLote(event) {
                    this.loteListaAbierta = true;

                    if (event && event.target && typeof event.target.select === 'function' && this.loteBusqueda) {
                        event.target.select();
                    }
                },

                alEscribirLote() {
                    this.loteListaAbierta = true;

                    const texto = String(this.loteBusqueda || '').trim().toLowerCase();

                    if (!this.numeroLote || texto !== String(this.numeroLote).trim().toLowerCase()) {
                        this.numeroLote = '';
                    }
                },

                lotesFiltrados() {
                    const consulta = String(this.loteBusqueda || '').trim().toLowerCase();
                    const lista = Array.isArray(this.lotes) ? this.lotes : [];

                    if (!consulta || (this.numeroLote && consulta === String(this.numeroLote).trim().toLowerCase())) {
                        return lista;
                    }

                    return lista.filter((lote) => String(lote).toLowerCase().includes(consulta));
                },

                seleccionarLote(lote) {
                    this.numeroLote = lote;
                    this.loteBusqueda = lote;
                    this.loteListaAbierta = false;
                },

                seleccionarPrimerLote() {
                    const candidatos = this.lotesFiltrados();

                    if (candidatos.length === 0) {
                        return;
                    }

                    const texto = String(this.loteBusqueda || '').trim().toLowerCase();
                    const exacto = candidatos.find((lote) => String(lote).toLowerCase() === texto);

                    this.seleccionarLote(exacto || candidatos[0]);
                },

                limpiarLote() {
                    this.numeroLote = '';
                    this.loteBusqueda = '';
                    this.loteListaAbierta = true;
                },

                lotesModalFiltrados() {
                    const consulta = String(this.busquedaLotesModal || '').trim().toLowerCase();
                    const lista = Array.isArray(this.lotes) ? this.lotes : [];

                    if (!consulta) {
                        return lista;
                    }

                    return lista.filter((lote) => String(lote).toLowerCase().includes(consulta));
                },

                async registrarLote() {
                    this.loteError = '';
                    this.loteMensaje = '';

                    const numero = String(this.nuevoLote || '').trim();

                    if (!numero) {
                        this.loteError = 'Escriba el número del nuevo lote.';
                        return;
                    }

                    if (numero.includes('|')) {
                        this.loteError = 'El número de lote no puede contener el carácter "|".';
                        return;
                    }

                    if (!window.OfflineLotes) {
                        this.loteError = 'El catálogo de lotes offline no está disponible.';
                        return;
                    }

                    const resultado = window.OfflineLotes.agregar(numero);

                    this.aplicarEstadoLotes(resultado);

                    if (!resultado.ok) {
                        this.loteError = resultado.message || 'No se pudo registrar el lote.';
                        return;
                    }

                    this.nuevoLote = '';
                    this.numeroLote = resultado.numero;
                    this.loteBusqueda = resultado.numero;
                    this.lotesSyncMessage = '';

                    const sincronizacion = await this.sincronizarLotes(false);

                    if (!sincronizacion || sincronizacion.offline) {
                        this.loteMensaje = 'Lote guardado en este dispositivo; se sincronizará cuando haya conexión.';
                    } else if (sincronizacion.authFailed) {
                        this.loteMensaje = 'Lote guardado en este dispositivo; vuelva a iniciar sesión para sincronizarlo.';
                    } else if (sincronizacion.failed > 0 || this.lotesPendientes > 0) {
                        this.loteMensaje = 'Lote guardado; quedó pendiente de sincronizar y se reintentará automáticamente.';
                    } else {
                        this.loteMensaje = 'Lote registrado y sincronizado.';
                    }
                },

                async eliminarLote(lote) {
                    this.loteError = '';
                    this.loteMensaje = '';

                    if (!window.OfflineLotes) {
                        this.loteError = 'El catálogo de lotes offline no está disponible.';
                        return;
                    }

                    if (typeof window.confirm === 'function' && !window.confirm('¿Eliminar el lote ' + lote + '?')) {
                        return;
                    }

                    const resultado = window.OfflineLotes.eliminar(lote);

                    this.aplicarEstadoLotes(resultado);

                    if (!resultado.ok) {
                        this.loteError = resultado.message || 'No se pudo eliminar el lote.';
                        return;
                    }

                    if (this.numeroLote === lote) {
                        this.numeroLote = '';
                        this.loteBusqueda = '';
                    }

                    this.lotesSyncMessage = '';

                    const sincronizacion = await this.sincronizarLotes(false);

                    if (!sincronizacion || sincronizacion.offline) {
                        this.loteMensaje = 'Lote eliminado en este dispositivo; se sincronizará cuando haya conexión.';
                    } else if (sincronizacion.authFailed) {
                        this.loteMensaje = 'Lote eliminado en este dispositivo; vuelva a iniciar sesión para sincronizarlo.';
                    } else if (sincronizacion.failed > 0 || this.lotesPendientes > 0) {
                        this.loteMensaje = 'Lote eliminado; quedó pendiente de sincronizar y se reintentará automáticamente.';
                    } else {
                        this.loteMensaje = 'Lote eliminado y sincronizado.';
                    }
                },

                inicializarCortadores() {
                    if (!window.OfflineCortadores) {
                        this.cortadoresSyncMessage = 'El catálogo de cortadores offline no está disponible.';
                        return;
                    }

                    this.aplicarEstadoCortadores(window.OfflineCortadores.cargar(this.cortadores));
                    window.OfflineCortadores.activarAutoSync();
                    this.sincronizarCortadores(false);
                },

                aplicarEstadoCortadores(estado) {
                    if (Array.isArray(estado.cortadores)) {
                        this.cortadores = estado.cortadores;

                        const validas = new Set(estado.cortadores.map(
                            (item) => String(item && item.cedula ? item.cedula : '')
                        ));

                        if (this.cedulas.length > 0) {
                            this.cedulas = this.cedulas.filter((cedula) => validas.has(String(cedula)));
                        }

                        if (this.cortadorSeleccionado && !validas.has(String(this.cortadorSeleccionado))) {
                            this.cortadorSeleccionado = '';
                            this.cortadorBusqueda = '';
                        }
                    }

                    if (typeof estado.pendientes === 'number') {
                        this.cortadoresPendientes = estado.pendientes;
                    }
                },

                async sincronizarCortadores(mostrarEstado = false) {
                    if (!window.OfflineCortadores) {
                        return null;
                    }

                    this.sincronizandoCortadores = true;

                    try {
                        const resultado = await window.OfflineCortadores.sincronizar();
                        this.aplicarEstadoCortadores(resultado);

                        if (resultado.offline) {
                            if (mostrarEstado) {
                                this.cortadoresSyncMessage = 'Sin conexión. Los cambios de cortadores quedan guardados en este dispositivo.';
                            }
                        } else if (resultado.authFailed) {
                            if (mostrarEstado) {
                                this.cortadoresSyncMessage = 'La sesión expiró. Vuelva a iniciar sesión para sincronizar los cortadores.';
                            }
                        } else if (resultado.failed > 0) {
                            if (mostrarEstado) {
                                this.cortadoresSyncMessage = resultado.failed + ' cambio(s) de cortadores no se pudieron enviar; se reintentará automáticamente.';
                            }
                        } else {
                            this.cortadoresSyncMessage = '';

                            if (mostrarEstado) {
                                this.cortadorMensaje = 'Cortadores sincronizados.';
                            }
                        }

                        return resultado;
                    } catch (error) {
                        if (mostrarEstado) {
                            this.cortadoresSyncMessage = 'No se pudo sincronizar el catálogo de cortadores.';
                        }

                        return null;
                    } finally {
                        this.sincronizandoCortadores = false;
                    }
                },

                abrirModalCortadores() {
                    this.modalCortadores = true;
                    this.busquedaCortadoresModal = '';
                    this.cortadorError = '';
                    this.cortadorMensaje = '';
                },

                abrirListaCortador(event) {
                    this.cortadorListaAbierta = true;

                    if (event && event.target && typeof event.target.select === 'function' && this.cortadorBusqueda) {
                        event.target.select();
                    }
                },

                alEscribirCortador() {
                    this.cortadorListaAbierta = true;

                    const texto = String(this.cortadorBusqueda || '').trim().toLowerCase();

                    if (!this.cortadorSeleccionado || texto !== String(this.cortadorSeleccionado).trim().toLowerCase()) {
                        this.cortadorSeleccionado = '';
                    }
                },

                cortadoresFiltrados() {
                    const consulta = String(this.cortadorBusqueda || '').trim().toLowerCase();
                    const lista = Array.isArray(this.cortadores) ? this.cortadores : [];

                    if (!consulta || (this.cortadorSeleccionado && consulta === String(this.cortadorSeleccionado).trim().toLowerCase())) {
                        return lista;
                    }

                    return lista.filter((item) => item && (
                        String(item.cedula || '').toLowerCase().includes(consulta)
                        || String(item.nombre || '').toLowerCase().includes(consulta)
                    ));
                },

                seleccionarCortador(cortador) {
                    if (!cortador || !cortador.cedula) {
                        return;
                    }

                    this.cortadorSeleccionado = String(cortador.cedula);
                    this.cortadorBusqueda = String(cortador.cedula);
                    this.cortadorListaAbierta = false;
                },

                limpiarCortador() {
                    this.cortadorSeleccionado = '';
                    this.cortadorBusqueda = '';
                    this.cortadorListaAbierta = true;
                },

                cortadorPorCedula(cedula) {
                    const buscada = String(cedula || '').trim();

                    if (!buscada || !Array.isArray(this.cortadores)) {
                        return null;
                    }

                    return this.cortadores.find(
                        (item) => item && String(item.cedula || '').trim() === buscada
                    ) || null;
                },

                textoCortador(cedula) {
                    const cortador = this.cortadorPorCedula(cedula);

                    if (cortador && cortador.nombre) {
                        return cortador.cedula + ' - ' + cortador.nombre;
                    }

                    return String(cedula || '');
                },

                cortadoresModalFiltrados() {
                    const consulta = String(this.busquedaCortadoresModal || '').trim().toLowerCase();
                    const lista = Array.isArray(this.cortadores) ? this.cortadores : [];

                    if (!consulta) {
                        return lista;
                    }

                    return lista.filter((item) => item && (
                        String(item.cedula || '').toLowerCase().includes(consulta)
                        || String(item.nombre || '').toLowerCase().includes(consulta)
                    ));
                },

                async registrarCortador() {
                    this.cortadorError = '';
                    this.cortadorMensaje = '';

                    const cedula = String(this.nuevoCortadorCedula || '').replace(/\D/g, '');
                    const nombre = String(this.nuevoCortadorNombre || '').replace(/\s+/g, ' ').trim();

                    if (!cedula) {
                        this.cortadorError = 'Escriba una cédula válida (solo números).';
                        return;
                    }

                    if (!nombre) {
                        this.cortadorError = 'Escriba el nombre del cortador.';
                        return;
                    }

                    if (!window.OfflineCortadores) {
                        this.cortadorError = 'El catálogo de cortadores offline no está disponible.';
                        return;
                    }

                    const resultado = window.OfflineCortadores.agregar(cedula, nombre);

                    this.aplicarEstadoCortadores(resultado);

                    if (!resultado.ok) {
                        this.cortadorError = resultado.message || 'No se pudo registrar el cortador.';
                        return;
                    }

                    this.nuevoCortadorCedula = '';
                    this.nuevoCortadorNombre = '';
                    this.cortadorSeleccionado = resultado.cedula;
                    this.cortadorBusqueda = resultado.cedula;
                    this.cortadorListaAbierta = false;
                    this.cortadoresSyncMessage = '';

                    const sincronizacion = await this.sincronizarCortadores(false);

                    if (!sincronizacion || sincronizacion.offline) {
                        this.cortadorMensaje = 'Cortador guardado en este dispositivo; se sincronizará cuando haya conexión.';
                    } else if (sincronizacion.authFailed) {
                        this.cortadorMensaje = 'Cortador guardado en este dispositivo; vuelva a iniciar sesión para sincronizarlo.';
                    } else if (sincronizacion.failed > 0 || this.cortadoresPendientes > 0) {
                        this.cortadorMensaje = 'Cortador guardado; quedó pendiente de sincronizar y se reintentará automáticamente.';
                    } else {
                        this.cortadorMensaje = 'Cortador registrado y sincronizado.';
                    }
                },

                async eliminarCortador(cortador) {
                    this.cortadorError = '';
                    this.cortadorMensaje = '';

                    if (!cortador || !cortador.cedula) {
                        return;
                    }

                    if (!window.OfflineCortadores) {
                        this.cortadorError = 'El catálogo de cortadores offline no está disponible.';
                        return;
                    }

                    const cedula = String(cortador.cedula);
                    const etiqueta = cortador.nombre ? cedula + ' - ' + cortador.nombre : cedula;

                    if (typeof window.confirm === 'function' && !window.confirm('¿Eliminar al cortador ' + etiqueta + '?')) {
                        return;
                    }

                    const resultado = window.OfflineCortadores.eliminar(cedula);

                    this.aplicarEstadoCortadores(resultado);

                    if (!resultado.ok) {
                        this.cortadorError = resultado.message || 'No se pudo eliminar el cortador.';
                        return;
                    }

                    if (this.cortadorSeleccionado === cedula) {
                        this.cortadorSeleccionado = '';
                        this.cortadorBusqueda = '';
                    }

                    this.cortadoresSyncMessage = '';

                    const sincronizacion = await this.sincronizarCortadores(false);

                    if (!sincronizacion || sincronizacion.offline) {
                        this.cortadorMensaje = 'Cortador eliminado en este dispositivo; se sincronizará cuando haya conexión.';
                    } else if (sincronizacion.authFailed) {
                        this.cortadorMensaje = 'Cortador eliminado en este dispositivo; vuelva a iniciar sesión para sincronizarlo.';
                    } else if (sincronizacion.failed > 0 || this.cortadoresPendientes > 0) {
                        this.cortadorMensaje = 'Cortador eliminado; quedó pendiente de sincronizar y se reintentará automáticamente.';
                    } else {
                        this.cortadorMensaje = 'Cortador eliminado y sincronizado.';
                    }
                },

                async refrescarPendientes() {
                    try {
                        this.pendientes = await window.OfflineSync.countForRole('supervisor');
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
                    const buscado = String(this.cortadorSeleccionado || this.cortadorBusqueda || '').trim();
                    const cortador = this.cortadorPorCedula(buscado);

                    if (!cortador) {
                        this.error = 'Seleccione un cortador de la lista.';
                        return;
                    }

                    if (this.cedulas.includes(cortador.cedula)) {
                        this.error = 'La cédula ' + cortador.cedula + ' ya fue agregada.';
                        return;
                    }

                    this.cedulas.push(cortador.cedula);
                    this.cortadorSeleccionado = '';
                    this.cortadorBusqueda = '';
                    this.cortadorListaAbierta = false;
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
                        this.error = 'Complete el número de cuadrilla y seleccione un lote de la lista.';
                        return;
                    }

                    if (!this.lotes.includes(lote)) {
                        this.error = 'Seleccione un número de lote de la lista.';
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

                    const cedulaFueraCatalogo = this.cedulas.find(
                        (cedula) => !this.cortadorPorCedula(cedula)
                    );

                    if (cedulaFueraCatalogo) {
                        this.error = 'La cédula ' + cedulaFueraCatalogo + ' no está en el catálogo de cortadores.';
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
                        this.loteBusqueda = '';
                        this.loteListaAbierta = false;
                        this.cortadorSeleccionado = '';
                        this.cortadorBusqueda = '';
                        this.cortadorListaAbierta = false;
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
                    if (!datos) {
                        return;
                    }

                    if (!window.OfflineSync) {
                        this.error = 'No se pudo acceder a la cola local. La información quedó guardada en la tarjeta.';
                        this.panelEstado = 'La actualización del panel dependerá del procesamiento en báscula.';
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

                    const registro = Object.assign({}, payload, {
                        endpoint: '/api/cosechas/supervisor',
                        sync_role: 'supervisor',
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

                        const pendientesRol = await window.OfflineSync.allForRole('supervisor');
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
                    this.codigoPanel = '';
                    this.tarjetaValidada = false;
                    this.numeroCuadrilla = '';
                    this.numeroLote = '';
                    this.loteBusqueda = '';
                    this.loteListaAbierta = false;
                    this.cortadorSeleccionado = '';
                    this.cortadorBusqueda = '';
                    this.cortadorListaAbierta = false;
                    this.cedulas = [];
                    this.payloadPendiente = '';
                    this.datosPendientes = null;
                    this.bytesPayload = 0;
                },
            };
        }
    </script>
@endpush
