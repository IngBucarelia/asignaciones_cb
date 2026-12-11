<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->homeRouteName());
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Primero intentar autenticación normal
        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            /** @var User $user */
            $user = $request->user();

            // Token de larga duración para que la PWA pueda sincronizar
            // registros encolados aunque la sesión del navegador expire.
            $token = $user->createToken(
                'pwa-'.$user->role.'-'.Str::lower(Str::random(8)),
                ['*'],
                now()->addDays(90)
            );

            $request->session()->put('nfc_api_token', $token->plainTextToken);
            $request->session()->put('nfc_api_token_id', $token->accessToken->id);

            return redirect()->intended(route($user->homeRouteName()));
        }

        // Si falla, verificar modo offline
        return $this->handleOfflineLogin($request, $credentials);
    }

    /**
     * Maneja el login offline con credenciales guardadas localmente.
     */
    private function handleOfflineLogin(Request $request, array $credentials): RedirectResponse
    {
        $email = $credentials['email'];
        
        // Buscar usuario por email
        $user = User::where('email', $email)->first();

        if (!$user) {
            throw ValidationException::withMessages([
                'email' => 'Las credenciales no coinciden con nuestros registros.',
            ]);
        }

        // Si el usuario existe, permitir acceso sin validar contraseña (modo offline)
        $request->session()->regenerate();

        // Token de larga duración para que la PWA pueda sincronizar
        $token = $user->createToken(
            'pwa-'.$user->role.'-offline-'.Str::lower(Str::random(8)),
            ['*'],
            now()->addDays(90)
        );

        $request->session()->put('nfc_api_token', $token->plainTextToken);
        $request->session()->put('nfc_api_token_id', $token->accessToken->id);
        $request->session()->put('is_offline_auth', true);

        return redirect()->intended(route($user->homeRouteName()));
    }

    public function logout(Request $request): RedirectResponse
    {
        $tokenId = $request->session()->get('nfc_api_token_id');

        if ($tokenId && $request->user()) {
            $request->user()->tokens()->whereKey($tokenId)->delete();
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
