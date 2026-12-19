Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'
$projectDirectory = Split-Path -Parent $PSScriptRoot
Set-Location -LiteralPath $projectDirectory
$driverList = & php -m
if ($driverList -notcontains 'pdo_sqlite') { $env:PHP_INI_SCAN_DIR = Join-Path $PSScriptRoot 'php' }
$localDirectory = Join-Path $projectDirectory '.local'
New-Item -ItemType Directory -Path $localDirectory -Force | Out-Null
$composerFile = Join-Path $localDirectory 'composer.phar'
if (-not (Test-Path -LiteralPath $composerFile)) {
    Invoke-WebRequest -Uri 'https://getcomposer.org/download/2.11.1/composer.phar' -OutFile $composerFile
}
$expectedHash = '6f1b891e1d4927d62740276c540fb490e47689e19e102c49e8da849794882f8c'
if ((Get-FileHash -LiteralPath $composerFile -Algorithm SHA256).Hash.ToLowerInvariant() -ne $expectedHash) { throw 'El archivo de Composer no coincide con la suma oficial.' }
& php $composerFile install --no-interaction
if ($LASTEXITCODE -ne 0) { throw 'No se pudieron instalar las dependencias PHP.' }
if (-not (Test-Path -LiteralPath '.env')) { Copy-Item -LiteralPath '.env.example' -Destination '.env' }
if (-not (Select-String -LiteralPath '.env' -Pattern '^APP_ENV=local\s*$' -Quiet) -or
    -not (Select-String -LiteralPath '.env' -Pattern '^DB_CONNECTION=sqlite\s*$' -Quiet)) {
    throw 'Este preparador está limitado al entorno local con SQLite. Revisa la configuración antes de ejecutar migraciones.'
}
if (-not (Select-String -LiteralPath '.env' -Pattern '^APP_KEY=base64:' -Quiet)) { & php artisan key:generate }
if (-not (Test-Path -LiteralPath 'database/database.sqlite')) { New-Item -ItemType File -Path 'database/database.sqlite' | Out-Null }
& php artisan migrate --seed --force
if ($LASTEXITCODE -ne 0) { throw 'No se pudo preparar la base local.' }
& npm.cmd ci --ignore-scripts
if ($LASTEXITCODE -ne 0) { throw 'No se pudieron instalar las dependencias de interfaz.' }
& npm.cmd run build
if ($LASTEXITCODE -ne 0) { throw 'No se pudo compilar la interfaz.' }
& php artisan rec:admin --generate
Write-Host 'Proyecto preparado. Ejecuta INICIAR.cmd.'
