# Asignaciones CB - Control de Cosecha

Una aplicación web de 3 etapas para el control de cosecha agrícola, con funcionamiento **offline-first** y capacitación PWA para dispositivos móviles.

![Laravel](https://img.shields.io/badge/Laravel-10.x-FF2D20?style=for-the-badge&logo=laravel)
![Vue](https://img.shields.io/badge/Vue-3.x-42b883?style=for-the-badge)
![Tailwind](https://img.shields.io/badge/Tailwind-3.x-06B6D4?style=for-the-badge)

## Descripción general

El sistema gestiona el registro de cosecha en **tres etapas** usando tarjetas NFC:

1. **Etapa 1 (Supervisor)**: Programar tarjeta con datos de cuadrilla, lote y cédulas de cortadores
2. **Etapa 2 (Conductor)**: Registrar racimos y peso, completar información en la tarjeta
3. **Etapa 3 (Báscula)**: Validar tarjeta completa, registrar en el servidor y sincronizar localmente

Los datos funcionan **offline-first** con IndexedDB como cola local, y se sincronizan automáticamente cuando hay conexión a internet.

## Roles y permisos del sistema

El sistema tiene 4 roles de usuario, definidos en `app/Models/User.php`:

| Rol | Descripción | Funciones principales |
|-----|-------------|----------------------|
| **admin** | Administrador | Gestión completa de usuarios, vista consolidada de todos los registros, acceso a panel de administración en `/admin` |
| **supervisor** | Supervisor de campo | Etapa 1: programar tarjetas NFC, registrar cuadrilla y cédulas, ver su cola de sincronización | |
| **conductor** | Conductor de campo | Etapa 2: leer tarjetas programadas, registrar racimos y peso, completar y escribir en tarjeta | |
| **bascula** | Operador de báscula | Etapa 3: leer tarjetas completas, registrar cosecha en servidor, guardar en cola local IndexedDB, limpiar tarjetas | |

### Acceso por rol

- **admin**: Puede acceder a `/admin` y gestionar usuarios (`/admin/usuarios`). Tiene vista consolidada de todos los registros con filtros por fecha, lote, cuadrilla, supervisor y conductor.
- **supervisor**: Accede a `/supervisor`. Puede escanear tarjetas nuevas, agregar cédulas, guardar datos en la tarjeta NFC y sincronizar con el panel administrativo. Usa Web NFC en Chrome para Android.
- **conductor**: Accede a `/conductor`. Puede escanear tarjetas Estado 1, registrar número de racimos y peso, escribir datos completos en la tarjeta NFC.
- **bascula**: Accede a `/bascula`. Puede leer tarjetas Estado 2, ver información completa de la cosecha, registrar en el servidor (o en cola local si no hay conexión), y limpiar la tarjeta NFC después del confirmación.

## Flujo de trabajo (3 etapas)

```mermaid
flowchart TD
    S[Supervisor: Etapa 1] -->|Programar tarjeta| C[Conductor: Etapa 2]
    C -->|Completar datos| B[Báscula: Etapa 3]
    B -->|Registrar en servidor| A[Panel Administrativo]
```

### Etapa 1 - Supervisor (field.supervisor)
- Escanea tarjeta NFC (Web NFC, Chrome Android)
- Valida que la tarjeta esté limpia (Estado 0)
- Ingresa número de cuadrilla, número de lote y cédulas de cortadores
- Guarda datos en la tarjeta como **Estado 1**
- Datos se pueden sincronizar al panel administrativo cuando hay conexión

### Etapa 2 - Conductor (field.conductor)
- Escanea tarjeta Estado 1
- Verifica información del supervisor cargada
- Ingresa número de racimos y peso de la cosecha
- Guarda datos en la tarjeta como **Estado 2** (completa)
- La tarjeta ahora tiene tanto datos del supervisor como del conductor

### Etapa 3 - Báscula (field.bascula)
- Escanea tarjeta Estado 2
- Verifica información completa (supervisor + conductor)
- Registra la cosecha en el servidor API (`POST /api/cosechas/registrar`)
- Si no hay conexión, los datos se guardan en la cola local IndexedDB
- Puede limpiar la tarjeta NFC después de confirmar el guardado
- Los registros aparecen inmediatamente en el panel administrativo

## PWA - Instalación en celular

La aplicación está configurada como **Progressive Web App** y puede instalarse en dispositivos móviles.

### Archivos de configuración PWA

- **manifest.json**: `public/manifest.json`
- **Iconos**: `public/icons/` (icon-192.png, icon-512.png, icon-512-maskable.png)

### Cómo instalar en Android

1. Abre la aplicación en Chrome o Edge en tu teléfono Android
2. El navegador detectará la PWA y mostrará el ícono de **"Instalar"** en la barra de direcciones
3. O bien, desde el menú (`⋮` > "Instalar aplicación" o "Añadir a la pantalla de inicio")
4. Confirma la instalación

### Capacidades PWA

- **Modo standalone**: Se ejecuta como aplicación nativa sin barra de dirección
- **Modo offline**: Los datos se guardan en IndexedDB y se sincronizan cuando hay conexión
- **Notificaciones y acceso a Web NFC**: Funciona en Chrome para Android con HTTPS o localhost
- **Token de sesión**: Los tokens de API tienen vigencia de 90 días (creados en `AuthController.php`) para permitir sincronización aunque expire la sesión del navegador

### Tecnologías usadas para la PWA

- **Manifest**: name, short_name, display="standalone", theme_color, background_color
- **OfflineSync**: Servicio global de IndexedDB con reintentos cada 60 segundos
- **Web NFC**: API de lectura/escritura de tarjetas NFC en el navegador
- **Laravel Sanctum**: Tokens de API para autenticación en llamadas fetch

## Rutas principales

| Ruta | Rol | Descripción |
|------|-----|-------------|
| `/` | Auth | Home - redirige al home según el rol |
| `/login` | Public | Formulario de login |
| `/supervisor` | supervisor | Etapa 1 - Programar tarjeta |
| `/conductor` | conductor | Etapa 2 - Recolección en campo |
| `/bascula` | bascula | Etapa 3 - Recepción en báscula |
| `/admin` | admin, bascula | Panel administrativo consolidado |
| `/admin/usuarios` | admin | Gestión completa de usuarios |

## Tecnología stack

- **Backend**: Laravel 10.x
- **Frontend**: Vue 3 + Alpine.js (directivas `x-data`, `x-show`, `x-cloak`)
- **Estilizado**: Tailwind CSS 3
- **Base de datos**: MySQL / PostgreSQL
- **Autenticación**: Laravel Sanctum (API tokens)
- **NFC**: Web NFC API (Chrome Android)
- **Almacenamiento offline**: IndexedDB (via OfflineSync global)
- **Manifest**: PWA standards

## Desarrollo

```bash
# Instalar dependencias
composer install
npm install

# Configurar entorno
cp .env .env.example
# Editar .config con tus credenciales de base de datos

# Generar key y migrar
php artisan key:generate
php artisan migrate

# Servir en desarrollo
php artisan serve

# Compilar assets
npm run dev
```