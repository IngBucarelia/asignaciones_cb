@php
    $esEdicion = isset($usuario);
@endphp

<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="name" class="mb-1 block text-sm font-semibold text-slate-700">
            Nombre completo <span class="text-red-600">*</span>
        </label>
        <input id="name" name="name" type="text" required
               value="{{ old('name', $usuario->name ?? '') }}"
               class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm shadow-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
    </div>

    <div>
        <label for="email" class="mb-1 block text-sm font-semibold text-slate-700">
            Correo electrónico <span class="text-red-600">*</span>
        </label>
        <input id="email" name="email" type="email" required
               value="{{ old('email', $usuario->email ?? '') }}"
               class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm shadow-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
    </div>

    <div>
        <label for="role" class="mb-1 block text-sm font-semibold text-slate-700">
            Rol <span class="text-red-600">*</span>
        </label>
        <select id="role" name="role" required
                x-data x-model="$el.form.querySelector('[name=placa_wrapper]').hidden = $el.value !== 'conductor'"
                class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm shadow-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
            @foreach ($roles as $rol)
                <option value="{{ $rol }}" @selected(old('role', $usuario->role ?? \App\Models\User::ROLE_CONDUCTOR) === $rol)>
                    {{ ucfirst($rol) }}
                </option>
            @endforeach
        </select>
    </div>

    <div name="placa_wrapper" @if(old('role', $usuario->role ?? \App\Models\User::ROLE_CONDUCTOR) !== \App\Models\User::ROLE_CONDUCTOR) hidden @endif>
        <label for="placa" class="mb-1 block text-sm font-semibold text-slate-700">
            Placa del vehículo
        </label>
        <input id="placa" name="placa" type="text"
               value="{{ old('placa', $usuario->placa ?? '') }}"
               placeholder="Ej. ABC123"
               class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm shadow-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
    </div>

    <div>
        <label for="password" class="mb-1 block text-sm font-semibold text-slate-700">
            Contraseña @if (! $esEdicion)<span class="text-red-600">*</span>@endif
        </label>
        <input id="password" name="password" type="password" @if (! $esEdicion) required @endif
               autocomplete="new-password"
               class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm shadow-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30"
               placeholder="{{ $esEdicion ? 'Dejar vacío para conservar la actual' : 'Mínimo 8 caracteres' }}">
    </div>

    <div>
        <label for="password_confirmation" class="mb-1 block text-sm font-semibold text-slate-700">
            Confirmar contraseña @if (! $esEdicion)<span class="text-red-600">*</span>@endif
        </label>
        <input id="password_confirmation" name="password_confirmation" type="password" @if (! $esEdicion) required @endif
               autocomplete="new-password"
               class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm shadow-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-600/30">
    </div>
</div>

<div class="mt-6 flex flex-wrap items-center gap-2">
    <button type="submit"
            class="rounded-xl bg-green-800 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-green-900">
        {{ $esEdicion ? 'Guardar cambios' : 'Crear usuario' }}
    </button>

    <a href="{{ route('admin.usuarios.index') }}"
       class="rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
        Cancelar
    </a>
</div>
