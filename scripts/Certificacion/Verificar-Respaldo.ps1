[CmdletBinding()]
param([Parameter(Mandatory=$true)][string]$Paquete)

. (Join-Path $PSScriptRoot 'Respaldo.Common.ps1')
try {
    $package = [IO.Path]::GetFullPath($Paquete).TrimEnd('\')
    if (-not $package.StartsWith($script:CertBackupRoot+'\',[StringComparison]::OrdinalIgnoreCase)) { throw 'RUTA_NO_ADMITIDA' }
    Assert-CertAcl $package
    foreach ($name in @('manifiesto.json','inventario-antes.json','kinesiosoftcert.sql')) { Assert-CertNoReparse (Join-Path $package $name) }
    if (Test-Path -LiteralPath (Join-Path $package 'FALLIDO.json')) { throw 'PAQUETE_FALLIDO' }
    $manifest = Get-Content -LiteralPath (Join-Path $package 'manifiesto.json') -Raw -Encoding UTF8 | ConvertFrom-Json
    if ($manifest.schema -ne 'kinesiosoftcert' -or $manifest.instance -ne '127.0.0.1:3307' -or -not $manifest.verified) { throw 'MANIFIESTO_NO_ADMITIDO' }
    $inventory = Join-Path $package 'inventario-antes.json'
    if ((Get-FileHash -LiteralPath $inventory -Algorithm SHA256).Hash -ne $manifest.inventory_sha256) { throw 'INVENTARIO_ALTERADO' }
    $verified = Invoke-CertWorker @{mode='verify';dump=(Join-Path $package 'kinesiosoftcert.sql');inventory=$inventory}
    if ($verified.sha256 -ne $manifest.sha256 -or $verified.bytes -ne $manifest.bytes) { throw 'RESPALDO_ALTERADO' }
    [pscustomobject]@{estado='RESPALDO_VERIFICADO';bytes=$verified.bytes;sha256=$verified.sha256;restauracion='PENDIENTE';conexion_mariadb=$false} | ConvertTo-Json
    exit 0
} catch {
    [Console]::Error.WriteLine('Verificacion bloqueada. No se imprime contenido ni se intenta restaurar.')
    exit 1
}
