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
 *   2|batch_uuid|supervisor_id|numero_cuadrilla|numero_lote|fecha_hora_supervisor|cedulas_csv|conductor_id|numero_racimos|peso|fecha_hora_conductor|tipo|numero_timbos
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
                return this._decodePayload(await this.usbAdapter.read());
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
                let reading = false;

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
                    if (reading) {
                        return;
                    }

                    reading = true;

                    try {
                        const payload = await this._decodePayload(
                            this._extractText(event.message)
                        );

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
         */
        async write(payload) {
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
                        { signal: controller.signal }
                    );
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
         * Deja la tarjeta limpia (Estado 0).
         */
        async clear() {
            await this.write('0');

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

                // Las tarjetas escritas antes del selector malla/timbos no
                // traen los campos 11 y 12: se asume "malla".
                const tipo = parts.length >= 13 && parts[11] === 'timbo' ? 'timbo' : 'malla';
                const numeroTimbos = parts.length >= 13 ? (Number.parseInt(parts[12], 10) || 0) : 0;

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
                        tipo: tipo,
                        numero_timbos: numeroTimbos,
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
                fields.tipo || 'malla',
                fields.numeroTimbos || 0,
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

        /**
         * Tamaño estimado, en bytes, que ocupará el payload una vez encriptado
         * (formato iv:tag:ciphertext en hexadecimal). Debe usarse para validar
         * la capacidad real de la tarjeta antes de escribir.
         */
        static estimateEncryptedByteLength(value) {
            // iv(12B) + tag(16B) en hex = 24 + 32 caracteres,
            // 2 separadores ':' y el ciphertext en hex = 2 * tamaño original.
            return 58 + 2 * NfcService.byteLength(value);
        }

        _splitCedulas(csv) {
            return String(csv || '')
                .split(',')
                .map((value) => value.trim())
                .filter((value) => value.length > 0);
        }

        _looksEncryptedPayload(payload) {
            const parts = String(payload || '').split(':');

            return parts.length === 3
                && /^[0-9a-fA-F]{24}$/.test(parts[0])
                && /^[0-9a-fA-F]{32}$/.test(parts[1])
                && /^[0-9a-fA-F]+$/.test(parts[2])
                && parts[2].length % 2 === 0;
        }

        async _decodePayload(value) {
            const raw = this._normalizeRaw(value);

            if (!this._looksEncryptedPayload(raw)) {
                return raw;
            }

            if (
                !global.nfcEncryption
                || typeof global.nfcEncryption.decrypt !== 'function'
            ) {
                throw new NdefError(
                    'La tarjeta está cifrada, pero el lector no tiene disponible la actualización de seguridad. Actualice la app y vuelva a escanearla.'
                );
            }

            try {
                const decoded = this._normalizeRaw(
                    await global.nfcEncryption.decrypt(raw)
                );

                if (decoded === '0') {
                    throw new Error('payload vacío');
                }

                return decoded;
            } catch (error) {
                throw new NdefError(
                    'No se pudo desencriptar la tarjeta. Conserve la tarjeta, actualice la app y vuelva a intentarlo.'
                );
            }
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
