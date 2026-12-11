# Sistema de Encriptación NFC

## Resumen

El sistema de encriptación NFC protege los datos sensibles que se escriben en las tarjetas NFC (NTAG215/216), previniendo que terceros con herramientas como NFC Tools puedan manipular o sobreescribir la información sin autorización.

## Características

✅ **Encriptación AES-256-GCM**: Estándar militar con autenticación integrada  
✅ **Clave maestra única**: Generada automáticamente y almacenada de forma segura  
✅ **Desencriptación automática**: Los datos se desencriptan transparentemente al leer  
✅ **Validación de integridad**: Detecta manipulación de datos  
✅ **Compatible offline**: Funciona sin conexión a internet  
✅ **Fallback seguro**: Si la desencriptación falla, se rechaza el dato  

## Cómo funciona

### 1. **Generación de clave maestra** (una sola vez)
```
Servidor Laravel
    ↓
Genera clave AES-256 aleatoria (32 bytes)
    ↓
Se guarda en .env como NFC_ENCRYPTION_KEY
    ↓
Se cachea en memoria de Laravel
```

### 2. **Escritura en tarjeta NFC** (Supervisor/Conductor)
```
Datos originales (plaintext)
    ↓
Cliente solicita clave al servidor (/api/nfc/encryption-key)
    ↓
Cliente encripta localmente con AES-256-GCM
    ↓
Resultado: iv(hex):tag(hex):encrypted(hex)
    ↓
Se escribe en tarjeta NFC
```

### 3. **Lectura de tarjeta NFC** (Báscula)
```
Se lee tarjeta NFC (datos encriptados)
    ↓
NfcService detecta formato encriptado (contiene ":")
    ↓
Cliente solicita desencriptación o lo hace localmente
    ↓
Datos originales recuperados
    ↓
Se procesan normalmente
```

## Formato encriptado

```
iv(hex):tag(hex):encrypted(hex)

Ejemplo:
a1b2c3d4e5f6a1b2c3d4e5f6:f1e2d3c4b5a6f1e2d3c4b5a6:7f8e9d0c1b2a3f4e5d6c7b8a...
```

- **IV (Initialization Vector)**: 12 bytes (96 bits) - Aleatorio para cada encriptación
- **TAG (Autenticación)**: 16 bytes (128 bits) - Verifica que no se manipuló
- **ENCRYPTED**: Datos cifrados en AES-256-GCM

## Endpoints API

### Obtener clave de encriptación
```http
GET /api/nfc/encryption-key
Authorization: Bearer {token}

Response:
{
  "ok": true,
  "key": "a1b2c3d4e5f6..."  // Clave hex de 64 caracteres
}
```

### Encriptar payload (opcional, validación)
```http
POST /api/nfc/encrypt
Authorization: Bearer {token}
Content-Type: application/json

{
  "plaintext": "0|batch_uuid|supervisor_id|..."
}

Response:
{
  "ok": true,
  "encrypted": "iv:tag:encrypted"
}
```

### Desencriptar payload (opcional, validación)
```http
POST /api/nfc/decrypt
Authorization: Bearer {token}
Content-Type: application/json

{
  "encrypted": "iv:tag:encrypted"
}

Response:
{
  "ok": true,
  "plaintext": "0|batch_uuid|supervisor_id|..."
}
```

## Configuración

### Archivo .env
```
NFC_ENCRYPTION_KEY=a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4e5f6
```

**IMPORTANTE**: 
- Se genera automáticamente en la primera lectura
- No compartir esta clave con usuarios
- Mantenerla en secreto como hace con APP_KEY
- No commitar en git (ya está en .gitignore)

## Flujo de seguridad completo

### Etapa 1: Supervisor escribe datos
```
1. Supervisor rellenan: cuadrilla, lote, cédulas cortadores
2. Sistema genera UUID único (batch_uuid)
3. Se construye payload: "1|uuid|supervisor_id|..."
4. ✅ Se encripta cliente (AES-256-GCM)
5. ✅ Se escribe EN TARJETA NFC ENCRIPTADO
6. Se envía resumen al panel (sin datos sensibles)
```

### Etapa 2: Conductor agrega datos
```
1. Conductor escanea tarjeta
2. ✅ Datos se desencriptan automáticamente
3. Conductor ingresa: racimos, peso, placa
4. Se construye nuevo payload: "2|uuid|supervisor_id|...|conductor_id|..."
5. ✅ Se encripta cliente (AES-256-GCM)
6. ✅ Se escribe EN TARJETA NFC ENCRIPTADO
```

### Etapa 3: Báscula lee datos
```
1. Báscula escanea tarjeta
2. ✅ Datos se desencriptan automáticamente
3. Sistema valida que no fue manipulado (autenticación GCM)
4. Se procesan datos normalmente
5. Se envía al servidor para registrar
```

## Ventajas de seguridad

| Riesgo | Sin Encriptación | Con Encriptación |
|--------|-----------------|-----------------|
| **Lectura de datos** | ❌ Visible en texto plano | ✅ Protegido (AES-256) |
| **Modificación** | ❌ Fácil (cualquiera con NFC Tools) | ✅ Detectado (GCM auth) |
| **Falsificación** | ❌ Pueden crear tarjetas falsas | ✅ No sin clave maestra |
| **Ataques offline** | ❌ Sin protección | ✅ Requiere clave |
| **Integridad** | ❌ No verificada | ✅ Garantizada (tag 128-bit) |

## Notas técnicas

### Cliente (JavaScript)
- Usa **Web Crypto API** (soporte universal en navegadores modernos)
- Encriptación: `crypto.subtle.encrypt()` con AES-GCM
- Desencriptación: `crypto.subtle.decrypt()`
- No depende de librerías externas

### Servidor (PHP)
- Usa **OpenSSL** (openssl_encrypt/decrypt)
- Mismo algoritmo que cliente (AES-256-GCM)
- Clave compartida entre cliente y servidor
- Validación redundante de integridad

### Compatibilidad
- ✅ Chrome 37+
- ✅ Firefox 34+
- ✅ Safari 11+
- ✅ Edge 79+
- ✅ Funciona offline (clave en caché)

## Gestión de claves

### Primera ejecución
```bash
# Se genera automáticamente
# Se guarda en .env
# Se cachea en Redis/Array según config
```

### Rotación de clave (si necesario)
```bash
# 1. Generar nueva clave
php artisan tinker
>>> App\Services\NfcEncryptionService::getMasterKey()

# 2. Actualizar .env manualmente
# 3. Limpiar caché
php artisan cache:clear
```

**ADVERTENCIA**: Cambiar la clave hará que tarjetas antiguas sean ilegibles.

## Troubleshooting

### Error: "No se pudo desencriptar datos NFC"
- ✅ Tarjeta fue manipulada (tag de autenticación falló)
- ✅ Clave fue regenerada (tarjeta antigua con clave vieja)
- ✅ Datos corruptos en tarjeta

### Error: "Formato de datos encriptados inválido"
- El payload no tiene formato `iv:tag:encrypted`
- Tarjeta no está encriptada pero sistema espera encriptación
- Datos incompletos o corruptos

### Los datos no se encriptan
- Falta el archivo `nfc-encryption.js` en las vistas
- JavaScript no tiene acceso a Web Crypto API
- Verificar consola del navegador para errores

## Monitoreo

Revisar logs para:
- Intentos fallidos de desencriptación
- Manipulación detectada
- Errores de conectividad en obtención de clave

```bash
tail -f storage/logs/laravel.log | grep -i "nfc\|encrypt"
```

---

**Versión**: 1.0  
**Última actualización**: 2026-12-11  
**Algoritmo**: AES-256-GCM (NIST FIPS 197)  
**Estándar**: OpenSSL 1.1+ / Web Crypto API (NIST SP 800-38D)
