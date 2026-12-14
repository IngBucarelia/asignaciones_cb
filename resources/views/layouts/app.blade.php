<!DOCTYPE html>
<html lang="es" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#14532d">
    <meta name="app-url" content="{{ url('/') }}">
    <title>@yield('title', 'Panel · Cosecha CB')</title>
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" href="/icons/icon-192.png" type="image/png">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <script src="/js/vendor/tailwindcss.js?v=9"></script>
    <script defer src="/js/vendor/alpine.min.js?v=9"></script>
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="min-h-full bg-slate-100 text-slate-900 antialiased">
    <header class="bg-green-950 text-white shadow-lg">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3">
            <a href="{{ route(auth()->user()->homeRouteName()) }}" class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-white/10 text-xl ring-1 ring-white/20">🌴</span>
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-[0.24em] text-green-300">Asignaciones CB</p>
                    <p class="text-sm font-bold leading-tight">Control de Cosecha</p>
                </div>
            </a>

            <nav class="flex flex-wrap items-center gap-1 text-sm sm:gap-2">
                <a href="{{ route('admin.index') }}"
                   class="rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('admin.index') ? 'bg-white/15 text-white' : 'text-green-100 hover:bg-white/10' }}">
                    Registros
                </a>
                @if (auth()->user()->isAdmin())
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
                <form method="POST" action="{{ route('logout') }}" class="ml-1"
                      onsubmit="localStorage.removeItem('nfc_api_token'); localStorage.removeItem('nfc_user');">
                    @csrf
                    <button type="submit" class="rounded-lg bg-white/10 px-3 py-2 font-semibold text-white ring-1 ring-white/15 transition hover:bg-white/20">
                        Salir
                    </button>
                </form>
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-6">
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

        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/service-worker.js?v=9', { updateViaCache: 'none' }).catch(function () {});
            });
        }
    </script>
    @stack('scripts')
</body>
</html>
