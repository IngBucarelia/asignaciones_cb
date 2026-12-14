@extends('layouts.app')

@section('title', 'Editar usuario · Asignaciones')

@section('content')
    <div class="mb-6">
        <p class="text-[10px] font-bold uppercase tracking-[0.24em] text-green-700">Usuarios</p>
        <h1 class="text-2xl font-black tracking-tight text-slate-900">Editar usuario</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $usuario->name }} · {{ $usuario->email }}</p>
    </div>

    <form method="POST" action="{{ route('admin.usuarios.update', $usuario) }}"
          class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        @method('PUT')

        @include('admin.usuarios._form')
    </form>
@endsection
