/**
 * offline-auth.js
 * ----------------------------------------------------------------------------
 * Soporte del inicio de sesión sin conexión para la PWA de Asignaciones.
 *
 * - guardar/leer la lista de usuarios de campo descargada desde el servidor.
 * - la lista caduca al día (TTL) para que las bajas de personal se reflejen.
 * - verificar la contraseña localmente con bcrypt (bcryptjs vendorizado).
 * - re-login silencioso: al recuperar conexión se pide un token nuevo con las
 *   credenciales guardadas; si el servidor ya no las acepta, se cierra sesión.
 *
 * Se comparte entre la pantalla de ingreso y el layout de campo, por eso vive
 * en un archivo aparte en public/js (sin compilar con Vite).
 */
(function (global) {
    'use strict';

    const LISTA_KEY = 'offline_usuarios';
    const CRED_KEY = 'offline_auth_credentials';
    const USER_KEY = 'nfc_user';
    const TOKEN_KEY = 'nfc_api_token';
    const LOGOUT_KEY = 'logout_pendiente';

    // Vigencia de la lista descargada: al día siguiente debe volver a
    // descargarse para reflejar altas, bajas y cambios de contraseña.
    const TTL_MS = 24 * 60 * 60 * 1000;

    const RUTAS_POR_ROL = {
        admin: '/admin',
        supervisor: '/supervisor',
        conductor: '/conductor',
        bascula: '/bascula',
    };

    function appBaseUrl() {
        if (global.location && global.location.origin && global.location.origin !== 'null') {
            return global.location.origin;
        }

        const meta = document.querySelector('meta[name="app-url"]');

        return (meta ? meta.content : '').replace(/\/$/, '');
    }

    function apiUrl(path) {
        return appBaseUrl() + path;
    }

    function almacen() {
        try {
            return global.localStorage;
        } catch (error) {
            return null;
        }
    }

    function leerJson(clave) {
        const store = almacen();

        if (!store) {
            return null;
        }

        try {
            return JSON.parse(store.getItem(clave) || 'null');
        } catch (error) {
            return null;
        }
    }

    /**
     * Lista de usuarios guardada en el dispositivo ({descargado_en, usuarios}).
     */
    function leerLista() {
        const datos = leerJson(LISTA_KEY);

        if (!datos || !Array.isArray(datos.usuarios)) {
            return null;
        }

        return datos;
    }

    /**
     * Guarda la respuesta de /api/offline-usuarios y le añade la marca de
     * descarga local (base del TTL).
     */
    function guardarLista(datos) {
        const store = almacen();

        if (!store) {
            return null;
        }

        const payload = {
            descargado_en: new Date().toISOString(),
            generado_en: (datos && datos.generado_en) || new Date().toISOString(),
            usuarios: (datos && datos.usuarios) || [],
        };

        store.setItem(LISTA_KEY, JSON.stringify(payload));

        return payload;
    }

    /**
     * ¿La lista sigue vigente (menos de 1 día desde la descarga)?
     */
    function listaVigente(lista) {
        const referencia = lista === undefined ? leerLista() : lista;

        if (!referencia || !referencia.descargado_en) {
            return false;
        }

        const descargada = Date.parse(referencia.descargado_en);

        if (isNaN(descargada)) {
            return false;
        }

        return (Date.now() - descargada) < TTL_MS;
    }

    /**
     * Busca un usuario de campo por correo en la lista descargada.
     * Devuelve { lista, usuario } para poder distinguir "sin lista" de
     * "correo no está en la lista" (usuario dado de baja).
     */
    function buscarUsuario(email) {
        const lista = leerLista();
        const buscado = String(email || '').trim().toLowerCase();

        if (!lista || !buscado) {
            return { lista: lista, usuario: null };
        }

        const usuario = lista.usuarios.find(function (item) {
            return String(item.email || '').trim().toLowerCase() === buscado;
        }) || null;

        return { lista: lista, usuario: usuario };
    }

    /**
     * Descarga la lista actual de usuarios de campo (requiere conexión).
     */
    function descargarLista() {
        return fetch(apiUrl('/api/offline-usuarios?ts=' + Date.now()), {
            cache: 'no-store',
            headers: { Accept: 'application/json' },
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }

            return response.json().then(guardarLista);
        });
    }

    /**
     * Verifica una contraseña contra el hash bcrypt guardado en la lista.
     */
    function verificarPassword(usuario, password) {
        const bcrypt = global.dcodeIO && global.dcodeIO.bcrypt;

        if (!bcrypt || !usuario || !usuario.password_hash) {
            return false;
        }

        try {
            return bcrypt.compareSync(String(password || ''), usuario.password_hash);
        } catch (error) {
            return false;
        }
    }

    function guardarCredenciales(email, password) {
        const store = almacen();

        if (!store) {
            return;
        }

        try {
            store.setItem(CRED_KEY, JSON.stringify({ email: email, password: password }));
        } catch (error) {
            // Almacenamiento no disponible: se ignora.
        }
    }

    function leerCredenciales() {
        const cred = leerJson(CRED_KEY);

        if (!cred || !cred.email || !cred.password) {
            return null;
        }

        return cred;
    }

    function rutaPorRol(role) {
        return RUTAS_POR_ROL[role] || null;
    }

    function guardarSesion(token, usuario) {
        const store = almacen();

        if (!store) {
            return;
        }

        try {
            if (token) {
                store.setItem(TOKEN_KEY, token);
            }

            if (usuario) {
                store.setItem(USER_KEY, JSON.stringify(usuario));
            }

            // Al iniciar sesión se cancela cualquier cierre pendiente.
            limpiarLogoutPendiente();
        } catch (error) {
            // Almacenamiento no disponible: se ignora.
        }
    }

    function limpiarSesion() {
        const store = almacen();

        if (!store) {
            return;
        }

        try {
            store.removeItem(TOKEN_KEY);
            store.removeItem(USER_KEY);
        } catch (error) {
            // Almacenamiento no disponible: se ignora.
        }
    }

    /**
     * Cierre de sesión local: borra el token, el usuario y las credenciales
     * guardadas en este teléfono. Funciona sin conexión (no contacta al
     * servidor); la sesión del servidor se invalida al recuperar internet.
     */
    function cerrarSesionLocal() {
        limpiarSesion();

        const store = almacen();

        if (!store) {
            return;
        }

        try {
            store.removeItem(CRED_KEY);
        } catch (error) {
            // Almacenamiento no disponible: se ignora.
        }
    }

    /**
     * Marca que se cerró sesión sin conexión y que falta invalidarla en el
     * servidor cuando vuelva internet.
     */
    function marcarLogoutPendiente() {
        const store = almacen();

        if (!store) {
            return;
        }

        try {
            store.setItem(LOGOUT_KEY, '1');
        } catch (error) {
            // Almacenamiento no disponible: se ignora.
        }
    }

    function hayLogoutPendiente() {
        const store = almacen();

        if (!store) {
            return false;
        }

        try {
            return store.getItem(LOGOUT_KEY) === '1';
        } catch (error) {
            return false;
        }
    }

    function limpiarLogoutPendiente() {
        const store = almacen();

        if (!store) {
            return;
        }

        try {
            store.removeItem(LOGOUT_KEY);
        } catch (error) {
            // Almacenamiento no disponible: se ignora.
        }
    }

    /**
     * Invalida la sesión del servidor (requiere conexión y el token CSRF de la
     * página actual). Devuelve una promesa con true si el servidor procesó el
     * cierre de sesión.
     */
    function invalidarSesionServidor(csrfToken) {
        return fetch(apiUrl('/logout'), {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken || '',
                'Accept': 'text/html,application/xhtml+xml',
            },
            credentials: 'same-origin',
            redirect: 'manual',
        }).then(function (response) {
            // Con redirect:'manual' el navegador entrega una respuesta opaca
            // (status 0) cuando el servidor redirige a /login: eso confirma que
            // el POST se procesó.
            return response.status === 0 || response.type === 'opaqueredirect' || response.ok || response.redirected;
        }).catch(function () {
            return false;
        });
    }

    /**
     * Si quedó un cierre de sesión pendiente (hecho sin conexión) y ya hay
     * internet, invalida la sesión del servidor y limpia la marca.
     */
    function procesarLogoutPendiente(csrfToken) {
        if (!hayLogoutPendiente() || global.navigator.onLine === false) {
            return Promise.resolve(false);
        }

        return invalidarSesionServidor(csrfToken).then(function (ok) {
            if (ok) {
                limpiarLogoutPendiente();
            }

            return ok;
        });
    }

    /**
     * Re-login silencioso: pide un token nuevo con las credenciales guardadas.
     * Devuelve { ok, motivo, user } donde motivo puede ser:
     *   - 'sin-credenciales': el dispositivo nunca guardó credenciales.
     *   - 'credenciales': el servidor rechazó el usuario o la contraseña
     *     (cuenta dada de baja o contraseña cambiada).
     *   - 'red': no se pudo contactar al servidor (se reintenta después).
     */
    function reLoginSilencioso() {
        const cred = leerCredenciales();

        if (!cred) {
            return Promise.resolve({ ok: false, motivo: 'sin-credenciales' });
        }

        return fetch(apiUrl('/api/login'), {
            method: 'POST',
            cache: 'no-store',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
            },
            body: JSON.stringify({ email: cred.email, password: cred.password }),
        }).then(function (response) {
            if (response.status === 401 || response.status === 422) {
                return { ok: false, motivo: 'credenciales' };
            }

            if (!response.ok) {
                return { ok: false, motivo: 'red' };
            }

            return response.json().then(function (datos) {
                guardarSesion(datos.token, datos.user);

                return { ok: true, user: datos.user };
            });
        }).catch(function () {
            return { ok: false, motivo: 'red' };
        });
    }

    global.OfflineAuth = {
        LISTA_KEY,
        CRED_KEY,
        USER_KEY,
        TOKEN_KEY,
        LOGOUT_KEY,
        TTL_MS,
        RUTAS_POR_ROL,
        apiUrl,
        leerLista,
        guardarLista,
        listaVigente,
        buscarUsuario,
        descargarLista,
        verificarPassword,
        guardarCredenciales,
        leerCredenciales,
        rutaPorRol,
        guardarSesion,
        limpiarSesion,
        cerrarSesionLocal,
        marcarLogoutPendiente,
        hayLogoutPendiente,
        limpiarLogoutPendiente,
        procesarLogoutPendiente,
        reLoginSilencioso,
    };
})(window);
