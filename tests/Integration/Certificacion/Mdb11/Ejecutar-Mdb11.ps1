#Requires -Version 7.0
[CmdletBinding(DefaultParameterSetName = 'offline')]
param(
    [Parameter(Mandatory)] [ValidateSet('000001', '000002', 'parcial')] [string]$Caso,
    [Parameter(Mandatory, ParameterSetName = 'offline')] [switch]$ValidarOffline,
    [Parameter(Mandatory, ParameterSetName = 'fisico')] [switch]$AutorizarDdlDescartable
)
$ErrorActionPreference = 'Stop'

if ($ValidarOffline) {
    & 'C:\xampp\php\php.exe' -n (Join-Path $PSScriptRoot 'ejecutar.php') validar $Caso
    exit $LASTEXITCODE
}
if (-not $AutorizarDdlDescartable) { throw 'DDL_NO_AUTORIZADO' }

. (Join-Path $PSScriptRoot '../Support/InstanciaDescartable.ps1')
$resultado = Invoke-InstanciaDescartable -Perfil MDB11 -Caso $Caso -Etapa campania -AutorizarDdlDescartable
if ($resultado.ExitCode -ne 0 -or $Caso -cne 'parcial') { exit $resultado.ExitCode }

$parcial = Get-Content -LiteralPath (Join-Path $resultado.Evidencia 'resultado.json') -Raw | ConvertFrom-Json
if ($parcial.estado -cne 'DDL_PARCIAL_DETECTADO' -or $parcial.huella_previa -cnotmatch '\A[0-9a-f]{64}\z') {
    throw 'EVIDENCIA_PARCIAL_INCOMPLETA'
}
$recuperacion = Invoke-InstanciaDescartable -Perfil MDB11 -Caso parcial -Etapa recuperar `
    -HuellaPrevia $parcial.huella_previa -AutorizarDdlDescartable
@{ copia_fallida = $resultado.Evidencia; copia_recuperada = $recuperacion.Evidencia; salida = $recuperacion.ExitCode } |
    ConvertTo-Json | Set-Content -LiteralPath (Join-Path $resultado.Evidencia 'recuperacion.json') -Encoding utf8
exit $recuperacion.ExitCode
