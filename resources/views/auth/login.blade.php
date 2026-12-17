<!DOCTYPE html>
<html lang="es" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#14532d">
    <meta name="app-url" content="{{ url('/') }}">
    <title>Ingresar · Asignaciones</title>
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" href="/icons/icon-192.png" type="image/png">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <script src="/js/vendor/tailwindcss.js?v=14"></script>
    <script src="/js/vendor/bcrypt.min.js?v=14"></script>
    <script src="/js/offline-auth.js?v=14"></script>
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="flex min-h-full items-center justify-center bg-gradient-to-br from-green-50 via-slate-50 to-emerald-100 px-4 py-10">
    <main class="w-full max-w-md">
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

        <div class="mb-6 text-center">
            <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-3xl bg-green-900 text-3xl shadow-lg shadow-green-900/30">🌴</div>
            <h1 class="text-2xl font-black tracking-tight text-slate-900">Asignaciones</h1>
            <p class="mt-2 text-sm text-slate-600">PWA para campo · tarjetas NFC · funcionamiento offline</p>
        </div>

        <div class="rounded-3xl border border-white bg-white/90 p-6 shadow-xl shadow-green-900/5 backdrop-blur">
            @if ($errors->any())
                <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <ul class="list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" x-data="authApp()" x-init="initOfflineLogin()" @submit="enviarLogin($event)" class="space-y-4">
                @csrf
                
                <div x-show="!online" x-cloak class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    <p class="font-bold">Modo sin conexión</p>
                    <p x-show="listaVigente" class="mt-1">Puedes ingresar sin internet con tu correo y contraseña; se validarán contra la lista descargada en este teléfono.</p>
                    <p x-show="!listaVigente" class="mt-1">La lista de usuarios de este teléfono no está actualizada. Conéctate a internet y usa «Descargar / actualizar app» para poder entrar sin conexión.</p>
                </div>

                <div>
                    <label for="email" class="mb-1 block text-sm font-semibold text-slate-700">Correo electrónico</label>
                    <input id="email" name="email" type="email" x-model="formData.email" required autofocus autocomplete="username"
                           class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm shadow-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30"
                           placeholder="usuario@empresa.com">
                </div>

                <div x-data="{ visible: false }">
                    <label for="password" class="mb-1 block text-sm font-semibold text-slate-700">Contraseña</label>
                    <div class="relative">
                        <input id="password" name="password" :type="visible ? 'text' : 'password'" x-model="formData.password" required autocomplete="current-password"
                               class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 pr-20 text-sm shadow-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30"
                               placeholder="••••••••">
                        <button type="button" @click="visible = !visible"
                                class="absolute inset-y-0 right-0 px-3 text-xs font-bold uppercase tracking-wide text-green-700">
                            <span x-text="visible ? 'Ocultar' : 'Ver'"></span>
                        </button>
                    </div>
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-slate-300 text-green-700 focus:ring-green-600">
                    Recordarme en este dispositivo
                </label>

                <p x-cloak x-show="mensajeOffline" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" x-text="mensajeOffline"></p>

                <button type="submit"
                        class="w-full rounded-xl bg-green-800 px-4 py-3 text-sm font-bold text-white shadow-lg shadow-green-900/20 transition hover:bg-green-900 focus:outline-none focus:ring-2 focus:ring-green-600 focus:ring-offset-2">
                    <span x-text="online ? 'Ingresar' : 'Ingresar (offline)'"></span>
                </button>
            </form>

            <div class="mt-5 border-t border-slate-100 pt-5" x-data="pwaInstallApp()" x-init="init()">
                <button type="button" @click="descargar()" :disabled="busy"
                        class="flex w-full items-center justify-center gap-2 rounded-xl border-2 border-green-800 bg-white px-4 py-3 text-sm font-bold text-green-800 shadow-sm transition hover:bg-green-50 focus:outline-none focus:ring-2 focus:ring-green-600/40 disabled:cursor-not-allowed disabled:opacity-60">
                    <span x-text="busy ? 'Descargando...' : textoBoton"></span>
                </button>
                <p x-cloak x-show="mensaje" class="mt-3 text-center text-xs font-medium text-slate-600" x-text="mensaje"></p>
                <p x-cloak x-show="sinPrompt && !mensaje" class="mt-3 text-center text-xs text-slate-500">
                    Si el botón no instala la app, abre el menú ⋮ de Chrome y toca «Instalar aplicación» o «Agregar a pantalla de inicio».
                </p>
            </div>
        </div>

        <p class="mt-6 text-center text-xs text-slate-500">
            Web NFC requiere Chrome en Android con HTTPS o localhost.
        </p>
    </main>

    <script>
        // Inicializar datos de usuario si existen en localStorage
        document.addEventListener('DOMContentLoaded', function () {
            const savedUser = localStorage.getItem('nfc_user');
            const savedToken = localStorage.getItem('nfc_api_token');

            if (savedUser && savedToken) {
                // Credenciales guardadas, intentar reconectar
                checkConnection();
            }

            procesarLogoutPendiente();
        });

        // Si se cerró sesión sin conexión, invalidar la sesión del servidor en
        // cuanto vuelva internet (la página se recarga con un token CSRF válido).
        function procesarLogoutPendiente() {
            if (!window.OfflineAuth || !OfflineAuth.hayLogoutPendiente() || navigator.onLine === false) {
                return;
            }

            const meta = document.querySelector('meta[name="csrf-token"]');

            OfflineAuth.procesarLogoutPendiente(meta ? meta.content : '').then(function (ok) {
                if (ok) {
                    window.location.reload();
                }
            });
        }

        window.addEventListener('online', procesarLogoutPendiente);

        async function checkConnection() {
            try {
                const response = await fetch('/api/me', {
                    headers: {
                        'Authorization': 'Bearer ' + localStorage.getItem('nfc_api_token'),
                        'Accept': 'application/json'
                    }
                });

                if (response.ok) {
                    const data = await response.json();
                    // Actualizar datos en localStorage
                    localStorage.setItem('nfc_user', JSON.stringify({
                        id: data.id,
                        name: data.name,
                        role: data.role
                    }));
                }
            } catch (error) {
                // Sin conexión, mostrar advertencia pero permitir el inicio de sesión
            }
        }

        // Objeto para manejar el estado de login offline.
        function authApp() {
            return {
                online: navigator.onLine !== false,
                listaVigente: false,
                mensajeOffline: '',
                formData: {
                    email: '',
                    password: ''
                },
                initOfflineLogin() {
                    const self = this;

                    this.online = navigator.onLine !== false;

                    window.addEventListener('online', function () {
                        self.online = true;
                        self.sincronizarLista();
                    });

                    window.addEventListener('offline', function () {
                        self.online = false;
                    });

                    const cred = window.OfflineAuth ? OfflineAuth.leerCredenciales() : null;

                    if (cred) {
                        this.formData.email = cred.email || '';
                    }

                    const lista = window.OfflineAuth ? OfflineAuth.leerLista() : null;
                    this.listaVigente = window.OfflineAuth ? OfflineAuth.listaVigente(lista) : false;

                    if (this.online) {
                        this.sincronizarLista();
                    }
                },
                // Descarga la lista de usuarios en segundo plano para poder
                // entrar sin conexión y para reflejar altas y bajas cuanto antes.
                sincronizarLista() {
                    if (!window.OfflineAuth) {
                        return;
                    }

                    const self = this;

                    OfflineAuth.descargarLista().then(function () {
                        self.listaVigente = true;
                    }).catch(function () {});
                },
                async enviarLogin(event) {
                    // Con conexión: se envía normal al servidor y se guardan las
                    // credenciales para poder entrar sin internet la próxima vez.
                    if (navigator.onLine !== false) {
                        if (window.OfflineAuth) {
                            OfflineAuth.guardarCredenciales(
                                (this.formData.email || '').trim().toLowerCase(),
                                this.formData.password || ''
                            );
                        }

                        return;
                    }

                    // Sin conexión: NUNCA enviar el POST. Si se envía, el navegador
                    // no puede resolverlo y el WebAPK muestra su pantalla nativa
                    // "No tienes conexión". En su lugar se valida la contraseña
                    // contra la lista de usuarios descargada en el teléfono.
                    event.preventDefault();
                    this.mensajeOffline = '';

                    if (!window.OfflineAuth) {
                        this.mensajeOffline = 'Sin conexión y la app no terminó de cargar. Cierra la app y vuelve a abrirla.';
                        return;
                    }

                    const email = (this.formData.email || '').trim().toLowerCase();
                    const password = this.formData.password || '';
                    const resultado = OfflineAuth.buscarUsuario(email);

                    if (!resultado.lista || resultado.lista.usuarios.length === 0) {
                        this.mensajeOffline = 'Sin conexión y este teléfono todavía no descargó la lista de usuarios. Conéctate a internet, entra una vez y usa «Descargar / actualizar app».';
                        return;
                    }

                    if (!OfflineAuth.listaVigente(resultado.lista)) {
                        this.mensajeOffline = 'Sin conexión y la lista de usuarios tiene más de un día. Conéctate a internet y usa «Descargar / actualizar app» para actualizarla antes de entrar sin conexión.';
                        return;
                    }

                    if (!resultado.usuario) {
                        this.mensajeOffline = 'Sin conexión. Este correo no está en la lista de usuarios activos de este teléfono. Verifícalo con tu administrador.';
                        return;
                    }

                    if (!OfflineAuth.verificarPassword(resultado.usuario, password)) {
                        this.mensajeOffline = 'Sin conexión. Correo o contraseña incorrectos.';
                        return;
                    }

                    const destino = OfflineAuth.rutaPorRol(resultado.usuario.role);

                    if (!destino) {
                        this.mensajeOffline = 'Sin conexión y tu usuario no tiene una pantalla asignada. Conéctate a internet para ingresar.';
                        return;
                    }

                    OfflineAuth.guardarSesion(null, {
                        id: resultado.usuario.id,
                        name: resultado.usuario.name,
                        role: resultado.usuario.role
                    });
                    OfflineAuth.guardarCredenciales(email, password);

                    this.mensajeOffline = 'Ingresando sin conexión...';
                    window.location.assign(destino);
                }
            }
        }

        // El navegador solo permite instalar la PWA si capturamos este evento.
        window.addEventListener('beforeinstallprompt', function (event) {
            event.preventDefault();
            window.__deferredInstallPrompt = event;
            window.dispatchEvent(new Event('pwa-instalable'));
        });

        // Comprueba conexión real: /api no se sirve desde caché (network-only),
        // así que si responde (aunque sea 401) hay internet.
        async function verificarInternet() {
            if (navigator.onLine === false) {
                return false;
            }

            try {
                await fetch('/api/me?ts=' + Date.now(), {
                    cache: 'no-store',
                    headers: { 'Accept': 'application/json' }
                });
                return true;
            } catch (error) {
                return false;
            }
        }

        // Fuerza la descarga de la versión más reciente del service worker.
        // Se limita con un tiempo máximo para no dejar el botón colgado en
        // "Descargando..." cuando el navegador no responde.
        async function actualizarServiceWorker() {
            if (!('serviceWorker' in navigator)) {
                return false;
            }

            const trabajo = (async function () {
                let registration = await navigator.serviceWorker.getRegistration();

                if (!registration) {
                    registration = await navigator.serviceWorker.register('/service-worker.js', { updateViaCache: 'none' });
                }

                let habiaNueva = false;

                await registration.update();
                habiaNueva = !!(registration.installing || registration.waiting);

                if (registration.waiting) {
                    registration.waiting.postMessage({ type: 'SKIP_WAITING' });
                    await new Promise(function (resolve) {
                        const timer = setTimeout(resolve, 2000);
                        navigator.serviceWorker.addEventListener('controllerchange', function () {
                            clearTimeout(timer);
                            resolve();
                        }, { once: true });
                    });
                }

                return habiaNueva;
            })();

            const tiempoMaximo = new Promise(function (resolve) {
                setTimeout(function () {
                    resolve('timeout');
                }, 10000);
            });

            try {
                const resultado = await Promise.race([trabajo, tiempoMaximo]);

                return resultado === true;
            } catch (error) {
                // Sin conexión, sin soporte o error del navegador: no bloquear.
                return false;
            }
        }

        // Botón "Descargar app" del login.
        function pwaInstallApp() {
            return {
                busy: false,
                instalable: false,
                yaInstalada: window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true,
                mensaje: '',
                sinPrompt: false,

                get textoBoton() {
                    return this.yaInstalada ? '🔄 Descargar / actualizar app' : '📲 Descargar app';
                },

                init() {
                    if (window.__deferredInstallPrompt) {
                        this.instalable = true;
                    }

                    window.addEventListener('pwa-instalable', () => {
                        this.instalable = true;
                        this.sinPrompt = false;
                    });

                    window.addEventListener('appinstalled', () => {
                        this.yaInstalada = true;
                        this.instalable = false;
                        this.mensaje = 'App instalada. Búscala como "Asignaciones" en tu cajón de aplicaciones (desliza hacia arriba en la pantalla de inicio).';
                    });

                    // Si el navegador no ofrece la instalación automática (iOS,
                    // o cuando la app ya está instalada), mostrar la guía manual.
                    setTimeout(() => {
                        if (!this.instalable && !this.yaInstalada) {
                            this.sinPrompt = true;
                        }
                    }, 2500);
                },

                async descargar() {
                    if (this.busy) {
                        return;
                    }

                    this.busy = true;
                    this.mensaje = 'Verificando conexión...';

                    try {
                        const online = await verificarInternet();

                        if (!online) {
                            this.mensaje = 'Sin conexión a internet. Conéctate e inténtalo de nuevo.';
                            return;
                        }

                        const prompt = window.__deferredInstallPrompt;
                        let instaladaAhora = false;

                        if (prompt) {
                            this.mensaje = 'Confirma la instalación en el aviso del navegador...';

                            try {
                                prompt.prompt();
                                const eleccion = await prompt.userChoice;
                                window.__deferredInstallPrompt = null;
                                this.instalable = false;
                                instaladaAhora = !!(eleccion && eleccion.outcome === 'accepted');

                                if (instaladaAhora) {
                                    this.yaInstalada = true;
                                }
                            } catch (error) {
                                // El navegador no pudo mostrar el instalador: seguimos con la descarga.
                            }
                        }

                        this.mensaje = 'Descargando la versión más reciente...';
                        const actualizada = await actualizarServiceWorker();

                        // Descargar también la lista de usuarios de campo para
                        // poder iniciar sesión sin conexión en este teléfono.
                        let usuarios = null;

                        try {
                            const lista = await OfflineAuth.descargarLista();
                            usuarios = (lista && Array.isArray(lista.usuarios)) ? lista.usuarios.length : 0;
                        } catch (error) {
                            usuarios = -1;
                        }

                        this.mensaje = this.mensajeFinal(!!prompt, instaladaAhora, actualizada) + this.mensajeUsuarios(usuarios);
                    } catch (error) {
                        this.mensaje = 'No se pudo completar la descarga. Abre el menú del navegador (⋮) y elige "Agregar a pantalla de inicio".';
                    } finally {
                        this.busy = false;
                    }
                },

                mensajeUsuarios(cantidad) {
                    if (!window.OfflineAuth) {
                        return '';
                    }

                    if (cantidad > 0) {
                        return ' Usuarios disponibles sin conexión: ' + cantidad + '.';
                    }

                    if (cantidad === 0) {
                        return ' Todavía no hay usuarios de campo registrados.';
                    }

                    return ' No se pudo descargar la lista de usuarios; inténtalo de nuevo.';
                },

                mensajeFinal(promptDisponible, instaladaAhora, actualizada) {
                    if (instaladaAhora) {
                        return actualizada
                            ? 'App instalada con la última versión. Búscala como "Asignaciones" en tu cajón de aplicaciones.'
                            : 'App instalada. Búscala como "Asignaciones" en tu cajón de aplicaciones (desliza hacia arriba en la pantalla de inicio).';
                    }

                    if (this.yaInstalada) {
                        return actualizada
                            ? 'App actualizada a la última versión. Cierra y vuelve a abrirla.'
                            : 'Ya tienes la última versión. Cierra y vuelve a abrir la app.';
                    }

                    if (promptDisponible) {
                        return actualizada ? 'Nueva versión descargada.' : 'Ya tienes la última versión descargada.';
                    }

                    return 'Este navegador no instala la app por sí solo. Abre el menú ⋮ de Chrome y elige "Instalar aplicación" o "Agregar a pantalla de inicio".';
                }
            }
        }

    </script>
    <script src="/js/pwa-update.js?v=16"></script>

    {{-- Alpine se inserta inline (mismo patrón que las vistas de campo) para que
         su carga no dependa de una descarga externa que puede fallar en el túnel
         o quedar en caché en el celular. Debe ir después de definir las
         funciones x-data (authApp, pwaInstallApp, ...). --}}
    @php
        $alpineInline = file_get_contents(public_path('js/vendor/alpine.min.js'));
    @endphp
    @if (! empty($alpineInline))
        <script>{!! $alpineInline !!}</script>
    @endif
</body>
</html>
