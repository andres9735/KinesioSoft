[CmdletBinding()]
param(
    [Parameter(Mandatory=$true,ParameterSetName='Caso')][string]$Caso,
    [Parameter(Mandatory=$true,ParameterSetName='Caso')][string]$Variante,
    [Parameter(Mandatory=$true,ParameterSetName='Metodo')][string]$Archivo,
    [Parameter(Mandatory=$true,ParameterSetName='Metodo')][string]$Metodo,
    [Parameter(ParameterSetName='Metodo')][Nullable[int]]$Dataset,
    [Parameter(Mandatory=$true)][ValidateSet('A','B','C')][string]$EstadoEsquema,
    [string]$InspeccionAdministrativa,
    [ValidatePattern('^[a-fA-F0-9]{64}$')][string]$Sha256Inspeccion,
    [switch]$VentanaSinDdlConfirmada,
    [switch]$AutorizarRolCompartido,
    [switch]$ValidarOffline,
    [switch]$AutorizarEjecucion
)

$ErrorActionPreference='Stop'
$auditCredential=$null
$auditPayload=$null
$auditProcess=$null
$auditBytes=$null
$auditCode=1
try {
    $auditProject=[IO.Path]::GetFullPath((Join-Path $PSScriptRoot '../../..'))
    # Proceso sin php.ini ni PDO MySQL. Antes de DPAPI, Laravel o acceso al servidor.
    $auditSelectionInput=@{estadoEsquema=$EstadoEsquema}
    if($PSCmdlet.ParameterSetName -eq 'Caso') {
        $auditSelectionInput.caso=$Caso
        $auditSelectionInput.variante=$Variante
    } else {
        $auditSelectionInput.archivo=$Archivo
        $auditSelectionInput.metodo=$Metodo
        if($null -ne $Dataset) { $auditSelectionInput.dataset=[int]$Dataset }
    }
    $auditValidation=[Diagnostics.ProcessStartInfo]::new()
    $auditValidation.FileName='C:\xampp\php\php.exe'
    $auditValidation.Arguments='-n -d display_errors=0 -d log_errors=0 -d zend.exception_ignore_args=1 "'+(Join-Path $PSScriptRoot 'seleccionar.php')+'"'
    $auditValidation.WorkingDirectory=$auditProject
    $auditValidation.UseShellExecute=$false
    $auditValidation.CreateNoWindow=$true
    $auditValidation.RedirectStandardInput=$true
    $auditValidation.RedirectStandardOutput=$true
    $auditValidation.RedirectStandardError=$true
    $auditValidator=[Diagnostics.Process]::new()
    try {
        $auditValidator.StartInfo=$auditValidation
        [void]$auditValidator.Start()
        $auditValidatedOut=$auditValidator.StandardOutput.ReadToEndAsync()
        $auditValidatedErr=$auditValidator.StandardError.ReadToEndAsync()
        $auditValidator.StandardInput.Write(($auditSelectionInput | ConvertTo-Json -Compress -Depth 32))
        $auditValidator.StandardInput.Close()
        $auditValidator.WaitForExit()
        if($auditValidator.ExitCode -ne 0 -or -not [string]::IsNullOrWhiteSpace($auditValidatedErr.Result)) { throw 'Seleccion no admitida' }
        $auditPrepared=$auditValidatedOut.Result | ConvertFrom-Json
    } finally { $auditValidator.Dispose() }
    if($ValidarOffline) {
        [Console]::WriteLine(($auditPrepared | ConvertTo-Json -Depth 8))
        exit 0
    }
    if(-not $AutorizarEjecucion -or $auditPrepared.seleccion.estado -ne 'implementado' -or $auditPrepared.seleccion.modalidad -ne 'transaccional') {
        throw 'Requiere autorizacion operacional; protocolos pendientes no habilitados'
    }
    if(-not $VentanaSinDdlConfirmada -or -not $InspeccionAdministrativa -or -not $Sha256Inspeccion){throw 'FALTA_INSPECCION_ADMINISTRATIVA_Y_VENTANA'}
    $auditInspectionPath=[IO.Path]::GetFullPath($InspeccionAdministrativa)
    $auditInspectionRoot=[IO.Path]::GetFullPath((Join-Path $auditProject 'storage/framework/testing/inspeccion-grp')).TrimEnd('\')+'\'
    if(-not $auditInspectionPath.StartsWith($auditInspectionRoot,[StringComparison]::OrdinalIgnoreCase)){throw 'INSPECCION_FUERA_DE_RAIZ'}
    . (Join-Path $auditProject 'scripts/Certificacion/Respaldo.Common.ps1')
    Assert-CertNoReparse $auditInspectionPath
    $auditInspectionBytes=[IO.File]::ReadAllBytes($auditInspectionPath)
    if($auditInspectionBytes.Length -gt 131072 -or (Get-FileHash -LiteralPath $auditInspectionPath -Algorithm SHA256).Hash -ne $Sha256Inspeccion){throw 'INSPECCION_ALTERADA'}
    $auditInspection=[Text.UTF8Encoding]::new($false,$true).GetString($auditInspectionBytes)|ConvertFrom-Json
    # La validación semántica se repite en Contexto antes de crear la aplicación/PDO.
    # Esta comprobación temprana también ocurre sin contraseña ni PDO MySQL.
    $auditValidation.Arguments='-n -d display_errors=0 -d log_errors=0 -d zend.exception_ignore_args=1 "'+(Join-Path $PSScriptRoot 'seleccionar.php')+'"'
    $auditValidator2=[Diagnostics.Process]::new()
    try{
        $auditValidator2.StartInfo=$auditValidation
        [void]$auditValidator2.Start()
        $auditOut2=$auditValidator2.StandardOutput.ReadToEndAsync()
        $auditErr2=$auditValidator2.StandardError.ReadToEndAsync()
        $auditValidator2.StandardInput.Write((@{seleccion=$auditSelectionInput;inspeccion_base64=[Convert]::ToBase64String($auditInspectionBytes);sha256=$Sha256Inspeccion}|ConvertTo-Json -Compress -Depth 8))
        $auditValidator2.StandardInput.Close()
        if(-not $auditValidator2.WaitForExit(10000)){$auditValidator2.Kill();throw 'VALIDACION_AGOTO_PLAZO'}
        if($auditValidator2.ExitCode -ne 0 -or -not [string]::IsNullOrWhiteSpace($auditErr2.Result)){throw 'INSPECCION_NO_VERIFICADA'}
    }finally{$auditValidator2.Dispose()}
    if($auditPrepared.seleccion.caso -eq 'MDB-06' -and -not $AutorizarRolCompartido){throw 'FALTA_AUTORIZACION_ROL_COMPARTIDO'}
    $auditReceiptPath=Join-Path $auditProject 'storage/framework/testing/kinesiosoftcert-provision-20261124/crear.json'
    $auditReceipt=Get-Content -LiteralPath $auditReceiptPath -Raw -Encoding UTF8 | ConvertFrom-Json
    $auditPrivate='C:\Users\Asus\KinesioSoft-Privado\KinesioSoftCert-20261124-191400-9f12095612c64c11a865cabda5ed2112'
    if($auditReceipt.estado -ne 'PASS' -or $auditReceipt.esquema -ne 'kinesiosoftcert' -or $auditReceipt.puerto -ne 3307 -or
       $auditReceipt.entorno_id -ne 'ad8ba66e-4dd6-45c4-9aa5-aa1861dc6929' -or $auditReceipt.privado -ne $auditPrivate) {
        throw 'Recibo de certificacion no valido'
    }
    $auditAcl=Get-Acl -LiteralPath $auditPrivate
    $auditSids=@([Security.Principal.WindowsIdentity]::GetCurrent().User.Value,'S-1-5-18','S-1-5-32-544')
    $auditRules=@($auditAcl.GetAccessRules($true,$true,[Security.Principal.SecurityIdentifier]))
    if(-not $auditAcl.AreAccessRulesProtected -or $auditRules.Count -ne 3 -or
       ((Get-Item -LiteralPath $auditPrivate).Attributes -band [IO.FileAttributes]::ReparsePoint)) { throw 'ACL no verificada' }
    foreach($auditRule in $auditRules) {
        if($auditRule.IdentityReference.Value -notin $auditSids -or $auditRule.AccessControlType -ne 'Allow' -or
           $auditRule.FileSystemRights -ne 'FullControl') { throw 'ACL inesperada' }
    }
    $auditCredential=Import-Clixml -LiteralPath (Join-Path $auditPrivate 'kscertrun.clixml')
    if($auditCredential -isnot [Management.Automation.PSCredential] -or $auditCredential.UserName -ne 'kscertrun') {
        throw 'Identidad DPAPI inesperada'
    }
    if($auditCredential.GetNetworkCredential().Password.Length -eq 0) { throw 'Credencial vacia' }
    $auditPayload=@{proposito='grp-certificacion-individual';usuario='kscertrun';password=$auditCredential.GetNetworkCredential().Password;seleccion=$auditSelectionInput;autorizacionOperativa=$true;inspeccion=$auditInspection;autorizarRolCompartido=[bool]$AutorizarRolCompartido}
    $auditStart=[Diagnostics.ProcessStartInfo]::new()
    $auditStart.FileName='C:\xampp\php\php.exe'
    $auditStart.Arguments='-d display_errors=0 -d log_errors=0 -d zend.exception_ignore_args=1 "'+(Join-Path $PSScriptRoot 'ejecutar.php')+'"'
    $auditStart.WorkingDirectory=$auditProject
    $auditStart.UseShellExecute=$false
    $auditStart.CreateNoWindow=$true
    $auditStart.RedirectStandardInput=$true
    $auditStart.RedirectStandardOutput=$true
    $auditStart.RedirectStandardError=$true
    $auditProcess=[Diagnostics.Process]::new()
    $auditProcess.StartInfo=$auditStart
    [void]$auditProcess.Start()
    $auditOut=$auditProcess.StandardOutput.ReadToEndAsync()
    $auditErr=$auditProcess.StandardError.ReadToEndAsync()
    $auditBytes=[Text.UTF8Encoding]::new($false,$true).GetBytes(($auditPayload | ConvertTo-Json -Compress -Depth 32))
    $auditProcess.StandardInput.BaseStream.Write($auditBytes,0,$auditBytes.Length)
    $auditProcess.StandardInput.Close()
    [Array]::Clear($auditBytes,0,$auditBytes.Length)
    $auditProcess.WaitForExit()
    # Defensa adicional: no publicar ni siquiera una aparicion accidental del secreto.
    $auditText=$auditOut.Result.Replace($auditPayload.password,'[REDACTADO]')
    [Console]::Write($auditText)
    if(-not [string]::IsNullOrWhiteSpace($auditErr.Result)) { [Console]::Error.WriteLine('Certificacion: salida de error retenida para evitar exponer informacion sensible.') }
    $auditCode=$auditProcess.ExitCode
    if(-not [string]::IsNullOrWhiteSpace($auditErr.Result)) { $auditCode=1 }
} catch {
    [Console]::Error.WriteLine('Certificacion bloqueada: seleccion, autorizacion, credencial DPAPI o preflight no validos. No se utiliza otra cuenta o destino.')
} finally {
    if($auditBytes) { [Array]::Clear($auditBytes,0,$auditBytes.Length) }
    if($auditPayload) { $auditPayload.password=$null }
    $auditCredential=$null
    if($auditProcess) { $auditProcess.Dispose() }
}
exit $auditCode
