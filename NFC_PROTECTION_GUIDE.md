# Guía de Protección de Tarjetas NFC

## Estado Actual

✅ **Encriptación AES-256-GCM**: Implementada y funcionando  
⚠️ **Bloqueo físico Web NFC**: Limitaciones técnicas del navegador

---

## Problema: Bloqueo físico de tarjetas

### Web NFC API - Limitaciones

La API **Web NFC** de Chrome (usada en Android) **NO soporta** operaciones de bajo nivel como:
- ❌ Hacer tarjetas de solo lectura (`makeReadOnly`)
- ❌ Configurar contraseñas de protección
- ❌ Bloquear páginas específicas de memoria
- ❌ Manipular bits de configuración (CC bytes)

**Razón**: Web NFC es una API de alto nivel diseñada para seguridad. Solo permite operaciones NDEF básicas.

---

## Soluciones Implementadas

### 1. ✅ Encriptación AES-256-GCM (ACTIVA)

**Protección contra:**
- ✅ Lectura de datos con NFC Tools
- ✅ Modificación de datos
- ✅ Falsificación de tarjetas
- ✅ Ataques de manipulación

**Cómo funciona:**
```
Datos originales → Encriptación → Tarjeta NFC
"1|uuid|123|..."  → "a1b2:f3e4:7c8d..." → 🔒
```

Alguien con NFC Tools verá:
```
a1b2c3d4e5f6a1b2c3d4e5f6:f1e2d3c4b5a6f1e2d3c4b5a6:7f8e9d0c1b2a3f4e5d6c7b8a...
```

**No puede:**
- ❌ Leer los datos reales
- ❌ Modificar sin romper la autenticación GCM
- ❌ Crear tarjetas falsas sin la clave

### 2. 🔧 Bloqueo Físico (Requiere Paso Manual)

**Opción A: Bloqueo manual con NFC Tools (Android)**

1. Instalar **NFC Tools Pro** (versión de pago)
2. Después de escribir con la app:
   - Abrir NFC Tools Pro
   - Ir a "Advanced" → "Lock Tag"
   - Seleccionar "Make Read-Only"
   - Acercar tarjeta y confirmar

⚠️ **ADVERTENCIA**: Esta operación es **PERMANENTE** y **NO REVERSIBLE**

**Opción B: Pre-bloquear tarjetas (Recomendado para producción)**

Proceso:
1. Comprar tarjetas NTAG215/216 vírgenes
2. Con NFC Tools Pro, bloquear SOLO las páginas de usuario (preservar NDEF)
3. Configurar contraseña de escritura
4. Distribuir tarjetas pre-configuradas

**Opción C: Usar tarjetas NTAG213/215/216 TT (Tamper Loop)**

- Tarjetas con detección de manipulación física
- Si se intenta abrir/manipular, se autodestruyen
- Más caras pero más seguras

---

## Recomendación de Implementación

### Para tu caso de uso (campo agrícola):

**Nivel 1: Solo Encriptación (Actual)** ✅
- Suficiente para prevenir lectura y modificación casual
- No requiere pasos adicionales
- Funciona con cualquier tarjeta NTAG215/216

**Nivel 2: Encriptación + Bloqueo Manual** 🔧
- Para ambientes de mayor riesgo
- Requiere un paso extra después de cada escritura
- Tarjetas se vuelven de un solo uso

**Nivel 3: Tarjetas Pre-bloqueadas** 🏭
- Para producción a gran escala
- Preparar lote de tarjetas bloqueadas
- Proceso más complejo pero más seguro

---

## Flujo Actual (con Encriptación)

### Supervisor escribe:
```
1. Datos: "1|uuid|123|Cuadrilla-5|Lote-10|..."
2. ✅ Encriptar con AES-256-GCM
3. ✅ Escribir en tarjeta: "a1b2:f3e4:7c8d..."
4. ✅ Tarjeta protegida contra lectura y modificación
```

### Conductor lee y modifica:
```
1. ✅ Leer tarjeta: "a1b2:f3e4:7c8d..."
2. ✅ Desencriptar automáticamente
3. Agregar datos: racimos, peso, placa
4. ✅ Encriptar todo de nuevo
5. ✅ Escribir nueva versión encriptada
```

### Alguien intenta manipular con NFC Tools:
```
1. Lee tarjeta: "a1b2:f3e4:7c8d..." ❓ (ininteligible)
2. Intenta modificar: "a1b2:f3e4:XXXX..." 🔧
3. Báscula lee → Desencriptación falla ❌
4. Sistema rechaza tarjeta como corrupta ✗
```

---

## Código de Verificación

Para verificar que la encriptación funciona:

```bash
# En el servidor
cd c:\xampp\htdocs\asignaciones_cb
php test_encryption.php
```

Debe mostrar:
```
✅ Clave generada
✅ Encriptación exitosa
✅ Desencriptación exitosa
✅ Manipulación detectada
```

### En el navegador (Chrome DevTools):

```javascript
// Abrir consola en la vista del supervisor
console.log('nfcEncryption disponible:', typeof window.nfcEncryption);
// Debe mostrar: "object"

// Probar encriptación
const encrypted = await window.nfcEncryption.encrypt("test123");
console.log('Encriptado:', encrypted);
// Debe mostrar: "xxxx:yyyy:zzzz"

// Verificar que se encriptó antes de escribir
// Buscar en logs de consola al escribir:
// "✅ Payload encriptado: xxxx:yyyy:zzzz..."
```

---

## Troubleshooting

### "No veo datos encriptados en NFC Tools"

**Posibles causas:**

1. **JavaScript no cargó correctamente**
   ```javascript
   // Verificar en consola del navegador:
   console.log(typeof window.nfcEncryption); // Debe ser "object"
   ```

2. **Error al obtener clave del servidor**
   ```javascript
   // Verificar en Network tab si hay:
   // GET /api/nfc/encryption-key → 200 OK
   ```

3. **Tarjeta escrita antes de implementar encriptación**
   - Limpiar tarjeta y volver a escribir
   - Verificar que aparezca: "encriptada y protegida"

### "La báscula no puede leer la tarjeta"

**Verificar:**
```javascript
// En consola de báscula:
const raw = await window.nfcService.read();
console.log('Raw NFC:', raw);
// Debe mostrar: "xxxx:yyyy:zzzz" (formato encriptado)

const decrypted = await window.nfcEncryption.decrypt(raw);
console.log('Desencriptado:', decrypted);
// Debe mostrar los datos originales
```

### "Aparece error de desencriptación"

**Causas comunes:**
- Tarjeta fue manipulada (autenticación GCM falló)
- Clave cambió en el servidor
- Datos corruptos en tarjeta

**Solución:**
1. Limpiar tarjeta con báscula
2. Volver a programar desde supervisor

---

## Mejoras Futuras (Opcionales)

### 1. Integrar con hardware especializado
- Usar lectores/escritores NFC USB profesionales
- Estos SÍ permiten bloqueo físico programático
- Ejemplo: ACR122U, PN532

### 2. Implementar firma digital
```
Datos + Firma RSA del servidor → Tarjeta
```
- Verificar que los datos vienen del sistema legítimo
- Prevenir falsificación completa

### 3. Rotación automática de claves
- Cambiar clave maestra periódicamente
- Mantener compatibilidad con tarjetas antiguas

### 4. Auditoría y logging
- Registrar cada lectura/escritura NFC
- Detectar patrones sospechosos
- Alertar manipulación masiva

---

## Conclusión

✅ **Encriptación AES-256-GCM**: Protección sólida contra lectura y modificación  
⚠️ **Bloqueo físico**: Requiere pasos manuales o hardware especializado  
📱 **Web NFC**: Limitaciones inherentes de la API del navegador  

**Recomendación**: La encriptación actual es **suficiente** para prevenir:
- ✅ Lectura de datos sensibles
- ✅ Modificación no autorizada
- ✅ Falsificación de tarjetas

Si necesitas **bloqueo físico absoluto**, considera:
- 🔧 Proceso manual post-escritura con NFC Tools Pro
- 🏭 Tarjetas pre-configuradas para producción
- 🖥️ Hardware especializado (ACR122U, PN532)

---

**Versión**: 1.0  
**Fecha**: 2026-12-11  
**Implementación**: AES-256-GCM (OpenSSL + Web Crypto API)
