[CmdletBinding()]
param(
    [string] $Php = 'C:\xampp\php\php.exe',
    [ValidateSet('herencia_activa', 'identidades_preparadas')]
    [string] $Fase = 'herencia_activa',
    [switch] $MantenerServidor
)

$ErrorActionPreference = 'Stop'
$repo = (Resolve-Path (Join-Path $PSScriptRoot '../..')).Path
$phpPath = (Get-Command $Php -CommandType Application).Source
$phpIni = @('-n', '-d', "extension_dir=$(Join-Path (Split-Path $phpPath) 'ext')",
    '-d', 'extension=pdo_sqlite', '-d', 'extension=mbstring', '-d', 'extension=openssl',
    '-d', 'extension=fileinfo', '-d', 'extension=intl', '-d', 'extension=curl')
$runId = [guid]::NewGuid().ToString('N')
$run = Join-Path $repo "storage/framework/testing/grp-e2e/$runId"
$router = Join-Path $repo 'tests/E2E/grp-servidor.php'
$server = $null
$listener = $null
$previous = @{}

Push-Location -LiteralPath $repo
try {
    $listener = [Net.Sockets.TcpListener]::new([Net.IPAddress]::Loopback, 0)
    $listener.Start()
    $port = $listener.LocalEndpoint.Port
    if ($port -lt 49152) { throw 'El sistema no eligió un puerto dinámico en el rango del arnés.' }
    $listener.Stop()
    $origin = "http://127.0.0.1:$port"
    $nonce = [Convert]::ToHexString([Security.Cryptography.RandomNumberGenerator]::GetBytes(32)).ToLowerInvariant()

    foreach ($directory in @('bootstrap/cache', 'public', 'storage/app/public', 'storage/app/private/documentos_clinicos',
            'storage/framework/sessions', 'storage/framework/views', 'storage/logs')) {
        $null = New-Item -ItemType Directory -Path (Join-Path $run $directory)
    }
    $null = New-Item -ItemType File -Path (Join-Path $run 'aislado.env')

    $vars = @{
        KS_GRP_E2E_ID = $runId
        KS_GRP_E2E_NONCE = $nonce
        KS_GRP_E2E_PORT = [string] $port
        KS_GRP_E2E_PHASE = $Fase
        KS_GRP_E2E_KEY = 'base64:' + [Convert]::ToBase64String([Security.Cryptography.RandomNumberGenerator]::GetBytes(32))
        KS_GRP_E2E_PHP = $phpPath
        KS_GRP_E2E_DESCRIPTOR = Join-Path $run 'corrida.json'
        PLAYWRIGHT_BROWSERS_PATH = Join-Path $repo 'storage/framework/testing/grp-e2e-browsers'
        PHP_CLI_SERVER_WORKERS = $null
    }
    foreach ($name in $vars.Keys) {
        $previous[$name] = [Environment]::GetEnvironmentVariable($name, 'Process')
        if ($null -eq $vars[$name]) {
            Remove-Item -LiteralPath "Env:$name" -ErrorAction SilentlyContinue
        } else {
            [Environment]::SetEnvironmentVariable($name, $vars[$name], 'Process')
        }
    }

    & node scripts/E2E/cache-grp.mjs recuperar
    if ($LASTEXITCODE -ne 0) { throw 'Falló la verificación de la caché aislada.' }
    $cachePlan = Join-Path $run 'cache-plan.json'
    $cache = Get-Content -LiteralPath $cachePlan -Raw | ConvertFrom-Json
    if ($cache.plantilla.estado -eq 'generado') {
        $null = New-Item -ItemType File -Path (Join-Path $run 'semilla.sqlite')
        & $phpPath @phpIni $router preparar
        if ($LASTEXITCODE -ne 0) { throw 'Falló la preparación de la plantilla SQLite de esta fase.' }
    }
    if ($cache.plantilla.estado -eq 'generado' -or $cache.vite.estado -eq 'generado') {
        & node scripts/E2E/cache-grp.mjs publicar
        if ($LASTEXITCODE -ne 0) { throw 'Falló la publicación de la caché aislada.' }
        $cache = Get-Content -LiteralPath $cachePlan -Raw | ConvertFrom-Json
    }

    & $phpPath @phpIni $router credenciales
    if ($LASTEXITCODE -ne 0) { throw 'Falló la preparación de credenciales de la copia descartable.' }
    $fixtures = Get-Content -LiteralPath (Join-Path $run 'fixtures.json') -Raw | ConvertFrom-Json -AsHashtable

    $arguments = $phpIni + @('-S', "127.0.0.1:$port", '-t', (Join-Path $run 'public'), $router)
    $commandLine = ($arguments | ForEach-Object { if ($_ -match '\s') { '"' + $_ + '"' } else { $_ } }) -join ' '
    $server = Start-Process -FilePath $phpPath -ArgumentList $commandLine -WorkingDirectory $repo -WindowStyle Hidden -PassThru `
        -RedirectStandardOutput (Join-Path $run 'servidor.out.log') -RedirectStandardError (Join-Path $run 'servidor.err.log')

    $probe = "$origin/__grp_e2e/preflight"
    $response = $null
    for ($attempt = 0; $attempt -lt 20; $attempt++) {
        if ($server.HasExited) { throw 'El proceso web propio terminó antes del preflight.' }
        try {
            $response = Invoke-WebRequest -Uri $probe -Headers @{ 'X-GRP-E2E-Nonce' = $nonce } -NoProxy -TimeoutSec 15 -SkipHttpErrorCheck
            break
        } catch [System.Net.Http.HttpRequestException] {
            Start-Sleep -Milliseconds 250
        }
    }
    if (!$response -or $response.StatusCode -ne 200) { throw 'El proceso web no acreditó el aislamiento.' }
    $verified = $response.Content | ConvertFrom-Json
    if ($verified.id -cne $runId -or $verified.origin -cne $origin -or ($verified.pdo -join ',') -cne 'sqlite' -or
        $verified.database -cne 'grp.sqlite' -or $verified.environment -cne 'testing' -or $verified.migrations -lt 1 -or
        $verified.phase -cne $Fase -or $verified.syntheticAccounts -ne $fixtures.accounts.Count -or
        $verified.session -cne 'file' -or $verified.cache -cne 'array' -or $verified.mail -cne 'array' -or $verified.queue -cne 'null') {
        throw 'Datos de preflight distintos del contrato de aislamiento.'
    }
    $denied = Invoke-WebRequest -Uri $probe -NoProxy -TimeoutSec 3 -SkipHttpErrorCheck
    if ($denied.StatusCode -ne 403) { throw 'El preflight debe rechazar un acceso sin el nonce de esta corrida.' }
    $login = Invoke-WebRequest -Uri "$origin/login" -NoProxy -TimeoutSec 45 -SkipHttpErrorCheck
    if ($login.StatusCode -ne 200 -or $login.Content -notmatch '/build/assets/[^" ]+\.js' -or $login.Content -notmatch 'name="_token"') {
        throw 'Laravel no sirvió el formulario de login con sus assets aislados.'
    }
    $manifest = Get-Content -LiteralPath (Join-Path $run 'public/build/manifest.json') -Raw | ConvertFrom-Json
    $assetPath = '/build/' + $manifest.'resources/js/app.js'.file
    $asset = Invoke-WebRequest -Uri "$origin$assetPath" -NoProxy -TimeoutSec 8 -SkipHttpErrorCheck
    if ($asset.StatusCode -ne 200) { throw 'El servidor no encontró el asset de su propia corrida.' }

    $descriptor = $vars.KS_GRP_E2E_DESCRIPTOR
    @{ id = $runId; origin = $origin; nonce = $nonce; phase = $Fase } | ConvertTo-Json | Set-Content -LiteralPath $descriptor -Encoding utf8
    & node --input-type=module -e 'await import("./playwright.grp.config.mjs"); const {default: verificar} = await import("./tests/E2E/preflight.mjs"); await verificar();'
    if ($LASTEXITCODE -ne 0) { throw 'La configuración de Playwright no acreditó el mismo destino.' }

    $verified | Add-Member -NotePropertyName nonceRejected -NotePropertyValue $true
    $verified | Add-Member -NotePropertyName loginServed -NotePropertyValue $true
    $verified | Add-Member -NotePropertyName assetServed -NotePropertyValue $true
    $verified | Add-Member -NotePropertyName playwrightPreflight -NotePropertyValue $true
    $verified | Add-Member -NotePropertyName artefactos -NotePropertyValue $cache
    $verified | ConvertTo-Json -Depth 4 | Set-Content -LiteralPath (Join-Path $run 'preflight.json') -Encoding utf8
    Write-Output "Preflight PASS | $origin | SQLite exclusivo | $($verified.migrations) migraciones | $($verified.syntheticAccounts) cuentas sintéticas"
    Write-Output "Plantilla $($cache.plantilla.estado) | Vite $($cache.vite.estado)"
    Write-Output "Evidencia: $(Join-Path $run 'preflight.json')"

    if ($MantenerServidor) {
        Write-Output "Descriptor para una ejecución separada: $descriptor"
        Write-Output 'Servidor aislado activo. Ctrl+C lo detiene.'
        Wait-Process -Id $server.Id
    }
} finally {
    if ($listener) { $listener.Stop() }
    if ($server -and !$server.HasExited) {
        $server.Kill()
        $server.WaitForExit()
    }
    foreach ($name in $previous.Keys) {
        [Environment]::SetEnvironmentVariable($name, $previous[$name], 'Process')
    }
    Pop-Location
}
