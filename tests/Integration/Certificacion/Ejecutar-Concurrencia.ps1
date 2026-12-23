[CmdletBinding()]
param(
 [Parameter(Mandatory=$true)][string]$Caso,[Parameter(Mandatory=$true)][string]$Variante,
 [switch]$ValidarOffline,[switch]$PreflightLectura,[switch]$AutorizarCommits,[switch]$VentanaExclusiva,
 [string]$InspeccionAdministrativa,[string]$Sha256Inspeccion,
 [string]$AutorizacionPaquete,[string]$Sha256Autorizacion,[string]$RetirarCorrida
)
. (Join-Path $PSScriptRoot '../../../scripts/Certificacion/Respaldo.Common.ps1')
$conCredential=$null;$conPayload=$null;$conBytes=$null;$conProcess=$null
$conLock=$null
function Invoke-ConSelector($Value){
 $p=New-CertProcess $script:CertPhp ('-n -d display_errors=0 -d log_errors=0 -d zend.exception_ignore_args=1 "'+(Join-Path $PSScriptRoot 'seleccionar-concurrencia.php')+'"')
 try{
  [void]$p.Start();$o=$p.StandardOutput.ReadToEndAsync();$e=$p.StandardError.ReadToEndAsync()
  $p.StandardInput.Write(($Value|ConvertTo-Json -Compress -Depth 32));$p.StandardInput.Close()
  if(-not $p.WaitForExit(15000)){$p.Kill();throw 'SELECTOR_TIMEOUT'}
  if($p.ExitCode -ne 0 -or $e.Result.Length -ne 0){throw 'SELECCION_BLOQUEADA'}
  return ($o.Result|ConvertFrom-Json)
 }finally{$p.Dispose()}
}
try{
 $selection=Invoke-ConSelector @{caso=$Caso;variante=$Variante}
 if($ValidarOffline){$selection|ConvertTo-Json -Depth 20;exit 0}
 if(-not $VentanaExclusiva -or [bool]$PreflightLectura -eq [bool]$AutorizarCommits -or ($RetirarCorrida -and -not $AutorizarCommits)){throw 'REQUIERE_MODO_Y_VENTANA'}
 $id="$Caso/$Variante"
 if($PreflightLectura -and $id -cne $selection.paquete.primera_variante){throw 'PREFLIGHT_SOLO_PRIMERA_VARIANTE'}
 $area=[IO.Path]::GetFullPath((Join-Path $script:CertProject $selection.paquete.area_evidencia))
 Assert-CertAcl $area
 $manifestPath=Join-Path $area 'manifiesto-v4.json'
 Assert-CertNoReparse $manifestPath
 if((Get-FileHash -LiteralPath $manifestPath -Algorithm SHA256).Hash -ne $selection.paquete_sha256){throw 'MANIFIESTO_ALTERADO'}
 Assert-CertNoReparse $InspeccionAdministrativa
 $inspectionPath=[IO.Path]::GetFullPath($InspeccionAdministrativa)
 $inspectionRoot=[IO.Path]::GetFullPath((Join-Path $script:CertProject 'storage/framework/testing/inspeccion-grp')).TrimEnd([char]92)+[char]92
 if(-not $inspectionPath.StartsWith($inspectionRoot,[StringComparison]::OrdinalIgnoreCase) -or
  (Get-Item -LiteralPath $inspectionPath).Length -gt 131072 -or (Get-FileHash -LiteralPath $inspectionPath -Algorithm SHA256).Hash -ne $Sha256Inspeccion){throw 'INSPECCION_ALTERADA'}
 $inspectionBytes=[IO.File]::ReadAllBytes($inspectionPath)
 $validate=@{caso=$Caso;variante=$Variante;inspeccion_base64=[Convert]::ToBase64String($inspectionBytes);sha256=$Sha256Inspeccion}
 $auth=$null
 if($AutorizarCommits){
  Assert-CertNoReparse $AutorizacionPaquete
  $authPath=[IO.Path]::GetFullPath($AutorizacionPaquete)
  if(-not $authPath.StartsWith($area.TrimEnd([char]92)+[char]92,[StringComparison]::OrdinalIgnoreCase) -or
   (Get-Item -LiteralPath $authPath).Length -gt 16384 -or (Get-FileHash -LiteralPath $authPath -Algorithm SHA256).Hash -ne $Sha256Autorizacion){throw 'AUTORIZACION_ALTERADA'}
  $auth=Get-Content -LiteralPath $authPath -Raw -Encoding UTF8|ConvertFrom-Json
  $validate.autorizacion=$auth
 }
 $verified=Invoke-ConSelector $validate
 if($verified.paquete_sha256 -cne $selection.paquete_sha256){throw 'PAQUETE_CAMBIO_DURANTE_VALIDACION'}
 $revisionEsperada=[int]$verified.paquete.baseline_operativo.revision
 $pasaron=@()
 $intentoRetiro=$null
 if($AutorizarCommits){
  $prefix=$verified.paquete_sha256.Substring(0,16)
  $lockPath=Join-Path $area ('candado-'+$prefix+'.lock')
  Assert-CertNoReparse $lockPath
  $conLock=[IO.File]::Open($lockPath,'OpenOrCreate','ReadWrite','None')
  foreach($previous in Get-ChildItem -LiteralPath $area -File -Filter ('intento-'+$prefix+'-*.json')){
   Assert-CertNoReparse $previous.FullName
   $m=Get-Content -LiteralPath $previous.FullName -Raw -Encoding UTF8|ConvertFrom-Json
   $priorId="$($m.caso)/$($m.variante)"
   $name='intento-'+$prefix+'-'+$m.caso.ToLowerInvariant()+'-'+$m.variante+'.json'
   $run=[IO.Path]::GetFullPath($m.directorio)
   Assert-CertNoReparse $run
   if($m.paquete -cne $verified.paquete_sha256 -or $priorId -cnotin @($verified.paquete.variantes) -or
    $previous.Name -cne $name -or [IO.Path]::GetDirectoryName($run) -ne $area -or
    [IO.Path]::GetFileName($run) -cnotmatch '^corrida-[a-f0-9]{32}$'){throw 'INTENTO_NO_VALIDO'}
   if($RetirarCorrida -and $id -ceq $priorId -and [IO.Path]::GetFullPath($RetirarCorrida) -eq $run){
    $intentoRetiro=$run
    continue
   }
   if($priorId -ceq $id){throw 'VARIANTE_YA_INTENTADA'}
   $resultPath=Join-Path $run 'resultado.json'
   $processPath=Join-Path $run 'proceso.json'
   $junitPath=Join-Path $run 'junit.xml'
   foreach($path in @($resultPath,$processPath,$junitPath)){Assert-CertNoReparse $path}
   $result=Get-Content -LiteralPath $resultPath -Raw -Encoding UTF8|ConvertFrom-Json
   $process=Get-Content -LiteralPath $processPath -Raw -Encoding UTF8|ConvertFrom-Json
   if($result.estado -cne 'PASS' -or $result.paquete_sha256 -cne $m.paquete -or $result.caso -cne $m.caso -or
    $result.variante -cne $m.variante -or $process.modo -cne 'caso' -or $process.salida -ne 0 -or $process.stderr_retenido -ne $false -or
    (Get-FileHash -LiteralPath $junitPath -Algorithm SHA256).Hash -ne $result.junit_sha256){throw 'CORRIDA_NO_CONFORME_DETENER_PAQUETE'}
   $pasaron+=$priorId
  }
  if($RetirarCorrida -and -not $intentoRetiro){throw 'RETIRO_DISTINTO_DEL_INTENTO'}
  $validate.pasaron=@($pasaron)
  $verified=Invoke-ConSelector $validate
  $revisionEsperada=$verified.revision_esperada
 }
 if((git branch --show-current) -ne 'feature/gestion-roles-permisos' -or (git rev-parse HEAD) -ne 'bcd2c815684190f9bf4a9f6014c057bd2a18fcda' -or
  (Get-FileHash (Join-Path $script:CertProject '.git/index') -Algorithm SHA256).Hash -ne '5c05f824e0988ff8f9516a38567679d1fa18c229f8f0e841350b50d64c0f371b'){throw 'GIT_DIVERGENTE'}
 $receipt=Get-Content (Join-Path $script:CertProject 'storage/framework/testing/kinesiosoftcert-provision-20261124/crear.json') -Raw -Encoding UTF8|ConvertFrom-Json
 if($receipt.estado -ne 'PASS' -or $receipt.esquema -ne 'kinesiosoftcert' -or $receipt.puerto -ne 3307 -or $receipt.entorno_id -ne 'ad8ba66e-4dd6-45c4-9aa5-aa1861dc6929' -or $receipt.privado -ne $script:CertPrivate){throw 'RECIBO_NO_VALIDO'}
 Assert-CertAcl $script:CertPrivate
 $credentialPath=Join-Path $script:CertPrivate 'kscertrun.clixml';Assert-CertNoReparse $credentialPath
 $conCredential=Import-Clixml -LiteralPath $credentialPath
 if($conCredential -isnot [Management.Automation.PSCredential] -or $conCredential.UserName -ne 'kscertrun' -or $conCredential.GetNetworkCredential().Password.Length -eq 0){throw 'CUENTA_NO_VALIDA'}
 if($RetirarCorrida){
  $dir=$intentoRetiro
 }else{
  $dir=Join-Path $area ('corrida-'+[Guid]::NewGuid().ToString('N'))
  [void][IO.Directory]::CreateDirectory($dir)
 }
 $rng=[Security.Cryptography.RandomNumberGenerator]::Create();$keyBytes=New-Object byte[] 32;$rng.GetBytes($keyBytes);$rng.Dispose()
 $conPayload=@{modo=$(if($PreflightLectura){'preflight'}elseif($RetirarCorrida){'recuperar'}else{'caso'});caso=$Caso;variante=$Variante;password=$conCredential.GetNetworkCredential().Password;
  app_key=('base64:'+[Convert]::ToBase64String($keyBytes));inspeccion=(Get-Content -LiteralPath $inspectionPath -Raw -Encoding UTF8|ConvertFrom-Json);directorio=$dir.Replace([char]92,[char]47)}
 [Array]::Clear($keyBytes,0,$keyBytes.Length)
 if($PreflightLectura){$conPayload.solo_lectura=$true;$conPayload.proposito_lectura='grp-bm3c-preflight-lectura';$conPayload.ventana=$true}
 else{
  $conPayload.autorizacion=$auth
  $conPayload.revision_esperada=$revisionEsperada
  $conPayload.pasaron=@($pasaron)
  $marker='intento-'+$verified.paquete_sha256.Substring(0,16)+'-'+$Caso.ToLowerInvariant()+'-'+$Variante+'.json'
  if(-not $RetirarCorrida){Write-CertJson (Join-Path $area $marker) ([ordered]@{caso=$Caso;variante=$Variante;paquete=$verified.paquete_sha256;autorizacion_sha256=$Sha256Autorizacion;directorio=$dir;utc=[DateTime]::UtcNow.ToString('o')})}
 }
 $conProcess=New-CertProcess $script:CertPhp ('-d display_errors=0 -d log_errors=0 -d zend.exception_ignore_args=1 "'+(Join-Path $PSScriptRoot 'ejecutar-concurrencia.php')+'"')
 [void]$conProcess.Start();$out=$conProcess.StandardOutput.ReadToEndAsync();$err=$conProcess.StandardError.ReadToEndAsync()
 $conBytes=[Text.UTF8Encoding]::new($false,$true).GetBytes(($conPayload|ConvertTo-Json -Compress -Depth 32))
 $conProcess.StandardInput.BaseStream.Write($conBytes,0,$conBytes.Length);$conProcess.StandardInput.Close()
 $conProcess.WaitForExit()
 $text=$out.Result.Replace($conPayload.password,'[REDACTADO]').Replace($conPayload.app_key,'[REDACTADO]')
 $processName=if($RetirarCorrida){'proceso-retiro-'+[Guid]::NewGuid().ToString('N')+'.json'}else{'proceso.json'}
 Write-CertJson (Join-Path $dir $processName) ([ordered]@{salida=$conProcess.ExitCode;stdout=$text;stderr_retenido=($err.Result.Length -ne 0);modo=$conPayload.modo})
 [Console]::WriteLine($text);[Console]::WriteLine('EVIDENCIA: '+$dir)
 if($conProcess.ExitCode -ne 0 -or $err.Result.Length -ne 0){exit 20}
 exit 0
}catch{[Console]::Error.WriteLine('Concurrencia bloqueada: seleccion, autorizacion, cobertura o preflight no validos. Sin fallback.');exit 21}
finally{if($conBytes){[Array]::Clear($conBytes,0,$conBytes.Length)};if($conPayload){$conPayload.password=$null;$conPayload.app_key=$null};$conCredential=$null;if($conProcess){$conProcess.Dispose()};if($conLock){$conLock.Dispose()}}
