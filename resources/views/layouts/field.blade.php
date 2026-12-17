<!DOCTYPE html>
<html lang="es" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#14532d">
    <meta name="app-url" content="{{ url('/') }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Asignaciones">
    <title>@yield('title', 'Asignaciones')</title>
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" href="/icons/icon-192.png" type="image/png">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <script>
        window.__campoDiagnostico = [];

        function __campoRegistrar(mensaje) {
            window.__campoDiagnostico.push(String(mensaje));
        }

        window.addEventListener('error', function (event) {
            var objetivo = event.target;

            if (objetivo && objetivo !== window && objetivo.tagName) {
                var url = objetivo.src || objetivo.href || '';

                __campoRegistrar('No cargó ' + objetivo.tagName + ': ' + url);

                return;
            }

            __campoRegistrar('Error JS: ' + (event.message || 'desconocido') + ' @ ' + (event.filename || '') + ':' + (event.lineno || 0));
        }, true);

        window.addEventListener('unhandledrejection', function (event) {
            var razon = event.reason;

            __campoRegistrar('Promesa rechazada: ' + (razon && razon.message ? razon.message : razon));
        });
    </script>
    <script src="/js/vendor/tailwindcss.js?v=14"></script>
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="min-h-full bg-slate-100 text-slate-900 antialiased">
    <div class="mx-auto flex min-h-screen @yield('shell_class', 'max-w-md') flex-col bg-slate-50 shadow-2xl sm:my-4 sm:min-h-[calc(100vh-2rem)] sm:rounded-3xl sm:overflow-hidden">
        <header class="bg-gradient-to-br from-green-950 via-green-900 to-green-700 px-4 pb-4 pt-5 text-white">
            <div class="flex items-center justify-between gap-3">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-xl ring-1 ring-white/20">🌴</span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-semibold uppercase tracking-[0.24em] text-green-200">Asignaciones</p>
                        <h1 class="truncate text-base font-bold leading-tight">@yield('title', 'Campo')</h1>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}" data-logout-form>
                    @csrf
                    <button type="submit" class="rounded-xl bg-white/10 px-3 py-2 text-xs font-semibold text-white ring-1 ring-white/20 transition hover:bg-white/20">
                        Salir
                    </button>
                </form>
            </div>

            <div class="mt-3 flex items-center justify-between gap-2 text-xs text-green-100">
                <span class="truncate">{{ auth()->user()->name }}</span>
                <span class="shrink-0 rounded-full bg-black/20 px-2.5 py-1 text-[10px] font-bold uppercase tracking-widest text-green-50">
                    {{ auth()->user()->role }}
                </span>
            </div>

            <div x-data="{ online: navigator.onLine, offlineAuth: {{ session('is_offline_auth') ? 'true' : 'false' }} }"
                 x-show="offlineAuth || !online"
                 x-cloak
                 class="mt-3">
                <div x-show="offlineAuth && !online" class="rounded-xl bg-amber-500 px-3 py-2 text-xs font-semibold text-amber-950">
                    Modo sin conexión · sesión offline
                </div>
                <div x-show="!offlineAuth && !online" class="rounded-xl bg-amber-400 px-3 py-2 text-xs font-semibold text-amber-950">
                    Sin conexión · trabajando con almacenamiento local
                </div>
                <div x-show="online" x-cloak class="rounded-xl bg-green-500 px-3 py-2 text-xs font-semibold text-green-950">
                    Conectado · sincronizando
                </div>
            </div>
        </header>

        <main class="flex-1 px-4 py-4 pb-10">
            <div id="pwa-update-banner" style="display:none"
                 class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-amber-950 shadow-sm">
                <div class="min-w-0">
                    <p class="text-sm font-bold">Nueva versión disponible</p>
                    <p class="mt-0.5 text-xs text-amber-800">Actualice la app para aplicar los cambios.</p>
                </div>
                <button type="button" data-pwa-update-button
                        class="shrink-0 rounded-xl bg-amber-500 px-4 py-2 text-xs font-bold text-amber-950 shadow-sm transition hover:bg-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-600 focus:ring-offset-2 disabled:cursor-wait disabled:opacity-70">
                    Actualizar app
                </button>
            </div>
            @yield('content')
        </main>
    </div>

    <div id="interfaz-error" hidden
         style="position:fixed;left:0.75rem;right:0.75rem;bottom:0.75rem;z-index:80;max-height:80vh;overflow:auto;border-radius:1rem;background:#7f1d1d;color:#ffffff;padding:0.9rem 1rem;font-family:ui-sans-serif,system-ui,-apple-system,'Segoe UI',Roboto,Arial,sans-serif;box-shadow:0 20px 45px rgba(0,0,0,0.35);">
        <p style="margin:0 0 0.35rem;font-size:0.9rem;font-weight:700;line-height:1.35;">
            La interfaz no terminó de cargar
        </p>
        <p id="interfaz-error-resumen" style="margin:0 0 0.65rem;font-size:0.78rem;line-height:1.4;color:#fecaca;"></p>
        <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
            <button type="button" id="interfaz-error-reintentar"
                    style="flex:1 1 8rem;border:0;border-radius:0.75rem;background:#ffffff;color:#7f1d1d;padding:0.65rem 0.85rem;font-size:0.82rem;font-weight:700;">
                Reintentar
            </button>
            <button type="button" id="interfaz-error-boton"
                    style="flex:1 1 8rem;border:0;border-radius:0.75rem;background:#fecaca;color:#7f1d1d;padding:0.65rem 0.85rem;font-size:0.82rem;font-weight:700;">
                Borrar caché y actualizar
            </button>
        </div>
        <details style="margin-top:0.6rem;">
            <summary style="cursor:pointer;font-size:0.78rem;font-weight:700;">Ver diagnóstico</summary>
            <pre id="interfaz-error-detalle"
                 style="margin:0.5rem 0 0;white-space:pre-wrap;word-break:break-word;font-family:ui-monospace,Menlo,Consolas,monospace;font-size:0.68rem;line-height:1.4;background:rgba(0,0,0,0.25);border-radius:0.5rem;padding:0.6rem;max-height:32vh;overflow:auto;"></pre>
            <button type="button" id="interfaz-error-copiar"
                    style="margin-top:0.4rem;width:100%;border:0;border-radius:0.6rem;background:rgba(255,255,255,0.16);color:#ffffff;padding:0.5rem;font-size:0.75rem;font-weight:600;">
                Copiar diagnóstico
            </button>
        </details>
    </div>

    <script>
        (function () {
            var aviso = document.getElementById('interfaz-error');
            var resumen = document.getElementById('interfaz-error-resumen');
            var detalle = document.getElementById('interfaz-error-detalle');
            var reintentar = document.getElementById('interfaz-error-reintentar');
            var actualizar = document.getElementById('interfaz-error-boton');
            var copiar = document.getElementById('interfaz-error-copiar');
            var listo = false;

            function registrar(mensaje) {
                if (window.__campoDiagnostico) {
                    window.__campoDiagnostico.push(String(mensaje));
                }
            }

            function textoDiagnostico() {
                var lineas = [];
                var base = document.querySelector('meta[name="app-url"]');

                lineas.push('Fecha: ' + new Date().toISOString());
                lineas.push('URL: ' + window.location.href);
                lineas.push('Protocolo: ' + window.location.protocol);
                lineas.push('Navegador: ' + navigator.userAgent);
                lineas.push('Base Laravel: ' + (base ? base.content : '(sin meta)'));
                lineas.push('Alpine: ' + (typeof window.Alpine));
                lineas.push('supervisorApp: ' + (typeof window.supervisorApp));
                lineas.push('conductorApp: ' + (typeof window.conductorApp));
                lineas.push('basculaApp: ' + (typeof window.basculaApp));
                lineas.push('nfcService: ' + (typeof window.nfcService));
                lineas.push('Service Worker: ' + (navigator.serviceWorker ? (navigator.serviceWorker.controller ? 'controlando' : 'sin controlador') : 'no soportado'));
                lineas.push('Errores:');

                if (!window.__campoDiagnostico || window.__campoDiagnostico.length === 0) {
                    lineas.push('  (ninguno capturado)');
                } else {
                    window.__campoDiagnostico.forEach(function (item) {
                        lineas.push('  - ' + item);
                    });
                }

                return lineas.join('\n');
            }

            function pintar() {
                detalle.textContent = textoDiagnostico();
            }

            function motivoResumen() {
                if (typeof window.Alpine !== 'undefined') {
                    return 'Alpine cargó, pero la pantalla no terminó de inicializar.';
                }

                return 'El código de Alpine no se ejecutó. Puede ser un bloqueo o un error de sintaxis del navegador.';
            }

            function agregarConsulta() {
                var url = new URL(window.location.href);
                url.searchParams.set('reintento', Date.now());
                window.location.replace(url.toString());
            }

            window.addEventListener('campo-listo', function () {
                listo = true;
                aviso.hidden = true;
            });

            window.setTimeout(function () {
                if (listo) {
                    return;
                }

                resumen.textContent = motivoResumen();
                pintar();
                aviso.hidden = false;
            }, 5000);

            reintentar.addEventListener('click', agregarConsulta);

            actualizar.addEventListener('click', function () {
                actualizar.disabled = true;
                actualizar.textContent = 'Actualizando...';

                var tareas = [];

                if ('serviceWorker' in navigator) {
                    tareas.push(
                        navigator.serviceWorker.getRegistrations()
                            .then(function (registros) {
                                return Promise.all(registros.map(function (registro) {
                                    return registro.unregister();
                                }));
                            })
                            .catch(function () {})
                    );
                }

                if (window.caches && typeof window.caches.keys === 'function') {
                    tareas.push(
                        window.caches.keys()
                            .then(function (claves) {
                                return Promise.all(claves.map(function (clave) {
                                    return window.caches.delete(clave);
                                }));
                            })
                            .catch(function () {})
                    );
                }

                Promise.all(tareas).then(agregarConsulta);
            });

            copiar.addEventListener('click', function () {
                var texto = detalle.textContent || '';

                if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
                    navigator.clipboard.writeText(texto).then(function () {
                        copiar.textContent = 'Diagnóstico copiado';
                    }).catch(function () {
                        copiar.textContent = 'No se pudo copiar';
                    });

                    return;
                }

                var rango = document.createRange();
                rango.selectNodeContents(detalle);
                var seleccion = window.getSelection();
                seleccion.removeAllRanges();
                seleccion.addRange(rango);
                copiar.textContent = 'Texto seleccionado, cópielo';
            });
        })();
    </script>
    <script>
        @if (session('nfc_api_token'))
            localStorage.setItem('nfc_api_token', @json(session('nfc_api_token')));
        @endif
        var usuarioServidorCampo = {{ Illuminate\Support\Js::from([
            'id' => auth()->id(),
            'name' => auth()->user()->name,
            'role' => auth()->user()->role,
        ]) }};
        var usuarioLocalCampo = null;

        try {
            usuarioLocalCampo = JSON.parse(localStorage.getItem('nfc_user') || 'null');
        } catch (error) {
            usuarioLocalCampo = null;
        }

        window.__campoUser = navigator.onLine === false
            && usuarioLocalCampo
            && usuarioLocalCampo.id
            && usuarioLocalCampo.role
            ? usuarioLocalCampo
            : usuarioServidorCampo;

        localStorage.setItem('nfc_user', JSON.stringify(window.__campoUser));

        // Clave de encriptación embebida por el servidor para que la escritura
        // y lectura de tarjetas funcione sin conexión (sin depender de /api).
        window.__nfcEncryptionKey = @json(config('app.nfc_encryption_key'));

        try {
            if (window.__nfcEncryptionKey) {
                var claveNfcActual = String(window.__nfcEncryptionKey).trim().toLowerCase();
                var clavesNfcGuardadas = [];

                try {
                    clavesNfcGuardadas = JSON.parse(localStorage.getItem('nfc_encryption_keys') || '[]');
                } catch (error) {
                    clavesNfcGuardadas = [];
                }

                var claveNfcAnterior = String(localStorage.getItem('nfc_encryption_key') || '').trim().toLowerCase();
                var historialNfc = [claveNfcActual];

                [claveNfcAnterior].concat(Array.isArray(clavesNfcGuardadas) ? clavesNfcGuardadas : []).forEach(function (clave) {
                    var normalizada = String(clave || '').trim().toLowerCase();

                    if (/^[0-9a-f]{64}$/.test(normalizada) && historialNfc.indexOf(normalizada) === -1) {
                        historialNfc.push(normalizada);
                    }
                });

                localStorage.setItem('nfc_encryption_key', window.__nfcEncryptionKey);
                localStorage.setItem('nfc_encryption_keys', JSON.stringify(historialNfc.slice(0, 5)));
                sessionStorage.setItem('nfc_encryption_key', window.__nfcEncryptionKey);
            }
        } catch (error) {
            // Almacenamiento no disponible: se ignora.
        }

        // -------------------------------------------------------------------
        // Cierre de sesión (funciona también sin conexión).
        // Sin internet no se puede enviar el POST de logout: el WebAPK mostraría
        // su pantalla nativa "No tienes conexión". En su lugar se borra la
        // sesión local y se abre la pantalla de ingreso (servida desde la caché).
        // -------------------------------------------------------------------
        (function () {
            var form = document.querySelector('form[data-logout-form]');

            if (!form) {
                return;
            }

            form.addEventListener('submit', function (event) {
                if (window.OfflineAuth) {
                    window.OfflineAuth.cerrarSesionLocal();
                } else {
                    try {
                        localStorage.removeItem('nfc_api_token');
                        localStorage.removeItem('nfc_user');
                        localStorage.removeItem('offline_auth_credentials');
                    } catch (error) {
                        // Almacenamiento no disponible: se ignora.
                    }
                }

                if (navigator.onLine === false) {
                    event.preventDefault();

                    if (window.OfflineAuth) {
                        window.OfflineAuth.marcarLogoutPendiente();
                    }

                    window.location.assign('/login');
                }
            });
        })();

        // -------------------------------------------------------------------
        // Al recuperar conexión: refrescar la lista de usuarios offline y
        // validar la sesión. Si el token ya no sirve se intenta un re-login
        // silencioso con las credenciales guardadas; si tampoco funciona
        // (usuario dado de baja o contraseña cambiada) se cierra la sesión.
        // -------------------------------------------------------------------
        (function () {
            var verificando = false;

            function sincronizar() {
                if (verificando || !navigator.onLine) {
                    return;
                }

                // Si se cerró sesión sin conexión, invalidarla ahora en el servidor.
                if (window.OfflineAuth && window.OfflineAuth.hayLogoutPendiente()) {
                    verificando = true;

                    var csrfMeta = document.querySelector('meta[name="csrf-token"]');

                    window.OfflineAuth.procesarLogoutPendiente(csrfMeta ? csrfMeta.content : '').then(function (ok) {
                        verificando = false;

                        if (ok) {
                            window.location.assign('/login');
                        }
                    });

                    return;
                }

                verificando = true;

                if (window.OfflineAuth) {
                    window.OfflineAuth.descargarLista().catch(function () {});
                }

                var token = localStorage.getItem('nfc_api_token');
                var headers = { Accept: 'application/json' };

                if (token) {
                    headers.Authorization = 'Bearer ' + token;
                }

                fetch('/api/me?ts=' + Date.now(), { cache: 'no-store', headers: headers })
                    .then(function (response) {
                        if (response.ok || response.status !== 401 || !window.OfflineAuth) {
                            return null;
                        }

                        return window.OfflineAuth.reLoginSilencioso().then(function (resultado) {
                            if (!resultado.ok && resultado.motivo === 'credenciales') {
                                window.OfflineAuth.limpiarSesion();
                                window.location.assign('/login');
                            } else if (resultado.ok && window.OfflineSync) {
                                window.OfflineSync.sync().catch(function () {});
                            }

                            return null;
                        });
                    })
                    .catch(function () {})
                    .then(function () {
                        verificando = false;
                    });
            }

            window.addEventListener('online', sincronizar);

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', sincronizar);
            } else {
                sincronizar();
            }
        })();
    </script>
    <script src="/js/offline-auth.js?v=14"></script>
    <script src="/js/nfc-service.js?v=15"></script>
    <script src="/js/nfc-encryption.js?v=15"></script>
    <script src="/js/offline-sync.js?v=16"></script>
    <script src="/js/pwa-update.js?v=17"></script>
    @stack('scripts')
    {{-- Alpine se inserta al final y después de los scripts de la vista para
         garantizar que las funciones x-data ya existan y que no dependa de una
         descarga externa que pueda fallar en el túnel o quedar en caché. --}}
    @php
        $alpineInline = file_get_contents(public_path('js/vendor/alpine.min.js'));
    @endphp
    @if (! empty($alpineInline))
        <script>{!! $alpineInline !!}</script>
    @endif
</body>
</html>
