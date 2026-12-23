[CmdletBinding()]
param([switch]$SoloPreflight, [switch]$VentanaSinDdlConfirmada,
    [ValidateSet('A','B','C')][string]$EstadoEsquema='A',
    [string]$InventarioRoles,[ValidatePattern('^[0-9a-fA-F]{64}$')][string]$Sha256Roles,
    [string]$EvidenciaAdministrativa,
    [ValidatePattern('^[0-9a-fA-F]{64}$')][string]$Sha256Evidencia)

. (Join-Path $PSScriptRoot 'Respaldo.Common.ps1')
$credential = $null
$credentialFile = $null
$credentialDirectory = $null
$package = $null
$dumpProcess = $null
$administrativeEvidence = $null
$evidenceHash = $null
$evidenceBytes = $null
$exitCode = 1
try {
    if ([bool]$EvidenciaAdministrativa -ne [bool]$Sha256Evidencia) { throw 'EVIDENCIA_REQUIERE_ARCHIVO_Y_SHA256' }
    if ($EvidenciaAdministrativa) {
        $evidencePath = [IO.Path]::GetFullPath($EvidenciaAdministrativa)
        Assert-CertNoReparse $evidencePath
        $evidenceBytes = [IO.File]::ReadAllBytes($evidencePath)
        if ($evidenceBytes.Length -gt 65536) { throw 'EVIDENCIA_DEMASIADO_GRANDE' }
        $hasher = [Security.Cryptography.SHA256]::Create()
        try { $evidenceHash = [BitConverter]::ToString($hasher.ComputeHash($evidenceBytes)).Replace('-','').ToLowerInvariant() } finally { $hasher.Dispose() }
        if ($evidenceHash -ne $Sha256Evidencia) { throw 'EVIDENCIA_ALTERADA' }
        $administrativeEvidence = [Text.UTF8Encoding]::new($false,$true).GetString($evidenceBytes) | ConvertFrom-Json
    }
    $expectedRoles=$null
    if([bool]$InventarioRoles -ne [bool]$Sha256Roles){throw 'ROLES_REQUIERE_ARCHIVO_Y_SHA256'}
    if($InventarioRoles){
        Assert-CertNoReparse $InventarioRoles
        if((Get-Item -LiteralPath $InventarioRoles).Length -gt 65536 -or (Get-FileHash -LiteralPath $InventarioRoles -Algorithm SHA256).Hash -ne $Sha256Roles){throw 'INVENTARIO_ROLES_ALTERADO'}
        $expectedRoles=@(Get-Content -LiteralPath $InventarioRoles -Raw -Encoding UTF8 | ConvertFrom-Json)
    }
    $branch = (& git -C $script:CertProject branch --show-current)
    if ($LASTEXITCODE -ne 0 -or $branch -ne 'feature/gestion-roles-permisos') { throw 'RAMA_NO_ADMITIDA' }
    $head = (& git -C $script:CertProject rev-parse HEAD)
    if ($LASTEXITCODE -ne 0) { throw 'GIT_NO_DISPONIBLE' }
    $status = @(& git -C $script:CertProject status --porcelain=v1)
    $stash = @(& git -C $script:CertProject stash list --format='%H %gd')
    $index = Get-FileHash -LiteralPath (Join-Path $script:CertProject '.git/index') -Algorithm SHA256
    if (-not (Test-Path -LiteralPath $script:CertDump -PathType Leaf)) { throw 'DUMP_NO_DISPONIBLE' }
    $version = (& $script:CertDump --no-defaults --version | Out-String).Trim()
    if ($LASTEXITCODE -ne 0 -or $version -notmatch 'Distrib 10\.11\.19-MariaDB') { throw 'VERSION_DUMP_NO_ADMITIDA' }
    $credential = Get-CertCredential
    $preflight = Invoke-CertWorker @{mode='preflight'; password=$credential.GetNetworkCredential().Password;evidence=$administrativeEvidence;evidence_sha256=$evidenceHash;expected_state=$EstadoEsquema;expected_roles=$expectedRoles}
    [pscustomobject]@{fase='PREFLIGHT'; ok=$preflight.ok; problemas=@($preflight.issues); error_eventos=$preflight.event_error;
        tablas=@($preflight.tables).Count; triggers=@($preflight.triggers).Count; migraciones=@($preflight.migrations).Count;
        vistas=@($preflight.views).Count; evidencia_sha256=$evidenceHash;
        cuenta=$preflight.identity.account; destino='127.0.0.1:3307/kinesiosoftcert'; herramienta=$version} | ConvertTo-Json -Depth 5
    if (-not $preflight.ok) { $exitCode=20; throw 'PREFLIGHT_BLOQUEADO_SIN_VOLCADO' }
    if ($SoloPreflight) { $exitCode=0; return }
    if (-not $VentanaSinDdlConfirmada) { throw 'REQUIERE_VENTANA_SIN_DDL_CONFIRMADA' }
    Assert-CertNoReparse $script:CertBackupRoot
    $dataDirectory = [IO.Path]::GetFullPath($preflight.identity.datadir)
    foreach ($forbidden in @($script:CertProject, $dataDirectory, $env:OneDrive, $env:OneDriveConsumer, $env:OneDriveCommercial, $env:PUBLIC)) {
        if ($forbidden -and $script:CertBackupRoot.StartsWith([IO.Path]::GetFullPath($forbidden).TrimEnd('\')+'\', [StringComparison]::OrdinalIgnoreCase)) {
            throw 'DIRECTORIO_RESPALDO_NO_ADMITIDO'
        }
    }
    $estimated = [long](($preflight.tables | Measure-Object -Property bytes -Sum).Sum)
    $drive = [IO.DriveInfo]::new([IO.Path]::GetPathRoot($script:CertBackupRoot))
    if ($drive.AvailableFreeSpace -lt [Math]::Max(1073741824, $estimated * 10)) { throw 'ESPACIO_INSUFICIENTE' }
    # Todo lo anterior se completa antes de crear cualquier archivo de respaldo.
    $parent = Split-Path -Parent $script:CertBackupRoot
    if (-not (Test-Path -LiteralPath $parent)) { New-CertPrivateDirectory $parent } else { Assert-CertAcl $parent }
    if (-not (Test-Path -LiteralPath $script:CertBackupRoot)) { New-CertPrivateDirectory $script:CertBackupRoot } else { Assert-CertAcl $script:CertBackupRoot }
    $backupId = 'cert-' + [DateTime]::UtcNow.ToString('yyyyMMddTHHmmssZ') + '-' + [Guid]::NewGuid().ToString('N')
    $package = Join-Path $script:CertBackupRoot $backupId
    New-CertPrivateDirectory $package
    $before = Invoke-CertWorker @{mode='snapshot'; password=$credential.GetNetworkCredential().Password;evidence=$administrativeEvidence;evidence_sha256=$evidenceHash;expected_state=$EstadoEsquema;expected_roles=$expectedRoles}
    if (-not $before.ok) { throw 'SNAPSHOT_PREVIO_BLOQUEADO' }
    $beforeFile = Join-Path $package 'inventario-antes.json'
    Write-CertJson $beforeFile $before
    if ($evidenceBytes) {
        $evidenceStream = [IO.File]::Open((Join-Path $package 'evidencia-administrativa.json'),'CreateNew','Write','None')
        try { $evidenceStream.Write($evidenceBytes,0,$evidenceBytes.Length);$evidenceStream.Flush($true) } finally { $evidenceStream.Dispose() }
    }
    Write-CertJson (Join-Path $package 'git-antes.json') @{branch=$branch;head=$head;status=$status;stash=$stash;index_sha256=$index.Hash}
    $credentialDirectory = Join-Path $script:CertBackupRoot ('.cred-' + [Guid]::NewGuid().ToString('N'))
    New-CertPrivateDirectory $credentialDirectory
    $credentialFile = Join-Path $credentialDirectory 'cliente.cnf'
    $password = $credential.GetNetworkCredential().Password
    if ($password -match '[\x00-\x1f\x7f]') { throw 'CREDENCIAL_NO_REPRESENTABLE' }
    $escaped = $password.Replace('\','\\').Replace('"','\"')
    $optionBytes = [Text.UTF8Encoding]::new($false).GetBytes("[client]`r`nuser=kscertmig`r`npassword=`"$escaped`"`r`nhost=127.0.0.1`r`nport=3307`r`nprotocol=tcp`r`n")
    try {
        $optionStream = [IO.File]::Open($credentialFile, 'CreateNew', 'Write', 'None')
        try { $optionStream.Write($optionBytes,0,$optionBytes.Length); $optionStream.Flush($true) } finally { $optionStream.Dispose() }
    } finally {
        [Array]::Clear($optionBytes,0,$optionBytes.Length)
        $password=$null; $escaped=$null
    }
    $dumpFile = Join-Path $package 'kinesiosoftcert.sql'
    # --defaults-file es la primera opcion: excluye archivos de opciones ajenos.
    # No --databases/USE, DROP, locks globales, logs, eventos/rutinas invisibles o force.
    $arguments = '--defaults-file="'+$credentialFile+'" --protocol=tcp --host=127.0.0.1 --port=3307 --user=kscertmig --default-character-set=utf8mb4 --single-transaction --quick --hex-blob --triggers --skip-events --skip-routines --no-tablespaces --skip-lock-tables --skip-add-locks --skip-add-drop-table --skip-disable-keys --skip-comments --skip-extended-insert --complete-insert --result-file="'+$dumpFile+'" kinesiosoftcert'
    $dumpProcess = New-CertProcess $script:CertDump $arguments
    [void]$dumpProcess.Start()
    $dumpProcess.StandardInput.Close()
    $outTask=$dumpProcess.StandardOutput.ReadToEndAsync()
    $errTask=$dumpProcess.StandardError.ReadToEndAsync()
    if (-not $dumpProcess.WaitForExit(300000)) { $dumpProcess.Kill(); $dumpProcess.WaitForExit(); throw 'DUMP_AGOTO_PLAZO' }
    # No se conservan stdout/stderr crudos: podrian contener datos o secretos.
    Write-CertJson (Join-Path $package 'proceso.json') @{exit_code=$dumpProcess.ExitCode;stdout_vacio=($outTask.Result.Length -eq 0);stderr_vacio=($errTask.Result.Length -eq 0)}
    if ($dumpProcess.ExitCode -ne 0 -or $outTask.Result.Length -ne 0 -or $errTask.Result.Length -ne 0) { throw 'DUMP_FALLIDO_O_CON_DIAGNOSTICOS' }
    Remove-CertCredentialFile $credentialFile $credentialDirectory
    $credentialFile=$null; $credentialDirectory=$null
    $verification = Invoke-CertWorker @{mode='verify';dump=$dumpFile;inventory=$beforeFile}
    $after = Invoke-CertWorker @{mode='snapshot';password=$credential.GetNetworkCredential().Password;evidence=$administrativeEvidence;evidence_sha256=$evidenceHash;expected_state=$EstadoEsquema;expected_roles=$expectedRoles}
    if (-not $after.ok -or ($before.logical | ConvertTo-Json -Depth 64 -Compress) -cne ($after.logical | ConvertTo-Json -Depth 64 -Compress) -or
        ($before.definitions | ConvertTo-Json -Depth 64 -Compress) -cne ($after.definitions | ConvertTo-Json -Depth 64 -Compress) -or
        ($before.marker | ConvertTo-Json -Compress) -cne ($after.marker | ConvertTo-Json -Compress)) { throw 'ESTADO_ANTES_DESPUES_DIFERENTE' }
    Write-CertJson (Join-Path $package 'inventario-despues.json') $after
    $manifest = @{id=$backupId;utc=[DateTime]::UtcNow.ToString('o');instance='127.0.0.1:3307';schema='kinesiosoftcert';
        server=$before.identity.version;tool=$version;tables=@($before.tables).Count;triggers=@($before.triggers).Count;
        migrations=@($before.migrations).Count;file='kinesiosoftcert.sql';bytes=$verification.bytes;sha256=$verification.sha256;
        generated=$true;verified=$verification.ok;recovery_verified=$false;restoration='PENDIENTE';
        warnings=@('Restauracion no realizada.','Dos triggers conservan DEFINER historico.','ACL no equivale a cifrado ni copia externa.','Inspeccion SQL no autoriza importacion.');
        inventory_sha256=(Get-FileHash -LiteralPath $beforeFile -Algorithm SHA256).Hash}
    $manifest.administrative_evidence_sha256=$evidenceHash
    $manifest.absence_basis=$before.absence_basis
    Write-CertJson (Join-Path $package 'manifiesto.json') $manifest
    [pscustomobject]@{estado='RESPALDO_VERIFICADO';paquete=$package;bytes=$verification.bytes;sha256=$verification.sha256;restauracion='PENDIENTE'} | ConvertTo-Json
    $exitCode=0
} catch {
    if ($package) { Write-CertJson (Join-Path $package 'FALLIDO.json') @{utc=[DateTime]::UtcNow.ToString('o');estado='NO_VERIFICADO';restauracion='NO_INTENTADA';diagnostico='Operacion detenida; conservar paquete parcial y revisar sin reintento automatico.'} }
    [Console]::Error.WriteLine('Respaldo detenido. No se usa otra cuenta/destino ni se reintenta. No se publican excepciones o diagnosticos sensibles.')
} finally {
    if ($dumpProcess) { $dumpProcess.Dispose() }
    if ($credentialFile) {
        try { Remove-CertCredentialFile $credentialFile $credentialDirectory } catch { $exitCode=22; [Console]::Error.WriteLine('ATENCION: no se pudo retirar el archivo temporal protegido de credenciales.') }
    }
    $credential=$null
}
exit $exitCode
