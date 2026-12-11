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
         * Obtiene la clave maestra del servidor (se cachea en sessionStorage).
         */
        async getMasterKey() {
            if (this.cachedKey) {
                return this.cachedKey;
            }

            if (this.keyPromise) {
                return this.keyPromise;
            }

            this.keyPromise = this._fetchAndCacheKey();
            this.cachedKey = await this.keyPromise;
            this.keyPromise = null;

            return this.cachedKey;
        }

        /**
         * Obtiene la clave del servidor y la convierte a CryptoKey.
         */
        async _fetchAndCacheKey() {
            const cached = sessionStorage.getItem('nfc_encryption_key');
            if (cached) {
                return this._importKey(cached);
            }

            try {
                const response = await fetch('/api/nfc/encryption-key', {
                    headers: {
                        'Accept': 'application/json',
                        'Authorization': 'Bearer ' + (localStorage.getItem('nfc_api_token') || ''),
                    },
                });

                if (!response.ok) {
                    throw new Error('No se pudo obtener la clave de encriptación');
                }

                const data = await response.json();
                const keyHex = data.key;

                sessionStorage.setItem('nfc_encryption_key', keyHex);

                return this._importKey(keyHex);
            } catch (error) {
                console.error('Error al obtener clave de encriptación:', error);
                throw new Error('No se pudo obtener la clave de encriptación del servidor');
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
