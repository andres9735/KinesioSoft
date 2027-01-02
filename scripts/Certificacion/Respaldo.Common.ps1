Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'
$script:CertProject = [IO.Path]::GetFullPath((Join-Path $PSScriptRoot '../..'))
$script:CertPhp = 'C:\xampp\php\php.exe'
$script:CertDump = 'C:\Program Files\MariaDB 10.11\bin\mariadb-dump.exe'
$script:CertPrivate = 'C:\Users\Asus\KinesioSoft-Privado\KinesioSoftCert-20261124-191400-9f12095612c64c11a865cabda5ed2112'
$script:CertBackupRoot = 'C:\Users\Asus\KinesioSoft-Respaldos\certificacion'

function Assert-CertNoReparse([string]$Path) {
    $cursor = [IO.Path]::GetFullPath($Path)
    while ($cursor) {
        if ((Test-Path -LiteralPath $cursor) -and ((Get-Item -LiteralPath $cursor -Force).Attributes -band [IO.FileAttributes]::ReparsePoint)) {
            throw 'RUTA_REPARSE_NO_ADMITIDA'
        }
        $cursor = [IO.Path]::GetDirectoryName($cursor)
    }
}

function Assert-CertAcl([string]$Path) {
    Assert-CertNoReparse $Path
    $acl = Get-Acl -LiteralPath $Path
    $allowed = @([Security.Principal.WindowsIdentity]::GetCurrent().User.Value, 'S-1-5-18', 'S-1-5-32-544')
    $rules = @($acl.GetAccessRules($true, $true, [Security.Principal.SecurityIdentifier]))
    if (-not $acl.AreAccessRulesProtected -or $rules.Count -ne 3) { throw 'ACL_NO_ADMITIDA' }
    foreach ($rule in $rules) {
        if ($rule.IdentityReference.Value -notin $allowed -or $rule.AccessControlType -ne 'Allow' -or
            $rule.FileSystemRights -ne 'FullControl') { throw 'ACL_NO_ADMITIDA' }
    }
    if (@($rules.IdentityReference.Value | Select-Object -Unique).Count -ne 3) { throw 'ACL_DUPLICADA' }
}

function New-CertPrivateDirectory([string]$Path) {
    Assert-CertNoReparse $Path
    if (Test-Path -LiteralPath $Path) { throw 'DIRECTORIO_YA_EXISTE' }
    $acl = [Security.AccessControl.DirectorySecurity]::new()
    $acl.SetAccessRuleProtection($true, $false)
    foreach ($sid in @([Security.Principal.WindowsIdentity]::GetCurrent().User.Value, 'S-1-5-18', 'S-1-5-32-544')) {
        $rule = [Security.AccessControl.FileSystemAccessRule]::new(
            [Security.Principal.SecurityIdentifier]::new($sid), 'FullControl', 'ContainerInherit,ObjectInherit', 'None', 'Allow')
        [void]$acl.AddAccessRule($rule)
    }
    [void][IO.Directory]::CreateDirectory($Path, $acl)
    Assert-CertAcl $Path
}

function Get-CertCredential {
    $receipt = Get-Content -LiteralPath (Join-Path $script:CertProject 'storage/framework/testing/kinesiosoftcert-provision-20261124/crear.json') -Raw -Encoding UTF8 | ConvertFrom-Json
    if ($receipt.estado -ne 'PASS' -or $receipt.esquema -ne 'kinesiosoftcert' -or $receipt.puerto -ne 3307 -or
        $receipt.entorno_id -ne 'ad8ba66e-4dd6-45c4-9aa5-aa1861dc6929' -or $receipt.privado -ne $script:CertPrivate) {
        throw 'RECIBO_NO_ADMITIDO'
    }
    Assert-CertAcl $script:CertPrivate
    $path = Join-Path $script:CertPrivate 'kscertmig.clixml'
    Assert-CertNoReparse $path
    $credential = Import-Clixml -LiteralPath $path
    if ($credential -isnot [Management.Automation.PSCredential] -or $credential.UserName -ne 'kscertmig' -or
        $credential.GetNetworkCredential().Password.Length -eq 0) { throw 'CREDENCIAL_NO_ADMITIDA' }
    return $credential
}

function New-CertProcess([string]$File, [string]$Arguments) {
    $start = [Diagnostics.ProcessStartInfo]::new()
    $start.FileName = $File
    $start.Arguments = $Arguments
    $start.WorkingDirectory = $script:CertProject
    $start.UseShellExecute = $false
    $start.CreateNoWindow = $true
    $start.RedirectStandardInput = $true
    $start.RedirectStandardOutput = $true
    $start.RedirectStandardError = $true
    foreach ($key in @($start.EnvironmentVariables.Keys)) {
        if ($key -match '^(MYSQL|MARIADB|PHPRC$|PHP_INI_SCAN_DIR$)') { $start.EnvironmentVariables.Remove($key) }
    }
    $process = [Diagnostics.Process]::new()
    $process.StartInfo = $start
    return $process
}

function Invoke-CertWorker([hashtable]$Payload) {
    $argsText = '-n -d extension_dir=C:\xampp\php\ext -d extension=php_pdo_mysql.dll -d display_errors=0 -d log_errors=0 -d zend.exception_ignore_args=1 "' + (Join-Path $PSScriptRoot 'RespaldoCertificacion.php') + '"'
    $process = New-CertProcess $script:CertPhp $argsText
    $bytes = $null
    try {
        [void]$process.Start()
        $outTask = $process.StandardOutput.ReadToEndAsync()
        $errTask = $process.StandardError.ReadToEndAsync()
        $bytes = [Text.UTF8Encoding]::new($false, $true).GetBytes(($Payload | ConvertTo-Json -Compress -Depth 8))
        $process.StandardInput.BaseStream.Write($bytes, 0, $bytes.Length)
        $process.StandardInput.Close()
        if (-not $process.WaitForExit(120000)) { $process.Kill(); throw 'LECTURA_AGOTO_PLAZO' }
        if ($errTask.Result.Length -ne 0 -or $process.ExitCode -notin @(0,20)) { throw 'LECTURA_O_VERIFICACION_FALLIDA' }
        return ($outTask.Result | ConvertFrom-Json)
    } finally {
        if ($bytes) { [Array]::Clear($bytes, 0, $bytes.Length) }
        if ($Payload.ContainsKey('password')) { $Payload.password = $null }
        $process.Dispose()
    }
}

function Write-CertJson([string]$Path, $Value) {
    $bytes = [Text.UTF8Encoding]::new($false).GetBytes(($Value | ConvertTo-Json -Depth 64))
    $stream = [IO.File]::Open($Path, [IO.FileMode]::CreateNew, [IO.FileAccess]::Write, [IO.FileShare]::None)
    try { $stream.Write($bytes, 0, $bytes.Length); $stream.Flush($true) } finally { $stream.Dispose() }
}

function Remove-CertCredentialFile([string]$Path, [string]$Container) {
    $resolved = [IO.Path]::GetFullPath($Path)
    $expected = [IO.Path]::GetFullPath((Join-Path $Container 'cliente.cnf'))
    if ($resolved -ne $expected -or -not $resolved.StartsWith($script:CertBackupRoot + '\', [StringComparison]::OrdinalIgnoreCase)) {
        throw 'LIMPIEZA_FUERA_DE_ALCANCE'
    }
    Assert-CertNoReparse $resolved
    if (Test-Path -LiteralPath $resolved) {
        $stream = [IO.File]::Open($resolved, 'Open', 'Write', 'None')
        try {
            $zeros = New-Object byte[] ([int]$stream.Length)
            $stream.Write($zeros, 0, $zeros.Length)
            $stream.Flush($true)
        } finally { $stream.Dispose() }
        Remove-Item -LiteralPath $resolved -Force
    }
    # No es borrado recursivo y nunca elimina un respaldo.
    if (Test-Path -LiteralPath $Container) { Remove-Item -LiteralPath $Container }
}
