<#
.SYNOPSIS
    Despliegue manual de Asignaciones CB desde Windows hacia produccion por SSH.

.DESCRIPTION
    1. Verifica que la rama local sea 'main' y no haya cambios sin commitear.
    2. Sube commits locales a GitHub (git push origin main).
    3. En el servidor ejecuta: git pull --ff-only origin main, composer install
       (solo si se pasa -ForceComposer, ya que vendor/ NO esta versionado en Git),
       migraciones (solo si se pasa -Migrate), view:clear y config:clear.

    Nota: este proyecto NO compila assets con Vite. El frontend carga los
    archivos ya vendorizados de /public/js/vendor (tailwindcss.js, alpine.min.js,
    bcrypt.min.js) que SI estan versionados en Git.

.EXAMPLE
    .\deploy.ps1
    Despliegue rapido (PHP, Blade, rutas, archivos publicos).

.EXAMPLE
    .\deploy.ps1 -ForceComposer
    Instala dependencias de Composer en el servidor (usar si cambio composer.lock).

.EXAMPLE
    .\deploy.ps1 -Migrate
    Ejecuta las migraciones pendientes en produccion.

.EXAMPLE
    .\deploy.ps1 -Migrate -MigrationPath database/migrations/archivo.php
    Ejecuta solo una migracion especifica en produccion.

.EXAMPLE
    .\deploy.ps1 -DryRun
    Muestra los comandos sin ejecutar cambios reales.
#>
[CmdletBinding()]
param(
    [switch]$ForceComposer,
    [switch]$Migrate,
    [string]$MigrationPath = '',
    [switch]$DryRun,
    [string]$KeyPath = (Join-Path $env:USERPROFILE '.ssh\id_rsa_bucarelia')
)

$ErrorActionPreference = 'Stop'

$SshHost = 'bucarelia.com.co'
$SshPort = '2255'
$SshUser = 'bucareli'
$RemotePath = '/home2/bucareli/public_html/asignaciones.bucarelia.com.co'
$RemoteTarget = "$SshUser@$SshHost"

function Invoke-Checked {
    param(
        [string]$Description,
        [scriptblock]$Action
    )
    Write-Host "`n==> $Description" -ForegroundColor Cyan
    & $Action
    if ($LASTEXITCODE -ne 0) {
        throw "Fallo el paso: $Description (codigo de salida: $LASTEXITCODE)"
    }
}

$RepoRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
Push-Location $RepoRoot

try {
    # 1. Validaciones de Git local
    $branch = (& git rev-parse --abbrev-ref HEAD).Trim()
    if ($LASTEXITCODE -ne 0) {
        throw 'No se pudo consultar la rama actual de Git.'
    }
    if ($branch -ne 'main') {
        throw "Estas en la rama '$branch'. Cambia a 'main' antes de desplegar."
    }

    $dirty = & git status --porcelain
    if ($dirty) {
        Write-Host $dirty -ForegroundColor Yellow
        throw 'Hay cambios locales sin commitear. Haz commit antes de desplegar.'
    }

    # 2. Argumentos SSH
    $sshOpts = @('-p', $SshPort)
    if ($KeyPath -and (Test-Path -LiteralPath $KeyPath)) {
        Write-Host "Usando llave SSH: $KeyPath" -ForegroundColor DarkGray
        $sshOpts += @('-i', $KeyPath)
    }

    # 3. Subir commits a GitHub
    if ($DryRun) {
        Write-Host '[DryRun] git push origin main' -ForegroundColor Yellow
    } else {
        Invoke-Checked -Description 'Subiendo cambios a GitHub (git push origin main)' -Action {
            & git push origin main
        }
    }

    # 4. Ejecutar actualizacion en el servidor
    $remoteSteps = @(
        "cd $RemotePath",
        'git pull --ff-only origin main'
    )

    if ($ForceComposer) {
        $remoteSteps += 'php ~/composer.phar install --no-dev --optimize-autoloader'
    }

    if ($Migrate) {
        if ($MigrationPath) {
            $remoteSteps += "php artisan migrate --path=$MigrationPath --force"
        } else {
            $remoteSteps += 'php artisan migrate --force'
        }
    }

    $remoteSteps += 'php artisan view:clear'
    $remoteSteps += 'php artisan config:clear'

    $remoteCommand = $remoteSteps -join ' && '

    if ($DryRun) {
        Write-Host "[DryRun] ssh $($sshOpts -join ' ') $RemoteTarget `"$remoteCommand`"" -ForegroundColor Yellow
    } else {
        Invoke-Checked -Description 'Actualizando produccion via SSH' -Action {
            & ssh.exe @sshOpts $RemoteTarget $remoteCommand
        }
    }

    Write-Host "`nDespliegue completado correctamente." -ForegroundColor Green
} finally {
    Pop-Location
}
