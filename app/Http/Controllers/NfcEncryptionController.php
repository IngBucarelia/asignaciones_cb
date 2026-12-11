<?php

namespace App\Http\Controllers;

use App\Services\NfcEncryptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NfcEncryptionController extends Controller
{
    /**
     * Retorna la clave de encriptación para el cliente.
     * El cliente la usa para encriptar/desencriptar datos NFC.
     */
    public function getKey(Request $request): JsonResponse
    {
        if (!$request->user()) {
            return response()->json([
                'ok' => false,
                'message' => 'No autenticado',
            ], 401);
        }

        try {
            $key = NfcEncryptionService::getMasterKey();

            return response()->json([
                'ok' => true,
                'key' => $key,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Error al obtener clave: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Encripta un payload en el servidor (opcional, para validación).
     */
    public function encrypt(Request $request): JsonResponse
    {
        if (!$request->user()) {
            return response()->json(['ok' => false, 'message' => 'No autenticado'], 401);
        }

        $data = $request->validate([
            'plaintext' => ['required', 'string'],
        ]);

        try {
            $encrypted = NfcEncryptionService::encrypt($data['plaintext']);

            return response()->json([
                'ok' => true,
                'encrypted' => $encrypted,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Desencripta un payload en el servidor (para validación al recibir).
     */
    public function decrypt(Request $request): JsonResponse
    {
        if (!$request->user()) {
            return response()->json(['ok' => false, 'message' => 'No autenticado'], 401);
        }

        $data = $request->validate([
            'encrypted' => ['required', 'string'],
        ]);

        try {
            $decrypted = NfcEncryptionService::decrypt($data['encrypted']);

            return response()->json([
                'ok' => true,
                'plaintext' => $decrypted,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }
}
