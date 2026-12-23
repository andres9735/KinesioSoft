<?php

namespace Tests\Unit\Certificacion;

use App\Models\User;
use Illuminate\Auth\AuthServiceProvider;
use Illuminate\Cache\CacheServiceProvider;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Cookie\CookieServiceProvider;
use Illuminate\Database\DatabaseServiceProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Filesystem\FilesystemServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Vite;
use Illuminate\Hashing\HashServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Session\SessionServiceProvider;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\ViewServiceProvider;
use PDO;
use PDOException;
use PDOStatement;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\Integration\Certificacion\Support\Concurrencia\CanalBarreras;
use Tests\Integration\Certificacion\Support\Concurrencia\ConexionConcurrencia;
use Tests\Integration\Certificacion\Support\Concurrencia\EnsayoConcurrente;
use Tests\Integration\Certificacion\Support\Concurrencia\EntornoConcurrencia;
use Tests\Integration\Certificacion\Support\Concurrencia\GestorConcurrencia;
use Tests\Integration\Certificacion\Support\Concurrencia\PlanConcurrencia;
use Tests\Integration\Certificacion\Support\Concurrencia\RegistroEnsayo;
use Tests\Integration\Certificacion\Support\GuardasCertificacion;
use Tests\Integration\Certificacion\Support\RegistroFixtures;

final class InactivacionConcurrenteO2Test extends TestCase
{
    private string $dir;

    private PdoInactivacionObservado $pdo;

    private ConexionConcurrencia $conexion;

    private CanalBarreras $canal;

    private array $consultas = [];

    private array $decisionesGate = [];

    private array $entornoAnterior = [];

    private Application $app;

    private ?Container $contenedorAnterior = null;

    private $facadesAnteriores;

    private $resolverAnterior;

    private $eventosAnteriores;

    protected function setUp(): void
    {
        $this->assertSame(['sqlite'], PDO::getAvailableDrivers());
        $area = getenv('BM3C_OFFLINE_AREA');
        $this->assertTrue(is_string($area) && is_dir($area));
        $this->dir = $area.'/o2-'.bin2hex(random_bytes(8));
        mkdir($this->dir.'/public/build', 0700, true);
        mkdir($this->dir.'/views', 0700);
        file_put_contents($this->dir.'/public/build/manifest.json',
            '{"resources/css/app.css":{"file":"fixture.css","src":"resources/css/app.css","isEntry":true}}');

        $this->contenedorAnterior = Container::getInstance();
        $this->facadesAnteriores = Facade::getFacadeApplication();
        $this->resolverAnterior = Model::getConnectionResolver();
        $this->eventosAnteriores = Model::getEventDispatcher();
        foreach (['directorio' => $this->dir, 'password' => 'fixture-offline', 'inspeccion' => ['vence_utc' => gmdate('c', time() + 600)]] as $nombre => $valor) {
            $propiedad = new ReflectionProperty(EntornoConcurrencia::class, $nombre);
            $this->entornoAnterior[$nombre] = $propiedad->getValue();
            $propiedad->setValue(null, $valor);
        }

        $root = dirname(__DIR__, 3);
        $this->app = new Application($root);
        $this->app->useBootstrapPath($this->dir.'/bootstrap');
        $this->app->usePublicPath($this->dir.'/public');
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);
        $this->app->instance('request', Request::create('https://certificacion.invalid'));
        $this->app->instance('config', new Repository([
            'app' => ['env' => 'testing', 'url' => 'https://certificacion.invalid'],
            'database' => ['default' => 'cert', 'connections' => ['cert' => [
                'driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3307, 'database' => 'kinesiosoftcert',
                'username' => 'kscertrun', 'password' => 'fixture-offline', 'engine' => 'InnoDB', 'prefix' => '',
            ]]],
            'auth' => [
                'defaults' => ['guard' => 'web'],
                'guards' => ['web' => ['driver' => 'session', 'provider' => 'users']],
                'providers' => ['users' => ['driver' => 'eloquent', 'model' => User::class]],
            ],
            'cache' => ['default' => 'array', 'stores' => ['array' => ['driver' => 'array']]],
            'session' => ['driver' => 'array', 'cookie' => 'o2-fixture', 'path' => '/', 'domain' => null, 'secure' => false],
            'queue' => ['default' => 'sync'],
            'mail' => ['default' => 'array'],
            'permission' => require $root.'/config/permission.php',
            'logging' => ['default' => 'null'],
            'hashing' => ['driver' => 'bcrypt'],
            'view' => ['paths' => [$root.'/resources/views'], 'compiled' => $this->dir.'/views'],
        ]));
        $this->app['config']->set('permission.cache.store', 'array');
        foreach ([DatabaseServiceProvider::class, FilesystemServiceProvider::class, CacheServiceProvider::class,
            SessionServiceProvider::class, CookieServiceProvider::class, AuthServiceProvider::class,
            HashServiceProvider::class, ViewServiceProvider::class] as $provider) {
            $this->app->register($provider);
        }
        require $root.'/routes/web.php';
        $this->app['router']->getRoutes()->refreshNameLookups();

        $this->pdo = new PdoInactivacionObservado;
        $registro = new RegistroFixtures;
        $registro->registrar('users', 101);
        $registro->registrar('users', 202);
        $id = EntornoConcurrencia::verificarPdo($this->pdo);
        $this->conexion = new ConexionConcurrencia($this->pdo, ['name' => 'cert'], function () use ($id): void {
            EntornoConcurrencia::validarAplicacion($this->app);
            EntornoConcurrencia::verificarPdo($this->pdo, conexionEsperada: $id);
        }, $registro, 'BMC3-0123456789abcdef-a', RegistroEnsayo::callback($this->dir, 'B'));
        $this->conexion->habilitarEscrituras();
        $this->app->instance('db', new GestorConcurrencia($this->app, $this->conexion));
        $this->app->boot();
        $this->app->make(Vite::class)->useHotFile($this->dir.'/sin-hot');
        $this->canal = new CanalBarreras($this->dir);
        $this->conexion->beforeExecuting(function (string $sql, array $bindings): void {
            $this->consultas[] = [$sql, $bindings, $this->conexion->transactionLevel(), $this->canal->leer('B', 'lock_adquirido') !== null];
        });
        Gate::after(function (User $actor, string $ability, ?bool $result, array $arguments): void {
            $this->decisionesGate[] = [$actor->id, $ability, $result, $arguments[0]->id,
                $this->canal->leer('B', 'lock_adquirido') !== null];
        });
    }

    protected function tearDown(): void
    {
        foreach ($this->entornoAnterior as $nombre => $valor) {
            (new ReflectionProperty(EntornoConcurrencia::class, $nombre))->setValue(null, $valor);
        }
        if ($this->resolverAnterior) {
            Model::setConnectionResolver($this->resolverAnterior);
        } else {
            Model::unsetConnectionResolver();
        }
        if ($this->eventosAnteriores) {
            Model::setEventDispatcher($this->eventosAnteriores);
        } else {
            Model::unsetEventDispatcher();
        }
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->facadesAnteriores);
        Container::setInstance($this->contenedorAnterior);
        parent::tearDown();
    }

    private function ejecutar(int $objetivo): array
    {
        $actor = User::findOrFail(101);
        $this->consultas = [];

        return EnsayoConcurrente::ejecutarOperacion($actor, ['op' => 'inactivar', 'objetivo' => $objetivo], $this->canal, 'B', 42, false);
    }

    public function test_inactivacion_autorizada_respeta_orden_y_confirma_una_sola_vez(): void
    {
        $request = $this->app['request'];
        try {
            $resultado = $this->ejecutar(202);
        } catch (HttpExceptionInterface $error) {
            $this->fail('Respuesta '.$error->getStatusCode().' tras SQL: '.end($this->consultas)[0]);
        }
        $this->assertSame(['outcome' => 'confirmado', 'resultado' => ['user_id' => 202, 'activo' => false]], $resultado);

        $this->assertOrden(202, [1, 2]);
        $this->assertSame([[101, 'toggleActivo', true, 202, true]], $this->decisionesGate);
        $this->assertSame(1, $this->pdo->commits);
        $this->assertSame(0, $this->pdo->query('SELECT activo FROM users WHERE id=202')->fetchColumn());
        $this->assertSame(9, $this->pdo->query('SELECT revision FROM role_module_state')->fetchColumn());
        $this->assertSame([101, 202, 'usuario_inactivado', 'https://certificacion.invalid/usuarios/202/toggle-activo'],
            $this->pdo->query('SELECT actor_user_id, auditable_id, evento, url FROM auditorias')->fetch(PDO::FETCH_NUM));
        $this->assertSame($request, $this->app['request']);
        $this->assertCierre('confirmado');
    }

    public static function denegaciones(): array
    {
        return [
            'actor inactivo rechazado por middleware' => ['UPDATE users SET activo=0 WHERE id=101', 202, 403, false, [1]],
            'administrador frente a un superadmin ajeno' => ['UPDATE model_has_roles SET role_id=35 WHERE model_id=101', 202, 403, true, [1]],
            'último superadmin' => ['UPDATE model_has_roles SET role_id=35 WHERE model_id=202', 101, 'ULTIMO_SUPERADMIN', true, [1, 2]],
        ];
    }

    #[DataProvider('denegaciones')]
    public function test_denegacion_real_revierte_sin_commit(string $fixture, int $objetivo, int|string $codigo, bool $leeObjetivo, array $niveles): void
    {
        $this->pdo->exec($fixture);
        $this->assertSame(['outcome' => 'denegado', 'codigo' => $codigo], $this->ejecutar($objetivo));

        $this->assertOrden($leeObjetivo ? $objetivo : null, $niveles);
        $this->assertSame($codigo === 'ULTIMO_SUPERADMIN' ? [[101, 'toggleActivo', true, 101, true]] : [], $this->decisionesGate);
        $this->assertSame(0, $this->pdo->commits);
        $this->assertSame(8, $this->pdo->query('SELECT revision FROM role_module_state')->fetchColumn());
        $this->assertSame(0, $this->pdo->query('SELECT count(*) FROM auditorias')->fetchColumn());
        $this->assertSame(1, $this->pdo->query('SELECT activo FROM users WHERE id='.$objetivo)->fetchColumn());
        $this->assertCierre('denegado');
    }

    public function test_503_del_middleware_se_propaga_como_error_tecnico(): void
    {
        $this->pdo->fallarSegundoMutex = true;
        try {
            $this->ejecutar(202);
            $this->fail('El 503 debe abortar el resultado del trabajador.');
        } catch (HttpExceptionInterface $error) {
            $this->assertSame(503, $error->getStatusCode());
            $this->assertSame('Error técnico del middleware durante la inactivación.', $error->getMessage());
        }
        $this->assertOrden(202, [1, 2]);
        $this->assertSame(0, $this->pdo->commits);
        $this->assertSame(1, $this->pdo->query('SELECT activo FROM users WHERE id=202')->fetchColumn());
        $this->assertCierre(null);
    }

    private function assertOrden(?int $objetivo, array $niveles): void
    {
        $this->assertSame(0, $this->consultas[0][2]); // Schema::hasTable del middleware.
        $this->assertSame([PdoInactivacionObservado::MUTEX, [1], 1, false], $this->consultas[1]);
        $this->assertSame($niveles, array_values(array_map(fn ($q) => $q[2],
            array_filter($this->consultas, fn ($q) => $q[0] === PdoInactivacionObservado::MUTEX))));
        $lecturasUsuarios = array_values(array_filter($this->consultas,
            fn ($q) => str_starts_with($q[0], 'select * from `users` where `users`.`id` = ? limit 1')));
        $this->assertNotEmpty($lecturasUsuarios);
        $this->assertSame(101, (int) $lecturasUsuarios[0][1][0]); // Actor vigente del middleware.
        foreach ($lecturasUsuarios as $lectura) {
            $this->assertTrue($lectura[3]);
        }
        // Middleware, objetivo (cuando lo autoriza), y revalidaciones de la Policy.
        $this->assertSame($objetivo === null ? [] : [(int) $objetivo],
            array_map('intval', $lecturasUsuarios[1][1] ?? []));
    }

    private function assertCierre(?string $evento): void
    {
        $this->assertSame($this->pdo, $this->conexion->getRawPdo());
        $this->assertSame(0, $this->conexion->transactionLevel());
        $this->assertFalse($this->pdo->inTransaction());
        $this->assertSame(42, $this->canal->leer('B', 'lock_adquirido')['conexion']);
        $this->assertCount(1, glob($this->dir.'/*-lock_adquirido.json'));
        foreach (['confirmado', 'denegado'] as $resultado) {
            $this->assertSame($evento === $resultado, $this->canal->leer('B', $resultado) !== null);
        }
    }
}

/** Emula únicamente las sentencias de MariaDB que SQLite no soporta. */
final class PdoInactivacionObservado extends PDO
{
    public const MUTEX = 'select * from `role_module_state` where `id` = ? limit 1 for update';

    public int $commits = 0;

    public bool $fallarSegundoMutex = false;

    private int $mutexes = 0;

    public function __construct()
    {
        parent::__construct('sqlite::memory:');
        foreach (PlanConcurrencia::TABLAS as $tabla) {
            $columnas = match ($tabla) {
                'users' => ', name TEXT, apellido TEXT, email TEXT, email_verified_at TEXT, activo INTEGER, remember_token TEXT, updated_at TEXT',
                'roles' => ', name TEXT, guard_name TEXT, canonical_code TEXT, deleted_at TEXT',
                'model_has_roles' => ', model_type TEXT, model_id INTEGER, role_id INTEGER',
                'auditorias' => ', actor_user_id INTEGER, actor_nombre_snapshot TEXT, actor_email_snapshot TEXT, evento TEXT, modulo TEXT,
                    auditable_type TEXT, auditable_id INTEGER, valores_anteriores TEXT, valores_nuevos TEXT,
                    url TEXT, ip_address TEXT, user_agent TEXT, created_at TEXT',
                'role_module_state' => ', phase TEXT, revision INTEGER',
                default => '',
            };
            $this->exec('CREATE TABLE '.$tabla.' (id INTEGER PRIMARY KEY'.$columnas.')');
        }
        $this->exec("INSERT INTO role_module_state VALUES (1,'identidades_preparadas',8)");
        $this->exec("INSERT INTO roles VALUES (34,'superadmin','web','superadmin',NULL),(35,'administrador','web','administrador',NULL)");
        $this->exec("INSERT INTO users (id,name,email,email_verified_at,activo) VALUES
            (101,'BMC3-0123456789abcdef-a-actor','actor@example.invalid','2026-01-01',1),
            (202,'BMC3-0123456789abcdef-a-objetivo','objetivo@example.invalid','2026-01-01',1)");
        $this->exec("INSERT INTO model_has_roles VALUES (1,'".User::class."',101,34),(2,'".User::class."',202,34)");
    }

    public function getAttribute(int $attribute): mixed
    {
        return $attribute === PDO::ATTR_CONNECTION_STATUS ? '127.0.0.1 via TCP/IP' : parent::getAttribute($attribute);
    }

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        $query = match (true) {
            str_starts_with($query, 'SELECT CONNECTION_ID() conexion,DATABASE() db,') => "SELECT 42 conexion,'kinesiosoftcert' db,3307 port,'10.11.19-MariaDB' version,'kscertrun@localhost' login,
                    'kscertrun@127.0.0.1' cuenta,NULL rol,'REPEATABLE-READ' aislamiento,'InnoDB' motor,1 fk,1 checks,1 autocommit",
            $query === 'SHOW GRANTS FOR CURRENT_USER()' => "SELECT 'GRANT USAGE ON *.* TO fixture' UNION ALL SELECT 'GRANT SELECT, UPDATE, INSERT, DELETE ON `kinesiosoftcert`.* TO fixture'",
            $query === 'SELECT id,entorno_id,proposito FROM kinesiosoftcert.kscert_entorno'.($this->inTransaction() ? ' LOCK IN SHARE MODE' : '') => "SELECT 1 id,'".GuardasCertificacion::ENTORNO_ID."' entorno_id,'CERTIFICACION_SINTETICA' proposito",
            default => $query,
        };

        return parent::query($query, $fetchMode, ...$fetchModeArgs);
    }

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        if ($query === self::MUTEX && ++$this->mutexes === 2 && $this->fallarSegundoMutex) {
            throw new PDOException('Fallo SQL inducido en la Action anidada.');
        }
        $query = match (true) {
            str_starts_with($query, 'select exists (select 1 from information_schema.tables') => "select (? = 'kinesiosoftcert' and ? = 'role_module_state')",
            str_contains($query, 'from information_schema.columns') => "select 'deleted_at' name, 'timestamp' type_name, 'timestamp' type, NULL collation,
                    'YES' nullable, NULL `default`, '' extra, '' comment, NULL expression
                    where ? = 'kinesiosoftcert' and ? = 'roles'",
            str_starts_with($query, 'update `users` set ') => str_replace('`users`.`updated_at` = ?', '`updated_at` = ?', $query),
            default => str_ends_with($query, ' for update') ? substr($query, 0, -11) : $query,
        };

        return parent::prepare($query, $options);
    }

    public function commit(): bool
    {
        $this->commits++;

        return parent::commit();
    }
}
