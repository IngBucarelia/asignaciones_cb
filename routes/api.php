<?php

use App\Http\Controllers\CortadorController;
use App\Http\Controllers\CosechaController;
use App\Http\Controllers\LoteController;
use App\Http\Controllers\NfcEncryptionController;
use App\Http\Controllers\OfflineAuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Login sin conexión (PWA)
|--------------------------------------------------------------------------
| Son rutas públicas porque se usan desde la pantalla de ingreso, antes de
| tener sesión: la lista de usuarios permite entrar por primera vez sin
| internet en un teléfono compartido y el login JSON renueva el token.
*/
Route::post('/login', [OfflineAuthController::class, 'login'])
    ->middleware('throttle:10,1')
    ->name('api.login');

Route::get('/offline-usuarios', [OfflineAuthController::class, 'usuarios'])
    ->middleware('throttle:30,1')
    ->name('api.offline-usuarios');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/cosechas/supervisor', [CosechaController::class, 'registrarSupervisorApi'])
        ->middleware('role:supervisor')
        ->name('api.cosechas.supervisor');

    Route::post('/cosechas/registrar', [CosechaController::class, 'registrarApi'])
        ->middleware('role:bascula')
        ->name('api.cosechas.registrar');

    Route::post('/cosechas/conductor', [CosechaController::class, 'registrarConductorApi'])
        ->middleware('role:conductor')
        ->name('api.cosechas.conductor');

    Route::middleware('role:supervisor')
        ->prefix('lotes')
        ->name('api.lotes.')
        ->group(function () {
            Route::get('/', [LoteController::class, 'index'])->name('index');
            Route::post('/', [LoteController::class, 'store'])->name('store');
            Route::post('/eliminar', [LoteController::class, 'destroy'])->name('destroy');
        });

    Route::middleware('role:supervisor')
        ->prefix('cortadores')
        ->name('api.cortadores.')
        ->group(function () {
            Route::get('/', [CortadorController::class, 'index'])->name('index');
            Route::post('/', [CortadorController::class, 'store'])->name('store');
            Route::post('/eliminar', [CortadorController::class, 'destroy'])->name('destroy');
        });

    Route::patch('/conductores/placa', function (Request $request) {
        $data = $request->validate([
            'placa' => ['required', 'string', 'max:50'],
        ]);

        $conductor = $request->user();
        
        if (!$conductor->isConductor()) {
            return response()->json([
                'ok' => false,
                'message' => 'Solo los conductores pueden actualizar su placa.',
            ], 403);
        }

        $conductor->update(['placa' => $data['placa']]);

        return response()->json([
            'ok' => true,
            'message' => 'Placa actualizada correctamente.',
            'placa' => $conductor->placa,
        ]);
    })->middleware('role:conductor')->name('api.conductores.placa');

    // Encriptación NFC
    Route::prefix('nfc')->name('api.nfc.')->group(function () {
        Route::get('/encryption-key', [NfcEncryptionController::class, 'getKey'])
            ->name('encryption-key');
        Route::post('/encrypt', [NfcEncryptionController::class, 'encrypt'])
            ->name('encrypt');
        Route::post('/decrypt', [NfcEncryptionController::class, 'decrypt'])
            ->name('decrypt');
    });

    Route::get('/me', fn (Request $request) => $request->user());
});
