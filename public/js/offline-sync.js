/**
 * offline-sync.js
 * ----------------------------------------------------------------------------
 * Cola local de registros de cosecha en IndexedDB y sincronización
 * idempotente contra Laravel Sanctum.
 *
 * - Guarda los registros cuando no hay red.
 * - Reintenta automáticamente al recuperar conexión y cada 60 segundos.
 * - El backend usa batch_uuid como clave única (firstOrCreate), por lo que
 *   reenviar un registro nunca genera duplicados.
 * - Cada elemento indica su endpoint (báscula, supervisor o conductor) y el
 *   rol que debe sincronizarlo; los elementos de otro rol o de otro usuario
 *   se dejan en cola para no enviarlos con un token ajeno.
 *
 * La copia pública se mantiene en public/js/offline-sync.js para que la PWA
 * funcione sin necesidad de compilar assets con Vite.
 */
(function (global) {
    'use strict';

    const DB_NAME = 'cosecha_cb_offline';
    const DB_VERSION = 1;
    const STORE = 'pending_cosechas';
    const TOKEN_KEY = 'nfc_api_token';
    const USER_KEY = 'nfc_user';
    const API_PATH = '/api/cosechas/registrar';
    const REQUEST_TIMEOUT_MS = 20000;

    let syncing = false;

    function appBaseUrl() {
        // La API vive en el mismo origen que la página. Usar location.origin
        // evita depender de la URL generada por el servidor detrás del túnel.
        if (global.location && global.location.origin && global.location.origin !== 'null') {
            return global.location.origin;
        }

        const meta = document.querySelector('meta[name="app-url"]');

        return (meta ? meta.content : '').replace(/\/$/, '');
    }

    function apiUrl(path) {
        return appBaseUrl() + path;
    }

    function openDb() {
        return new Promise((resolve, reject) => {
            if (!('indexedDB' in global)) {
                reject(new Error('IndexedDB no está disponible en este navegador.'));
                return;
            }

            const request = indexedDB.open(DB_NAME, DB_VERSION);

            request.onupgradeneeded = () => {
                const db = request.result;

                if (!db.objectStoreNames.contains(STORE)) {
                    const store = db.createObjectStore(STORE, { keyPath: 'batch_uuid' });
                    store.createIndex('created_at', 'created_at', { unique: false });
                }
            };

            request.onsuccess = () => resolve(request.result);
            request.onerror = () => reject(request.error);
        });
    }

    function withStore(mode, callback) {
        return openDb().then(
            (db) =>
                new Promise((resolve, reject) => {
                    const transaction = db.transaction(STORE, mode);
                    const store = transaction.objectStore(STORE);

                    let request;

                    try {
                        request = callback(store);
                    } catch (error) {
                        db.close();
                        reject(error);
                        return;
                    }

                    transaction.oncomplete = () => {
                        db.close();
                        resolve(request ? request.result : undefined);
                    };
                    transaction.onerror = () => {
                        db.close();
                        reject(transaction.error);
                    };
                    transaction.onabort = () => {
                        db.close();
                        reject(transaction.error);
                    };
                })
        );
    }

    /**
     * Encola un registro para sincronizarlo después.
     */
    function enqueue(payload) {
        const registro = Object.assign({}, payload, {
            created_at: new Date().toISOString(),
        });

        return withStore('readwrite', (store) => store.put(registro)).then(() => registro);
    }

    /**
     * Devuelve todos los registros pendientes.
     */
    function all() {
        return withStore('readonly', (store) => store.getAll()).then((items) => items || []);
    }

    /**
     * Elimina un registro de la cola.
     */
    function remove(batchUuid) {
        return withStore('readwrite', (store) => store.delete(batchUuid));
    }

    /**
     * Cantidad total de registros pendientes.
     */
    function count() {
        return withStore('readonly', (store) => store.count()).then((total) => total || 0);
    }

    /**
     * Usuario autenticado guardado por el layout de campo.
     */
    function currentUser() {
        try {
            return JSON.parse(global.localStorage.getItem(USER_KEY) || 'null');
        } catch (error) {
            return null;
        }
    }

    /**
     * Rol al que pertenece un elemento de la cola. Los registros antiguos de
     * báscula no tienen sync_role, por eso se infiere desde el endpoint.
     */
    function roleOf(registro) {
        if (!registro) {
            return 'bascula';
        }

        if (registro.sync_role) {
            return registro.sync_role;
        }

        if (registro.endpoint === '/api/cosechas/supervisor') {
            return 'supervisor';
        }

        if (registro.endpoint === '/api/cosechas/conductor') {
            return 'conductor';
        }

        return 'bascula';
    }

    /**
     * Evita que un Supervisor A envíe la cola de un Supervisor B desde el
     * mismo teléfono. El servidor también valida la propiedad.
     */
    function belongsToUser(registro, usuario) {
        if (!usuario || !usuario.id) {
            return true;
        }

        const role = roleOf(registro);

        if (role === 'supervisor' && registro.supervisor_id) {
            return String(registro.supervisor_id) === String(usuario.id);
        }

        if (role === 'conductor' && registro.conductor_id) {
            return String(registro.conductor_id) === String(usuario.id);
        }

        return true;
    }

    /**
     * Registros pendientes de un rol concreto para el usuario actual.
     */
    function allForRole(role, usuario = currentUser()) {
        return all().then((items) =>
            (items || []).filter(
                (item) => roleOf(item) === role && belongsToUser(item, usuario)
            )
        );
    }

    /**
     * Cantidad de registros pendientes de un rol concreto.
     */
    function countForRole(role) {
        return allForRole(role).then((items) => items.length);
    }

    /**
     * Pendientes que corresponden al usuario actual (o todos si no se conoce).
     */
    function pendingCount(usuario) {
        if (usuario && usuario.role) {
            return countForRole(usuario.role);
        }

        return count();
    }

    /**
     * Intenta enviar los registros pendientes que pertenecen al usuario actual.
     */
    function syncPending() {
        if (syncing) {
            return pendingCount(currentUser()).then((pending) => ({
                synced: 0,
                failed: 0,
                pending,
                busy: true,
            }));
        }

        if (!global.navigator.onLine) {
            return pendingCount(currentUser()).then((pending) => ({
                synced: 0,
                failed: 0,
                pending,
                offline: true,
            }));
        }

        const token = global.localStorage.getItem(TOKEN_KEY);
        const usuario = currentUser();

        if (!token) {
            return pendingCount(usuario).then((pending) => ({
                synced: 0,
                failed: 0,
                pending,
                authFailed: true,
            }));
        }

        syncing = true;

        return all()
            .then((pendientes) => {
                let synced = 0;
                let failed = 0;
                let authFailed = false;

                const sendOne = (index) => {
                    if (index >= pendientes.length) {
                        return Promise.resolve();
                    }

                    const registro = pendientes[index];

                    // Un equipo puede cambiar de usuario. Si el registro fue
                    // creado por otro rol o por otra persona se deja en cola y
                    // se continúa con los demás, sin usar un token ajeno.
                    if (
                        (usuario && usuario.role && roleOf(registro) !== usuario.role) ||
                        !belongsToUser(registro, usuario)
                    ) {
                        return sendOne(index + 1);
                    }

                    const payload = Object.assign({}, registro);
                    const endpoint = payload.endpoint || API_PATH;

                    delete payload.created_at;
                    delete payload.endpoint;
                    delete payload.sync_role;

                    const headers = {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        Authorization: 'Bearer ' + token,
                    };

                    const controller = new AbortController();
                    const timeoutId = global.setTimeout(
                        () => controller.abort(),
                        REQUEST_TIMEOUT_MS
                    );

                    return fetch(apiUrl(endpoint), {
                        method: 'POST',
                        headers,
                        body: JSON.stringify(payload),
                        signal: controller.signal,
                    })
                        .then((response) => {
                            if (response.ok) {
                                synced += 1;

                                return remove(registro.batch_uuid);
                            }

                            // 401/403: token vencido, rol incorrecto o registro
                            // de otro usuario. Se detiene la cola hasta que la
                            // persona vuelva a iniciar sesión.
                            if (response.status === 401 || response.status === 403) {
                                authFailed = true;

                                return Promise.reject(new Error('auth'));
                            }

                            // 422 (validación) u otro error del servidor: se
                            // deja en cola para no perder el dato.
                            failed += 1;

                            return undefined;
                        })
                        .catch((error) => {
                            failed += 1;

                            if (error && error.message === 'auth') {
                                return Promise.reject(error);
                            }

                            // Error de red o tiempo de espera: se reintenta luego.
                            return undefined;
                        })
                        .finally(() => {
                            global.clearTimeout(timeoutId);
                        })
                        .then(() => sendOne(index + 1));
                };

                return sendOne(0)
                    .catch(() => undefined)
                    .then(() => ({ synced, failed, authFailed }));
            })
            .then((result) =>
                pendingCount(usuario).then((pending) => {
                    const detail = {
                        synced: result.synced,
                        failed: result.failed,
                        authFailed: result.authFailed,
                        pending,
                    };

                    global.dispatchEvent(new CustomEvent('offline-sync:finished', { detail }));

                    return detail;
                })
            )
            .finally(() => {
                syncing = false;
            });
    }

    /**
     * Sincronización automática.
     */
    if (typeof global.addEventListener === 'function') {
        global.addEventListener('online', () => {
            syncPending().catch(() => undefined);
        });

        document.addEventListener('DOMContentLoaded', () => {
            syncPending().catch(() => undefined);

            if (typeof global.setInterval === 'function') {
                global.setInterval(() => {
                    if (global.navigator.onLine) {
                        syncPending().catch(() => undefined);
                    }
                }, 60000);
            }
        });
    }

    global.OfflineSync = {
        DB_NAME,
        DB_VERSION,
        STORE,
        enqueue,
        all,
        allForRole,
        remove,
        count,
        countForRole,
        roleOf,
        sync: syncPending,
        apiUrl,
    };
})(window);
