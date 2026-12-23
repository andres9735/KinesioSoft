[CmdletBinding()]
param()
$ErrorActionPreference='Stop'
$files=@('Respaldo.Common.ps1','Respaldar-Certificacion.ps1','Verificar-Respaldo.ps1','Probar-Procedimiento.ps1')
foreach($file in $files) {
    $tokens=$null; $parseErrors=$null
    [void][Management.Automation.Language.Parser]::ParseFile((Join-Path $PSScriptRoot $file),[ref]$tokens,[ref]$parseErrors)
    if($parseErrors.Count -ne 0) { throw ('Sintaxis PowerShell: '+$file) }
}
foreach($file in @('RespaldoCertificacion.php','Probar-Procedimiento.php')) {
    & 'C:\xampp\php\php.exe' -n -l (Join-Path $PSScriptRoot $file)
    if($LASTEXITCODE -ne 0) { throw 'Sintaxis PHP' }
}
# -n sin extensiones: no existe un driver PDO que pueda conectar a MariaDB.
& 'C:\xampp\php\php.exe' -n (Join-Path $PSScriptRoot 'Probar-Procedimiento.php')
if($LASTEXITCODE -ne 0) { throw 'Regresion local del procedimiento' }
Write-Output 'PASS: sintaxis PowerShell/PHP y comprobaciones locales sin MariaDB.'
