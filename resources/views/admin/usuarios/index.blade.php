@extends('layouts.app')

@section('title', 'Usuarios · Asignaciones')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.24em] text-green-700">Administración</p>
            <h1 class="text-2xl font-black tracking-tight text-slate-900">Usuarios y roles</h1>
            <p class="mt-1 text-sm text-slate-500">Gestione el acceso de admin, supervisor, conductor y báscula.</p>
        </div>

        <a href="{{ route('admin.usuarios.create') }}"
           class="rounded-xl bg-green-800 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-green-900">
            Nuevo usuario
        </a>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Nombre</th>
                        <th class="px-4 py-3">Correo</th>
                        <th class="px-4 py-3">Rol</th>
                        <th class="px-4 py-3">Placa</th>
                        <th class="px-4 py-3">Creado</th>
                        <th class="px-4 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($usuarios as $usuario)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-900">{{ $usuario->name }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $usuario->email }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider
                                    @class([
                                        'bg-purple-100 text-purple-800' => $usuario->role === 'admin',
                                        'bg-green-100 text-green-800' => $usuario->role === 'supervisor',
                                        'bg-amber-100 text-amber-800' => $usuario->role === 'conductor',
                                        'bg-sky-100 text-sky-800' => $usuario->role === 'bascula',
                                    ])">
                                    {{ $usuario->role }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                                @if($usuario->role === 'conductor')
                                    {{ $usuario->placa ?? '—' }}
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-500">
                                {{ $usuario->created_at?->format('d/m/Y') ?? '—' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.usuarios.edit', $usuario) }}"
                                       class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50">
                                        Editar
                                    </a>

                                    <form method="POST" action="{{ route('admin.usuarios.destroy', $usuario) }}"
                                          onsubmit="return confirm('¿Eliminar este usuario? Esta acción no se puede deshacer.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-bold text-red-700 transition hover:bg-red-100">
                                            Eliminar
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-14 text-center">
                                <p class="text-4xl">👥</p>
                                <p class="mt-3 font-bold text-slate-700">No hay usuarios registrados.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($usuarios->hasPages())
            <div class="border-t border-slate-200 bg-white px-4 py-3">
                {{ $usuarios->links() }}
            </div>
        @endif
    </div>
@endsection
