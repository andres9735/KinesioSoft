<?php

namespace Tests\Integration\Certificacion\Aislada;

use App\Models\Turno;
use App\Models\User;
use App\Policies\TurnoPolicy;
use App\Policies\UserPolicy;
use Closure;
use Faker\Factory;
use Faker\Generator;
use Illuminate\Auth\AuthServiceProvider;
use Illuminate\Cache\CacheServiceProvider;
use Illuminate\Config\Repository;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Cookie\CookieServiceProvider;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\DatabaseServiceProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\MySqlConnection;
use Illuminate\Encryption\EncryptionServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Hashing\HashServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Session\SessionServiceProvider;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Monolog\Handler\NullHandler;
use PDO;
use Psr\Log\NullLogger;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;

final class Entorno
{
    public const BASE = 'kinesiosoft_grp_aislada';

    public const CUENTA = 'grpaislada@127.0.0.1';

    public const PUERTO = 3318;

    public const CASOS = ['MDB-10/aplicar', 'MDB-10/replay', 'MDB-10/fallo-posterior',
        'MDB-09/revocacion-primero', 'MDB-09/operacion-primero', 'MDB-09/fallo-cache'];

    public static function exigir(bool $condicion, string $codigo): void
    {
        if (! $condicion) {
            throw new RuntimeException($codigo);
        }
    }

    private static function ruta(string $ruta): string
    {
        return strtolower(rtrim(str_replace('\\', '/', $ruta), '/'));
    }

    public static function validar(array $datos, string $caso): array
    {
        self::exigir(in_array($caso, self::CASOS, true) && ($datos['caso'] ?? null) === $caso
            && ($datos['base'] ?? null) === self::BASE && ($datos['puerto'] ?? null) === self::PUERTO
            && ($datos['autoriza'] ?? null) === 'MARIADB_DESCARTABLE_CON_COMMITS'
            && is_int($datos['server_id'] ?? null) && $datos['server_id'] > 1
            && is_string($datos['marca'] ?? null) && preg_match('/\A[a-f0-9]{32}\z/D', $datos['marca']) === 1
            && is_string($datos['vence_utc'] ?? null), 'AUTORIZACION_AISLADA');
        $vence = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z', $datos['vence_utc'], new \DateTimeZone('UTC'));
        self::exigir($vence !== false && $vence->format('Y-m-d\TH:i:s\Z') === $datos['vence_utc']
            && $vence->getTimestamp() > time() && $vence->getTimestamp() - time() <= 7200, 'VENTANA_AISLADA');
        $dir = $datos['directorio'] ?? null;
        self::exigir(is_string($dir) && realpath($dir) !== false && ! is_link($dir)
            && basename(self::ruta($dir)) === 'ksgrp-aislada-'.$datos['marca']
            && self::ruta(realpath($dir)) === self::ruta($dir)
            && ! str_contains(self::ruta($dir), '/htdocs/'), 'DIRECTORIO_AISLADO');

        return $datos;
    }

    public static function conectar(array $datos, string $clave): PdoEnsayo
    {
        self::validar($datos, $datos['caso'] ?? '');
        self::exigir(extension_loaded('openssl') && extension_loaded('intl') && extension_loaded('mbstring')
            && in_array('mysql', PDO::getAvailableDrivers(), true), 'EXTENSIONES_PHP_AISLADAS');
        self::exigir($clave !== '' && strlen($clave) <= 2048, 'CREDENCIAL_AISLADA');
        $pdo = new PdoEnsayo('mysql:host=127.0.0.1;port='.self::PUERTO.';dbname='.self::BASE.';charset=utf8mb4', 'grpaislada', $clave, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_PERSISTENT => false,
            PDO::ATTR_STRINGIFY_FETCHES => false, PDO::ATTR_TIMEOUT => 5, PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
            PDO::MYSQL_ATTR_LOCAL_INFILE => false,
        ]);
        $r = $pdo->query('SELECT DATABASE() db, CURRENT_USER() cuenta, CURRENT_ROLE() rol, CONNECTION_ID() id, @@port puerto, @@server_id servidor, VERSION() v, @@datadir dir, @@pid_file pid, @@bind_address bind_ip, @@event_scheduler eventos, @@log_bin binlog, @@tx_isolation aislamiento, @@foreign_key_checks fk, @@check_constraint_checks chk, @@default_storage_engine motor, @@autocommit auto_commit')->fetch(PDO::FETCH_ASSOC);
        self::exigir($r['db'] === self::BASE && $r['cuenta'] === self::CUENTA && $r['rol'] === null
            && (int) $r['puerto'] === self::PUERTO && (int) $r['servidor'] === $datos['server_id']
            && $r['v'] === '10.11.19-MariaDB' && self::ruta($r['dir']) === self::ruta($datos['directorio'].'/data')
            && self::ruta($r['pid']) === self::ruta($datos['directorio'].'/mariadb.pid')
            && $r['bind_ip'] === '127.0.0.1' && in_array($r['eventos'], ['OFF', 'DISABLED'], true)
            && (int) $r['binlog'] === 0 && $r['aislamiento'] === 'REPEATABLE-READ' && $r['motor'] === 'InnoDB'
            && (int) $r['fk'] === 1 && (int) $r['chk'] === 1 && (int) $r['auto_commit'] === 1
            && $pdo->getAttribute(PDO::ATTR_CONNECTION_STATUS) === '127.0.0.1 via TCP/IP', 'IDENTIDAD_FISICA');
        $pdo->id = (int) $r['id'];
        $pdo->venceEn = strtotime($datos['vence_utc']);
        $perfil = [];
        foreach ($pdo->query('SHOW GRANTS FOR CURRENT_USER()')->fetchAll(PDO::FETCH_COLUMN) as $grant) {
            self::exigir(preg_match('/\AGRANT ([A-Z, ]+) ON (\S+) TO /D', $grant, $m) === 1
                && ! str_contains(strtoupper($grant), 'WITH GRANT OPTION') && ! isset($perfil[$m[2]]), 'GRANTS');
            $perfil[$m[2]] = explode(', ', $m[1]);
            sort($perfil[$m[2]]);
        }
        $scope = chr(96).str_replace('_', '\\_', self::BASE).chr(96).'.*';
        self::exigir(count($perfil) === 2 && ($perfil['*.*'] ?? null) === ['PROCESS']
            && ($perfil[$scope] ?? null) === ['DELETE', 'INSERT', 'SELECT', 'UPDATE'], 'GRANTS');
        self::exigir($pdo->query('SELECT id, marca FROM ksgrp_ensayo ORDER BY id')->fetchAll(PDO::FETCH_NUM) === [[1, $datos['marca']]], 'MARCADOR_AISLADO');
        $pdo->exec("SET SESSION time_zone='+00:00', lock_wait_timeout=20, innodb_lock_wait_timeout=20");

        return $pdo;
    }

    public static function laravel(PdoEnsayo $pdo, string $marca): Application
    {
        $root = dirname(__DIR__, 4);
        $app = new Application($root);
        $dbConfig = ['driver' => 'mysql', 'name' => 'aislada', 'database' => self::BASE, 'host' => '127.0.0.1',
            'port' => self::PUERTO, 'unix_socket' => '', 'prefix' => '', 'charset' => 'utf8mb4'];
        $permission = require $root.'/config/permission.php';
        $cache = ['default' => 'database', 'prefix' => 'ksgrp-'.$marca.'-', 'stores' => [
            'database' => ['driver' => 'database', 'connection' => 'aislada', 'table' => 'cache'],
        ]];
        $app->instance('config', new Repository([
            'app' => ['key' => 'base64:'.base64_encode(hash('sha256', $marca, true)), 'cipher' => 'AES-256-CBC', 'locale' => 'es', 'timezone' => 'UTC'],
            'database' => ['default' => 'aislada', 'connections' => ['aislada' => $dbConfig]],
            'permission' => $permission, 'cache' => $cache,
            'auth' => ['defaults' => ['guard' => 'web'], 'guards' => ['web' => ['driver' => 'session', 'provider' => 'users']],
                'providers' => ['users' => ['driver' => 'eloquent', 'model' => User::class]]],
            'session' => ['driver' => 'array', 'lifetime' => 120, 'encrypt' => false, 'cookie' => 'aislada', 'path' => '/'],
            'hashing' => ['driver' => 'bcrypt', 'bcrypt' => ['rounds' => 4]],
            'logging' => ['default' => 'null', 'channels' => ['null' => ['driver' => 'monolog', 'handler' => NullHandler::class]]],
        ]));
        $app->register(DatabaseServiceProvider::class);
        $c = new Conexion($pdo, $dbConfig);
        $manager = new class($app, $c) extends DatabaseManager
        {
            public function __construct($app, Conexion $c)
            {
                parent::__construct($app, $app['db.factory']);
                $this->configure($c, 'aislada');
                $this->connections['aislada'] = $c;
            }

            public function connection($name = null)
            {
                Entorno::exigir($name === null || $name === 'aislada', 'SEGUNDA_CONEXION');

                return parent::connection('aislada');
            }

            public function reconnect($name = null)
            {
                throw new RuntimeException('RECONEXION');
            }

            protected function makeConnection($name)
            {
                throw new RuntimeException('CONEXION_DINAMICA');
            }
        };
        $app->instance('db', $manager);
        Model::setConnectionResolver($manager);
        Model::setEventDispatcher($app['events']);
        Facade::setFacadeApplication($app);
        Facade::clearResolvedInstances();
        foreach ([
            CacheServiceProvider::class, EncryptionServiceProvider::class,
            HashServiceProvider::class, CookieServiceProvider::class,
            SessionServiceProvider::class, AuthServiceProvider::class,
        ] as $provider) {
            $app->register($provider);
        }
        $translator = new Translator(new ArrayLoader, 'es');
        $app->instance('translator', $translator);
        $app->instance('validator', new \Illuminate\Validation\Factory($translator, $app));
        $app->instance('request', Request::create('/aislada'));
        $app->instance('log', new NullLogger);
        $app->singleton(Generator::class, fn () => Factory::create());
        $gate = $app->make(Gate::class);
        $gate->policy(Turno::class, TurnoPolicy::class);
        $gate->policy(User::class, UserPolicy::class);
        // Usar el registrador real. Los casos de fallo sustituyen sólo la invalidación posterior.
        $app->singleton(PermissionRegistrar::class);
        $app->make(PermissionRegistrar::class)->registerPermissions($gate);

        return $app;
    }
}

final class PdoEnsayo extends PDO
{
    public int $id;

    public int $venceEn;

    public ?Closure $notificar = null;

    public ?Closure $antesCommit = null;

    public int $commits = 0;

    public int $rollbacks = 0;

    public function commit(): bool
    {
        Entorno::exigir(time() < $this->venceEn, 'VENTANA_VENCIDA_ANTES_COMMIT');
        ($this->notificar ?? fn () => null)('intento_commit');
        ($this->antesCommit ?? fn () => null)();
        $ok = parent::commit();
        if ($ok) {
            $this->commits++;
            ($this->notificar ?? fn () => null)('commit_confirmado');
        }

        return $ok;
    }

    public function rollBack(): bool
    {
        $ok = parent::rollBack();
        if ($ok) {
            $this->rollbacks++;
            ($this->notificar ?? fn () => null)('rollback_confirmado');
        }

        return $ok;
    }
}

final class Conexion extends MySqlConnection
{
    public ?Closure $antes = null;

    public ?Closure $despues = null;

    public array $escrituras = [];

    public array $tablasEscribibles = [];

    public function __construct(private readonly PDO $original, array $config)
    {
        parent::__construct($original, Entorno::BASE, '', $config);
    }

    public function getReadPdo()
    {
        return $this->getPdo();
    }

    public function setPdo($pdo)
    {
        Entorno::exigir($pdo === $this->original, 'PDO_SUSTITUIDO');

        return parent::setPdo($pdo);
    }

    public function setReadPdo($pdo)
    {
        return $this->setPdo($pdo);
    }

    protected function runQueryCallback($query, $bindings, Closure $callback)
    {
        Entorno::exigir($this->getRawPdo() === $this->original, 'PDO_NO_CONFIRMADO');
        $op = self::operacion($query);
        if ($op !== null) {
            Entorno::exigir(in_array(explode(':', $op, 2)[1], $this->tablasEscribibles, true), 'TABLA_NO_AUTORIZADA');
        }
        ($this->antes ?? fn () => null)($op, $query, $bindings);
        $result = parent::runQueryCallback($query, $bindings, $callback);
        if ($op !== null) {
            $this->escrituras[] = $op;
        }
        ($this->despues ?? fn () => null)($op, $query, $bindings);

        return $result;
    }

    public static function operacion(string $sql): ?string
    {
        Entorno::exigir(! preg_match('/;|--|#|\/\*|\bkinesiosoft(?:_db|cert)\b|\b(?:into\s+out|outfile|infile|sleep|benchmark|get_lock|release_lock)\b/i', $sql), 'SQL_PROHIBIDO');
        if (preg_match('/\Aselect\b/i', $sql)) {
            return null;
        }
        if (preg_match('/\A(insert into|update|delete from) \x60([a-z_]+)\x60(?:\s|\z)/i', $sql, $m)) {
            return strtolower(strtok($m[1], ' ')).':'.$m[2];
        }

        throw new RuntimeException('SQL_FUERA_DEL_ARNES');
    }
}
