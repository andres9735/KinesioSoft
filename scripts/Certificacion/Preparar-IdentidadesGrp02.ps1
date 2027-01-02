[CmdletBinding()]
param(
    [Parameter(Mandatory=$true)][ValidateSet('APLICAR-GRP02-kinesiosoftcert')][string]$Autorizacion,
    [Parameter(Mandatory=$true)][ValidatePattern('^[a-f0-9]{64}$')][string]$Sha256Plan,
    [Parameter(Mandatory=$true)][string]$EvidenciaAdministrativa,
    [Parameter(Mandatory=$true)][ValidatePattern('^[a-f0-9]{64}$')][string]$Sha256Evidencia,
    [switch]$VentanaExclusivaConfirmada,
    [switch]$HistorialConciliado
)
Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'
. (Join-Path $PSScriptRoot 'Respaldo.Common.ps1')
if (-not $VentanaExclusivaConfirmada -or -not $HistorialConciliado) { throw 'VENTANA_E_HISTORIAL_REQUERIDOS' }
$planPath = Join-Path $PSScriptRoot 'AdministracionGrp02/plan.json'
Assert-CertNoReparse $planPath
Assert-CertNoReparse $EvidenciaAdministrativa
if ((Get-FileHash -LiteralPath $planPath -Algorithm SHA256).Hash.ToLowerInvariant() -cne $Sha256Plan -or
    (Get-FileHash -LiteralPath $EvidenciaAdministrativa -Algorithm SHA256).Hash.ToLowerInvariant() -cne $Sha256Evidencia) {
    throw 'HUELLAS_NO_COINCIDEN'
}
# No cambia checkout, índice, stash ni la suciedad autorizada. No exige un árbol limpio.
$branch = (& git -C $script:CertProject branch --show-current | Out-String).Trim()
if ($LASTEXITCODE -ne 0 -or $branch -cne 'feature/gestion-roles-permisos') { throw 'RAMA_NO_ADMITIDA' }
$head = (& git -C $script:CertProject rev-parse HEAD | Out-String).Trim()
if ($LASTEXITCODE -ne 0 -or $head -cne 'c89b820f7aa916470d15855f687a547e7a49b843') { throw 'HEAD_NO_ADMITIDO' }
$gitBefore = @{
    branch=$branch; head=$head
    status=@(& git -C $script:CertProject status --porcelain=v1 --untracked-files=all)
    index=(Get-FileHash -LiteralPath (Join-Path $script:CertProject '.git/index') -Algorithm SHA256).Hash
    stash=@(& git -C $script:CertProject stash list --format='%H')
}
$mig = Get-CertCredential
Assert-CertAcl $script:CertPrivate
$runPath = Join-Path $script:CertPrivate 'kscertrun.clixml'
Assert-CertNoReparse $runPath
$runCredential = Import-Clixml -LiteralPath $runPath
if ($runCredential -isnot [Management.Automation.PSCredential] -or $runCredential.UserName -cne 'kscertrun' -or
    $runCredential.GetNetworkCredential().Password.Length -eq 0) { throw 'CREDENCIAL_EJECUTOR_INVALIDA' }
$directory = Join-Path 'C:\Users\Asus\KinesioSoft-Privado' ('grp02-' + [DateTime]::UtcNow.ToString('yyyyMMddTHHmmssZ') + '-' + [Guid]::NewGuid().ToString('N'))
New-CertPrivateDirectory $directory
Write-CertJson (Join-Path $directory 'git-antes.json') $gitBefore
$worker = Join-Path $PSScriptRoot 'AdministracionGrp02/ejecutar.php'
$arguments = '-n -d extension_dir=C:\xampp\php\ext -d extension=php_pdo_mysql.dll -d extension=php_mbstring.dll -d extension=php_intl.dll -d display_errors=0 -d log_errors=0 -d zend.exception_ignore_args=1 "' + $worker + '" --aplicar'
$process = New-CertProcess $script:CertPhp $arguments
$payload = @{
    authorization=$Autorizacion; plan_sha256=$Sha256Plan; quiet_window=$true; history_reviewed=$true
    administrative_evidence=[IO.Path]::GetFullPath($EvidenciaAdministrativa); evidence_sha256=$Sha256Evidencia
    evidence_directory=$directory; mig_password=$mig.GetNetworkCredential().Password
    run_password=$runCredential.GetNetworkCredential().Password
}
$bytes = $null
$exitCode = 20
try {
    [void]$process.Start()
    $stdout = $process.StandardOutput.ReadToEndAsync()
    $stderr = $process.StandardError.ReadToEndAsync()
    $bytes = [Text.UTF8Encoding]::new($false, $true).GetBytes(($payload | ConvertTo-Json -Compress -Depth 8))
    $process.StandardInput.BaseStream.Write($bytes,0,$bytes.Length)
    $process.StandardInput.Close()
    # Sin matar un proceso durante COMMIT/DDL. Cada lock espera como máximo 10s.
    # El operador conserva la ventana hasta obtener el resultado o investigar una interrupción.
    while (-not $process.WaitForExit(1000)) { }
    $exitCode = $process.ExitCode
    $result = $stdout.Result | ConvertFrom-Json
    Write-CertJson (Join-Path $directory 'resultado.json') $result
    Write-CertJson (Join-Path $directory 'proceso.json') @{
        exit_code=$exitCode; stderr_bytes=[Text.Encoding]::UTF8.GetByteCount($stderr.Result)
        stdout_bytes=[Text.Encoding]::UTF8.GetByteCount($stdout.Result)
    }
    if ($stderr.Result.Length -ne 0 -or $exitCode -ne 0 -or -not $result.ok) {
        $exitCode=20
        Write-Output 'FAIL: detener; no reintentar ni reparar. Revisar evidencias protegidas.'
    } else { Write-Output 'PASS: migracion e identidades preparadas; no certifica las pruebas MariaDB GRP-02.' }
} finally {
    if ($bytes) { [Array]::Clear($bytes,0,$bytes.Length) }
    $payload.mig_password=$null; $payload.run_password=$null
    $mig=$null; $runCredential=$null
    $process.Dispose()
    $gitAfter = @{
        branch=((& git -C $script:CertProject branch --show-current | Out-String).Trim())
        head=((& git -C $script:CertProject rev-parse HEAD | Out-String).Trim())
        status=@(& git -C $script:CertProject status --porcelain=v1 --untracked-files=all)
        index=(Get-FileHash -LiteralPath (Join-Path $script:CertProject '.git/index') -Algorithm SHA256).Hash
        stash=@(& git -C $script:CertProject stash list --format='%H')
    }
    Write-CertJson (Join-Path $directory 'git-despues.json') $gitAfter
    if (($gitBefore | ConvertTo-Json -Compress -Depth 8) -cne ($gitAfter | ConvertTo-Json -Compress -Depth 8)) { $exitCode=20 }
    Write-Output ('Evidencia protegida: '+$directory)
}
exit $exitCode
