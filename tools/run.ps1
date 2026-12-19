Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'
$projectDirectory = Split-Path -Parent $PSScriptRoot
Set-Location -LiteralPath $projectDirectory
$driverList = & php -m
if ($driverList -notcontains 'pdo_sqlite') {
    $env:PHP_INI_SCAN_DIR = Join-Path $PSScriptRoot 'php'
}
& php @args
exit $LASTEXITCODE
