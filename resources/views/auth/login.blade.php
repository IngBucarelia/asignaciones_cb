<!DOCTYPE html>
<html lang="es" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#14532d">
    <meta name="app-url" content="{{ url('/') }}">
    <title>Ingresar · Cosecha CB</title>
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" href="/icons/icon-192.png" type="image/png">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <script src="/js/vendor/tailwindcss.js?v=8"></script>
    <script defer src="/js/vendor/alpine.min.js?v=8"></script>
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="flex min-h-full items-center justify-center bg-gradient-to-br from-green-50 via-slate-50 to-emerald-100 px-4 py-10">
    <main class="w-full max-w-md">
        <div class="mb-6 text-center">
            <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-3xl bg-green-900 text-3xl shadow-lg shadow-green-900/30">🌴</div>
            <p class="text-[11px] font-bold uppercase tracking-[0.3em] text-green-700">Asignaciones CB</p>
            <h1 class="mt-1 text-2xl font-black tracking-tight text-slate-900">Control de Cosecha</h1>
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

            <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="email" class="mb-1 block text-sm font-semibold text-slate-700">Correo electrónico</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                           class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm shadow-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30"
                           placeholder="usuario@empresa.com">
                </div>

                <div x-data="{ visible: false }">
                    <label for="password" class="mb-1 block text-sm font-semibold text-slate-700">Contraseña</label>
                    <div class="relative">
                        <input id="password" name="password" :type="visible ? 'text' : 'password'" required autocomplete="current-password"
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

                <button type="submit"
                        class="w-full rounded-xl bg-green-800 px-4 py-3 text-sm font-bold text-white shadow-lg shadow-green-900/20 transition hover:bg-green-900 focus:outline-none focus:ring-2 focus:ring-green-600 focus:ring-offset-2">
                    Ingresar
                </button>
            </form>
        </div>

        <p class="mt-6 text-center text-xs text-slate-500">
            Web NFC requiere Chrome en Android con HTTPS o localhost.
        </p>
    </main>

    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/service-worker.js?v=8', { updateViaCache: 'none' }).catch(function () {});
            });
        }
    </script>
</body>
</html>
