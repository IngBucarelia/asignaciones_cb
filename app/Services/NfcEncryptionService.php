<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Servicio de encriptación para datos NFC.
 * Usa AES-256-GCM con una clave maestra almacenada en la aplicación.
 */
class NfcEncryptionService
{
    private const CIPHER = 'AES-256-GCM';
    private const KEY_CACHE = 'nfc_master_key';
    private const IV_SIZE = 12; // 96 bits para GCM
    private const TAG_SIZE = 16; // 128 bits de autenticación

    /**
     * Obtiene o genera la clave maestra.
     * La clave se almacena en caché y se persiste en config.
     */
    public static function getMasterKey(): string
    {
        // La configuración es la fuente de verdad. El caché anterior no debe
        // reemplazar una clave válida desplegada en el entorno.
        $configKey = self::normalizeKey(config('app.nfc_encryption_key'));

        if ($configKey !== null) {
            Cache::put(self::KEY_CACHE, $configKey, now()->addDays(365));

            return $configKey;
        }

        $cached = self::normalizeKey(Cache::get(self::KEY_CACHE));

        if ($cached !== null) {
            return $cached;
        }

        // Generar una clave solo durante una configuración inicial.
        $newKey = bin2hex(random_bytes(32)); // 256 bits = 64 caracteres hex
        
        // Guardar en caché
        Cache::put(self::KEY_CACHE, $newKey, now()->addDays(365));

        // Escribir en archivo .env
        $envFile = base_path('.env');
        if (file_exists($envFile)) {
            $content = file_get_contents($envFile);
            
            if (strpos($content, 'NFC_ENCRYPTION_KEY=') === false) {
                file_put_contents($envFile, "\nNFC_ENCRYPTION_KEY={$newKey}\n", FILE_APPEND);
            } else {
                $content = preg_replace(
                    '/^NFC_ENCRYPTION_KEY=.*/m',
                    "NFC_ENCRYPTION_KEY={$newKey}",
                    $content
                );
                file_put_contents($envFile, $content);
            }
        }

        return $newKey;
    }

    private static function normalizeKey(mixed $key): ?string
    {
        $normalized = strtolower(trim((string) $key));

        return preg_match('/^[0-9a-f]{64}$/', $normalized) === 1
            ? $normalized
            : null;
    }

    /**
     * Encripta un payload de texto para NFC.
     * Retorna: iv(hex):tag(hex):encrypted(hex)
     */
    public static function encrypt(string $plaintext): string
    {
        $key = hex2bin(self::getMasterKey());
        $iv = random_bytes(self::IV_SIZE);
        $tag = '';

        $encrypted = openssl_encrypt(
            $plaintext,
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
            self::TAG_SIZE
        );

        if ($encrypted === false) {
            throw new \RuntimeException('Error al encriptar datos NFC: ' . openssl_error_string());
        }

        // Formato: iv:tag:encrypted (en hexadecimal para representación legible)
        return bin2hex($iv) . ':' . bin2hex($tag) . ':' . bin2hex($encrypted);
    }

    /**
     * Desencripta un payload NFC.
     * Formato esperado: iv(hex):tag(hex):encrypted(hex)
     */
    public static function decrypt(string $ciphertext): string
    {
        $parts = explode(':', $ciphertext, 3);

        if (count($parts) !== 3) {
            throw new \RuntimeException('Formato de datos encriptados inválido.');
        }

        [$ivHex, $tagHex, $encryptedHex] = $parts;

        try {
            $iv = hex2bin($ivHex);
            $tag = hex2bin($tagHex);
            $encrypted = hex2bin($encryptedHex);
            $key = hex2bin(self::getMasterKey());
        } catch (\Throwable $e) {
            throw new \RuntimeException('Error al decodificar datos encriptados: ' . $e->getMessage());
        }

        if (!$iv || !$tag || !$encrypted || !$key) {
            throw new \RuntimeException('No se pudo decodificar los datos encriptados.');
        }

        $plaintext = openssl_decrypt(
            $encrypted,
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if ($plaintext === false) {
            throw new \RuntimeException('Error al desencriptar datos NFC (posible corrupción o manipulación).');
        }

        return $plaintext;
    }

    /**
     * Verifica si un payload está encriptado.
     */
    public static function isEncrypted(string $payload): bool
    {
        return strpos($payload, ':') !== false && substr_count($payload, ':') === 2;
    }
}
