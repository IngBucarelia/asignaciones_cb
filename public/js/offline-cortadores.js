/**
 * offline-cortadores.js
 * ----------------------------------------------------------------------------
 * Catálogo de cortadores offline para el supervisor.
 *
 * - La lista (cédula y nombre) se descarga de /api/cortadores y se guarda en
 *   localStorage.
 * - Las altas y bajas se aplican primero en el dispositivo y se encolan.
 * - La cola se intenta enviar al registrar/eliminar, al recuperar conexión,
 *   al volver a la aplicación y cada 60 segundos.
 * - Si aún hay cambios pendientes, la descarga del servidor no los pisa:
 *   se reaplican encima de la lista recibida.
 */
(function (global) {
    'use strict';

    const CACHE_KEY = 'cortadores_catalogo';
    const PENDING_KEY = 'cortadores_pendientes';
    const TOKEN_KEY = 'nfc_api_token';
    const REQUEST_TIMEOUT_MS = 15000;
    const SYNC_INTERVAL_MS = 60000;

    let cortadoresIniciales = [];
    let autoSyncActivo = false;
    let syncEnCurso = null;

    function almacen() {
        try {
            return global.localStorage;
        } catch (error) {
            return null;
        }
    }

    function apiUrl(path) {
        let base = '';

        if (global.location && global.location.origin && global.location.origin !== 'null') {
            base = global.location.origin;
        } else {
            const meta = document.querySelector('meta[name="app-url"]');
            base = meta ? meta.content : '';
        }

        return base.replace(/\/$/, '') + path;
    }

    function leerJson(clave, valorPorDefecto) {
        const store = almacen();

        if (!store) {
            return valorPorDefecto;
        }

        try {
            const texto = store.getItem(clave);

            return texto ? JSON.parse(texto) : valorPorDefecto;
        } catch (error) {
            return valorPorDefecto;
        }
    }

    function escribirJson(clave, valor) {
        const store = almacen();

        if (!store) {
            return false;
        }

        try {
            store.setItem(clave, JSON.stringify(valor));

            return true;
        } catch (error) {
            return false;
        }
    }

    function normalizarTexto(valor) {
        return String(valor === null || valor === undefined ? '' : valor).trim();
    }

    function normalizarCedula(valor) {
        return normalizarTexto(valor);
    }

    function normalizarNombre(valor) {
        return normalizarTexto(valor).replace(/\s+/g, ' ');
    }

    function claveCedula(valor) {
        return normalizarCedula(valor).toLowerCase();
    }

    function normalizarCortador(item) {
        if (!item || typeof item !== 'object') {
            return null;
        }

        const cedula = normalizarCedula(item.cedula);

        if (!cedula) {
            return null;
        }

        return {
            cedula: cedula,
            nombre: normalizarNombre(item.nombre),
        };
    }

    function normalizarLista(cortadores) {
        const vistos = Object.create(null);
        const resultado = [];

        (Array.isArray(cortadores) ? cortadores : []).forEach((item) => {
            const cortador = normalizarCortador(item);

            if (!cortador) {
                return;
            }

            const clave = claveCedula(cortador.cedula);

            if (vistos[clave]) {
                return;
            }

            vistos[clave] = true;
            resultado.push(cortador);
        });

        return resultado;
    }

    function leerCache() {
        const datos = leerJson(CACHE_KEY, null);

        if (!datos || !Array.isArray(datos.cortadores)) {
            return null;
        }

        return {
            actualizado_en: datos.actualizado_en || null,
            cortadores: normalizarLista(datos.cortadores),
        };
    }

    function guardarCache(cortadores, actualizadoEn) {
        const payload = {
            actualizado_en: actualizadoEn || new Date().toISOString(),
            cortadores: normalizarLista(cortadores),
        };

        escribirJson(CACHE_KEY, payload);

        return payload;
    }

    function leerPendientes() {
        const items = leerJson(PENDING_KEY, []);

        if (!Array.isArray(items)) {
            return [];
        }

        return items
            .filter((item) => item
                && (item.tipo === 'crear' || item.tipo === 'eliminar')
                && normalizarCedula(item.cedula) !== ''
                && (item.tipo !== 'crear' || normalizarNombre(item.nombre) !== ''))
            .map((item, index) => {
                const pendiente = {
                    id: String(item.id || ('cortador-' + index)),
                    tipo: item.tipo,
                    cedula: normalizarCedula(item.cedula),
                    creado_en: item.creado_en || new Date().toISOString(),
                };

                if (item.tipo === 'crear') {
                    pendiente.nombre = normalizarNombre(item.nombre);
                }

                return pendiente;
            });
    }

    function guardarPendientes(items) {
        escribirJson(PENDING_KEY, items);

        return items;
    }

    function nuevoId() {
        if (global.crypto && typeof global.crypto.randomUUID === 'function') {
            return global.crypto.randomUUID();
        }

        return 'cortador-' + Date.now() + '-' + Math.random().toString(16).slice(2);
    }

    function aplicarPendientes(cortadores, pendientes) {
        const lista = normalizarLista(cortadores).map((item) => ({
            cedula: item.cedula,
            nombre: item.nombre,
        }));

        (pendientes || []).forEach((operacion) => {
            const clave = claveCedula(operacion.cedula);
            const indice = lista.findIndex((item) => claveCedula(item.cedula) === clave);

            if (operacion.tipo === 'crear') {
                if (indice === -1) {
                    lista.push({
                        cedula: normalizarCedula(operacion.cedula),
                        nombre: normalizarNombre(operacion.nombre),
                    });
                }
            } else if (operacion.tipo === 'eliminar' && indice !== -1) {
                lista.splice(indice, 1);
            }
        });

        return lista;
    }

    function leerEstado() {
        const cache = leerCache();
        const base = cache ? cache.cortadores : cortadoresIniciales;
        const pendientes = leerPendientes();

        return {
            cortadores: aplicarPendientes(base, pendientes),
            pendientes: pendientes.length,
            actualizado_en: cache ? cache.actualizado_en : null,
        };
    }

    function emitir(estado, motivo) {
        if (typeof global.dispatchEvent !== 'function' || typeof global.CustomEvent !== 'function') {
            return;
        }

        global.dispatchEvent(new global.CustomEvent('offline-cortadores:updated', {
            detail: {
                motivo: motivo || '',
                cortadores: estado.cortadores,
                pendientes: estado.pendientes,
                actualizado_en: estado.actualizado_en || null,
            },
        }));
    }

    /**
     * Carga el catálogo local. Si todavía no hay caché, usa la lista enviada
     * por el servidor en la vista para que el primer uso también funcione.
     */
    function cargar(iniciales) {
        cortadoresIniciales = normalizarLista(iniciales || []);

        let estado = leerEstado();

        if (!leerCache() && cortadoresIniciales.length > 0) {
            guardarCache(estado.cortadores);
            estado = leerEstado();
        }

        return estado;
    }

    function agregar(cedula, nombre) {
        const cedulaLimpia = normalizarCedula(cedula);
        const nombreLimpio = normalizarNombre(nombre);
        const estado = leerEstado();

        if (cedulaLimpia === '' || !/^\d+$/.test(cedulaLimpia)) {
            return Object.assign({ ok: false, message: 'Escriba una cédula válida (solo números).' }, estado);
        }

        if (cedulaLimpia.length > 30) {
            return Object.assign({ ok: false, message: 'La cédula no puede superar 30 caracteres.' }, estado);
        }

        if (nombreLimpio === '') {
            return Object.assign({ ok: false, message: 'Escriba el nombre del cortador.' }, estado);
        }

        if (nombreLimpio.length > 150) {
            return Object.assign({ ok: false, message: 'El nombre del cortador no puede superar 150 caracteres.' }, estado);
        }

        if (estado.cortadores.some((item) => claveCedula(item.cedula) === claveCedula(cedulaLimpia))) {
            return Object.assign({ ok: false, message: 'La cédula ' + cedulaLimpia + ' ya está registrada.' }, estado);
        }

        const cortadores = estado.cortadores.concat([{
            cedula: cedulaLimpia,
            nombre: nombreLimpio,
        }]);
        const cache = guardarCache(cortadores);
        const pendientes = leerPendientes().filter(
            (operacion) => claveCedula(operacion.cedula) !== claveCedula(cedulaLimpia)
        );

        pendientes.push({
            id: nuevoId(),
            tipo: 'crear',
            cedula: cedulaLimpia,
            nombre: nombreLimpio,
            creado_en: new Date().toISOString(),
        });

        guardarPendientes(pendientes);

        const nuevoEstado = {
            cortadores: cortadores,
            pendientes: pendientes.length,
            actualizado_en: cache.actualizado_en,
        };

        emitir(nuevoEstado, 'crear');

        return Object.assign({
            ok: true,
            cedula: cedulaLimpia,
            nombre: nombreLimpio,
        }, nuevoEstado);
    }

    function eliminar(cedula) {
        const cedulaLimpia = normalizarCedula(cedula);
        const estado = leerEstado();
        const clave = claveCedula(cedulaLimpia);
        const existe = estado.cortadores.some((item) => claveCedula(item.cedula) === clave);

        if (!existe) {
            return Object.assign({ ok: false, message: 'El cortador ya no está registrado.' }, estado);
        }

        const cortadores = estado.cortadores.filter((item) => claveCedula(item.cedula) !== clave);
        const cache = guardarCache(cortadores);
        const pendientes = leerPendientes().filter((operacion) => claveCedula(operacion.cedula) !== clave);

        pendientes.push({
            id: nuevoId(),
            tipo: 'eliminar',
            cedula: cedulaLimpia,
            creado_en: new Date().toISOString(),
        });

        guardarPendientes(pendientes);

        const nuevoEstado = {
            cortadores: cortadores,
            pendientes: pendientes.length,
            actualizado_en: cache.actualizado_en,
        };

        emitir(nuevoEstado, 'eliminar');

        return Object.assign({ ok: true, cedula: cedulaLimpia }, nuevoEstado);
    }

    function tokenActual() {
        const store = almacen();

        if (!store) {
            return null;
        }

        try {
            return store.getItem(TOKEN_KEY);
        } catch (error) {
            return null;
        }
    }

    function fetchConTiempo(url, opciones) {
        const controller = new AbortController();
        const timeoutId = global.setTimeout(() => controller.abort(), REQUEST_TIMEOUT_MS);
        const config = Object.assign({ cache: 'no-store' }, opciones || {}, {
            signal: controller.signal,
        });

        return fetch(url, config).finally(() => global.clearTimeout(timeoutId));
    }

    function enviarOperacion(operacion, token) {
        const esCrear = operacion.tipo === 'crear';
        const url = esCrear ? '/api/cortadores' : '/api/cortadores/eliminar';
        const body = esCrear
            ? { cedula: operacion.cedula, nombre: operacion.nombre }
            : { cedula: operacion.cedula };

        return fetchConTiempo(apiUrl(url), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                Authorization: 'Bearer ' + token,
            },
            body: JSON.stringify(body),
        });
    }

    function descargarDelServidor() {
        if (global.navigator && global.navigator.onLine === false) {
            return Promise.resolve({ ok: false, offline: true });
        }

        const token = tokenActual();

        if (!token) {
            return Promise.resolve({ ok: false, authFailed: true });
        }

        return fetchConTiempo(apiUrl('/api/cortadores?ts=' + Date.now()), {
            headers: {
                Accept: 'application/json',
                Authorization: 'Bearer ' + token,
            },
        })
            .then((response) => {
                if (response.status === 401) {
                    return { ok: false, authFailed: true };
                }

                if (!response.ok) {
                    return { ok: false, failed: true };
                }

                return response.json().then((datos) => {
                    if (!datos || !Array.isArray(datos.cortadores)) {
                        return { ok: false, failed: true };
                    }

                    const pendientes = leerPendientes();
                    const cortadores = aplicarPendientes(datos.cortadores, pendientes);
                    const cache = guardarCache(cortadores);

                    return {
                        ok: true,
                        cortadores: cortadores,
                        pendientes: pendientes.length,
                        actualizado_en: cache.actualizado_en,
                    };
                });
            })
            .catch(() => ({ ok: false, failed: true }));
    }

    async function ejecutarSincronizacion() {
        const estadoInicial = leerEstado();

        if (global.navigator && global.navigator.onLine === false) {
            return {
                synced: 0,
                failed: 0,
                pendientes: estadoInicial.pendientes,
                cortadores: estadoInicial.cortadores,
                actualizado_en: estadoInicial.actualizado_en,
                offline: true,
                authFailed: false,
            };
        }

        const token = tokenActual();
        const pendientesEnvio = leerPendientes();
        let synced = 0;
        let failed = 0;
        let authFailed = false;
        let redFallida = false;

        if (pendientesEnvio.length > 0 && !token) {
            authFailed = true;
            failed = pendientesEnvio.length;
        } else if (pendientesEnvio.length > 0) {
            for (let index = 0; index < pendientesEnvio.length; index += 1) {
                if (authFailed || redFallida) {
                    break;
                }

                const operacion = pendientesEnvio[index];

                try {
                    const response = await enviarOperacion(operacion, token);

                    if (response.ok) {
                        synced += 1;

                        const actuales = leerPendientes();
                        guardarPendientes(actuales.filter((item) => item.id !== operacion.id));

                        continue;
                    }

                    if (response.status === 401) {
                        authFailed = true;
                        failed += 1;
                        break;
                    }

                    failed += 1;
                } catch (error) {
                    failed += 1;
                    redFallida = true;
                    break;
                }
            }
        }

        let estado = leerEstado();

        if (!authFailed && !redFallida) {
            const descarga = await descargarDelServidor();

            if (descarga.ok) {
                estado = {
                    cortadores: descarga.cortadores,
                    pendientes: descarga.pendientes,
                    actualizado_en: descarga.actualizado_en,
                };
            } else if (descarga.authFailed) {
                authFailed = true;
            }
        }

        const resultado = {
            synced: synced,
            failed: failed,
            pendientes: estado.pendientes,
            cortadores: estado.cortadores,
            actualizado_en: estado.actualizado_en || null,
            offline: false,
            authFailed: authFailed,
        };

        emitir(estado, 'sincronizar');

        return resultado;
    }

    function sincronizar() {
        if (syncEnCurso) {
            return syncEnCurso.then(() => sincronizar());
        }

        syncEnCurso = ejecutarSincronizacion()
            .catch(() => {
                const estado = leerEstado();

                return {
                    synced: 0,
                    failed: 0,
                    pendientes: estado.pendientes,
                    cortadores: estado.cortadores,
                    actualizado_en: estado.actualizado_en,
                    offline: false,
                    authFailed: false,
                };
            })
            .finally(() => {
                syncEnCurso = null;
            });

        return syncEnCurso;
    }

    function activarAutoSync() {
        if (autoSyncActivo || typeof global.addEventListener !== 'function') {
            return;
        }

        autoSyncActivo = true;

        global.addEventListener('online', () => {
            sincronizar().catch(() => undefined);
        });

        if (typeof document !== 'undefined' && typeof document.addEventListener === 'function') {
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible' && global.navigator && global.navigator.onLine) {
                    sincronizar().catch(() => undefined);
                }
            });
        }

        if (typeof global.setInterval === 'function') {
            global.setInterval(() => {
                if (global.navigator && global.navigator.onLine) {
                    sincronizar().catch(() => undefined);
                }
            }, SYNC_INTERVAL_MS);
        }
    }

    global.OfflineCortadores = {
        CACHE_KEY,
        PENDING_KEY,
        cargar,
        leerEstado,
        agregar,
        eliminar,
        sincronizar,
        activarAutoSync,
    };
})(window);
