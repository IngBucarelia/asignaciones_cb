@extends('layouts.app')
@section('title', 'Registros de cosecha · Asignaciones')
@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.24em] text-green-700">Consolidado para copiar</p>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-black tracking-tight text-slate-900">Registros por carro (placa)</h1>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-green-200 bg-green-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-green-700" title="El panel se actualiza solo cuando llegan registros nuevos">
                    <span data-panel-en-vivo-punto class="h-1.5 w-1.5 rounded-full bg-green-500"></span>
                    <span data-panel-en-vivo-texto>En vivo</span>
                </span>
            </div>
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

    <div id="panel-registros"
         data-panel-registros
         data-huella="{{ $huella }}"
         data-estado-url="{{ route('admin.estado', [], false) }}"
         data-panel-url="{{ route('admin.panel', [], false) }}"
         data-intervalo="3000">
        @include('admin._panel')
    </div>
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

    function aplicarCarroAbierto(seccion, abierto) {
        var cuerpo = seccion.querySelector('[data-cuerpo-carro]');
        var boton = seccion.querySelector('[aria-expanded]');
        if (!cuerpo || !boton) return;
        cuerpo.classList.toggle('hidden', !abierto);
        boton.setAttribute('aria-expanded', String(abierto));
        boton.innerHTML = abierto ? 'Ocultar tarjetas ▴' : ('Ver tarjetas (' + boton.dataset.total + ') ▾');
    }

    function alternarCarro(boton) {
        var seccion = boton.closest('section');
        var cuerpo = seccion ? seccion.querySelector('[data-cuerpo-carro]') : null;
        if (!cuerpo) return;
        aplicarCarroAbierto(seccion, cuerpo.classList.contains('hidden'));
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

    function aplicarEstadoLocal(raiz) {
        var copiadas = leerCopiadas();
        (raiz || document).querySelectorAll('[data-cedula]').forEach(function (boton) {
            if (copiadas.indexOf(claveCedula(boton)) !== -1) {
                boton.classList.add('cedula-copiada');
            }
        });

        var terminados = leerTerminados();
        (raiz || document).querySelectorAll('tr[data-fila]').forEach(function (fila) {
            if (terminados.indexOf(fila.dataset.uuid) !== -1) {
                aplicarTerminado(fila, true);
            }
            actualizarProgreso(fila.closest('section'));
        });
    }

    function mostrarEstadoPanel(texto) {
        var etiqueta = document.querySelector('[data-panel-en-vivo-texto]');
        if (etiqueta) etiqueta.textContent = texto;
    }

    function seccionesAbiertasPanel(contenedor) {
        var abiertas = {};
        contenedor.querySelectorAll('section[id]').forEach(function (seccion) {
            var cuerpo = seccion.querySelector('[data-cuerpo-carro]');
            if (cuerpo && !cuerpo.classList.contains('hidden')) {
                abiertas[seccion.id] = true;
            }
        });
        return abiertas;
    }

    function urlPanelConFiltros(urlPanel) {
        var url = new URL(urlPanel, window.location.origin);
        new URLSearchParams(window.location.search).forEach(function (valor, clave) {
            url.searchParams.set(clave, valor);
        });
        return url.toString();
    }

    function refrescarPanelAdmin(contenedor, abiertas) {
        return fetch(urlPanelConFiltros(contenedor.dataset.panelUrl), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            cache: 'no-store',
            credentials: 'same-origin',
        })
        .then(function (respuesta) {
            if (!respuesta.ok) throw new Error('No se pudo actualizar el panel');
            return respuesta.json();
        })
        .then(function (datos) {
            if (!datos || typeof datos.html !== 'string') return;
            contenedor.innerHTML = datos.html;
            if (datos.huella) {
                contenedor.dataset.huella = datos.huella;
            }
            Object.keys(abiertas).forEach(function (id) {
                var seccion = document.getElementById(id);
                if (seccion) aplicarCarroAbierto(seccion, true);
            });
            aplicarEstadoLocal(contenedor);
        });
    }

    var panelConsultando = false;

    function consultarPanelAdmin(contenedor) {
        if (panelConsultando || document.hidden) return;
        panelConsultando = true;

        fetch(contenedor.dataset.estadoUrl, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            cache: 'no-store',
            credentials: 'same-origin',
        })
        .then(function (respuesta) {
            if (!respuesta.ok) throw new Error('No se pudo consultar el estado del panel');
            return respuesta.json();
        })
        .then(function (datos) {
            if (!datos || !datos.huella || datos.huella === contenedor.dataset.huella) return;
            mostrarEstadoPanel('Actualizando…');
            return refrescarPanelAdmin(contenedor, seccionesAbiertasPanel(contenedor));
        })
        .catch(function () {
            // Sin conexión o respuesta inválida: se reintenta en el próximo ciclo.
        })
        .finally(function () {
            panelConsultando = false;
            mostrarEstadoPanel('En vivo');
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        aplicarEstadoLocal(document);

        var contenedorPanel = document.querySelector('[data-panel-registros]');
        if (!contenedorPanel) return;

        var intervalo = parseInt(contenedorPanel.dataset.intervalo, 10) || 3000;
        setInterval(function () { consultarPanelAdmin(contenedorPanel); }, intervalo);

        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) consultarPanelAdmin(contenedorPanel);
        });
        window.addEventListener('online', function () { consultarPanelAdmin(contenedorPanel); });
        window.addEventListener('offline-sync:finished', function () { consultarPanelAdmin(contenedorPanel); });
    });
</script>
@endpush
