<!DOCTYPE html>
<html lang="es" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#14532d">
    <meta name="app-url" content="{{ url('/') }}">
    <title>@yield('title', 'Asignaciones')</title>
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" href="/icons/icon-192.png" type="image/png">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <script src="/js/vendor/tailwindcss.js?v=14"></script>
    <script src="/js/offline-auth.js?v=14"></script>
    <script defer src="/js/vendor/alpine.min.js?v=14"></script>
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="min-h-full bg-slate-100 text-slate-900 antialiased">
    <header class="bg-green-950 text-white shadow-lg">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3">
            <a href="{{ route(auth()->user()->homeRouteName()) }}" class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-white/10 text-xl ring-1 ring-white/20">🌴</span>
                <div>
                    <p class="text-sm font-bold leading-tight">Asignaciones</p>
                </div>
            </a>

            <nav class="flex flex-wrap items-center gap-1 text-sm sm:gap-2">
                <a href="{{ route('admin.index') }}"
                   class="rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('admin.index') ? 'bg-white/15 text-white' : 'text-green-100 hover:bg-white/10' }}">
                    Registros
                </a>
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.lotes.index') }}"
                       class="rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('admin.lotes.*') ? 'bg-white/15 text-white' : 'text-green-100 hover:bg-white/10' }}">
                        Lotes
                    </a>
                    <a href="{{ route('admin.cortadores.index') }}"
                       class="rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('admin.cortadores.*') ? 'bg-white/15 text-white' : 'text-green-100 hover:bg-white/10' }}">
                        Cortadores
                    </a>
                    <a href="{{ route('admin.usuarios.index') }}"
                       class="rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('admin.usuarios.*') ? 'bg-white/15 text-white' : 'text-green-100 hover:bg-white/10' }}">
                        Usuarios
                    </a>
                @endif
                @if (auth()->user()->isBascula())
                    <a href="{{ route('bascula.index') }}" class="rounded-lg px-3 py-2 font-medium text-green-100 transition hover:bg-white/10">
                        Báscula
                    </a>
                @endif
                <span class="ml-1 hidden rounded-full bg-white/10 px-3 py-1 text-[10px] font-bold uppercase tracking-widest text-green-100 sm:inline">
                    {{ auth()->user()->role }}
                </span>
                <form method="POST" action="{{ route('logout') }}" class="ml-1" data-logout-form>
                    @csrf
                    <button type="submit" class="rounded-lg bg-white/10 px-3 py-2 font-semibold text-white ring-1 ring-white/15 transition hover:bg-white/20">
                        Salir
                    </button>
                </form>
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-6">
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

        @if (session('status'))
            <div class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <p class="font-semibold">Revise la información:</p>
                <ul class="mt-1 list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <script>
        @if (session('nfc_api_token'))
            localStorage.setItem('nfc_api_token', @json(session('nfc_api_token')));
        @endif
        localStorage.setItem('nfc_user', {{ Illuminate\Support\Js::from([
            'id' => auth()->id(),
            'name' => auth()->user()->name,
            'role' => auth()->user()->role,
        ]) }});

        // -------------------------------------------------------------------
        // Cierre de sesión (funciona también sin conexión).
        // -------------------------------------------------------------------
        (function () {
            var form = document.querySelector('form[data-logout-form]');

            if (form) {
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
                        // Sin conexión no se puede enviar el POST de logout.
                        event.preventDefault();

                        if (window.OfflineAuth) {
                            window.OfflineAuth.marcarLogoutPendiente();
                        }

                        window.location.assign('/login');
                    }
                });
            }

            // Si se cerró sesión sin conexión, invalidarla al recuperar internet.
            function procesarLogout() {
                if (!window.OfflineAuth || !window.OfflineAuth.hayLogoutPendiente()) {
                    return;
                }

                if (navigator.onLine === false) {
                    return;
                }

                var csrfMeta = document.querySelector('meta[name="csrf-token"]');

                window.OfflineAuth.procesarLogoutPendiente(csrfMeta ? csrfMeta.content : '').then(function (ok) {
                    if (ok) {
                        window.location.assign('/login');
                    }
                });
            }

            window.addEventListener('online', procesarLogout);
            procesarLogout();
        })();
    </script>
    <script src="/js/pwa-update.js?v=17"></script>
    @stack('scripts')
</body>
</html>
