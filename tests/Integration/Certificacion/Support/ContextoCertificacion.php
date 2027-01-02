<?php

namespace Tests\Integration\Certificacion\Support;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\DatabaseServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Monolog\Handler\NullHandler;
use PDO;
use RuntimeException;
use Throwable;

final class ContextoCertificacion
{
    private static ?string $directorio = null;

    private static string $password = '';

    private static array $seleccion = [];

    private static array $inspeccion = [];

    private static bool $autorizarRolCompartido = false;

    public static function rolCompartidoAutorizado(): bool
    {
        self::exigir();

        return self::$autorizarRolCompartido && self::$seleccion['caso'] === 'MDB-06';
    }

    private static ?RegistroFixtures $fixtures = null;

    private static bool $preflight = false;

    private static bool $limpieza = false;

    private static bool $aplicacionCreada = false;

    private static array $fallosSql = [];

    /** Sólo códigos y huella de plantilla: nunca mensaje, bindings ni traza con argumentos. */
    public static function falloSql(string $sql, array $info): void
    {
        self::$fallosSql[] = ['sqlstate' => preg_match('/\A[A-Z0-9]{5}\z/D', $info[0] ?? '') ? $info[0] : null,
            'codigo_nativo' => is_int($info[1] ?? null) ? $info[1] : null,
            'plantilla_sha256' => hash('sha256', $sql)];
    }

    public static function seleccion(): array
    {
        self::exigir();

        return self::$seleccion;
    }

    public static function fixtures(): RegistroFixtures
    {
        self::exigir();

        return self::$fixtures;
    }

    public static function limpiezaVerificada(): void
    {
        self::$limpieza = true;
    }

    public static function evidencia(): array
    {
        return ['preflight_fisico' => self::$preflight, 'limpieza_verificada' => self::$limpieza,
            'entorno' => self::$preflight ? 'MariaDB 10.11.19 / testing / cert' : 'NO VERIFICADO',
            'destino_fijo' => '127.0.0.1:3307/kinesiosoftcert', 'cuenta' => GuardasCertificacion::CUENTA,
            'seleccion' => self::$seleccion, 'inspeccion_creada_utc' => self::$inspeccion['creada_utc'] ?? null,
            'inspeccion_origen_sha256' => self::$inspeccion['origen_sha256'] ?? null, 'fallos_sql_sanitizados' => self::$fallosSql];
    }

    public static function iniciar(array $entrada): void
    {
        if (self::$directorio !== null || ($entrada['proposito'] ?? null) !== 'grp-certificacion-individual'
            || ($entrada['autorizacionOperativa'] ?? null) !== true
            || ($entrada['usuario'] ?? null) !== GuardasCertificacion::CUENTA
            || ! is_string($entrada['password'] ?? null) || $entrada['password'] === '') {
            throw new RuntimeException('Certificación: falta la entrada protegida del lanzador DPAPI.');
        }
        self::$seleccion = SeleccionCertificacion::entrada($entrada['seleccion'] ?? []);
        SeleccionCertificacion::exigirEjecutable(self::$seleccion);
        $raiz = dirname(__DIR__, 4);
        BaselineEsquema::locales($raiz);
        self::$inspeccion = InspeccionAdministrativa::validar($entrada['inspeccion'] ?? [], self::$seleccion['estadoEsquema']);
        self::$autorizarRolCompartido = ($entrada['autorizarRolCompartido'] ?? false) === true;
        if (self::$seleccion['caso'] === 'MDB-06' && ! self::$autorizarRolCompartido) {
            throw new RuntimeException('Certificación: MDB-06 requiere autorización expresa del recurso canónico compartido.');
        }
        self::$fixtures = new RegistroFixtures(in_array(self::$seleccion['caso'], ['MDB-06', 'MDB-07'], true));
        if (is_file($raiz.'/bootstrap/cache/config.php')) {
            throw new RuntimeException('Certificación: existe configuración cacheada en el proyecto.');
        }
        self::$password = $entrada['password'];
        self::$directorio = $raiz.'/storage/framework/testing/certificacion-grp01/'.bin2hex(random_bytes(16));
        foreach (['bootstrap', 'storage/framework/views', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/logs', 'storage/app'] as $carpeta) {
            if (! mkdir(self::$directorio.'/'.$carpeta, 0700, true) && ! is_dir(self::$directorio.'/'.$carpeta)) {
                throw new RuntimeException('Certificación: no se pudo preparar el almacenamiento exclusivo.');
            }
        }
        foreach ([
            'APP_ENV' => 'testing', 'APP_DEBUG' => 'false', 'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
            'APP_CONFIG_CACHE' => str_replace($raiz.'/', '', self::$directorio).'/bootstrap/config.php',
            'APP_SERVICES_CACHE' => str_replace($raiz.'/', '', self::$directorio).'/bootstrap/services.php',
            'APP_PACKAGES_CACHE' => str_replace($raiz.'/', '', self::$directorio).'/bootstrap/packages.php',
            'APP_ROUTES_CACHE' => str_replace($raiz.'/', '', self::$directorio).'/bootstrap/routes.php',
            'APP_EVENTS_CACHE' => str_replace($raiz.'/', '', self::$directorio).'/bootstrap/events.php',
            'DB_URL' => '', 'DB_SOCKET' => '', 'DB_PASSWORD' => '',
            'DB_CONNECTION' => 'cert', 'DB_HOST' => '127.0.0.1', 'DB_PORT' => '3307',
            'DB_DATABASE' => GuardasCertificacion::ESQUEMA, 'DB_USERNAME' => GuardasCertificacion::CUENTA,
            'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync',
            'MAIL_MAILER' => 'array', 'GRP01_EXPORTAR_VISUAL' => '0', 'GRP02_EXPORTAR_VISUAL' => '0', 'BROADCAST_CONNECTION' => 'null', 'APP_MAINTENANCE_DRIVER' => 'file',
        ] as $clave => $valor) {
            putenv($clave.'='.$valor);
            $_ENV[$clave] = $_SERVER[$clave] = $valor;
        }
    }

    public static function exigir(): string
    {
        if (self::$directorio === null || self::$password === '') {
            throw new RuntimeException('Certificación: utilizar exclusivamente Ejecutar-Certificacion.ps1, previa autorización.');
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
        $app = require dirname(__DIR__, 4).'/bootstrap/app.php';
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
            $app->singleton('db', function (Application $app): GestorConexionCertificacion {
                self::validarAplicacion($app);
                try {
                    $pdo = new PDO('mysql:host=127.0.0.1;port=3307;dbname=kinesiosoftcert;charset=utf8mb4', GuardasCertificacion::CUENTA, self::$password, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false,
                        PDO::ATTR_STRINGIFY_FETCHES => false, PDO::ATTR_TIMEOUT => 5, PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
                    ]);
                    self::verificarPdo($pdo, true);
                } catch (Throwable) {
                    throw new RuntimeException('Certificación: preflight de solo lectura no superado; no se habilitan fixtures.');
                }
                $conexion = new ConexionCertificacion($pdo, self::conexion(), function () use ($app, $pdo): void {
                    self::validarAplicacion($app);
                    self::verificarPdo($pdo);
                }, self::$fixtures);
                self::$preflight = true;

                return new GestorConexionCertificacion($app, $conexion);
            });
            $app['db']->connection();
        });
        $app->make(Kernel::class)->bootstrap();
        self::validarAplicacion($app);
        $app['db']->connection();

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
    private static function verificarPdo(PDO $pdo, bool $completo = false): void
    {
        $identidad = $pdo->query('SELECT DATABASE() db,@@port port,VERSION() version,USER() login,CURRENT_USER() cuenta,CURRENT_ROLE() rol,@@tx_isolation aislamiento,@@default_storage_engine motor,@@foreign_key_checks fk,@@check_constraint_checks checks,@@autocommit autocommit')->fetch(PDO::FETCH_ASSOC);
        $marcadores = $pdo->query('SELECT id,entorno_id,proposito FROM kinesiosoftcert.kscert_entorno')->fetchAll(PDO::FETCH_ASSOC);
        GuardasCertificacion::identidad($identidad, $marcadores, $pdo->getAttribute(PDO::ATTR_CONNECTION_STATUS));
        GuardasCertificacion::privilegios($pdo->query('SHOW GRANTS FOR CURRENT_USER()')->fetchAll(PDO::FETCH_COLUMN));
        if (! $completo) {
            return;
        }
        BaselineEsquema::inspeccionar($pdo, self::$seleccion['estadoEsquema'], self::$inspeccion);
    }

    private static function conexion(): array
    {
        return ['name' => 'cert', 'driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3307,
            'database' => GuardasCertificacion::ESQUEMA, 'username' => GuardasCertificacion::CUENTA, 'password' => self::$password,
            'prefix' => '', 'engine' => 'InnoDB', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'];
    }
}
