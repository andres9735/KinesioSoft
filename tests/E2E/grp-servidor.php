<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

$repo = dirname(__DIR__, 2);
$id = getenv('KS_GRP_E2E_ID') ?: '';
$nonce = getenv('KS_GRP_E2E_NONCE') ?: '';
$port = filter_var(getenv('KS_GRP_E2E_PORT'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 49152, 'max_range' => 65535]]);
$key = getenv('KS_GRP_E2E_KEY') ?: '';
$phase = getenv('KS_GRP_E2E_PHASE') ?: '';
$cli = PHP_SAPI === 'cli';
$prepararPlantilla = $cli && ($argv[1] ?? '') === 'preparar';

try {
    if (PDO::getAvailableDrivers() !== ['sqlite'] || ! in_array(PHP_SAPI, ['cli', 'cli-server'], true)
        || ! preg_match('/^[a-f0-9]{32}$/D', $id) || ! preg_match('/^[a-f0-9]{64}$/D', $nonce)
        || ! $port || ! preg_match('/^base64:[A-Za-z0-9+\/]{43}=$/D', $key)
        || ! in_array($phase, ['herencia_activa', 'identidades_preparadas'], true)) {
        throw new RuntimeException('Parámetros o controladores PDO fuera del contrato GRP E2E.');
    }

    $relative = 'storage/framework/testing/grp-e2e/'.$id;
    $root = $repo.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative);
    $dbPath = $root.DIRECTORY_SEPARATOR.($prepararPlantilla ? 'semilla.sqlite' : 'grp.sqlite');
    $storage = $root.DIRECTORY_SEPARATOR.'storage';
    $public = $root.DIRECTORY_SEPARATOR.'public';
    $origin = "http://127.0.0.1:$port";

    if (realpath($root) !== $root || realpath($dbPath) !== $dbPath || ! is_file($dbPath)
        || realpath($storage) !== $storage || realpath($public) !== $public || ! is_file($root.'/aislado.env')
        || file_get_contents($root.DIRECTORY_SEPARATOR.'aislado.env') !== '') {
        throw new RuntimeException('El espacio descartable no coincide con la corrida.');
    }
    if (! $cli && (($_SERVER['HTTP_HOST'] ?? '') !== "127.0.0.1:$port" || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1')) {
        http_response_code(403);

        return;
    }

    $path = $cli ? '' : parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_string($path) && str_starts_with($path, '/build/assets/')) {
        $asset = realpath($public.str_replace('/', DIRECTORY_SEPARATOR, rawurldecode($path)));
        if ($asset && str_starts_with($asset, $public.DIRECTORY_SEPARATOR.'build'.DIRECTORY_SEPARATOR.'assets'.DIRECTORY_SEPARATOR) && is_file($asset)) {
            return false;
        }
    }
    if ($path === '/__grp_e2e/preflight' && (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET'
        || ! hash_equals($nonce, $_SERVER['HTTP_X_GRP_E2E_NONCE'] ?? ''))) {
        http_response_code(403);

        return;
    }

    foreach ([
        'APP_ENV' => 'testing', 'APP_DEBUG' => 'false', 'APP_KEY' => $key, 'APP_URL' => $origin,
        'APP_MAINTENANCE_DRIVER' => 'file', 'BCRYPT_ROUNDS' => '4', 'DB_CONNECTION' => 'sqlite',
        'DB_DATABASE' => $dbPath, 'DB_URL' => '(empty)', 'DB_FOREIGN_KEYS' => 'true',
        'APP_CONFIG_CACHE' => $relative.'/bootstrap/cache/config.php', 'APP_SERVICES_CACHE' => $relative.'/bootstrap/cache/services.php',
        'APP_PACKAGES_CACHE' => $relative.'/bootstrap/cache/packages.php', 'APP_ROUTES_CACHE' => $relative.'/bootstrap/cache/routes.php',
        'APP_EVENTS_CACHE' => $relative.'/bootstrap/cache/events.php', 'VIEW_COMPILED_PATH' => $storage.'/framework/views',
        'SESSION_DRIVER' => 'file', 'SESSION_COOKIE' => 'ks_grp_e2e_'.$id, 'SESSION_SECURE_COOKIE' => 'false',
        'SESSION_DOMAIN' => '(null)', 'CACHE_STORE' => 'array', 'MAIL_MAILER' => 'array', 'BROADCAST_CONNECTION' => 'null',
        'FILESYSTEM_DISK' => 'local', 'LOG_CHANNEL' => 'single',
    ] as $name => $value) {
        putenv("$name=$value");
        $_SERVER[$name] = $_ENV[$name] = $value;
    }

    require $repo.'/vendor/autoload.php';
    $app = require $repo.'/bootstrap/app.php';
    $app->useEnvironmentPath($root)->loadEnvironmentFrom('aislado.env');
    $app->useStoragePath($storage)->usePublicPath($public);
    $kernel = $app->make(Kernel::class);
    $kernel->bootstrap();

    // Solo se conservan adaptadores locales en la aplicación de esta corrida.
    config([
        'database.connections' => ['sqlite' => config('database.connections.sqlite')],
        'mail.mailers' => ['array' => ['transport' => 'array']],
        'queue.default' => 'null', 'queue.connections' => ['null' => ['driver' => 'null']],
        'cache.stores' => ['array' => ['driver' => 'array']],
        'filesystems.disks' => array_intersect_key(config('filesystems.disks'), array_flip(['local', 'public', 'documentos_clinicos'])),
    ]);
    Http::preventStrayRequests();

    if (! $app->environment('testing') || $app->configurationIsCached() || config('app.url') !== $origin
        || config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== $dbPath
        || filled(config('database.connections.sqlite.url')) || ! config('database.connections.sqlite.foreign_key_constraints')
        || config('session.driver') !== 'file' || config('session.cookie') !== 'ks_grp_e2e_'.$id
        || realpath(config('session.files')) !== $storage.DIRECTORY_SEPARATOR.'framework'.DIRECTORY_SEPARATOR.'sessions' || config('session.domain') !== null
        || config('cache.default') !== 'array' || config('mail.default') !== 'array' || config('queue.default') !== 'null'
        || config('filesystems.default') !== 'local' || $app->storagePath() !== $storage || $app->publicPath() !== $public) {
        throw new RuntimeException('La configuración efectiva de Laravel no está aislada.');
    }

    $connection = DB::connection();
    $liveDb = $connection->selectOne("SELECT file FROM pragma_database_list WHERE name = 'main'");
    if ($connection->getDriverName() !== 'sqlite' || realpath($liveDb->file) !== $dbPath) {
        throw new RuntimeException('El destino PDO no pertenece a esta corrida.');
    }

    if ($cli) {
        if ($prepararPlantilla) {
            if (filesize($dbPath) !== 0 || $kernel->call('migrate', ['--force' => true]) !== 0) {
                throw new RuntimeException('La preparación exige una base nueva y migraciones SQLite conformes.');
            }
            $preparar = require __DIR__.'/datos-grp.php';
            $fixtures = $preparar($phase);
            if (file_put_contents($root.'/fixtures-plantilla.json', json_encode($fixtures, JSON_THROW_ON_ERROR)) === false) {
                throw new RuntimeException('No se pudo preparar el inventario de la plantilla.');
            }
            echo "Plantilla SQLite y fixtures sintéticos preparados.\n";

            return;
        }
        if (($argv[1] ?? '') !== 'credenciales' || DB::table('role_module_state')->where('id', 1)->value('phase') !== $phase) {
            throw new RuntimeException('La copia debe coincidir con la fase solicitada.');
        }
        $fixturesPath = $root.DIRECTORY_SEPARATOR.'fixtures.json';
        if (! is_file($fixturesPath) || realpath($fixturesPath) !== $fixturesPath) {
            throw new RuntimeException('El inventario debe pertenecer a la corrida.');
        }
        $fixtures = json_decode(file_get_contents($fixturesPath), true, 512, JSON_THROW_ON_ERROR);
        if (($fixtures['phase'] ?? null) !== $phase || ! is_array($fixtures['accounts'] ?? null) || $fixtures['accounts'] === []
            || count($fixtures['accounts']) !== DB::table('users')->count() || isset($fixtures['password'])) {
            throw new RuntimeException('Inventario de cuentas distinto del de la plantilla.');
        }
        $fixtures['password'] = bin2hex(random_bytes(16));
        $hash = Hash::make($fixtures['password']);
        DB::transaction(function () use ($fixtures, $hash): void {
            foreach ($fixtures['accounts'] as $account) {
                if (! str_ends_with($account['email'], '@grp-e2e.invalid') || DB::table('users')->where('id', $account['id'])
                    ->where('email', $account['email'])->update(['password' => $hash, 'remember_token' => null]) !== 1) {
                    throw new RuntimeException('La rotación solo admite cuentas sintéticas del inventario.');
                }
            }
        });
        if (file_put_contents($fixturesPath, json_encode($fixtures, JSON_THROW_ON_ERROR)) === false) {
            throw new RuntimeException('No se pudieron preparar las credenciales de esta corrida.');
        }
        echo "Credenciales sintéticas de esta corrida preparadas.\n";

        return;
    }

    header('Content-Security-Policy: default-src \'self\'; connect-src \'self\'; img-src \'self\' data:; font-src \'self\' data:; style-src \'self\' \'unsafe-inline\'; script-src \'self\' \'unsafe-inline\' \'unsafe-eval\'');
    if ($path === '/__grp_e2e/preflight') {
        header('Content-Type: application/json');
        header('Cache-Control: no-store');
        echo json_encode([
            'id' => $id, 'origin' => $origin, 'pdo' => PDO::getAvailableDrivers(), 'database' => basename($dbPath),
            'environment' => $app->environment(), 'session' => config('session.driver'), 'cache' => config('cache.default'),
            'mail' => config('mail.default'), 'queue' => config('queue.default'), 'migrations' => DB::table('migrations')->count(),
            'phase' => DB::table('role_module_state')->where('id', 1)->value('phase'), 'syntheticAccounts' => DB::table('users')->count(),
        ], JSON_THROW_ON_ERROR);

        return;
    }

    $app->handleRequest(Request::capture());
} catch (Throwable $error) {
    if ($cli) {
        fwrite(STDERR, 'Preparación GRP E2E detenida ('.$error::class.').'.PHP_EOL);
        exit(1);
    }
    http_response_code(503);
    echo 'Entorno GRP E2E no disponible.';
}
