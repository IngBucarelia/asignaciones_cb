/**
 * NfcService.js
 * ----------------------------------------------------------------------------
 * Servicio desacoplado para lectura/escritura de tarjetas NFC (NTAG215/216).
 *
 * Soporta:
 *  - Web NFC API (NDEFReader) en Chrome para Android sobre HTTPS/localhost.
 *  - Adaptador USB inyectable para PC (WebUSB, WebHID o lector en modo
 *    teclado) mediante `nfcService.registerUsbAdapter(adapter)`.
 *  - Adaptador incluido `KeyboardWedgeAdapter` para lectores USB que emulan
 *    teclado (solo lectura).
 *
 * Formato NDEF de texto plano, campos separados por "|":
 *
 *   0
 *   1|batch_uuid|supervisor_id|numero_cuadrilla|numero_lote|fecha_hora_supervisor|cedulas_csv
 *   2|batch_uuid|supervisor_id|numero_cuadrilla|numero_lote|fecha_hora_supervisor|cedulas_csv|conductor_id|numero_racimos|peso|fecha_hora_conductor
 *
 * La copia pública se mantiene en public/js/nfc-service.js para que la PWA
 * funcione sin necesidad de compilar assets con Vite.
 */
(function (global) {
    'use strict';

    class NdefError extends Error {
        constructor(message) {
            super(message);
            this.name = 'NdefError';
        }
    }

    class NfcService {
        constructor(options = {}) {
            this.usbAdapter = options.usbAdapter || null;
            this.scanTimeoutMs = options.scanTimeoutMs || 30000;
        }

        /**
         * ¿El navegador implementa Web NFC?
         */
        static isWebNfcSupported() {
            return typeof global.NDEFReader !== 'undefined';
        }

        /**
         * Hay algún transporte disponible (USB o Web NFC).
         */
        isSupported() {
            return this.hasUsbAdapter() || NfcService.isWebNfcSupported();
        }

        hasUsbAdapter() {
            return Boolean(this.usbAdapter && typeof this.usbAdapter.read === 'function');
        }

        /**
         * Registra un lector USB. El adaptador debe implementar:
         *   read(): Promise<string>
         *   write(payload: string): Promise<void>  (opcional)
         *
         * Ejemplo con WebHID/WebUSB:
         *   nfcService.registerUsbAdapter({
         *     read: async () => { ... },
         *     write: async (payload) => { ... },
         *   });
         */
        registerUsbAdapter(adapter) {
            if (!adapter || typeof adapter.read !== 'function') {
                throw new NdefError('El adaptador USB debe implementar el método read().');
            }

            this.usbAdapter = adapter;

            return this;
        }

        /**
         * Lee una tarjeta y devuelve el texto NDEF normalizado.
         * Si los datos están encriptados, los desencripta automáticamente.
         */
        async read() {
            if (this.hasUsbAdapter()) {
                return this._normalizeRaw(await this.usbAdapter.read());
            }

            if (!NfcService.isWebNfcSupported()) {
                throw new NdefError(
                    'Este dispositivo no soporta Web NFC. Use Chrome en Android con HTTPS o conecte un lector USB.'
                );
            }

            const reader = new NDEFReader();
            const controller = new AbortController();
            const timeout = setTimeout(() => controller.abort(), this.scanTimeoutMs);

            return new Promise((resolve, reject) => {
                const cleanup = () => {
                    clearTimeout(timeout);
                    try {
                        reader.removeEventListener('reading', onReading);
                    } catch (error) {
                        // Ignorar.
                    }
                    try {
                        controller.abort();
                    } catch (error) {
                        // Ignorar.
                    }
                };

                const onReading = async (event) => {
                    try {
                        let payload = this._extractText(event.message);
                        
                        // Desencriptar si está encriptado
                        if (window.nfcEncryption && window.nfcEncryption.isEncrypted(payload)) {
                            try {
                                payload = await window.nfcEncryption.decrypt(payload);
                            } catch (decryptError) {
                                console.warn('No se pudo desencriptar el payload:', decryptError);
                                // Continuar con el payload encriptado como fallback
                            }
                        }
                        
                        cleanup();
                        resolve(payload);
                    } catch (error) {
                        cleanup();
                        reject(error);
                    }
                };

                reader.addEventListener('reading', onReading);

                reader.addEventListener(
                    'readingerror',
                    () => {
                        cleanup();
                        reject(new NdefError(
                            'No se pudo leer la tarjeta. Manténgala cerca; si es nueva, formatéela como NDEF con NFC Tools (NTAG215/216) e intente de nuevo.'
                        ));
                    },
                    { once: true }
                );

                reader.scan({ signal: controller.signal }).catch((error) => {
                    cleanup();
                    reject(this._mapError(error));
                });
            });
        }

        /**
         * Escribe un payload de texto en la tarjeta.
         * @param {boolean} lockAfterWrite - Si se debe bloquear la tarjeta después de escribir
         */
        async write(payload, lockAfterWrite = false) {
            const raw = this._normalizeRaw(payload);

            if (this.usbAdapter && typeof this.usbAdapter.write === 'function') {
                await this.usbAdapter.write(raw);

                return true;
            }

            if (!NfcService.isWebNfcSupported()) {
                throw new NdefError(
                    'La escritura NFC no está disponible. Use Chrome en Android con HTTPS o un lector USB con escritura.'
                );
            }

            try {
                const writer = new NDEFReader();
                const controller = new AbortController();
                const timeout = setTimeout(() => controller.abort(), this.scanTimeoutMs);

                try {
                    await writer.write(
                        {
                            records: [
                                {
                                    recordType: 'text',
                                    data: raw,
                                    lang: 'es',
                                },
                            ],
                        },
                        { 
                            signal: controller.signal,
                            overwrite: true
                        }
                    );

                    // Si se solicita bloqueo, intentar hacer la tarjeta de solo lectura
                    if (lockAfterWrite) {
                        try {
                            await this.makeReadOnly();
                        } catch (lockError) {
                            console.warn('No se pudo bloquear la tarjeta:', lockError.message);
                            // No fallar si el bloqueo no es soportado
                        }
                    }
                } finally {
                    clearTimeout(timeout);
                }

                return true;
            } catch (error) {
                if (error && error.name === 'NotSupportedError') {
                    throw new NdefError(
                        'No se pudo escribir la tarjeta: no está formateada como NDEF o no admite escritura. Use NFC Tools para formatearla como NDEF (NTAG215/216) e intente de nuevo.'
                    );
                }

                throw this._mapError(error);
            }
        }

        /**
         * Intenta hacer la tarjeta de solo lectura (make read-only).
         * ADVERTENCIA: Esta operación es PERMANENTE y no se puede revertir.
         * Solo funciona en algunas tarjetas NTAG215/216.
         */
        async makeReadOnly() {
            if (!NfcService.isWebNfcSupported()) {
                throw new NdefError('Web NFC no está disponible para bloquear la tarjeta.');
            }

            try {
                const writer = new NDEFReader();
                
                // Intentar hacer la tarjeta de solo lectura usando makeReadOnly
                if (typeof writer.makeReadOnly === 'function') {
                    await writer.makeReadOnly();
                    return true;
                }

                // Fallback: Web NFC API actual no soporta makeReadOnly directamente
                // Lanzar advertencia
                throw new NdefError(
                    'El navegador no soporta bloqueo de tarjetas. Use NFC Tools para hacer la tarjeta de solo lectura.'
                );
            } catch (error) {
                throw new NdefError(
                    'No se pudo bloquear la tarjeta. Puede que ya esté bloqueada o no soporte esta función.'
                );
            }
        }

        /**
         * Deja la tarjeta limpia (Estado 0).
         */
        async clear() {
            // Siempre limpiar sin encriptar para permitir reutilización
            await this.write('0', false);

            return true;
        }

        /**
         * Interpreta el payload NDEF de la tarjeta.
         * @returns {{status: 0|1|2, raw: string, data: object|null}}
         */
        parse(payload) {
            const raw = this._normalizeRaw(payload);

            if (raw === '0') {
                return { status: 0, raw, data: null };
            }

            const parts = raw.split('|');
            const status = Number.parseInt(parts[0], 10);

            if (status === 1) {
                if (parts.length < 7) {
                    throw new NdefError('Los datos de la tarjeta están incompletos (Etapa 1).');
                }

                return {
                    status: 1,
                    raw,
                    data: {
                        batch_uuid: parts[1],
                        supervisor_id: Number.parseInt(parts[2], 10),
                        numero_cuadrilla: parts[3],
                        numero_lote: parts[4],
                        fecha_hora_supervisor: parts[5],
                        cedulas_cortadores: this._splitCedulas(parts[6]),
                    },
                };
            }

            if (status === 2) {
                if (parts.length < 11) {
                    throw new NdefError('Los datos de la tarjeta están incompletos (Etapa 2).');
                }

                return {
                    status: 2,
                    raw,
                    data: {
                        batch_uuid: parts[1],
                        supervisor_id: Number.parseInt(parts[2], 10),
                        numero_cuadrilla: parts[3],
                        numero_lote: parts[4],
                        fecha_hora_supervisor: parts[5],
                        cedulas_cortadores: this._splitCedulas(parts[6]),
                        conductor_id: Number.parseInt(parts[7], 10),
                        numero_racimos: Number.parseInt(parts[8], 10),
                        peso: Number.parseFloat(parts[9]),
                        fecha_hora_conductor: parts[10],
                    },
                };
            }

            throw new NdefError(
                'La tarjeta contiene un formato desconocido. Debe limpiarse antes de usarla.'
            );
        }

        /**
         * Construye el payload de Estado 1 (supervisor).
         */
        static buildState1(fields) {
            return [
                1,
                fields.batchUuid,
                fields.supervisorId,
                fields.numeroCuadrilla,
                fields.numeroLote,
                fields.fechaHoraSupervisor,
                fields.cedulas.join(','),
            ].join('|');
        }

        /**
         * Construye el payload de Estado 2 (conductor), conservando Etapa 1.
         */
        static buildState2(state1, fields) {
            return [
                2,
                state1.batch_uuid,
                state1.supervisor_id,
                state1.numero_cuadrilla,
                state1.numero_lote,
                state1.fecha_hora_supervisor,
                state1.cedulas_cortadores.join(','),
                fields.conductorId,
                fields.numeroRacimos,
                fields.peso,
                fields.fechaHoraConductor,
            ].join('|');
        }

        /**
         * UUID v4 con fallback para navegadores antiguos.
         */
        static generateUuid() {
            if (global.crypto && typeof global.crypto.randomUUID === 'function') {
                return global.crypto.randomUUID();
            }

            const bytes = new Uint8Array(16);

            if (global.crypto && typeof global.crypto.getRandomValues === 'function') {
                global.crypto.getRandomValues(bytes);
            } else {
                for (let index = 0; index < bytes.length; index += 1) {
                    bytes[index] = Math.floor(Math.random() * 256);
                }
            }

            bytes[6] = (bytes[6] & 0x0f) | 0x40;
            bytes[8] = (bytes[8] & 0x3f) | 0x80;

            const hex = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');

            return [
                hex.slice(0, 8),
                hex.slice(8, 12),
                hex.slice(12, 16),
                hex.slice(16, 20),
                hex.slice(20, 32),
            ].join('-');
        }

        /**
         * Fecha local en formato Y-m-d H:i:s (hora del dispositivo).
         */
        static formatLocalDateTime(date = new Date()) {
            const pad = (value) => String(value).padStart(2, '0');

            return [
                date.getFullYear(),
                pad(date.getMonth() + 1),
                pad(date.getDate()),
            ].join('-') + ' ' + [
                pad(date.getHours()),
                pad(date.getMinutes()),
                pad(date.getSeconds()),
            ].join(':');
        }

        /**
         * Tamaño en bytes UTF-8 del payload (para validar capacidad NTAG).
         */
        static byteLength(value) {
            return new TextEncoder().encode(String(value)).length;
        }

        _splitCedulas(csv) {
            return String(csv || '')
                .split(',')
                .map((value) => value.trim())
                .filter((value) => value.length > 0);
        }

        _extractText(message) {
            if (!message || !Array.isArray(message.records) || message.records.length === 0) {
                // Una tarjeta NDEF formateada pero vacía se considera limpia
                // (Estado 0). Así se puede programar desde el supervisor.
                return '0';
            }

            for (const record of message.records) {
                if (record.recordType === 'text') {
                    const decoder = new TextDecoder(record.encoding || 'utf-8');

                    return this._normalizeRaw(decoder.decode(record.data));
                }
            }

            throw new NdefError('La tarjeta no contiene un registro de texto válido.');
        }

        _normalizeRaw(value) {
            if (value === null || value === undefined) {
                return '0';
            }

            const raw = String(value).replace(/\u0000/g, '').trim();

            return raw === '' ? '0' : raw;
        }

        _mapError(error) {
            if (error instanceof NdefError) {
                return error;
            }

            if (!error) {
                return new NdefError('Error NFC desconocido.');
            }

            switch (error.name) {
                case 'NotAllowedError':
                    return new NdefError(
                        'Permiso NFC denegado. Active NFC y acepte el permiso de Chrome.'
                    );
                case 'NotSupportedError':
                    return new NdefError('NFC no está soportado en este dispositivo.');
                case 'NotReadableError':
                    return new NdefError(
                        'No se pudo acceder al hardware NFC. Verifique que esté encendido.'
                    );
                case 'AbortError':
                    return new NdefError(
                        'Tiempo de espera agotado. Acerque la tarjeta e intente nuevamente.'
                    );
                case 'InvalidStateError':
                    return new NdefError(
                        'Ya hay una operación NFC en curso. Espere un momento.'
                    );
                case 'NetworkError':
                    return new NdefError(
                        'No se pudo comunicar con la tarjeta. Manténgala cerca e intente de nuevo.'
                    );
                default:
                    return new NdefError(error.message || 'No se pudo completar la operación NFC.');
            }
        }
    }

    /**
     * Adaptador para lectores USB que emulan teclado.
     * El lector "escribe" la cadena y envía Enter al terminar.
     */
    class KeyboardWedgeAdapter {
        constructor(inputElement, options = {}) {
            if (!inputElement) {
                throw new NdefError('Debe indicar el input que recibirá los datos del lector USB.');
            }

            this.inputElement = inputElement;
            this.timeoutMs = options.timeoutMs || 30000;
        }

        async read() {
            this.inputElement.focus();

            return new Promise((resolve, reject) => {
                const timeout = setTimeout(() => {
                    cleanup();
                    reject(new NdefError('Tiempo de espera agotado esperando al lector USB.'));
                }, this.timeoutMs);

                const cleanup = () => {
                    clearTimeout(timeout);
                    this.inputElement.removeEventListener('keydown', onKeyDown);
                };

                const onKeyDown = (event) => {
                    if (event.key !== 'Enter') {
                        return;
                    }

                    event.preventDefault();

                    const value = this.inputElement.value.trim();
                    this.inputElement.value = '';

                    cleanup();

                    if (value) {
                        resolve(value);
                    } else {
                        reject(new NdefError('No se recibieron datos del lector USB.'));
                    }
                };

                this.inputElement.addEventListener('keydown', onKeyDown);
            });
        }

        async write() {
            throw new NdefError(
                'El lector USB en modo teclado es de solo lectura. Para limpiar la tarjeta use Web NFC o un lector USB con escritura.'
            );
        }
    }

    NfcService.NdefError = NdefError;
    NfcService.KeyboardWedgeAdapter = KeyboardWedgeAdapter;

    global.NfcService = NfcService;
    global.NfcError = NdefError;
    global.nfcService = new NfcService();
})(window);
