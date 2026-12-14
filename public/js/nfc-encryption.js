/**
 * nfc-encryption.js
 * ----------------------------------------------------------------------------
 * Encriptación de payloads NFC usando Web Crypto API (AES-256-GCM).
 * Compatible con la encriptación del servidor (PHP/OpenSSL).
 *
 * La clave se obtiene del servidor y se cachea en sessionStorage.
 * Formato encriptado: iv(hex):tag(hex):encrypted(hex)
 */
(function (global) {
    'use strict';

    class NfcEncryption {
        constructor() {
            this.cachedKey = null;
            this.keyPromise = null;
        }

        /**
         * Obtiene la clave maestra y la mantiene en memoria.
         *
         * Si la resolución falla, el error no queda cacheado: el siguiente
         * intento vuelve a resolver la clave (clave embebida, caché local o,
         * como último recurso, el servidor).
         */
        async getMasterKey() {
            if (this.cachedKey) {
                return this.cachedKey;
            }

            if (!this.keyPromise) {
                this.keyPromise = this._resolveMasterKey();
            }

            return this.keyPromise;
        }

        async _resolveMasterKey() {
            try {
                const key = await this._fetchAndCacheKey();
                this.cachedKey = key;

                return key;
            } finally {
                this.keyPromise = null;
            }
        }

        /**
         * Obtiene la clave maestra y la convierte a CryptoKey.
         *
         * Orden de prioridad (permite trabajar sin conexión):
         *  1) Clave embebida por el servidor en la propia página.
         *  2) Clave guardada previamente en el dispositivo (localStorage).
         *  3) Petición al servidor como último recurso (con tiempo límite).
         */
        async _fetchAndCacheKey() {
            if (global.__nfcEncryptionKey) {
                this._cacheKey(global.__nfcEncryptionKey);

                return this._importKey(global.__nfcEncryptionKey);
            }

            const cached = localStorage.getItem('nfc_encryption_key')
                || sessionStorage.getItem('nfc_encryption_key');

            if (cached) {
                this._cacheKey(cached);

                return this._importKey(cached);
            }

            // Último recurso: pedirla al servidor. El tiempo límite evita que
            // la interfaz se quede colgada esperando la respuesta.
            const controller = new AbortController();
            const timeoutId = setTimeout(() => controller.abort(), 8000);

            try {
                const response = await fetch('/api/nfc/encryption-key', {
                    headers: {
                        'Accept': 'application/json',
                        'Authorization': 'Bearer ' + (localStorage.getItem('nfc_api_token') || ''),
                    },
                    signal: controller.signal,
                });

                if (!response.ok) {
                    throw new Error('No se pudo obtener la clave de encriptación (HTTP ' + response.status + ')');
                }

                const data = await response.json();

                if (!data || !data.key) {
                    throw new Error('La respuesta del servidor no incluye la clave');
                }

                this._cacheKey(data.key);

                return this._importKey(data.key);
            } catch (error) {
                console.error('Error al obtener clave de encriptación:', error);
                throw new Error('No se pudo obtener la clave de encriptación. Verifique su conexión o vuelva a iniciar sesión.');
            } finally {
                clearTimeout(timeoutId);
            }
        }

        /**
         * Guarda la clave en el dispositivo para reutilizarla sin conexión.
         */
        _cacheKey(keyHex) {
            try {
                localStorage.setItem('nfc_encryption_key', keyHex);
            } catch (error) {
                // Almacenamiento no disponible: se ignora.
            }

            try {
                sessionStorage.setItem('nfc_encryption_key', keyHex);
            } catch (error) {
                // Almacenamiento no disponible: se ignora.
            }
        }

        /**
         * Convierte una clave hexadecimal a CryptoKey.
         */
        async _importKey(keyHex) {
            const keyBytes = this._hexToBytes(keyHex);

            return crypto.subtle.importKey(
                'raw',
                keyBytes,
                { name: 'AES-GCM' },
                false,
                ['encrypt', 'decrypt']
            );
        }

        /**
         * Encripta un plaintext usando AES-256-GCM.
         * Retorna: iv(hex):tag(hex):encrypted(hex)
         */
        async encrypt(plaintext) {
            const key = await this.getMasterKey();
            const iv = crypto.getRandomValues(new Uint8Array(12)); // 96 bits para GCM

            const data = new TextEncoder().encode(plaintext);

            try {
                const encrypted = await crypto.subtle.encrypt(
                    { name: 'AES-GCM', iv: iv },
                    key,
                    data
                );

                // OpenSSL devuelve el ciphertext + tag concatenados
                // Web Crypto también lo hace, pero separamos manualmente
                const encryptedView = new Uint8Array(encrypted);
                const ciphertext = encryptedView.slice(0, encryptedView.length - 16);
                const tag = encryptedView.slice(encryptedView.length - 16);

                return (
                    this._bytesToHex(iv) + ':' +
                    this._bytesToHex(tag) + ':' +
                    this._bytesToHex(ciphertext)
                );
            } catch (error) {
                throw new Error('Error al encriptar datos NFC: ' + error.message);
            }
        }

        /**
         * Desencripta un payload.
         * Formato esperado: iv(hex):tag(hex):encrypted(hex)
         */
        async decrypt(ciphertext) {
            const parts = ciphertext.split(':');

            if (parts.length !== 3) {
                throw new Error('Formato de datos encriptados inválido');
            }

            try {
                const iv = this._hexToBytes(parts[0]);
                const tag = this._hexToBytes(parts[1]);
                const encrypted = this._hexToBytes(parts[2]);

                // Concatenar ciphertext + tag como espera Web Crypto
                const combined = new Uint8Array(encrypted.length + tag.length);
                combined.set(encrypted, 0);
                combined.set(tag, encrypted.length);

                const key = await this.getMasterKey();

                const decrypted = await crypto.subtle.decrypt(
                    { name: 'AES-GCM', iv: iv },
                    key,
                    combined
                );

                return new TextDecoder().decode(decrypted);
            } catch (error) {
                throw new Error('Error al desencriptar datos NFC (posible corrupción o manipulación): ' + error.message);
            }
        }

        /**
         * Verifica si un payload está encriptado.
         */
        isEncrypted(payload) {
            return payload.includes(':') && (payload.match(/:/g) || []).length === 2;
        }

        /**
         * Convierte bytes a hexadecimal.
         */
        _bytesToHex(bytes) {
            return Array.from(bytes)
                .map((b) => b.toString(16).padStart(2, '0'))
                .join('');
        }

        /**
         * Convierte hexadecimal a bytes.
         */
        _hexToBytes(hex) {
            const bytes = new Uint8Array(hex.length / 2);
            for (let i = 0; i < hex.length; i += 2) {
                bytes[i / 2] = parseInt(hex.substr(i, 2), 16);
            }
            return bytes;
        }
    }

    global.NfcEncryption = NfcEncryption;
    global.nfcEncryption = new NfcEncryption();
})(window);
