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

    const KEY_HISTORY_KEY = 'nfc_encryption_keys';
    const MAX_HISTORY_KEYS = 5;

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
            const normalized = String(keyHex || '').trim().toLowerCase();

            if (!/^[0-9a-f]{64}$/.test(normalized)) {
                return;
            }

            try {
                let history = [];

                try {
                    const saved = JSON.parse(localStorage.getItem(KEY_HISTORY_KEY) || '[]');
                    history = Array.isArray(saved) ? saved : [];
                } catch (error) {
                    history = [];
                }

                history = [normalized]
                    .concat(
                        history
                            .map((item) => String(item || '').trim().toLowerCase())
                            .filter((item) => /^[0-9a-f]{64}$/.test(item) && item !== normalized)
                    )
                    .slice(0, MAX_HISTORY_KEYS);

                localStorage.setItem('nfc_encryption_key', normalized);
                localStorage.setItem(KEY_HISTORY_KEY, JSON.stringify(history));
            } catch (error) {
                // Almacenamiento no disponible: se ignora.
            }

            try {
                sessionStorage.setItem('nfc_encryption_key', normalized);
            } catch (error) {
                // Almacenamiento no disponible: se ignora.
            }
        }

        _readKeyHistory() {
            const keys = [];

            try {
                const current = localStorage.getItem('nfc_encryption_key');
                const saved = JSON.parse(localStorage.getItem(KEY_HISTORY_KEY) || '[]');

                [current].concat(Array.isArray(saved) ? saved : []).forEach((item) => {
                    const normalized = String(item || '').trim().toLowerCase();

                    if (
                        /^[0-9a-f]{64}$/.test(normalized)
                        && !keys.includes(normalized)
                    ) {
                        keys.push(normalized);
                    }
                });
            } catch (error) {
                // Sin historial: se usa únicamente la clave activa.
            }

            return keys.slice(0, MAX_HISTORY_KEYS);
        }

        /**
         * Convierte una clave hexadecimal a CryptoKey.
         */
        async _importKey(keyHex) {
            if (!/^[0-9a-fA-F]{64}$/.test(String(keyHex || ''))) {
                throw new Error('La clave NFC configurada no tiene 32 bytes válidos.');
            }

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

            const iv = this._hexToBytes(parts[0]);
            const tag = this._hexToBytes(parts[1]);
            const encrypted = this._hexToBytes(parts[2]);

            // Concatenar ciphertext + tag como espera Web Crypto.
            const combined = new Uint8Array(encrypted.length + tag.length);
            combined.set(encrypted, 0);
            combined.set(tag, encrypted.length);

            const candidateKeys = [await this.getMasterKey()];

            for (const keyHex of this._readKeyHistory()) {
                try {
                    candidateKeys.push(await this._importKey(keyHex));
                } catch (error) {
                    // Una clave histórica inválida no bloquea las demás.
                }
            }

            for (const key of candidateKeys) {
                try {
                    const decrypted = await crypto.subtle.decrypt(
                        { name: 'AES-GCM', iv: iv },
                        key,
                        combined
                    );

                    return new TextDecoder().decode(decrypted);
                } catch (error) {
                    // Probar la siguiente clave conocida antes de rechazar.
                }
            }

            throw new Error(
                'Ninguna clave NFC disponible pudo desencriptar la tarjeta.'
            );
        }

        /**
         * Verifica si un payload está encriptado.
         */
        isEncrypted(payload) {
            const parts = String(payload || '').split(':');

            return parts.length === 3
                && /^[0-9a-fA-F]{24}$/.test(parts[0])
                && /^[0-9a-fA-F]{32}$/.test(parts[1])
                && /^[0-9a-fA-F]+$/.test(parts[2])
                && parts[2].length % 2 === 0;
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
