# Pasa la batería de pruebas contra una base PostgreSQL de pruebas vacía (garageos_test).
# Toma la conexión PostgreSQL de la configuración local del proyecto y cambia SOLO el nombre
# de la base: nunca usa la base de desarrollo ni la de producción.
#
# Uso:
#   powershell -ExecutionPolicy Bypass -File scripts\probar-postgres.ps1
#   powershell -ExecutionPolicy Bypass -File scripts\probar-postgres.ps1 tests/Feature/RouteSweepTest.php
$Argumentos = @($args | Where-Object { $_ -ne '--' })

$ErrorActionPreference = 'Stop'
$raiz = Split-Path -Parent $PSScriptRoot
Push-Location $raiz

$basePruebas = 'garageos_test'

# Lee la conexión pgsql desde Laravel (sin mostrar la clave) y crea la base de pruebas si falta.
$preparar = @'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$config = config('database.connections.pgsql');
if (empty($config['host']) || empty($config['username'])) {
    fwrite(STDERR, "No hay conexion PostgreSQL configurada en el proyecto.\n");
    exit(2);
}

config(['database.connections.pgsql.database' => 'postgres']);
Illuminate\Support\Facades\DB::purge('pgsql');
$existe = Illuminate\Support\Facades\DB::connection('pgsql')
    ->selectOne('select 1 as hay from pg_database where datname = ?', ['garageos_test']);

if (! $existe) {
    Illuminate\Support\Facades\DB::connection('pgsql')->statement('CREATE DATABASE garageos_test');
}

echo json_encode([
    'host' => $config['host'],
    'port' => $config['port'],
    'username' => $config['username'],
    'password' => $config['password'],
]);
'@

$temporal = Join-Path $env:TEMP ('preparar-postgres-' + [Guid]::NewGuid().ToString('N') + '.php')
Set-Content -Path $temporal -Value $preparar -Encoding UTF8
$salida = & php $temporal
$codigoPreparar = $LASTEXITCODE
Remove-Item $temporal -ErrorAction SilentlyContinue
if ($codigoPreparar -ne 0) {
    Pop-Location
    throw 'No se pudo preparar la base de pruebas en PostgreSQL.'
}
$conexion = $salida | ConvertFrom-Json

if ($basePruebas -notmatch 'test$') {
    Pop-Location
    throw 'La base de pruebas debe terminar en test.'
}

$env:DB_CONNECTION = 'pgsql'
$env:DB_HOST = $conexion.host
$env:DB_PORT = "$($conexion.port)"
$env:DB_DATABASE = $basePruebas
$env:DB_USERNAME = $conexion.username
$env:DB_PASSWORD = $conexion.password
$env:DB_URL = ''

if (-not $Argumentos -or $Argumentos.Count -eq 0) {
    $Argumentos = @('--compact')
}

& php artisan test @Argumentos
$codigo = $LASTEXITCODE

Pop-Location
exit $codigo
