<?php

use App\Http\Controllers\CosechaController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/cosechas/supervisor', [CosechaController::class, 'registrarSupervisorApi'])
        ->middleware('role:supervisor')
        ->name('api.cosechas.supervisor');

    Route::post('/cosechas/registrar', [CosechaController::class, 'registrarApi'])
        ->middleware('role:bascula')
        ->name('api.cosechas.registrar');

    Route::get('/me', fn (Request $request) => $request->user());
});
