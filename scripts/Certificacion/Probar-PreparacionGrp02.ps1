[CmdletBinding()]
param()
$ErrorActionPreference='Stop'
foreach ($file in @('Preparar-IdentidadesGrp02.ps1','Probar-PreparacionGrp02.ps1')) {
    $tokens=$null; $parseErrors=$null
    [void][Management.Automation.Language.Parser]::ParseFile((Join-Path $PSScriptRoot $file),[ref]$tokens,[ref]$parseErrors)
    if ($parseErrors.Count -ne 0) { throw ('ERROR_SINTAXIS_POWERSHELL: '+$file) }
}
foreach ($file in @(Get-ChildItem -LiteralPath (Join-Path $PSScriptRoot 'AdministracionGrp02') -Filter '*.php')) {
    & 'C:\xampp\php\php.exe' -n -l $file.FullName
    if ($LASTEXITCODE -ne 0) { throw 'ERROR_SINTAXIS_PHP' }
}
# Único driver permitido: SQLite en memoria; sin PDO MySQL también en compilación DDL.
& 'C:\xampp\php\php.exe' -n -d extension_dir=C:\xampp\php\ext -d extension=php_pdo_sqlite.dll -d extension=php_mbstring.dll -d extension=php_intl.dll (Join-Path $PSScriptRoot 'AdministracionGrp02/Probar.php')
if ($LASTEXITCODE -ne 0) { throw 'ERROR_PRUEBA_LOCAL' }
