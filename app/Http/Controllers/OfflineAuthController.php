<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Soporte para el inicio de sesión sin conexión de la PWA.
 *
 * Un teléfono de campo puede ser compartido por varias personas. Para que
 * alguien pueda entrar por primera vez estando sin internet, el dispositivo
 * descarga una lista de los usuarios de campo con el hash de su contraseña
 * (bcrypt) y la usa para validar el acceso localmente. La lista caduca al día
 * siguiente y se vuelve a descargar automáticamente cuando hay conexión.
 */
class OfflineAuthController extends Controller
{
    /**
     * Login JSON sin sesión: valida las credenciales y devuelve un token
     * Sanctum nuevo. Lo usa el re-login silencioso cuando la app recupera la
     * conexión y necesita renovar el token de sincronización.
     */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'Las credenciales no coinciden con nuestros registros.',
            ]);
        }

        $token = $user->createToken(
            'pwa-'.$user->role.'-'.Str::lower(Str::random(8)),
            ['*'],
            now()->addDays(90)
        );

        return response()->json([
            'ok' => true,
            'token' => $token->plainTextToken,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role,
            ],
        ]);
    }

    /**
     * Lista de usuarios de campo (sin administradores) con el hash de su
     * contraseña, para validar el inicio de sesión sin conexión.
     */
    public function usuarios(): JsonResponse
    {
        $usuarios = User::query()
            ->whereIn('role', [
                User::ROLE_SUPERVISOR,
                User::ROLE_CONDUCTOR,
                User::ROLE_BASCULA,
            ])
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role', 'placa', 'password'])
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => Str::lower($user->email),
                'role' => $user->role,
                'placa' => $user->placa,
                'password_hash' => $user->password,
            ]);

        return response()->json([
            'ok' => true,
            'generado_en' => now()->toIso8601String(),
            'usuarios' => $usuarios,
        ]);
    }
}
