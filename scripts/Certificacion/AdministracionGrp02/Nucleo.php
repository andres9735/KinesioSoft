<?php

declare(strict_types=1);

namespace Certificacion\Grp02;

use App\Models\Role;
use App\Services\RolesPermisos\ConciliarIdentidadRolesService;
use App\Services\RolesPermisos\NormalizarDenominacionRol;
use Closure;
use Illuminate\Cache\CacheManager;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Database\Connection;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\MySqlConnection;
use Illuminate\Database\Schema\Grammars\MySqlGrammar;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Schema;
use PDO;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

final class Nucleo
{
    public const MIGRATION = '2026_11_30_000001_add_role_identity_and_name_reservations';

    public const PACKAGE = 'C:/Users/Asus/KinesioSoft-Respaldos/certificacion/cert-20261130T164232Z-ab10d9bb4f3b439ab91b7e25e4cb74ae';

    public const RECOVERY = 'C:/Users/Asus/KinesioSoft-Recuperacion/ensayo-20261130T170642Z-6c47564e5e4f4a1e99b36bc4e16fa025';

    public const DUMP_HASH = 'e6e7dd4a8b12179445ab30a9eb830d55631d12df478cc39600fc2746bacb30cd';

    public const NEW_TABLES = ['role_module_state', 'role_name_reservations', 'role_operation_receipts'];

    public const MISSING = ['administrador', 'superadmin', 'paciente'];

    public static function exigir(bool $ok, string $reason): void
    {
        if (! $ok) {
            throw new RuntimeException($reason);
        }
    }

    public static function root(): string
    {
        return dirname(__DIR__, 3);
    }

    public static function json(string $path): array
    {
        return json_decode(file_get_contents($path), true, 128, JSON_THROW_ON_ERROR);
    }

    /** Sin Application, kernel, .env, providers, correo, cola ni cache persistente. */
    public static function contexto(Connection $connection): void
    {
        date_default_timezone_set('America/Argentina/Buenos_Aires');
        $app = new Container;
        Container::setInstance($app);
        $app->instance('config', new Repository([
            'auth' => ['defaults' => ['guard' => 'web']],
            'permission' => ['models' => ['role' => Role::class, 'permission' => Permission::class],
                'table_names' => ['roles' => 'roles'], 'teams' => false,
                'cache' => ['key' => 'grp02-administracion-local', 'store' => 'array']],
            'cache' => ['default' => 'array', 'stores' => ['array' => ['driver' => 'array', 'serialize' => false]]],
        ]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($app);
        DB::swap($connection);
        Schema::swap($connection->getSchemaBuilder());
        Model::clearBootedModels();
        Model::setConnectionResolver(new class($connection) implements ConnectionResolverInterface
        {
            public function __construct(private Connection $only) {}

            public function connection($name = null)
            {
                Nucleo::exigir($name === null || $name === 'cert', 'CONEXION_SECUNDARIA_PROHIBIDA');

                return $this->only;
            }

            public function getDefaultConnection()
            {
                return 'cert';
            }

            public function setDefaultConnection($name)
            {
                Nucleo::exigir($name === 'cert', 'CONEXION_FIJA');
            }
        });
        Model::setEventDispatcher(new Dispatcher($app));
        $app->instance(PermissionRegistrar::class, new PermissionRegistrar(new CacheManager($app)));
    }

    public static function migration(): object
    {
        return require self::root().'/database/migrations/'.self::MIGRATION.'.php';
    }

    /** El resolver PDO lanza si una futura versión intenta consultar el servidor. */
    public static function ddl(): array
    {
        $connection = new MySqlConnection(fn () => throw new RuntimeException('COMPILACION_INTENTO_PDO'), 'kinesiosoftcert', '', [
            'name' => 'cert', 'driver' => 'mysql', 'database' => 'kinesiosoftcert',
            'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'prefix' => '',
        ]);
        self::contexto($connection);
        $log = $connection->pretend(fn () => self::migration()->up());
        self::exigir(count($log) === 11 && array_filter($log, fn ($row) => $row['bindings'] !== []) === [], 'DDL_NO_ES_EL_PREVISTO');

        return array_column($log, 'query');
    }

    /** Hash compatible con el inventario certificado; sólo se publican huellas/recuentos. */
    public static function huella(array $rows): array
    {
        $hashes = [];
        foreach ($rows as $row) {
            $encoded = '';
            foreach ((array) $row as $cell) {
                $encoded .= $cell === null ? 'N;' : 'V'.strlen((string) $cell).':'.(string) $cell.';';
            }
            $hashes[] = hash('sha256', $encoded);
        }
        sort($hashes, SORT_STRING);

        return ['rows' => count($hashes), 'sha256' => hash('sha256', implode('', $hashes))];
    }

    public static function comprobarRolesIniciales(array $rows): void
    {
        self::exigir(count($rows) === 1 && (int) $rows[0]->id === 10
            && $rows[0]->name === 'kinesiologo' && $rows[0]->guard_name === 'web'
            && $rows[0]->canonical_code === null && $rows[0]->deleted_at === null, 'ROLES_INICIALES_INCOMPATIBLES');
        $normalizer = new NormalizarDenominacionRol;
        $existing = array_map(fn ($r) => $normalizer->normalizar($r->name)['clave'], $rows);
        foreach (self::MISSING as $name) {
            self::exigir(! in_array($normalizer->normalizar($name)['clave'], $existing, true), 'COLISION_IDENTIDAD');
        }
    }

    /** C y D comparten una única transacción exterior; los fallos nunca se reintentan. */
    public static function identidades(Connection $db, Politica $policy, Closure $verify, ?Closure $checkpoint = null): array
    {
        $checkpoint ??= static fn (string $phase) => null;
        $db->beginTransaction();
        try {
            $roles = $db->table('roles')->orderBy('id')->lockForUpdate()->get()->all();
            self::comprobarRolesIniciales($roles);
            foreach (self::NEW_TABLES as $table) {
                self::exigir($db->table($table)->orderBy('id')->lockForUpdate()->get()->isEmpty(), 'TABLA_NUEVA_NO_VACIA');
            }
            foreach (self::MISSING as $name) {
                $role = Role::create(['name' => $name, 'guard_name' => 'web']);
                self::exigir((int) $role->id > 10 && ! in_array((int) $role->id, $policy->owners, true), 'ID_NO_GENERADO_O_REPETIDO');
                $policy->owners[$name] = (int) $role->id;
                $checkpoint('identidad:'.$name);
            }
            $checkpoint('conciliacion');
            app(ConciliarIdentidadRolesService::class)->ejecutar([], true);
            $checkpoint('conciliacion_completada');
            $first = self::estado($db);
            self::comprobarEstado($first, $policy->owners);
            $writes = $policy->writes;
            app(ConciliarIdentidadRolesService::class)->ejecutar([], true);
            self::exigir($first === self::estado($db) && $writes === $policy->writes, 'CONCILIACION_NO_IDEMPOTENTE');
            $checkpoint('verificacion_precommit');
            $verify();
            $checkpoint('verificacion_final');
            self::exigir($db->transactionLevel() === 1 && $db->getPdo()->inTransaction(), 'TRANSACCION_EXTERIOR_PERDIDA');
            if ($db instanceof Conexion) {
                $db->confirmarVerificado();
            } else {
                $db->commit(); // Sólo SQLite en las pruebas desconectadas.
            }

            return ['ids' => $policy->owners, 'revision' => 1, 'idempotencia_sin_escrituras' => true];
        } catch (Throwable $e) {
            if ($db->transactionLevel() > 0 && $db->getPdo()->inTransaction()) {
                $db->rollBack(0);
            }
            throw $e;
        }
    }

    public static function estado(Connection $db): array
    {
        $out = [];
        foreach (['roles', ...self::NEW_TABLES] as $table) {
            $out[$table] = array_map(fn ($r) => (array) $r, $db->table($table)->orderBy('id')->get()->all());
        }

        return $out;
    }

    public static function comprobarEstado(array $state, array $owners): void
    {
        self::exigir(count($state['roles']) === 4 && count($state['role_name_reservations']) === 5
            && $state['role_operation_receipts'] === []
            && $state['role_module_state'] === [['id' => 1, 'phase' => 'identidades_preparadas', 'revision' => 1]], 'ESTADO_FINAL_INCOMPATIBLE');
        foreach ($state['roles'] as $role) {
            self::exigir(($owners[$role['name']] ?? null) === (int) $role['id'] && $role['canonical_code'] === $role['name']
                && $role['guard_name'] === 'web' && $role['deleted_at'] === null, 'IDENTIDAD_FINAL_INCOMPATIBLE');
        }
        $normalizer = new NormalizarDenominacionRol;
        $seen = [];
        foreach ($state['role_name_reservations'] as $reserve) {
            $name = $reserve['denomination'];
            $owner = $normalizer->canonicos()[$name] ?? null;
            self::exigir($owner !== null && ($owners[$owner] ?? null) === (int) $reserve['role_id']
                && $reserve['normalized_key'] === $normalizer->normalizar($name)['clave']
                && (int) $reserve['normalizer_version'] === 1 && ! isset($seen[$name]), 'RESERVA_FINAL_INCOMPATIBLE');
            $seen[$name] = true;
        }
    }
}

/** Perfil administrativo separado. SQL completo y bindings efectivos, nunca SELECT genérico. */
final class Politica
{
    public array $owners = ['kinesiologo' => 10];

    public int $writes = 0;

    public int $ddlPosition = 0;

    public array $inserted = [];

    public function __construct(public string $phase, private array $ddl = [], public int $batch = 0) {}

    public function sql(string $sql, array $bindings, bool $transaction): void
    {
        Nucleo::exigir(! preg_match('~;|--|/\*|\*/|#~', $sql), 'SQL_MULTIPLE_O_COMENTADO');
        if ($this->phase === 'ddl' && ($this->ddl[$this->ddlPosition] ?? null) === $sql && $bindings === []) {
            Nucleo::exigir(! $transaction, 'DDL_EN_TRANSACCION');
            $this->ddlPosition++;

            return;
        }
        $columns = (new MySqlGrammar(new MySqlConnection(fn () => null)))->compileColumns(null, 'roles');
        if ($sql === $columns && $bindings === []) {
            return; // schema() es la conexión fija validada, sólo columns/roles.
        }
        if (preg_match('/\Aselect \* from `(roles|role_name_reservations|role_module_state|role_operation_receipts)` order by `id` asc(?: for update)?\z/D', $sql) && $bindings === []) {
            return;
        }
        if ($sql === 'select * from `role_module_state` where `id` = ? limit 1 for update' && $bindings === [1]) {
            return;
        }
        if ($sql === 'select * from `roles` where `name` = ? and `guard_name` = ? and `roles`.`deleted_at` is null limit 1'
            && count($bindings) === 2 && in_array($bindings[0], Nucleo::MISSING, true) && $bindings[1] === 'web') {
            return;
        }
        if ($this->phase === 'dml' && $transaction
            && $sql === 'update `roles` set `canonical_code` = ? where `id` = ?' && $bindings === ['kinesiologo', 10]) {
            $this->writes++;

            return;
        }
        if ($this->phase === 'dml' && $transaction
            && $sql === 'update `role_module_state` set `phase` = ?, `revision` = ? where `id` = ?'
            && $bindings === ['identidades_preparadas', 1, 1]) {
            $this->writes++;

            return;
        }
        if (preg_match('/\Ainsert into `(roles|role_name_reservations|role_module_state|migrations)` \((`[a-z_]+`(?:, `[a-z_]+`)*)\) values \((\?(?:, \?)*)\)\z/D', $sql, $m)) {
            $keys = explode(', ', str_replace('`', '', $m[2]));
            Nucleo::exigir(count($keys) === count($bindings) && count(array_unique($keys)) === count($keys), 'INSERT_AMBIGUO');
            $data = array_combine($keys, $bindings);
            ksort($data);
            $valid = false;
            if ($this->phase === 'ddl' && $m[1] === 'migrations') {
                $valid = $this->ddlPosition === 11 && $this->writes === 0 && $data === ['batch' => $this->batch, 'migration' => Nucleo::MIGRATION];
            } elseif ($this->phase === 'dml' && $transaction) {
                if ($m[1] === 'roles' && array_keys($data) === ['canonical_code', 'created_at', 'guard_name', 'name', 'updated_at']) {
                    $valid = in_array($data['name'], Nucleo::MISSING, true) && ! isset($this->inserted[$data['name']])
                        && $data['canonical_code'] === $data['name'] && $data['guard_name'] === 'web'
                        && self::fecha($data['created_at']) && $data['created_at'] === $data['updated_at'];
                    if ($valid) {
                        $this->inserted[$data['name']] = true;
                    }
                } elseif ($m[1] === 'role_module_state') {
                    $valid = $data === ['id' => 1, 'phase' => 'preparacion', 'revision' => 0];
                } elseif ($m[1] === 'role_name_reservations'
                    && array_keys($data) === ['denomination', 'normalized_key', 'normalizer_version', 'registered_at', 'role_id']) {
                    $n = new NormalizarDenominacionRol;
                    $owner = $n->canonicos()[$data['denomination']] ?? null;
                    $valid = $owner !== null && isset($this->owners[$owner]) && is_int($data['role_id']) && $data['role_id'] === $this->owners[$owner]
                        && $data['normalized_key'] === $n->normalizar($data['denomination'])['clave']
                        && $data['normalizer_version'] === 1 && self::fecha($data['registered_at']);
                }
            }
            Nucleo::exigir($valid, 'DML_FUERA_DEL_PLAN');
            $this->writes++;

            return;
        }
        throw new RuntimeException('SQL_FUERA_DEL_PLAN');
    }

    private static function fecha(mixed $value): bool
    {
        return is_string($value) && preg_match('/\A\d{4}-\d\d-\d\d \d\d:\d\d:\d\d\z/D', $value) === 1;
    }
}

final class Conexion extends MySqlConnection
{
    private bool $verified = false;

    public function __construct(private readonly PDO $original, public readonly Politica $policy)
    {
        parent::__construct($original, 'kinesiosoftcert', '', ['name' => 'cert', 'driver' => 'mysql', 'database' => 'kinesiosoftcert',
            'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'prefix' => '']);
        $this->setReconnector(fn () => throw new RuntimeException('RECONEXION_PROHIBIDA'));
    }

    protected function runQueryCallback($query, $bindings, Closure $callback)
    {
        Nucleo::exigir($this->getRawPdo() === $this->original, 'PDO_SUSTITUIDO');
        $this->policy->sql($query, $this->prepareBindings($bindings), $this->transactionLevel() > 0 && $this->original->inTransaction());

        return parent::runQueryCallback($query, $bindings, $callback);
    }

    public function transaction(Closure $callback, $attempts = 1)
    {
        Nucleo::exigir($this->transactionLevel() === 1 && $this->original->inTransaction(), 'FALTA_TRANSACCION_EXTERIOR');

        return parent::transaction(function ($db) use ($callback) {
            $result = $callback($db);
            Nucleo::exigir($this->transactionLevel() === 2 && $this->original->inTransaction(), 'SAVEPOINT_PERDIDO');

            return $result;
        }, 1);
    }

    public function confirmarVerificado(): void
    {
        $this->verified = true;
        $this->commit();
        $this->verified = false;
    }

    public function commit()
    {
        Nucleo::exigir($this->verified && $this->transactionLevel() === 1, 'COMMIT_NO_VERIFICADO');
        parent::commit();
    }

    public function getReadPdo()
    {
        return $this->getPdo();
    }

    public function setPdo($pdo)
    {
        Nucleo::exigir($pdo === $this->original, 'SUSTITUCION_PDO_PROHIBIDA');

        return parent::setPdo($pdo);
    }

    public function setReadPdo($pdo)
    {
        Nucleo::exigir($pdo === $this->original, 'REPLICA_PROHIBIDA');

        return parent::setReadPdo($pdo);
    }
}
