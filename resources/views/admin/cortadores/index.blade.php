@extends('layouts.app')

@section('title', 'Cortadores · Asignaciones')

@section('content')
    <div class="mb-6">
        <p class="text-[10px] font-bold uppercase tracking-[0.24em] text-green-700">Catálogos</p>
        <h1 class="text-2xl font-black tracking-tight text-slate-900">Cortadores</h1>
        <p class="mt-1 max-w-3xl text-sm text-slate-500">
            Registre cortadores nuevos o desactívelos. Los cortadores inactivos dejan de aparecer en
            el catálogo del supervisor, pero los registros históricos se conservan.
        </p>
    </div>

    <form method="POST" action="{{ route('admin.cortadores.store') }}"
          class="mb-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        @csrf
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label for="cedula" class="mb-1 block text-sm font-semibold text-slate-700">
                    Cédula <span class="text-red-600">*</span>
                </label>
                <input id="cedula" name="cedula" type="text" required maxlength="30" inputmode="numeric"
                       value="{{ old('cedula') }}" placeholder="Ej. 1096214673" autocomplete="off"
                       class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm shadow-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
            </div>
            <div>
                <label for="nombre" class="mb-1 block text-sm font-semibold text-slate-700">
                    Nombre del cortador <span class="text-red-600">*</span>
                </label>
                <input id="nombre" name="nombre" type="text" required maxlength="150"
                       value="{{ old('nombre') }}" placeholder="Nombre y apellidos" autocomplete="off"
                       class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm shadow-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
            </div>
        </div>
        <button type="submit"
                class="mt-3 rounded-xl bg-green-800 px-5 py-3 text-sm font-bold text-white transition hover:bg-green-900">
            Crear cortador
        </button>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-4 py-3">
            <p class="text-sm font-semibold text-slate-700">
                Catálogo ({{ $cortadores->total() }})
            </p>
            <form method="GET" action="{{ route('admin.cortadores.index') }}" class="flex min-w-0 flex-wrap items-center gap-2">
                <label for="q" class="sr-only">Buscar cortador</label>
                <input id="q" name="q" type="search" value="{{ $busqueda }}" placeholder="Buscar por cédula o nombre..."
                       class="w-60 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
                <button type="submit"
                        class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-bold text-slate-600 transition hover:bg-slate-50">
                    Buscar
                </button>
                @if ($busqueda !== '')
                    <a href="{{ route('admin.cortadores.index') }}"
                       class="px-2 py-2 text-xs font-bold text-green-700 underline">
                        Limpiar
                    </a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Cédula</th>
                        <th class="px-4 py-3">Nombre</th>
                        <th class="px-4 py-3">Estado</th>
                        <th class="px-4 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($cortadores as $cortador)
                        <tr class="transition hover:bg-slate-50/70 {{ $cortador->activo ? '' : 'bg-slate-50/60' }}">
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-sm font-bold {{ $cortador->activo ? 'text-slate-900' : 'text-slate-400 line-through' }}">
                                {{ $cortador->cedula }}
                            </td>
                            <td class="break-words px-4 py-3 font-semibold {{ $cortador->activo ? 'text-slate-700' : 'text-slate-400' }}">
                                {{ $cortador->nombre }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider {{ $cortador->activo ? 'bg-green-100 text-green-800' : 'bg-slate-200 text-slate-600' }}">
                                    {{ $cortador->activo ? 'Activo' : 'Inactivo' }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <form method="POST" action="{{ route('admin.cortadores.estado', $cortador) }}"
                                      onsubmit="return confirm('{{ $cortador->activo ? '¿Desactivar este cortador? Dejará de aparecer en el catálogo del supervisor; los registros históricos se conservan.' : '¿Reactivar este cortador para que vuelva a estar disponible?' }}');">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="rounded-lg border px-3 py-1.5 text-xs font-bold transition {{ $cortador->activo ? 'border-red-200 bg-red-50 text-red-700 hover:bg-red-100' : 'border-green-200 bg-green-50 text-green-700 hover:bg-green-100' }}">
                                        {{ $cortador->activo ? 'Desactivar' : 'Reactivar' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-14 text-center">
                                <p class="text-4xl">👷</p>
                                <p class="mt-3 font-bold text-slate-700">
                                    {{ $busqueda !== '' ? 'No hay cortadores que coincidan con la búsqueda.' : 'No hay cortadores registrados.' }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($cortadores->hasPages())
            <div class="border-t border-slate-200 bg-white px-4 py-3">
                {{ $cortadores->links() }}
            </div>
        @endif
    </div>
@endsection
