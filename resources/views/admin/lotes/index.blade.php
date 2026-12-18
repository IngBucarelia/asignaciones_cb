@extends('layouts.app')

@section('title', 'Lotes · Asignaciones')

@section('content')
    <div class="mb-6">
        <p class="text-[10px] font-bold uppercase tracking-[0.24em] text-green-700">Catálogos</p>
        <h1 class="text-2xl font-black tracking-tight text-slate-900">Lotes</h1>
        <p class="mt-1 max-w-3xl text-sm text-slate-500">
            Cree lotes nuevos o desactívelos. Los lotes inactivos dejan de aparecer en el catálogo
            del supervisor, pero los registros históricos se conservan.
        </p>
    </div>

    <form method="POST" action="{{ route('admin.lotes.store') }}"
          class="mb-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        @csrf
        <div class="flex flex-wrap items-end gap-3">
            <div class="min-w-[14rem] flex-1">
                <label for="numero" class="mb-1 block text-sm font-semibold text-slate-700">
                    Nuevo número de lote <span class="text-red-600">*</span>
                </label>
                <input id="numero" name="numero" type="text" required maxlength="50"
                       value="{{ old('numero') }}" placeholder="Ej. 15-97" autocomplete="off"
                       class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm shadow-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
            </div>
            <button type="submit"
                    class="rounded-xl bg-green-800 px-5 py-3 text-sm font-bold text-white transition hover:bg-green-900">
                Crear lote
            </button>
        </div>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-4 py-3">
            <p class="text-sm font-semibold text-slate-700">
                Catálogo ({{ $lotes->total() }})
            </p>
            <form method="GET" action="{{ route('admin.lotes.index') }}" class="flex min-w-0 flex-wrap items-center gap-2">
                <label for="q" class="sr-only">Buscar lote</label>
                <input id="q" name="q" type="search" value="{{ $busqueda }}" placeholder="Buscar por número..."
                       class="w-48 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
                <button type="submit"
                        class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-bold text-slate-600 transition hover:bg-slate-50">
                    Buscar
                </button>
                @if ($busqueda !== '')
                    <a href="{{ route('admin.lotes.index') }}"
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
                        <th class="px-4 py-3">Lote</th>
                        <th class="px-4 py-3">Estado</th>
                        <th class="px-4 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($lotes as $lote)
                        <tr class="transition hover:bg-slate-50/70 {{ $lote->activo ? '' : 'bg-slate-50/60' }}">
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-base font-bold {{ $lote->activo ? 'text-slate-900' : 'text-slate-400 line-through' }}">
                                {{ $lote->numero }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider {{ $lote->activo ? 'bg-green-100 text-green-800' : 'bg-slate-200 text-slate-600' }}">
                                    {{ $lote->activo ? 'Activo' : 'Inactivo' }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <form method="POST" action="{{ route('admin.lotes.estado', $lote) }}"
                                      onsubmit="return confirm('{{ $lote->activo ? '¿Desactivar este lote? Dejará de aparecer en el catálogo del supervisor; los registros históricos se conservan.' : '¿Reactivar este lote para que vuelva a estar disponible?' }}');">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="rounded-lg border px-3 py-1.5 text-xs font-bold transition {{ $lote->activo ? 'border-red-200 bg-red-50 text-red-700 hover:bg-red-100' : 'border-green-200 bg-green-50 text-green-700 hover:bg-green-100' }}">
                                        {{ $lote->activo ? 'Desactivar' : 'Reactivar' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-4 py-14 text-center">
                                <p class="text-4xl">📦</p>
                                <p class="mt-3 font-bold text-slate-700">
                                    {{ $busqueda !== '' ? 'No hay lotes que coincidan con la búsqueda.' : 'No hay lotes registrados.' }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($lotes->hasPages())
            <div class="border-t border-slate-200 bg-white px-4 py-3">
                {{ $lotes->links() }}
            </div>
        @endif
    </div>
@endsection
