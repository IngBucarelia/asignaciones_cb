/**
 * pwa-update.js
 * ----------------------------------------------------------------------------
 * Registra el service worker y muestra el botón "Actualizar app" cuando la
 * PWA ya está descargada (controlada por el service worker o instalada) y
 * existe una nueva versión esperando para activarse.
 *
 * La nueva versión no se activa automáticamente: el usuario decide cuándo
 * actualizar mediante el botón. Al activarla se recarga la página una sola vez.
 */
(function (global) {
    'use strict';

    const SW_URL = '/service-worker.js';
    const BANNER_ID = 'pwa-update-banner';
    const BUTTON_SELECTOR = '[data-pwa-update-button]';
    const CHECK_INTERVAL_MS = 60000;

    let registration = null;
    let recargando = false;
    let revisionProgramada = false;
    const registrationsVigiladas = new WeakSet();

    function esStandalone() {
        try {
            return (global.matchMedia && global.matchMedia('(display-mode: standalone)').matches)
                || global.navigator.standalone === true;
        } catch (error) {
            return false;
        }
    }

    function pwaYaDescargada() {
        return Boolean(
            (global.navigator.serviceWorker && global.navigator.serviceWorker.controller)
            || esStandalone()
        );
    }

    function mostrarBanner() {
        const banner = document.getElementById(BANNER_ID);

        if (!banner) {
            return;
        }

        banner.style.display = 'flex';
    }

    function observarInstalacion(worker) {
        if (!worker) {
            return;
        }

        if (worker.state === 'installed' && pwaYaDescargada()) {
            mostrarBanner();
            return;
        }

        worker.addEventListener('statechange', () => {
            if (worker.state === 'installed' && pwaYaDescargada()) {
                mostrarBanner();
            }
        });
    }

    function vigilarRegistro(reg) {
        if (!reg || registrationsVigiladas.has(reg)) {
            return;
        }

        registrationsVigiladas.add(reg);

        if (reg.waiting && pwaYaDescargada()) {
            mostrarBanner();
        }

        if (reg.installing) {
            observarInstalacion(reg.installing);
        }

        reg.addEventListener('updatefound', () => {
            observarInstalacion(reg.installing);
        });
    }

    function comprobar() {
        if (!registration || (global.navigator && global.navigator.onLine === false)) {
            return Promise.resolve();
        }

        return registration.update()
            .then(() => {
                vigilarRegistro(registration);

                if (registration.waiting && pwaYaDescargada()) {
                    mostrarBanner();
                }
            })
            .catch(() => undefined);
    }

    function programarRevisiones() {
        if (revisionProgramada || typeof global.setInterval !== 'function') {
            return;
        }

        revisionProgramada = true;

        global.setInterval(() => {
            if (document.visibilityState !== 'hidden') {
                comprobar();
            }
        }, CHECK_INTERVAL_MS);
    }

    function activarActualizacion(boton) {
        if (recargando) {
            return;
        }

        recargando = true;

        if (boton) {
            boton.disabled = true;
            boton.textContent = 'Actualizando...';
        }

        const reg = registration;
        const esperando = reg && reg.waiting;
        const instalando = reg && reg.installing;

        const pedirActivar = (worker) => {
            worker.postMessage({ type: 'SKIP_WAITING' });

            // Respaldo por si el navegador no dispara controllerchange.
            global.setTimeout(() => {
                global.location.reload();
            }, 4000);
        };

        if (esperando) {
            pedirActivar(esperando);
            return;
        }

        if (instalando) {
            const alCambiarEstado = () => {
                if (instalando.state === 'installed') {
                    instalando.removeEventListener('statechange', alCambiarEstado);
                    pedirActivar(instalando);
                } else if (instalando.state === 'redundant') {
                    instalando.removeEventListener('statechange', alCambiarEstado);
                    recargando = false;

                    if (boton) {
                        boton.disabled = false;
                        boton.textContent = 'Actualizar app';
                    }
                }
            };

            instalando.addEventListener('statechange', alCambiarEstado);
            alCambiarEstado();
            return;
        }

        global.location.reload();
    }

    function iniciar() {
        const sw = global.navigator && global.navigator.serviceWorker;

        if (!sw) {
            return;
        }

        sw.addEventListener('controllerchange', () => {
            if (recargando) {
                global.location.reload();
            }
        });

        document.addEventListener('click', (event) => {
            const objetivo = event.target;

            if (!objetivo || typeof objetivo.closest !== 'function') {
                return;
            }

            const boton = objetivo.closest(BUTTON_SELECTOR);

            if (!boton) {
                return;
            }

            event.preventDefault();
            activarActualizacion(boton);
        });

        global.addEventListener('online', () => {
            comprobar();
        });

        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') {
                comprobar();
            }
        });

        sw.register(SW_URL, { updateViaCache: 'none' })
            .then((reg) => {
                registration = reg;
                vigilarRegistro(reg);
                comprobar();
                programarRevisiones();
            })
            .catch(() => undefined);

        sw.ready
            .then((reg) => {
                if (!registration) {
                    registration = reg;
                }

                vigilarRegistro(reg);
            })
            .catch(() => undefined);
    }

    if (document.readyState === 'complete') {
        iniciar();
    } else {
        global.addEventListener('load', iniciar, { once: true });
    }

    global.PwaUpdate = {
        comprobar,
        mostrarBanner,
    };
})(window);
