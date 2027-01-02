<?php

namespace Tests\Integration\Certificacion\Support\Concurrencia;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\DatabaseServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Monolog\Handler\NullHandler;
use PDO;
use RuntimeException;
use Tests\Integration\Certificacion\Support\BaselineEsquema;
use Tests\Integration\Certificacion\Support\GuardasCertificacion;
use Tests\Integration\Certificacion\Support\InspeccionAdministrativa;
use Tests\Integration\Certificacion\Support\RegistroFixtures;
use Throwable;

/** Comparte las guardas de destino/servicios; sólo acepta el paquete explícito de commits. */
final class EntornoConcurrencia
{
    private static ?string $directorio = null;

    private static string $password = '';

    private static array $inspeccion = [];

    private static array $seleccion = [];

    private static ?RegistroFixtures $fixtures = null;

    private static bool $preflight = false;

    private static bool $aplicacionCreada = false;

    public static string $namespace = '';

    public static string $participante = '';

    public static $guardarIds;

    public static bool $soloLectura = false;

    public static function iniciar(array $input, string $dir, RegistroFixtures $registro, string $namespace, string $participante, \Closure $guardar): void
    {
        if (self::$directorio !== null || ! in_array($participante, ['A', 'B', 'C'], true)
            || ! is_string($input['password'] ?? null) || $input['password'] === ''
            || ! is_string($input['app_key'] ?? null) || ! preg_match('/\\Abase64:[A-Za-z0-9+\\/]{43}=\\z/D', $input['app_key'])) {
            throw new RuntimeException('Entrada protegida concurrente no válida.');
        }
        self::$soloLectura = ($input['solo_lectura'] ?? null) === true;
        if (self::$soloLectura) {
            if (($input['proposito_lectura'] ?? '') !== 'grp-bm3c-preflight-lectura' || ($input['ventana'] ?? null) !== true) {
                throw new RuntimeException('Falta autorización de preflight de lectura.');
            }
            self::$seleccion = PlanConcurrencia::seleccionar($input['caso'] ?? '', $input['variante'] ?? '');
        } else {
            self::$seleccion = PlanConcurrencia::autorizar($input['autorizacion'] ?? [], $input['caso'] ?? '', $input['variante'] ?? '');
        }
        self::$seleccion['estadoEsquema'] = 'C';
        self::$inspeccion = InspeccionAdministrativa::validar($input['inspeccion'] ?? [], 'C');
        $root = dirname(__DIR__, 5);
        BaselineEsquema::locales($root);
        if (is_file($root.'/bootstrap/cache/config.php') || ! is_dir($dir)
            || is_link($dir) || ! str_starts_with(str_replace('\\', '/', $dir), str_replace('\\', '/', $root).'/'.PlanConcurrencia::AREA.'/')) {
            throw new RuntimeException('Directorio/caché no verificado.');
        }
        new GuardasConcurrencia($registro, $namespace);
        self::$namespace = $namespace;
        self::$participante = $participante;
        self::$fixtures = $registro;
        self::$password = $input['password'];
        self::$directorio = $dir;
        self::$guardarIds = $guardar;
        foreach (['bootstrap', 'storage/framework/views', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/logs', 'storage/app'] as $sub) {
            if (! is_dir($dir.'/'.$sub) && ! mkdir($dir.'/'.$sub, 0700, true)) {
                throw new RuntimeException('Storage no creado.');
            }
        }
        foreach ([
            'APP_ENV' => 'testing', 'APP_DEBUG' => 'false', 'APP_KEY' => $input['app_key'],
            'APP_CONFIG_CACHE' => $dir.'/bootstrap/config.php', 'APP_SERVICES_CACHE' => $dir.'/bootstrap/services.php',
            'APP_PACKAGES_CACHE' => $dir.'/bootstrap/packages.php', 'APP_ROUTES_CACHE' => $dir.'/bootstrap/routes.php', 'APP_EVENTS_CACHE' => $dir.'/bootstrap/events.php',
            'DB_URL' => '', 'DB_SOCKET' => '', 'DB_PASSWORD' => '', 'DB_CONNECTION' => 'cert', 'DB_HOST' => '127.0.0.1', 'DB_PORT' => '3307',
            'DB_DATABASE' => 'kinesiosoftcert', 'DB_USERNAME' => 'kscertrun', 'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync',
            'MAIL_MAILER' => 'array', 'GRP01_EXPORTAR_VISUAL' => '0', 'GRP02_EXPORTAR_VISUAL' => '0', 'BROADCAST_CONNECTION' => 'null', 'APP_MAINTENANCE_DRIVER' => 'file',
        ] as $key => $value) {
            putenv($key.'='.$value);
            $_ENV[$key] = $_SERVER[$key] = $value;
        }
    }

    public static function exigir(): string
    {
        if (self::$directorio === null || self::$password === '') {
            throw new RuntimeException('Usar sólo el lanzador concurrente autorizado.');
        }

        return self::$directorio;
    }

    public static function aplicacion(): Application
    {
        $directorio = self::exigir();
        if (self::$aplicacionCreada) {
            throw new RuntimeException('Certificación: no se permite iniciar otra aplicación o PDO en el mismo caso.');
        }
        self::$aplicacionCreada = true;
        $app = require dirname(__DIR__, 5).'/bootstrap/app.php';
        $app->addAbsoluteCachePathPrefix('C:');
        $app->useEnvironmentPath($directorio);
        $app->loadEnvironmentFrom('.env-certificacion-no-utilizado');
        if (glob($directorio.'/.env*') !== [] || is_file($app->getCachedConfigPath())) {
            throw new RuntimeException('Certificación: entorno o caché inesperados.');
        }
        $app->useStoragePath($directorio.'/storage');
        $app->afterBootstrapping(LoadConfiguration::class, function (Application $app) use ($directorio): void {
            $discos = [];
            foreach (['local', 'public', 'documentos_clinicos'] as $disco) {
                $discos[$disco] = ['driver' => 'local', 'root' => $directorio.'/storage/app/'.$disco, 'throw' => true, 'serve' => false];
            }
            $app['config']->set([
                'app.env' => 'testing', 'app.debug' => false, 'app.url' => 'https://certificacion.invalid',
                'database.default' => 'cert', 'database.connections' => ['cert' => self::conexion()], 'database.redis' => [],
                'cache.default' => 'array', 'cache.stores' => ['array' => ['driver' => 'array', 'serialize' => false]],
                'session.driver' => 'array', 'queue.default' => 'sync', 'queue.connections' => ['sync' => ['driver' => 'sync']],
                'mail.default' => 'array', 'mail.mailers' => ['array' => ['transport' => 'array']],
                'mail.from' => ['address' => 'certificacion@example.invalid', 'name' => 'Certificacion'],
                'logging.default' => 'null', 'logging.channels' => ['null' => ['driver' => 'monolog', 'handler' => NullHandler::class]],
                'filesystems.default' => 'local', 'filesystems.disks' => $discos, 'filesystems.links' => [],
                'view.compiled' => $directorio.'/storage/framework/views', 'services' => [],
                'permission.cache.store' => 'array', 'hashing.bcrypt.rounds' => 4,
            ]);
            self::validarAplicacion($app);
            // Registrar primero la infraestructura DB. Laravel no la registra otra vez al
            // procesar los providers configurados. Ningún provider de aplicación puede
            // resolver el manager normal ni escribir antes de este preflight.
            $app->register(DatabaseServiceProvider::class);
            $app->singleton('db', function (Application $app): GestorConcurrencia {
                self::validarAplicacion($app);
                try {
                    $pdo = new PDO('mysql:host=127.0.0.1;port=3307;dbname=kinesiosoftcert;charset=utf8mb4', GuardasCertificacion::CUENTA, self::$password, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false,
                        PDO::ATTR_STRINGIFY_FETCHES => false, PDO::ATTR_TIMEOUT => 5, PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
                    ]);
                    $idConexion = self::verificarPdo($pdo, true);
                } catch (Throwable) {
                    throw new RuntimeException('Certificación: preflight de solo lectura no superado; no se habilitan fixtures.');
                }
                $conexion = new ConexionConcurrencia($pdo, self::conexion(), function () use ($app, $pdo, $idConexion): void {
                    self::validarAplicacion($app);
                    self::verificarPdo($pdo, conexionEsperada: $idConexion);
                }, self::$fixtures, self::$namespace, self::$guardarIds, ! self::$soloLectura, self::$participante === 'C' ? 2 : 1);
                self::$preflight = true;

                return new GestorConcurrencia($app, $conexion);
            });
            $app['db']->connection();
        });
        $app->make(Kernel::class)->bootstrap();
        self::validarAplicacion($app);
        $app['db']->connection();

        Mail::fake();
        Notification::fake();
        Queue::fake();
        Http::preventStrayRequests();

        return $app;
    }

    public static function validarAplicacion($app): void
    {
        self::exigir();
        $c = $app['config'];
        GuardasCertificacion::configuracion($c->get('app.env', ''), $app->configurationIsCached(), $c->get('database.default', ''), $c->get('database.connections', []));
        if (($c->get('database.connections.cert.password') !== self::$password)
            || $c->get('cache.default') !== 'array' || $c->get('session.driver') !== 'array'
            || $c->get('queue.default') !== 'sync' || $c->get('mail.default') !== 'array'
            || $c->get('permission.cache.store') !== 'array' || $c->get('logging.default') !== 'null') {
            throw new RuntimeException('Certificación: configuración de servicios alterada.');
        }
    }

    /** Sólo SELECT/SHOW sobre la conexión ya fijada; nunca prueba permisos mediante escrituras. */
    public static function verificarPdo(PDO $pdo, bool $completo = false, ?int $conexionEsperada = null): int
    {
        $enTransaccion = $pdo->inTransaction();
        if ($completo && $enTransaccion) {
            throw new RuntimeException('El preflight completo requiere un PDO fuera de transacción.');
        }
        if ($conexionEsperada !== null && strtotime(self::$inspeccion['vence_utc'] ?? '') <= time()) {
            throw new RuntimeException('Inspección administrativa vencida.');
        }
        $identidad = $pdo->query('SELECT CONNECTION_ID() conexion,DATABASE() db,@@port port,VERSION() version,USER() login,CURRENT_USER() cuenta,CURRENT_ROLE() rol,@@tx_isolation aislamiento,@@default_storage_engine motor,@@foreign_key_checks fk,@@check_constraint_checks checks,@@autocommit autocommit')->fetch(PDO::FETCH_ASSOC);
        $idConexion = (int) ($identidad['conexion'] ?? 0);
        if ($idConexion < 1 || ($conexionEsperada !== null && $idConexion !== $conexionEsperada)) {
            throw new RuntimeException('Sesión PDO distinta del preflight.');
        }
        // Una lectura ordinaria del marcador dentro de REPEATABLE READ adelantaría la vista del trabajador.
        $sqlMarcador = 'SELECT id,entorno_id,proposito FROM kinesiosoftcert.kscert_entorno';
        $marcadores = $pdo->query($enTransaccion ? $sqlMarcador.' LOCK IN SHARE MODE' : $sqlMarcador)->fetchAll(PDO::FETCH_ASSOC);
        GuardasCertificacion::identidad($identidad, $marcadores, $pdo->getAttribute(PDO::ATTR_CONNECTION_STATUS));
        GuardasCertificacion::privilegios($pdo->query('SHOW GRANTS FOR CURRENT_USER()')->fetchAll(PDO::FETCH_COLUMN));
        if (! $completo) {
            return $idConexion;
        }
        BaselineEsquema::inspeccionar($pdo, self::$seleccion['estadoEsquema'], self::$inspeccion);
        if (! self::$soloLectura) {
            $pdo->exec('SET SESSION innodb_lock_wait_timeout=10');
            $pdo->exec('SET SESSION lock_wait_timeout=10');
            $pdo->exec('SET SESSION max_statement_time=15');
        }

        return $idConexion;
    }

    private static function conexion(): array
    {
        return ['name' => 'cert', 'driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3307,
            'database' => GuardasCertificacion::ESQUEMA, 'username' => GuardasCertificacion::CUENTA, 'password' => self::$password,
            'prefix' => '', 'engine' => 'InnoDB', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'];
    }
}
