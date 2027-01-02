[CmdletBinding()]
param(
 [Parameter(Mandatory=$true)][ValidateSet('A','B','C')][string]$EstadoEsquema,
 [Parameter(Mandatory=$true)][string]$EvidenciaAdministrativa,
 [Parameter(Mandatory=$true)][ValidatePattern('^[a-fA-F0-9]{64}$')][string]$Sha256Evidencia,
 [string]$InventarioRoles,[ValidatePattern('^[a-fA-F0-9]{64}$')][string]$Sha256Roles,
 [switch]$VentanaSinDdlConfirmada,[switch]$AutorizarInspeccion
)
. (Join-Path $PSScriptRoot 'Respaldo.Common.ps1')
$inspectCredential=$null
$inspectProcess=$null
$inspectPayload=$null
$inspectBytes=$null
try {
 if(-not $AutorizarInspeccion -or -not $VentanaSinDdlConfirmada){throw 'REQUIERE_AUTORIZACION_DE_LECTURA_Y_VENTANA'}
 Assert-CertNoReparse $EvidenciaAdministrativa
 if((Get-Item -LiteralPath $EvidenciaAdministrativa).Length -gt 65536 -or (Get-FileHash -LiteralPath $EvidenciaAdministrativa -Algorithm SHA256).Hash -ne $Sha256Evidencia){throw 'EVIDENCIA_ALTERADA'}
 $inspectEvidence=Get-Content -LiteralPath $EvidenciaAdministrativa -Raw -Encoding UTF8 | ConvertFrom-Json
 $inspectRoles=$null
 if([bool]$InventarioRoles -ne [bool]$Sha256Roles){throw 'FALTA_HASH_ROLES'}
 if($InventarioRoles){
  Assert-CertNoReparse $InventarioRoles
  if((Get-Item -LiteralPath $InventarioRoles).Length -gt 65536 -or (Get-FileHash -LiteralPath $InventarioRoles -Algorithm SHA256).Hash -ne $Sha256Roles){throw 'ROLES_ALTERADOS'}
  $inspectDecodedRoles=Get-Content -LiteralPath $InventarioRoles -Raw -Encoding UTF8 | ConvertFrom-Json
  # Windows PowerShell 5.1 conserva el array JSON como un único objeto decorado.
  # Enumerar sus elementos evita serializar {value: [...], Count: n}.
  $inspectRoles=@($inspectDecodedRoles | ForEach-Object { $_ })
 }
 $inspectCredential=Get-CertCredential
 $inspectPayload=@{autorizado=$true;ventana=$true;estado=$EstadoEsquema;password=$inspectCredential.GetNetworkCredential().Password;evidence=$inspectEvidence;evidence_sha256=$Sha256Evidencia.ToLowerInvariant();expected_roles=$inspectRoles}
 $inspectProcess=New-CertProcess $script:CertPhp ('-n -d extension_dir=C:\xampp\php\ext -d extension=php_pdo_mysql.dll -d display_errors=0 -d log_errors=0 -d zend.exception_ignore_args=1 "'+(Join-Path $PSScriptRoot 'Inspeccionar-ObjetosGrp.php')+'"')
 [void]$inspectProcess.Start()
 $inspectOut=$inspectProcess.StandardOutput.ReadToEndAsync()
 $inspectErr=$inspectProcess.StandardError.ReadToEndAsync()
 $inspectBytes=[Text.UTF8Encoding]::new($false,$true).GetBytes(($inspectPayload|ConvertTo-Json -Compress -Depth 32))
 $inspectProcess.StandardInput.BaseStream.Write($inspectBytes,0,$inspectBytes.Length)
 $inspectProcess.StandardInput.Close()
 if(-not $inspectProcess.WaitForExit(30000)){$inspectProcess.Kill();throw 'INSPECCION_AGOTO_PLAZO'}
 if($inspectErr.Result.Length -ne 0){throw 'ERROR_RETENIDO'}
 $inspectResult=$inspectOut.Result.Replace($inspectPayload.password,'[REDACTADO]') | ConvertFrom-Json
 if($inspectProcess.ExitCode -ne 0 -or $inspectResult.estado -ne 'INSPECCION_COMPLETA'){
  [Console]::WriteLine(($inspectResult|ConvertTo-Json -Depth 5 -Compress));exit 20
 }
 $inspectRoot=Join-Path $script:CertProject 'storage/framework/testing/inspeccion-grp'
 Assert-CertNoReparse $inspectRoot
 $inspectRun=Join-Path $inspectRoot ([Guid]::NewGuid().ToString('N'))
 [void][IO.Directory]::CreateDirectory($inspectRun)
 $inspectFile=Join-Path $inspectRun 'objetos.json'
 Write-CertJson $inspectFile $inspectResult.inspeccion
 [pscustomobject]@{estado='INSPECCION_COMPLETA';archivo=$inspectFile;sha256=(Get-FileHash -LiteralPath $inspectFile -Algorithm SHA256).Hash;destino='127.0.0.1:3307/kinesiosoftcert'}|ConvertTo-Json
 exit 0
} catch {
 [Console]::Error.WriteLine('Inspeccion bloqueada: falta autorizacion, cobertura o evidencia vigente. Sin fallback ni escrituras SQL.')
 exit 21
} finally {
 if($inspectBytes){[Array]::Clear($inspectBytes,0,$inspectBytes.Length)}
 if($inspectPayload){$inspectPayload.password=$null}
 $inspectCredential=$null
 if($inspectProcess){$inspectProcess.Dispose()}
}
