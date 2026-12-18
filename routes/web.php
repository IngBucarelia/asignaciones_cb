<?php

use App\Http\Controllers\Admin\CortadorController as AdminCortadorController;
use App\Http\Controllers\Admin\LoteController as AdminLoteController;
use App\Http\Controllers\Admin\UsuarioController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CosechaController;
use App\Http\Controllers\FieldController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return redirect()->route(auth()->user()->homeRouteName());
})->name('home');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Vistas móviles de campo (offline)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->group(function () {
    Route::get('/supervisor', [FieldController::class, 'supervisor'])
        ->middleware('role:supervisor')
        ->name('supervisor.index');

    Route::get('/conductor', [FieldController::class, 'conductor'])
        ->middleware('role:conductor')
        ->name('conductor.index');

    Route::get('/bascula', [FieldController::class, 'bascula'])
        ->middleware('role:bascula')
        ->name('bascula.index');
});

/*
|--------------------------------------------------------------------------
| Panel administrativo
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin,bascula'])->group(function () {
    Route::get('/admin', [CosechaController::class, 'index'])->name('admin.index');
    Route::get('/admin/estado', [CosechaController::class, 'estado'])->name('admin.estado');
    Route::get('/admin/panel', [CosechaController::class, 'panel'])->name('admin.panel');
});

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('usuarios', UsuarioController::class)
            ->except(['show'])
            ->parameters(['usuarios' => 'usuario']);

        Route::prefix('lotes')->name('lotes.')->group(function () {
            Route::get('/', [AdminLoteController::class, 'index'])->name('index');
            Route::post('/', [AdminLoteController::class, 'store'])->name('store');
            Route::patch('/{lote}/estado', [AdminLoteController::class, 'estado'])->name('estado');
        });

        Route::prefix('cortadores')->name('cortadores.')->group(function () {
            Route::get('/', [AdminCortadorController::class, 'index'])->name('index');
            Route::post('/', [AdminCortadorController::class, 'store'])->name('store');
            Route::patch('/{cortador}/estado', [AdminCortadorController::class, 'estado'])->name('estado');
        });
    });
