<?php

namespace App\Http\Controllers;

use App\Models\Lote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class LoteController extends Controller
{
    /**
     * Catálogo completo de lotes para el supervisor (descarga offline).
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'lotes' => $this->listado(),
            'generado_en' => now()->toIso8601String(),
        ]);
    }

    /**
     * Registra un lote. Es idempotente para reintentos de la cola offline.
     * Si el lote existe pero está inactivo no se reactiva desde campo: el
     * administrador controla la reactivación.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'numero' => ['required', 'string', 'max:50'],
        ]);

        $numero = trim($data['numero']);

        if ($numero === '') {
            throw ValidationException::withMessages([
                'numero' => 'Escriba un número de lote válido.',
            ]);
        }

        if (str_contains($numero, '|')) {
            throw ValidationException::withMessages([
                'numero' => 'El número de lote no puede contener el carácter "|".',
            ]);
        }

        $lote = Lote::query()->firstOrCreate(
            ['numero' => $numero],
            ['activo' => true]
        );

        return response()->json([
            'ok' => true,
            'duplicado' => ! $lote->wasRecentlyCreated,
            'numero' => $lote->numero,
            'lotes' => $this->listado(),
        ], $lote->wasRecentlyCreated ? 201 : 200);
    }

    /**
     * Desactiva un lote del catálogo. Si ya no existe o ya estaba inactivo
     * también responde OK, porque la cola offline puede reintentar la operación.
     * El registro no se elimina para conservar la trazabilidad histórica.
     */
    public function destroy(Request $request): JsonResponse
    {
        $data = $request->validate([
            'numero' => ['required', 'string', 'max:50'],
        ]);

        $numero = trim($data['numero']);

        if ($numero === '') {
            throw ValidationException::withMessages([
                'numero' => 'Escriba un número de lote válido.',
            ]);
        }

        $desactivados = Lote::query()
            ->where('numero', $numero)
            ->where('activo', true)
            ->update(['activo' => false]);

        return response()->json([
            'ok' => true,
            'eliminado' => $desactivados > 0,
            'desactivado' => $desactivados > 0,
            'lotes' => $this->listado(),
        ]);
    }

    /**
     * Lista ordenada de números de lote activos.
     *
     * @return list<string>
     */
    private function listado(): array
    {
        return Lote::query()
            ->activos()
            ->orderBy('id')
            ->pluck('numero')
            ->values()
            ->all();
    }
}
