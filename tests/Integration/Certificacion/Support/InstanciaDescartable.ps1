function Invoke-LocalProcess([string]$File, [string[]]$Arguments, [string]$InputText = '') {
    $info = [Diagnostics.ProcessStartInfo]::new()
    $info.FileName = $File
    $info.UseShellExecute = $false
    $info.CreateNoWindow = $true
    $info.RedirectStandardInput = $true
    $info.RedirectStandardOutput = $true
    $info.RedirectStandardError = $true
    foreach ($argument in $Arguments) { $info.ArgumentList.Add($argument) }
    $process = [Diagnostics.Process]::Start($info)
    try {
        $stdout = $process.StandardOutput.ReadToEndAsync()
        $stderr = $process.StandardError.ReadToEndAsync()
        if ($InputText.Length) { $process.StandardInput.Write($InputText) }
        $process.StandardInput.Close()
        if (-not $process.WaitForExit(300000)) {
            $process.Kill()
            throw 'PLAZO_PROCESO_LOCAL'
        }
        return @{ ExitCode = $process.ExitCode; Output = $stdout.GetAwaiter().GetResult(); Error = $stderr.GetAwaiter().GetResult() }
    } finally {
        $process.Dispose()
    }
}

function Test-PuertoDescartable {
    return @([Net.NetworkInformation.IPGlobalProperties]::GetIPGlobalProperties().GetActiveTcpListeners() | Where-Object Port -eq 3318).Count -gt 0
}

function New-ClaveDescartable {
    return [Convert]::ToHexString([Security.Cryptography.RandomNumberGenerator]::GetBytes(32)).ToLowerInvariant()
}

function Invoke-InstanciaDescartable {
    [CmdletBinding()]
    param(
        [Parameter(Mandatory)] [ValidateSet('P11', 'MDB11')] [string]$Perfil,
        [Parameter(Mandatory)] [string[]]$Caso,
        [Parameter(Mandatory)] [ValidateSet('campania', 'recuperar')] [string]$Etapa,
        [string]$HuellaPrevia = '',
        [switch]$AutorizarDdlDescartable
    )
    $ErrorActionPreference = 'Stop'
    if ($Perfil -ceq 'P11') {
        if ($Etapa -cne 'campania' -or $HuellaPrevia -ne '') { throw 'ETAPA_P11_NO_AUTORIZADA' }
        $prefijo = 'ksgrp-p11-'
        $base = 'kinesiosoft_crud_p11'
        $runner = Join-Path $PSScriptRoot '../PermisosP11/ejecutar.php'
    } else {
        if (-not $AutorizarDdlDescartable -or $Caso.Count -ne 1 -or $Caso[0] -cnotin @('000001','000002','parcial') -or
            ($Etapa -ceq 'recuperar' -and ($Caso[0] -cne 'parcial' -or $HuellaPrevia -cnotmatch '\A[0-9a-f]{64}\z')) -or
            ($Etapa -ceq 'campania' -and $HuellaPrevia -ne '')) { throw 'ETAPA_MDB11_NO_AUTORIZADA' }
        $prefijo = 'ksgrp-mdb11-'
        $base = 'kinesiosoft_mdb11'
        $runner = Join-Path $PSScriptRoot '../Mdb11/ejecutar.php'
    }
    $bin = 'C:\Program Files\MariaDB 10.11\bin'
    $server = Join-Path $bin 'mariadbd.exe'
    $installer = Join-Path $bin 'mariadb-install-db.exe'
    $php = 'C:\xampp\php\php.exe'
    $phpArgs = @('-n','-d','extension_dir=C:/xampp/php/ext','-d','extension=pdo_mysql','-d','extension=mbstring','-d','extension=openssl','-d','extension=intl','-d','extension=fileinfo', $runner)
    $version = Invoke-LocalProcess $server @('--no-defaults','--version')
    if ($version.ExitCode -ne 0 -or $version.Output -notmatch '\b10\.11\.19-MariaDB\b') { throw 'VERSION_MARIADB_NO_AUTORIZADA' }
    if (Test-PuertoDescartable) { throw 'PUERTO_3318_OCUPADO' }

    $marca = [Guid]::NewGuid().ToString('N')
    $serverId = [Security.Cryptography.RandomNumberGenerator]::GetInt32(100000, 2000000000)
    $temp = (Resolve-Path -LiteralPath (Join-Path $env:LOCALAPPDATA 'Temp')).Path
    $root = Join-Path $temp ($prefijo + $marca)
    $null = New-Item -ItemType Directory -Path $root
    $resolved = (Resolve-Path -LiteralPath $root).Path
    if ($resolved -ne $root -or (Get-Item -LiteralPath $root).Attributes.HasFlag([IO.FileAttributes]::ReparsePoint)) { throw 'DIRECTORIO_NO_AUTORIZADO' }
    $sid = [Security.Principal.WindowsIdentity]::GetCurrent().User
    $acl = [Security.AccessControl.DirectorySecurity]::new()
    $acl.SetOwner($sid)
    $acl.SetAccessRuleProtection($true, $false)
    $acl.AddAccessRule([Security.AccessControl.FileSystemAccessRule]::new($sid, 'FullControl', 'ContainerInherit,ObjectInherit', 'None', 'Allow'))
    Set-Acl -LiteralPath $root -AclObject $acl
    $aclFinal = Get-Acl -LiteralPath $root
    if (-not $aclFinal.AreAccessRulesProtected -or @($aclFinal.GetAccessRules($true, $false, [Security.Principal.SecurityIdentifier])).Count -ne 1) { throw 'ACL_NO_PRIVADA' }

    $data = Join-Path $root 'data'
    $evidencia = Join-Path $root 'evidencia'
    $null = New-Item -ItemType Directory -Path $data,$evidencia,(Join-Path $root 'vistas')
    $claves = if ($Perfil -ceq 'P11') {
        @{ p11_setup = New-ClaveDescartable; p11_worker = New-ClaveDescartable; p11_observer = New-ClaveDescartable }
    } else {
        @{ mdb11_migrador = New-ClaveDescartable; mdb11_lector = New-ClaveDescartable }
    }
    $entrada = @{
        marca = $marca
        raiz = $root.Replace('\', '/')
        server_id = $serverId
        casos = @($Caso)
        base = $base
        puerto = 3318
        etapa = $Etapa
        huella_previa = $HuellaPrevia
        autoriza_ddl = ($Perfil -ceq 'MDB11')
        vence = [DateTimeOffset]::UtcNow.ToUnixTimeSeconds() + 1200
        claves = $claves
        app_key = 'base64:' + [Convert]::ToBase64String([Security.Cryptography.RandomNumberGenerator]::GetBytes(32))
    } | ConvertTo-Json -Compress

    Write-Host "Evidencia $Perfil`: $evidencia"
    $fase = 'inicializar'
    $daemon = $null
    $listener = $false
    $exitCode = 1
    try {
        $init = Invoke-LocalProcess $installer @("--datadir=$data",'--port=3318','--skip-networking','--silent')
        if ($init.ExitCode -ne 0) { throw 'INICIALIZACION_FALLIDA' }
        $fase = 'provisionar-sin-red'
        $scope = [char]96 + $base.Replace('_','\_') + [char]96
        $sql = if ($Perfil -ceq 'P11') {
@"
    DELETE FROM mysql.global_priv;
    FLUSH PRIVILEGES;
    CREATE DATABASE kinesiosoft_crud_p11 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    CREATE TABLE kinesiosoft_crud_p11.ksgrp_p11_guard (id INT PRIMARY KEY, marca CHAR(32) NOT NULL) ENGINE=InnoDB;
    INSERT INTO kinesiosoft_crud_p11.ksgrp_p11_guard VALUES (1,'$marca');
    CREATE USER 'p11_setup'@'127.0.0.1' IDENTIFIED BY '$($claves.p11_setup)';
    CREATE USER 'p11_worker'@'127.0.0.1' IDENTIFIED BY '$($claves.p11_worker)';
    CREATE USER 'p11_observer'@'127.0.0.1' IDENTIFIED BY '$($claves.p11_observer)';
    GRANT SHUTDOWN ON *.* TO 'p11_setup'@'127.0.0.1';
    GRANT ALL PRIVILEGES ON $scope.* TO 'p11_setup'@'127.0.0.1' WITH GRANT OPTION;
    GRANT SELECT ON $scope.* TO 'p11_worker'@'127.0.0.1';
    GRANT SELECT ON $scope.* TO 'p11_observer'@'127.0.0.1';
    GRANT PROCESS ON *.* TO 'p11_observer'@'127.0.0.1';
"@
        } else {
@"
    DELETE FROM mysql.global_priv;
    FLUSH PRIVILEGES;
    CREATE DATABASE kinesiosoft_mdb11 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    CREATE TABLE kinesiosoft_mdb11.ksgrp_mdb11_guard (id INT PRIMARY KEY, marca CHAR(32) NOT NULL) ENGINE=InnoDB;
    INSERT INTO kinesiosoft_mdb11.ksgrp_mdb11_guard VALUES (1,'$marca');
    CREATE USER 'mdb11_migrador'@'127.0.0.1' IDENTIFIED BY '$($claves.mdb11_migrador)';
    CREATE USER 'mdb11_lector'@'127.0.0.1' IDENTIFIED BY '$($claves.mdb11_lector)';
    GRANT SHUTDOWN ON *.* TO 'mdb11_migrador'@'127.0.0.1';
    GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES, TRIGGER ON $scope.* TO 'mdb11_migrador'@'127.0.0.1';
    GRANT SELECT ON $scope.* TO 'mdb11_lector'@'127.0.0.1';
    GRANT PROCESS ON *.* TO 'mdb11_lector'@'127.0.0.1';
"@
        }
        $bootstrap = Invoke-LocalProcess $server @('--no-defaults','--bootstrap','--skip-networking','--skip-log-bin',"--datadir=$data") ($sql + [Environment]::NewLine)
        if ($bootstrap.ExitCode -ne 0) {
            $diagnostico = $bootstrap.Error
            foreach ($key in $claves.Values) { $diagnostico = $diagnostico.Replace($key, '[oculto]') }
            [IO.File]::WriteAllText((Join-Path $evidencia 'provisionamiento-error.txt'), $diagnostico)
            throw 'BOOTSTRAP_FALLIDO'
        }
        $fase = 'listener-propio'
        if (Test-PuertoDescartable) { throw 'PUERTO_3318_OCUPADO' }
        $pidFile = Join-Path $root 'mariadb.pid'
        $argumentos = @('--no-defaults', ('--datadir="' + $data + '"'), ('--pid-file="' + $pidFile + '"'), '--bind-address=127.0.0.1',
            '--port=3318', "--server-id=$serverId", '--skip-log-bin','--event-scheduler=OFF','--skip-name-resolve',
            '--local-infile=0','--general-log=0','--slow-query-log=0','--innodb-buffer-pool-size=64M','--console')
        $opciones = @{
            FilePath = $server; ArgumentList = $argumentos; WindowStyle = 'Hidden'; PassThru = $true
            RedirectStandardOutput = (Join-Path $evidencia 'mariadb-stdout.txt')
            RedirectStandardError = (Join-Path $evidencia 'mariadb-stderr.txt')
        }
        $daemon = Start-Process @opciones
        $deadline = [DateTime]::UtcNow.AddSeconds(25)
        do {
            if ($daemon.HasExited) { throw 'SERVIDOR_DESCARTABLE_NO_INICIO' }
            $linea = & "$env:SystemRoot\System32\netstat.exe" -a -n -o -p TCP | Where-Object { $_ -match "^\s*TCP\s+127\.0\.0\.1:3318\s+0\.0\.0\.0:0\s+\S+\s+$($daemon.Id)\s*$" }
            if ($linea -and (Test-Path -LiteralPath $pidFile) -and (Get-Content -LiteralPath $pidFile -Raw).Trim() -eq [string]$daemon.Id) {
                $listener = $true
                break
            }
            Start-Sleep -Milliseconds 150
        } while ([DateTime]::UtcNow -lt $deadline)
        if (-not $listener) { throw 'LISTENER_NO_VERIFICADO' }

        @{ puerto = 3318; host = '127.0.0.1'; proceso = $daemon.Id; ejecutable = $server; server_id = $serverId; data = $data;
            acl = 'privada, solo SID de ejecucion'; version = '10.11.19-MariaDB' } | ConvertTo-Json | Set-Content -LiteralPath (Join-Path $evidencia 'preflight-windows.json') -Encoding utf8
        $fase = $Etapa
        $ejecucion = Invoke-LocalProcess $php ($phpArgs + @($Etapa)) $entrada
        [IO.File]::WriteAllText((Join-Path $evidencia 'salida.json'), $ejecucion.Output)
        Write-Host $ejecucion.Output.Trim()
        $exitCode = $ejecucion.ExitCode
    } catch {
        Write-Host ("ERROR de instancia descartable en {0}: {1}" -f $fase, $_.Exception.GetType().Name)
        if ($_.Exception.Message -match '^[A-Z0-9_]+$') { Write-Host $_.Exception.Message }
    } finally {
        if ($daemon) {
            $apagado = @{ ExitCode = $null }
            if ($listener -and -not $daemon.HasExited) {
                try {
                    $apagado = Invoke-LocalProcess $php ($phpArgs + @('apagar')) $entrada
                } catch {
                    $apagado = @{ ExitCode = 1 }
                }
            }
            if (-not $daemon.HasExited -and -not $daemon.WaitForExit(10000)) {
                $daemon.Kill()
                $daemon.WaitForExit(10000) | Out-Null
                $exitCode = 1
                Write-Host 'Se detuvo el proceso propio tras no completarse el apagado nativo.'
            }
            @{ proceso = $daemon.Id; cerrado = $daemon.HasExited; puerto_libre = (-not (Test-PuertoDescartable));
                salida_apagado = $apagado.ExitCode } | ConvertTo-Json | Set-Content -LiteralPath (Join-Path $evidencia 'cierre-windows.json') -Encoding utf8
            if (-not $daemon.HasExited -or (Test-PuertoDescartable) -or ($Perfil -ceq 'MDB11' -and $apagado.ExitCode -ne 0)) { $exitCode = 1 }
            $daemon.Dispose()
        }
    }
    [pscustomobject]@{ ExitCode = $exitCode; Evidencia = $evidencia }
}
