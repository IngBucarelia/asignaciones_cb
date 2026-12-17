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

        $lote = Lote::query()->firstOrCreate([
            'numero' => $numero,
        ]);

        return response()->json([
            'ok' => true,
            'duplicado' => ! $lote->wasRecentlyCreated,
            'numero' => $lote->numero,
            'lotes' => $this->listado(),
        ], $lote->wasRecentlyCreated ? 201 : 200);
    }

    /**
     * Elimina un lote del catálogo. Si ya no existe también responde OK,
     * porque la cola offline puede reintentar la operación.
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

        $eliminados = Lote::query()
            ->where('numero', $numero)
            ->delete();

        return response()->json([
            'ok' => true,
            'eliminado' => $eliminados > 0,
            'lotes' => $this->listado(),
        ]);
    }

    /**
     * Lista ordenada de números de lote.
     *
     * @return list<string>
     */
    private function listado(): array
    {
        return Lote::query()
            ->orderBy('id')
            ->pluck('numero')
            ->values()
            ->all();
    }
}
