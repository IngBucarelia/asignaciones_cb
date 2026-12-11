<?php

/**
 * Script de prueba para verificar la encriptación NFC
 * Ejecutar: php test_encryption.php
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\NfcEncryptionService;

echo "=== Prueba de Encriptación NFC ===\n\n";

try {
    // Obtener clave maestra
    echo "1. Obteniendo clave maestra...\n";
    $key = NfcEncryptionService::getMasterKey();
    echo "   ✅ Clave generada: " . substr($key, 0, 16) . "...\n";
    echo "   📏 Longitud: " . strlen($key) . " caracteres\n\n";

    // Crear payload de ejemplo (Estado 1 - Supervisor)
    $plaintext = "1|550e8400-e29b-41d4-a716-446655440000|123|Cuadrilla-5|Lote-10|2024-12-11 10:30:00|12345678,87654321";
    echo "2. Payload original:\n";
    echo "   📄 " . $plaintext . "\n";
    echo "   📏 Tamaño: " . strlen($plaintext) . " bytes\n\n";

    // Encriptar
    echo "3. Encriptando...\n";
    $encrypted = NfcEncryptionService::encrypt($plaintext);
    echo "   🔒 Encriptado: " . substr($encrypted, 0, 80) . "...\n";
    echo "   📏 Tamaño encriptado: " . strlen($encrypted) . " bytes\n";
    echo "   ✅ Formato válido: " . (substr_count($encrypted, ':') === 2 ? 'SÍ' : 'NO') . "\n\n";

    // Desencriptar
    echo "4. Desencriptando...\n";
    $decrypted = NfcEncryptionService::decrypt($encrypted);
    echo "   🔓 Desencriptado: " . $decrypted . "\n\n";

    // Verificar
    echo "5. Verificación:\n";
    if ($plaintext === $decrypted) {
        echo "   ✅ ¡Éxito! Los datos coinciden perfectamente\n";
    } else {
        echo "   ❌ Error: Los datos NO coinciden\n";
        echo "   Original:     " . $plaintext . "\n";
        echo "   Desencriptado: " . $decrypted . "\n";
    }

    echo "\n6. Prueba de manipulación:\n";
    $manipulated = $encrypted . "X"; // Agregar un carácter
    echo "   🔧 Intentando desencriptar datos manipulados...\n";
    try {
        NfcEncryptionService::decrypt($manipulated);
        echo "   ❌ Error: Debería haber fallado\n";
    } catch (\Exception $e) {
        echo "   ✅ Manipulación detectada correctamente\n";
        echo "   📝 Mensaje: " . $e->getMessage() . "\n";
    }

    echo "\n=== ✅ Todas las pruebas completadas ===\n";

} catch (\Exception $e) {
    echo "\n❌ Error: " . $e->getMessage() . "\n";
    echo "📋 Trace: " . $e->getTraceAsString() . "\n";
    exit(1);
}
