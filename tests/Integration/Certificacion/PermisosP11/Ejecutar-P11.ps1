#Requires -Version 7.0
[CmdletBinding()]
param(
    [ValidateSet('altas-duplicadas', 'asignacion-primero', 'baja-primero')]
    [string[]]$Caso = @('altas-duplicadas', 'asignacion-primero', 'baja-primero')
)
$ErrorActionPreference = 'Stop'
. (Join-Path $PSScriptRoot '../Support/InstanciaDescartable.ps1')
$resultado = Invoke-InstanciaDescartable -Perfil P11 -Caso $Caso -Etapa campania
exit $resultado.ExitCode
