<?php

namespace App\Http\Controllers;

use App\Models\Cortador;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CortadorController extends Controller
{
    /**
     * Catálogo completo de cortadores para el supervisor (descarga offline).
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'cortadores' => $this->listado(),
            'generado_en' => now()->toIso8601String(),
        ]);
    }

    /**
     * Registra un cortador. Es idempotente para reintentos de la cola offline.
     * Si la cédula existe pero está inactiva no se reactiva desde campo: el
     * administrador controla la reactivación.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'cedula' => ['required', 'string', 'max:30'],
            'nombre' => ['required', 'string', 'max:150'],
        ]);

        $cedula = trim($data['cedula']);
        $nombre = trim(preg_replace('/\s+/u', ' ', $data['nombre']) ?? $data['nombre']);

        if ($cedula === '' || preg_match('/^\d+$/', $cedula) !== 1) {
            throw ValidationException::withMessages([
                'cedula' => 'Escriba una cédula válida (solo números).',
            ]);
        }

        if ($nombre === '') {
            throw ValidationException::withMessages([
                'nombre' => 'Escriba el nombre del cortador.',
            ]);
        }

        $cortador = Cortador::query()->firstOrCreate(
            ['cedula' => $cedula],
            ['nombre' => $nombre, 'activo' => true]
        );

        return response()->json([
            'ok' => true,
            'duplicado' => ! $cortador->wasRecentlyCreated,
            'cortador' => [
                'cedula' => $cortador->cedula,
                'nombre' => $cortador->nombre,
            ],
            'cortadores' => $this->listado(),
        ], $cortador->wasRecentlyCreated ? 201 : 200);
    }

    /**
     * Desactiva un cortador del catálogo. Si ya no existe o ya estaba inactivo
     * también responde OK, porque la cola offline puede reintentar la operación.
     * El registro no se elimina para conservar la trazabilidad histórica.
     */
    public function destroy(Request $request): JsonResponse
    {
        $data = $request->validate([
            'cedula' => ['required', 'string', 'max:30'],
        ]);

        $cedula = trim($data['cedula']);

        if ($cedula === '' || preg_match('/^\d+$/', $cedula) !== 1) {
            throw ValidationException::withMessages([
                'cedula' => 'Escriba una cédula válida (solo números).',
            ]);
        }

        $desactivados = Cortador::query()
            ->where('cedula', $cedula)
            ->where('activo', true)
            ->update(['activo' => false]);

        return response()->json([
            'ok' => true,
            'eliminado' => $desactivados > 0,
            'desactivado' => $desactivados > 0,
            'cortadores' => $this->listado(),
        ]);
    }

    /**
     * Lista ordenada de cortadores activos del catálogo.
     *
     * @return list<array{cedula: string, nombre: string}>
     */
    private function listado(): array
    {
        return Cortador::query()
            ->activos()
            ->orderBy('id')
            ->get(['cedula', 'nombre'])
            ->map(fn (Cortador $cortador) => [
                'cedula' => $cortador->cedula,
                'nombre' => $cortador->nombre,
            ])
            ->values()
            ->all();
    }
}
