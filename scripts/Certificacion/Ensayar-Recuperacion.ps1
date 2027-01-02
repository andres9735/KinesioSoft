[CmdletBinding()]
param()

. (Join-Path $PSScriptRoot 'Respaldo.Common.ps1')
$restoreRoot='C:\Users\Asus\KinesioSoft-Recuperacion'
$sourcePackage='C:\Users\Asus\KinesioSoft-Respaldos\certificacion\cert-20261130T164232Z-ab10d9bb4f3b439ab91b7e25e4cb74ae'
$sourceFile=Join-Path $sourcePackage 'kinesiosoftcert.sql'
$expectedHash='e6e7dd4a8b12179445ab30a9eb830d55631d12df478cc39600fc2746bacb30cd'
$bin='C:\Program Files\MariaDB 10.11\bin'
$port=3310
$run=$null; $server=$null; $serverPid=0; $adminPassword=$null; $definerPassword=$null
$rootPassword=$null; $clientFile=$null; $initFile=$null; $code=1; $phase='PREPARACION'
$comparison=$null; $sourceBefore=$null; $stopped=$false

function Invoke-RestoreWorker([hashtable]$Payload) {
    $arguments='-n -d extension_dir=C:\xampp\php\ext -d extension=php_pdo_mysql.dll -d display_errors=0 -d log_errors=0 -d zend.exception_ignore_args=1 "'+(Join-Path $PSScriptRoot 'RecuperacionCertificacion.php')+'"'
    $process=New-CertProcess $script:CertPhp $arguments
    $bytes=$null
    try {
        [void]$process.Start()
        $outputTask=$process.StandardOutput.ReadToEndAsync(); $errorTask=$process.StandardError.ReadToEndAsync()
        $bytes=[Text.UTF8Encoding]::new($false,$true).GetBytes(($Payload|ConvertTo-Json -Compress -Depth 8))
        $process.StandardInput.BaseStream.Write($bytes,0,$bytes.Length); $process.StandardInput.Close()
        if(-not $process.WaitForExit(120000)){ $process.Kill(); $process.WaitForExit(); throw 'WORKER_AGOTO_PLAZO' }
        if($errorTask.Result.Length -ne 0){throw 'WORKER_DIAGNOSTICO_RETENIDO'}
        $result=$outputTask.Result|ConvertFrom-Json
        if($process.ExitCode -notin @(0,20) -or -not $result.ok){
            if($result.PSObject.Properties.Name -contains 'differences') {
                Write-CertJson (Join-Path $run 'comparacion-fallida.json') $result
            }
            if($result.PSObject.Properties.Name -contains 'error'){throw $result.error}
            throw 'COMPARACION_NO_SATISFACTORIA'
        }
        return $result
    } finally {
        if($bytes){[Array]::Clear($bytes,0,$bytes.Length)}
        if($Payload.ContainsKey('password')){$Payload.password=$null}
        if($Payload.ContainsKey('definer_password')){$Payload.definer_password=$null}
        $process.Dispose()
    }
}

function Get-RestorePayload([string]$Mode) {
    return @{mode=$Mode;run=$run;port=$port;pid=$serverPid;server_id=$serverId;password=$adminPassword}
}

function Write-RestorePrivateText([string]$Path,[string]$Text) {
    $bytes=[Text.UTF8Encoding]::new($false).GetBytes($Text)
    try {
        $stream=[IO.File]::Open($Path,'CreateNew','Write','None')
        try{$stream.Write($bytes,0,$bytes.Length);$stream.Flush($true)}finally{$stream.Dispose()}
    }finally{[Array]::Clear($bytes,0,$bytes.Length)}
}

function Remove-RestoreSecret([string]$Path) {
    if(-not $Path){return}
    $resolved=[IO.Path]::GetFullPath($Path)
    $allowed=@((Join-Path $run 'bootstrap.sql'),(Join-Path $run 'cliente.cnf'))
    if($resolved -notin $allowed -or -not $resolved.StartsWith($restoreRoot+'\',[StringComparison]::OrdinalIgnoreCase)){throw 'LIMPIEZA_NO_ADMITIDA'}
    Assert-CertNoReparse $resolved
    if(Test-Path -LiteralPath $resolved){
        $stream=[IO.File]::Open($resolved,'Open','Write','None')
        try{$zeros=New-Object byte[] ([int]$stream.Length);$stream.Write($zeros,0,$zeros.Length);$stream.Flush($true)}finally{$stream.Dispose()}
        Remove-Item -LiteralPath $resolved -Force
    }
}

try {
    if((& git -C $script:CertProject branch --show-current) -ne 'feature/gestion-roles-permisos'){throw 'RAMA_NO_ADMITIDA'}
    Assert-CertAcl $sourcePackage
    Assert-CertNoReparse $sourceFile
    if((Get-Item -LiteralPath $sourceFile).Length -ne 134037 -or (Get-FileHash -LiteralPath $sourceFile -Algorithm SHA256).Hash -ne $expectedHash){throw 'RESPALDO_DISTINTO'}
    $audit=Invoke-RestoreWorker @{mode='audit'}
    $sourceBefore=Get-CimInstance Win32_Service -Filter "Name='MariaDBKinesioSoft'" | Select-Object Name,State,ProcessId,PathName
    if($sourceBefore.State -ne 'Running' -or $sourceBefore.ProcessId -le 0){throw 'SERVICIO_PROTEGIDO_NO_IDENTIFICADO'}
    $originalListener=@(Get-NetTCPConnection -State Listen -LocalPort 3307)
    if($originalListener.Count -ne 1 -or $originalListener[0].OwningProcess -ne $sourceBefore.ProcessId){throw 'PUERTO_PROTEGIDO_NO_IDENTIFICADO'}
    $originalConfig='C:\MariaDB-KinesioSoft\data\my.ini'
    $originalConfigHash=(Get-FileHash -LiteralPath $originalConfig -Algorithm SHA256).Hash
    foreach($tool in @('mariadb-install-db.exe','mysqld.exe','mariadb.exe')){
        if(-not(Test-Path -LiteralPath (Join-Path $bin $tool) -PathType Leaf)){throw 'HERRAMIENTA_NO_DISPONIBLE'}
    }
    $probe=[Net.Sockets.TcpListener]::new([Net.IPAddress]::Loopback,$port)
    try{$probe.Start()}finally{$probe.Stop()}
    if([IO.DriveInfo]::new('C:\').AvailableFreeSpace -lt 2147483648){throw 'ESPACIO_INSUFICIENTE'}
    Assert-CertNoReparse $restoreRoot
    if(Test-Path -LiteralPath $restoreRoot){Assert-CertAcl $restoreRoot}else{New-CertPrivateDirectory $restoreRoot}
    $run=Join-Path $restoreRoot ('ensayo-'+[DateTime]::UtcNow.ToString('yyyyMMddTHHmmssZ')+'-'+[Guid]::NewGuid().ToString('N'))
    New-CertPrivateDirectory $run
    foreach($directory in @('data','logs','tmp')){New-CertPrivateDirectory (Join-Path $run $directory)}
    if(@(Get-ChildItem -LiteralPath (Join-Path $run 'data') -Force).Count -ne 0){throw 'DATADIR_NO_VACIO'}
    $rng=[Security.Cryptography.RandomNumberGenerator]::Create()
    $random=New-Object byte[] 32
    try{
        $rng.GetBytes($random);$adminPassword=[BitConverter]::ToString($random).Replace('-','').ToLowerInvariant()
        $rng.GetBytes($random);$rootPassword=[BitConverter]::ToString($random).Replace('-','').ToLowerInvariant()
        $rng.GetBytes($random);$definerPassword=[BitConverter]::ToString($random).Replace('-','').ToLowerInvariant()
        $rng.GetBytes($random);$serverId=[int]([BitConverter]::ToUInt32($random,0) % 1000000000)+100000
    }finally{[Array]::Clear($random,0,$random.Length);$rng.Dispose()}
    $slashRun=$run.Replace('\','/')
    $template=Join-Path $run 'template.ini'
    $configuration="[mysqld]`r`nbasedir=C:/Program Files/MariaDB 10.11`r`ndatadir=$slashRun/data`r`nport=$port`r`nbind-address=127.0.0.1`r`nskip-name-resolve`r`nserver-id=$serverId`r`ncharacter-set-server=utf8mb4`r`ncollation-server=utf8mb4_unicode_ci`r`ninnodb-page-size=16384`r`ninnodb-buffer-pool-size=64M`r`ninnodb-log-file-size=16M`r`nmax-allowed-packet=16M`r`ntmpdir=$slashRun/tmp`r`nlog-error=$slashRun/logs/server.err`r`npid-file=$slashRun/mysqld.pid`r`nsecure-file-priv=$slashRun/tmp`r`nlocal-infile=0`r`nskip-log-bin`r`nevent-scheduler=OFF`r`n"
    Write-RestorePrivateText $template $configuration
    Write-CertJson (Join-Path $run 'origen-servicio-antes.json') $sourceBefore
    Write-CertJson (Join-Path $run 'auditoria-sql.json') $audit
    $phase='INICIALIZACION'
    $installer=New-CertProcess (Join-Path $bin 'mariadb-install-db.exe') ('--datadir="'+(Join-Path $run 'data')+'" --port=3310 --config="'+$template+'" --silent')
    try{
        [void]$installer.Start();$installer.StandardInput.Close()
        $installerOut=$installer.StandardOutput.ReadToEndAsync();$installerErr=$installer.StandardError.ReadToEndAsync()
        if(-not $installer.WaitForExit(120000)){$installer.Kill();$installer.WaitForExit();throw 'INICIALIZACION_AGOTO_PLAZO'}
        Write-CertJson (Join-Path $run 'inicializacion.json') @{exit_code=$installer.ExitCode;stderr_vacio=($installerErr.Result.Length -eq 0);service_option_used=$false}
        if($installer.ExitCode -ne 0 -or $installerErr.Result.Length -ne 0){throw 'INICIALIZACION_FALLIDA'}
    }finally{$installer.Dispose()}
    $config=Join-Path $run 'data/my.ini'
    if(-not(Test-Path -LiteralPath $config)){throw 'CONFIGURACION_NO_GENERADA'}
    # Configuración propia en argumentos: no lee my.ini global ni instala servicio.
    $initFile=Join-Path $run 'bootstrap.sql'
    Write-RestorePrivateText $initFile ("ALTER USER 'root'@'localhost' IDENTIFIED BY '$rootPassword';`nCREATE OR REPLACE USER 'root'@'127.0.0.1' IDENTIFIED BY '$rootPassword';`nGRANT ALL PRIVILEGES ON *.* TO 'root'@'127.0.0.1' WITH GRANT OPTION;`nCREATE USER 'restorecert'@'127.0.0.1' IDENTIFIED BY '$adminPassword';`nGRANT ALL PRIVILEGES ON *.* TO 'restorecert'@'127.0.0.1' WITH GRANT OPTION;`n")
    $rootPassword=$null
    $phase='ARRANQUE'
    $server=New-CertProcess (Join-Path $bin 'mysqld.exe') ('--defaults-file="'+$config+'" --init-file="'+$initFile+'"')
    [void]$server.Start();$server.StandardInput.Close()
    $serverOutput=$server.StandardOutput.ReadToEndAsync();$serverError=$server.StandardError.ReadToEndAsync()
    $serverPid=$server.Id
    $deadline=[DateTime]::UtcNow.AddSeconds(45)
    $ready=$false
    while([DateTime]::UtcNow -lt $deadline){
        if($server.HasExited){throw 'SERVIDOR_TEMPORAL_TERMINO'}
        if(Test-Path -LiteralPath (Join-Path $run 'mysqld.pid')){
            $listener=@(Get-NetTCPConnection -State Listen -LocalPort $port -ErrorAction SilentlyContinue)
            $log=Join-Path $run 'logs/server.err'
            $startupReady=$false
            if(Test-Path -LiteralPath $log){
                # El servidor mantiene un escritor abierto: compartir lectura Y escritura.
                $logStream=[IO.File]::Open($log,'Open','Read','ReadWrite')
                $logReader=[IO.StreamReader]::new($logStream)
                try{$startupReady=$logReader.ReadToEnd().Contains('ready for connections')}finally{$logReader.Dispose()}
            }
            if($startupReady -and $listener.Count -eq 1 -and $listener[0].LocalAddress -eq '127.0.0.1' -and $listener[0].OwningProcess -eq $serverPid){$ready=$true;break}
        }
        Start-Sleep -Milliseconds 200
    }
    if(-not $ready){throw 'SERVIDOR_TEMPORAL_NO_LISTO'}
    $phase='IDENTIDAD_Y_DESTINO_VACIO'
    $payload=Get-RestorePayload 'prepare';$payload.definer_password=$definerPassword
    $prepared=Invoke-RestoreWorker $payload
    $definerPassword=$null
    Write-CertJson (Join-Path $run 'destino-antes.json') $prepared
    Remove-RestoreSecret $initFile;$initFile=$null
    $clientFile=Join-Path $run 'cliente.cnf'
    Write-RestorePrivateText $clientFile ("[client]`r`nuser=restorecert`r`npassword=`"$adminPassword`"`r`nhost=127.0.0.1`r`nport=3310`r`nprotocol=tcp`r`n")
    if((Get-FileHash -LiteralPath $sourceFile -Algorithm SHA256).Hash -ne $expectedHash){throw 'RESPALDO_CAMBIO_ANTES_IMPORTAR'}
    $phase='IMPORTACION_UNICA'
    $client=New-CertProcess (Join-Path $bin 'mariadb.exe') ('--defaults-file="'+$clientFile+'" --protocol=tcp --host=127.0.0.1 --port=3310 --user=restorecert --database=kinesiosoftcert --default-character-set=utf8mb4 --binary-mode --local-infile=0 --skip-reconnect --show-warnings')
    try{
        [void]$client.Start();$clientOutput=$client.StandardOutput.ReadToEndAsync();$clientError=$client.StandardError.ReadToEndAsync()
        $sourceStream=[IO.File]::Open($sourceFile,'Open','Read','Read')
        try{$sourceStream.CopyTo($client.StandardInput.BaseStream)}finally{$sourceStream.Dispose();$client.StandardInput.Close()}
        if(-not $client.WaitForExit(120000)){$client.Kill();$client.WaitForExit();throw 'IMPORTACION_AGOTO_PLAZO'}
        Write-CertJson (Join-Path $run 'importacion.json') @{exit_code=$client.ExitCode;stdout_vacio=($clientOutput.Result.Length -eq 0);stderr_vacio=($clientError.Result.Length -eq 0);force=$false;attempts=1}
        if($client.ExitCode -ne 0 -or $clientOutput.Result.Length -ne 0 -or $clientError.Result.Length -ne 0){throw 'IMPORTACION_CON_ERRORES_O_ADVERTENCIAS'}
    }finally{$client.Dispose()}
    Remove-RestoreSecret $clientFile;$clientFile=$null
    $phase='COMPARACION'
    $comparison=Invoke-RestoreWorker (Get-RestorePayload 'compare')
    Write-CertJson (Join-Path $run 'comparacion.json') $comparison
    $phase='FINALIZACION'
    $code=0
}catch{
    $message=$_.Exception.Message
    $safe=if($message -match '^[A-Z][A-Z0-9_]+$'){$message}else{'FALLO_RETENIDO_POR_SEGURIDAD'}
    if($run){Write-CertJson (Join-Path $run 'FALLIDO.json') @{phase=$phase;error=$safe;exception_type=$_.Exception.GetType().FullName;hresult=$_.Exception.HResult;restoration_attempted=($phase -in @('IMPORTACION_UNICA','COMPARACION','FINALIZACION'))}}
    [Console]::Error.WriteLine('Ensayo detenido sin reintento. Fase: '+$phase+'. Codigo: '+$safe)
}finally{
    if($server -and -not $server.HasExited){
        try{
            [void](Invoke-RestoreWorker (Get-RestorePayload 'shutdown'))
            if(-not $server.WaitForExit(30000)){throw 'CIERRE_AGOTO_PLAZO'}
            $stopped=$true
        }catch{
            # Sólo se puede terminar el proceso exacto creado aquí, nunca un servicio.
            if(-not $server.HasExited -and $server.Id -eq $serverPid -and $serverPid -ne $sourceBefore.ProcessId){$server.Kill();$server.WaitForExit()}
            $stopped=$server.HasExited;$code=1
            [Console]::Error.WriteLine('El cierre limpio no se acredito; se detuvo exclusivamente el proceso temporal creado.')
        }
    }elseif($server){$stopped=$server.HasExited}
    foreach($secret in @($initFile,$clientFile)){
        try{Remove-RestoreSecret $secret}catch{$code=1;[Console]::Error.WriteLine('No se acredito la retirada de un secreto temporal protegido.')}
    }
    if($run){
        $sourceAfter=Get-CimInstance Win32_Service -Filter "Name='MariaDBKinesioSoft'" | Select-Object Name,State,ProcessId,PathName
        $protectedListener=@(Get-NetTCPConnection -State Listen -LocalPort 3307 -ErrorAction SilentlyContinue)
        $temporaryListener=@(Get-NetTCPConnection -State Listen -LocalPort 3310 -ErrorAction SilentlyContinue)
        $protectedUnchanged=($sourceAfter.State -eq 'Running' -and $sourceAfter.ProcessId -eq $sourceBefore.ProcessId -and $sourceAfter.PathName -eq $sourceBefore.PathName -and $protectedListener.Count -eq 1 -and $protectedListener[0].OwningProcess -eq $sourceBefore.ProcessId -and (Get-FileHash -LiteralPath $originalConfig -Algorithm SHA256).Hash -eq $originalConfigHash)
        $originalHashUnchanged=((Get-FileHash -LiteralPath $sourceFile -Algorithm SHA256).Hash -eq $expectedHash)
        if(-not $protectedUnchanged -or -not $originalHashUnchanged -or $temporaryListener.Count -ne 0 -or -not $stopped){$code=1}
        $report=@{ok=($code -eq 0);classification=if($code -eq 0){'RECUPERACION_VERIFICADA'}elseif($phase -in @('IMPORTACION_UNICA','COMPARACION','FINALIZACION')){'RECUPERACION_FALLIDA'}else{'RECUPERACION_NO_EJECUTADA'};utc=[DateTime]::UtcNow.ToString('o');run=$run;port=3310;pid=$serverPid;server_stopped=$stopped;protected_service_unchanged=$protectedUnchanged;original_backup_unchanged=$originalHashUnchanged;original_database_connections=0;temporary_listener_remaining=$temporaryListener.Count;datadir=(Join-Path $run 'data');restoration_attempts=if($phase -in @('IMPORTACION_UNICA','COMPARACION','FINALIZACION')){1}else{0};tables=if($comparison){$comparison.tables}else{0};rows=if($comparison){$comparison.rows}else{0}}
        Write-CertJson (Join-Path $run 'resultado.json') $report
        $report|ConvertTo-Json -Depth 5
    }
    if($server){$server.Dispose()}
    $adminPassword=$null;$definerPassword=$null;$rootPassword=$null
}
exit $code
