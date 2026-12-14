<?php

use App\Http\Controllers\CosechaController;
use App\Http\Controllers\NfcEncryptionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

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
