/**
 * offline-lotes.js
 * ----------------------------------------------------------------------------
 * Catálogo de lotes offline para el supervisor.
 *
 * - La lista se descarga de /api/lotes y se guarda en localStorage.
 * - Las altas y bajas se aplican primero en el dispositivo y se encolan.
 * - La cola se intenta enviar al registrar/eliminar, al recuperar conexión,
 *   al volver a la aplicación y cada 60 segundos.
 * - Si aún hay cambios pendientes, la descarga del servidor no los pisa:
 *   se reaplican encima de la lista recibida.
 */
(function (global) {
    'use strict';

    const CACHE_KEY = 'lotes_catalogo';
    const PENDING_KEY = 'lotes_pendientes';
    const TOKEN_KEY = 'nfc_api_token';
    const REQUEST_TIMEOUT_MS = 15000;
    const SYNC_INTERVAL_MS = 60000;

    let lotesIniciales = [];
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

    function normalizarNumero(valor) {
        return String(valor === null || valor === undefined ? '' : valor).trim();
    }

    function claveNumero(valor) {
        return normalizarNumero(valor).toLowerCase();
    }

    function normalizarLista(lotes) {
        const vistos = Object.create(null);
        const resultado = [];

        (Array.isArray(lotes) ? lotes : []).forEach((item) => {
            const numero = normalizarNumero(item);
            const clave = numero.toLowerCase();

            if (!numero || vistos[clave]) {
                return;
            }

            vistos[clave] = true;
            resultado.push(numero);
        });

        return resultado;
    }

    function leerCache() {
        const datos = leerJson(CACHE_KEY, null);

        if (!datos || !Array.isArray(datos.lotes)) {
            return null;
        }

        return {
            actualizado_en: datos.actualizado_en || null,
            lotes: normalizarLista(datos.lotes),
        };
    }

    function guardarCache(lotes, actualizadoEn) {
        const payload = {
            actualizado_en: actualizadoEn || new Date().toISOString(),
            lotes: normalizarLista(lotes),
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
                && normalizarNumero(item.numero) !== '')
            .map((item, index) => ({
                id: String(item.id || ('lote-' + index)),
                tipo: item.tipo,
                numero: normalizarNumero(item.numero),
                creado_en: item.creado_en || new Date().toISOString(),
            }));
    }

    function guardarPendientes(items) {
        escribirJson(PENDING_KEY, items);

        return items;
    }

    function nuevoId() {
        if (global.crypto && typeof global.crypto.randomUUID === 'function') {
            return global.crypto.randomUUID();
        }

        return 'lote-' + Date.now() + '-' + Math.random().toString(16).slice(2);
    }

    function aplicarPendientes(lotes, pendientes) {
        const lista = normalizarLista(lotes);

        (pendientes || []).forEach((operacion) => {
            const clave = claveNumero(operacion.numero);
            const indice = lista.findIndex((item) => claveNumero(item) === clave);

            if (operacion.tipo === 'crear') {
                if (indice === -1) {
                    lista.push(operacion.numero);
                }
            } else if (operacion.tipo === 'eliminar' && indice !== -1) {
                lista.splice(indice, 1);
            }
        });

        return lista;
    }

    function leerEstado() {
        const cache = leerCache();
        const base = cache ? cache.lotes : lotesIniciales;
        const pendientes = leerPendientes();

        return {
            lotes: aplicarPendientes(base, pendientes),
            pendientes: pendientes.length,
            actualizado_en: cache ? cache.actualizado_en : null,
        };
    }

    function emitir(estado, motivo) {
        if (typeof global.dispatchEvent !== 'function' || typeof global.CustomEvent !== 'function') {
            return;
        }

        global.dispatchEvent(new global.CustomEvent('offline-lotes:updated', {
            detail: {
                motivo: motivo || '',
                lotes: estado.lotes,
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
        lotesIniciales = normalizarLista(iniciales || []);

        let estado = leerEstado();

        if (!leerCache() && lotesIniciales.length > 0) {
            guardarCache(estado.lotes);
            estado = leerEstado();
        }

        return estado;
    }

    function agregar(numero) {
        const limpio = normalizarNumero(numero);
        const estado = leerEstado();

        if (!limpio) {
            return Object.assign({ ok: false, message: 'Escriba un número de lote válido.' }, estado);
        }

        if (limpio.length > 50) {
            return Object.assign({ ok: false, message: 'El número de lote no puede superar 50 caracteres.' }, estado);
        }

        if (limpio.includes('|')) {
            return Object.assign({ ok: false, message: 'El número de lote no puede contener el carácter "|".' }, estado);
        }

        if (estado.lotes.some((item) => claveNumero(item) === claveNumero(limpio))) {
            return Object.assign({ ok: false, message: 'El lote ' + limpio + ' ya está registrado.' }, estado);
        }

        const lotes = estado.lotes.concat([limpio]);
        const cache = guardarCache(lotes);
        const pendientes = leerPendientes().filter((operacion) => claveNumero(operacion.numero) !== claveNumero(limpio));

        pendientes.push({
            id: nuevoId(),
            tipo: 'crear',
            numero: limpio,
            creado_en: new Date().toISOString(),
        });

        guardarPendientes(pendientes);

        const nuevoEstado = {
            lotes: lotes,
            pendientes: pendientes.length,
            actualizado_en: cache.actualizado_en,
        };

        emitir(nuevoEstado, 'crear');

        return Object.assign({ ok: true, numero: limpio }, nuevoEstado);
    }

    function eliminar(numero) {
        const limpio = normalizarNumero(numero);
        const estado = leerEstado();
        const clave = claveNumero(limpio);
        const existe = estado.lotes.some((item) => claveNumero(item) === clave);

        if (!existe) {
            return Object.assign({ ok: false, message: 'El lote ya no está registrado.' }, estado);
        }

        const lotes = estado.lotes.filter((item) => claveNumero(item) !== clave);
        const cache = guardarCache(lotes);
        const pendientes = leerPendientes().filter((operacion) => claveNumero(operacion.numero) !== clave);

        pendientes.push({
            id: nuevoId(),
            tipo: 'eliminar',
            numero: limpio,
            creado_en: new Date().toISOString(),
        });

        guardarPendientes(pendientes);

        const nuevoEstado = {
            lotes: lotes,
            pendientes: pendientes.length,
            actualizado_en: cache.actualizado_en,
        };

        emitir(nuevoEstado, 'eliminar');

        return Object.assign({ ok: true, numero: limpio }, nuevoEstado);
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
        const url = operacion.tipo === 'crear'
            ? '/api/lotes'
            : '/api/lotes/eliminar';

        return fetchConTiempo(apiUrl(url), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                Authorization: 'Bearer ' + token,
            },
            body: JSON.stringify({ numero: operacion.numero }),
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

        return fetchConTiempo(apiUrl('/api/lotes?ts=' + Date.now()), {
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
                    if (!datos || !Array.isArray(datos.lotes)) {
                        return { ok: false, failed: true };
                    }

                    const pendientes = leerPendientes();
                    const lotes = aplicarPendientes(datos.lotes, pendientes);
                    const cache = guardarCache(lotes);

                    return {
                        ok: true,
                        lotes: lotes,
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
                lotes: estadoInicial.lotes,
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
                    lotes: descarga.lotes,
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
            lotes: estado.lotes,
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
                    lotes: estado.lotes,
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

    global.OfflineLotes = {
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
