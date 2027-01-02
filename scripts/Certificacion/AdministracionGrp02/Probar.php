<?php

declare(strict_types=1);

use App\Models\Role;
use Certificacion\Grp02\Conexion;
use Certificacion\Grp02\Nucleo;
use Certificacion\Grp02\Operacion;
use Certificacion\Grp02\Politica;
use Illuminate\Database\SQLiteConnection;

require __DIR__.'/ejecutar-librerias.php';

$tests = 0;
$assertions = 0;
function check(bool $ok, string $label): void
{
    global $assertions;
    $assertions++;
    if (! $ok) {
        throw new RuntimeException($label);
    }
}
function rejected(callable $action): void
{
    try {
        $action();
    } catch (Throwable) {
        check(true, 'rechazo');

        return;
    }
    check(false, 'Se esperaba rechazo');
}
function test(string $name, callable $body): void
{
    global $tests;
    $body();
    $tests++;
    echo 'PASS '.$name."\n";
}
function sqlite(?PDO $fixturePdo = null): array
{
    check(PDO::getAvailableDrivers() === ['sqlite'], 'El proceso sólo admite SQLite');
    $pdo = $fixturePdo ?? new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('PRAGMA foreign_keys=ON');
    $db = new SQLiteConnection($pdo, ':memory:', '', ['name' => 'cert', 'database' => ':memory:', 'driver' => 'sqlite', 'prefix' => '']);
    Nucleo::contexto($db);
    $pdo->exec('CREATE TABLE roles(id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(255) NOT NULL, guard_name VARCHAR(255) NOT NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, UNIQUE(name,guard_name))');
    $pdo->exec("INSERT INTO roles(id,name,guard_name) VALUES(10,'kinesiologo','web')");
    $pdo->exec('CREATE TABLE users(id INTEGER PRIMARY KEY)');
    $pdo->exec('CREATE TABLE auditorias(id INTEGER PRIMARY KEY)');
    $pdo->exec('CREATE TABLE model_has_roles(role_id INTEGER, model_id INTEGER)');
    $pdo->exec('INSERT INTO model_has_roles VALUES(10,7)');
    $pdo->exec('CREATE TABLE role_has_permissions(role_id INTEGER, permission_id INTEGER)');
    $pdo->exec('INSERT INTO role_has_permissions VALUES(10,9)');
    Nucleo::migration()->up();
    $policy = new Politica('dml');
    $db->beforeExecuting(function ($sql, $bindings, $connection) use ($policy): void {
        // Sólo el arnés local traduce las comillas de SQLite. Producción valida MySQL literal.
        if (preg_match('/\A(?:insert|update|delete|alter|create|drop|replace|truncate)\b/i', $sql)) {
            $policy->sql(str_replace('"', '`', $sql), $connection->prepareBindings($bindings), $connection->getPdo()->inTransaction());
        }
    });

    return [$db, $policy];
}

/** Sólo para pruebas: la conexión MySQL real conserva su guarda antes de traducir a SQLite. */
final class PdoMySqlSimulado extends PDO
{
    public function __construct()
    {
        parent::__construct('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    }

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        if (str_contains($query, 'from information_schema.columns')) {
            $query = "select name, lower(type) type_name, type, null collation, case when [notnull]=0 then 'YES' else 'NO' end nullable, dflt_value as [default], '' comment, '' expression, '' extra from pragma_table_info('roles') order by cid";
        } else {
            $query = preg_replace('/ for update$/', '', $query);
        }

        return parent::prepare($query, $options);
    }
}

test('Conexión administrativa MySQL y SQL Laravel reales sobre PDO SQLite simulado', function (): void {
    $pdo = new PdoMySqlSimulado;
    sqlite($pdo);
    $policy = new Politica('dml');
    $db = new Conexion($pdo, $policy);
    Nucleo::contexto($db);
    rejected(fn () => $db->commit());
    rejected(fn () => $db->transaction(fn () => null));
    rejected(fn () => $db->setReadPdo(new PDO('sqlite::memory:')));
    rejected(fn () => $db->setPdo(null));
    $result = Nucleo::identidades($db, $policy, fn () => null);
    check($result['revision'] === 1 && $policy->writes === 11, 'Perfil real acepta modelo y conciliación');
    rejected(fn () => $db->statement('DROP TABLE roles'));
    rejected(fn () => $db->update('update `roles` set `canonical_code` = ? where `id` = ?', ['kinesiologo', 10]));
});
function snapshot(SQLiteConnection $db): array
{
    $out = [];
    foreach (['roles', ...Nucleo::NEW_TABLES, 'model_has_roles', 'role_has_permissions'] as $table) {
        $out[$table] = array_map(fn ($row) => (array) $row, $db->select('select * from "'.$table.'"'));
    }

    return $out;
}

test('DDL desconectado: once instrucciones y un solo destino', function (): void {
    $ddl = Nucleo::ddl();
    check(count($ddl) === 11, 'Once DDL');
    check(count(array_filter($ddl, fn ($s) => preg_match('/\A\s*(drop|truncate|delete|update|use|create database)\b/i', $s))) === 0, 'Sin otras operaciones');
    $policy = new Politica('ddl', $ddl, 12);
    foreach ($ddl as $sql) {
        $policy->sql($sql, [], false);
    }
    $policy->sql('insert into `migrations` (`batch`, `migration`) values (?, ?)', [12, Nucleo::MIGRATION], false);
    check($policy->ddlPosition === 11 && $policy->writes === 1, 'DDL y un registro');
    rejected(fn () => $policy->sql($ddl[0], [], false));
});
test('Identidades oficiales, servicio real, reservas, revisión e idempotencia', function (): void {
    [$db, $policy] = sqlite();
    $before = snapshot($db);
    $result = Nucleo::identidades($db, $policy, function () use ($db, $before): void {
        $now = snapshot($db);
        check($now['model_has_roles'] === $before['model_has_roles'], 'Usuarios intactos');
        check($now['role_has_permissions'] === $before['role_has_permissions'], 'Permisos intactos');
    });
    check($result['ids']['kinesiologo'] === 10 && count($result['ids']) === 4, 'IDs generados, rol histórico conservado');
    check($result['revision'] === 1 && $result['idempotencia_sin_escrituras'], 'Conciliación repetida');
    check($db->transactionLevel() === 0 && ! $db->getPdo()->inTransaction(), 'Commit exterior terminado');
    Nucleo::comprobarEstado(Nucleo::estado($db), $result['ids']);
    check($policy->writes === 11, '3 roles, 1 canonical, 5 reservas, estado insert/update');
});
foreach (['identidad:administrador', 'identidad:superadmin', 'identidad:paciente', 'conciliacion', 'conciliacion_completada', 'verificacion_precommit', 'verificacion_final'] as $point) {
    test('Rollback conjunto en '.$point, function () use ($point): void {
        [$db, $policy] = sqlite();
        $before = snapshot($db);
        rejected(fn () => Nucleo::identidades($db, $policy, fn () => null, function ($now) use ($point): void {
            if ($now === $point) {
                throw new RuntimeException('FALLO_SIMULADO');
            }
        }));
        check(snapshot($db) === $before, 'Estado lógico íntegro después del rollback');
        check(! $db->getPdo()->inTransaction() && $db->transactionLevel() === 0, 'Sin transacción pendiente');
    });
}
foreach (['role_name_reservations', 'role_module_state'] as $table) {
    test('Fallo SQL real dentro del servicio: '.$table, function () use ($table): void {
        [$db, $policy] = sqlite();
        $before = snapshot($db);
        $db->getPdo()->exec('CREATE TRIGGER fallo BEFORE INSERT ON '.$table." BEGIN SELECT RAISE(ABORT,'fallo simulado'); END");
        rejected(fn () => Nucleo::identidades($db, $policy, fn () => null));
        check(snapshot($db) === $before, 'Rollback incluye roles y trabajo parcial del servicio');
    });
}
foreach (["UPDATE roles SET guard_name='api'", "UPDATE roles SET name='KINESIÓLOGO'", "INSERT INTO roles(name,guard_name) VALUES('paciente','web')", "UPDATE roles SET canonical_code='paciente'"] as $mutation) {
    test('Inventario incompatible se rechaza: '.hash('crc32b', $mutation), function () use ($mutation): void {
        [$db, $policy] = sqlite();
        $db->getPdo()->exec($mutation); // Preparación exclusivamente SQLite del caso negativo.
        $before = snapshot($db);
        rejected(fn () => Nucleo::identidades($db, $policy, fn () => null));
        check(snapshot($db) === $before, 'El preflight no regulariza ni inserta parcialmente');
    });
}
$blocked = [
    ['DROP TABLE roles', []],
    ['select * from information_schema.columns', []],
    ['select * from `otro`.`roles` order by `id` asc', []],
    ['select * from `roles` order by `id` asc; delete from roles', []],
    ['select * from `roles` order by `id` asc /* otro */', []],
    ['delete from `roles` where `id` = ?', [10]],
    ['update `roles` set `canonical_code` = ? where `id` = ?', ['paciente', 10]],
    ['update `roles` set `canonical_code` = ? where `id` = ?', ['kinesiologo', 11]],
    ['update `role_module_state` set `phase` = ?, `revision` = ? where `id` = ?', ['identidades_preparadas', 2, 1]],
    ['insert into `migrations` (`batch`, `migration`) values (?, ?)', [12, Nucleo::MIGRATION]],
    ['insert into `role_module_state` (`id`, `phase`, `revision`) values (?, ?, ?)', [2, 'preparacion', 0]],
    ['select * from `roles` order by `id` asc', ['binding extra']],
];
foreach ($blocked as $i => [$sql, $bindings]) {
    test('Guarda negativa '.($i + 1), fn () => rejected(fn () => (new Politica('dml'))->sql($sql, $bindings, true)));
}
test('No DML fuera de transacción ni mediante cuenta migradora', function (): void {
    $sql = 'update `roles` set `canonical_code` = ? where `id` = ?';
    rejected(fn () => (new Politica('dml'))->sql($sql, ['kinesiologo', 10], false));
    rejected(fn () => (new Politica('ddl'))->sql($sql, ['kinesiologo', 10], true));
});
test('Bindings de identidades y reservas no permiten alterar dueño, código, versión o guard', function (): void {
    $date = '2026-11-30 12:00:00';
    $roles = 'insert into `roles` (`canonical_code`, `created_at`, `guard_name`, `name`, `updated_at`) values (?, ?, ?, ?, ?)';
    foreach ([['administrador', $date, 'api', 'administrador', $date], ['paciente', $date, 'web', 'administrador', $date],
        ['kinesiologo', $date, 'web', 'kinesiologo', $date], ['administrador', $date, 'web', 'administrador', 'otro']] as $bindings) {
        rejected(fn () => (new Politica('dml'))->sql($roles, $bindings, true));
    }
    $reserve = 'insert into `role_name_reservations` (`denomination`, `normalized_key`, `normalizer_version`, `registered_at`, `role_id`) values (?, ?, ?, ?, ?)';
    foreach ([['kinesiologo', 'kinesiologo', 1, $date, 11], ['kinesiologo', 'paciente', 1, $date, 10],
        ['kinesiologo', 'kinesiologo', 2, $date, 10], ['kinesiologo', 'kinesiologo', 1, $date, 10.5],
        ['historia inventada', 'historia inventada', 1, $date, 10]] as $bindings) {
        rejected(fn () => (new Politica('dml'))->sql($reserve, $bindings, true));
    }
});
test('DDL fuera de orden y registro prematuro/ajeno se rechazan', function (): void {
    $ddl = Nucleo::ddl();
    rejected(fn () => (new Politica('ddl', $ddl))->sql($ddl[1], [], false));
    rejected(fn () => (new Politica('ddl', $ddl))->sql($ddl[0], [], true));
    rejected(fn () => (new Politica('ddl', $ddl, 12))->sql('insert into `migrations` (`batch`, `migration`) values (?, ?)', [12, 'otra'], false));
});
test('Sin conexión secundaria en modelos', function (): void {
    [$db] = sqlite();
    rejected(fn () => Role::on('otra')->first());
});
test('Huella lógica preserva duplicados, NULL y límites de celdas', function (): void {
    check(Nucleo::huella([[null]]) !== Nucleo::huella([['']]), 'NULL diferente de vacío');
    check(Nucleo::huella([['a', 'bc']]) !== Nucleo::huella([['ab', 'c']]), 'Sin ambigüedad de concatenación');
    check(Nucleo::huella([[1], [2]]) === Nucleo::huella([[2], [1]]), 'Independiente del orden');
    check(Nucleo::huella([[1], [1]]) !== Nucleo::huella([[1]]), 'Conserva multiplicidad');
});
test('Plan y respaldo certificado verificados; manipulación rechazada sin PDO MySQL', function (): void {
    $plan = Nucleo::json(__DIR__.'/plan.json');
    $base = Operacion::verificarPlan($plan);
    check(count($base['tables']) === 65 && count($base['migrations']) === 62, 'Baseline protegido');
    $plan['ddl'][0] .= ' extra';
    rejected(fn () => Operacion::verificarPlan($plan));
});
test('Preflight operativo incompleto termina antes de conectar', function (): void {
    $evidence = [];
    $result = Operacion::ejecutar([], function ($point, $data) use (&$evidence): void {
        $evidence[$point] = $data;
    });
    check(! $result['ok'] && ! $result['ddl_started'] && $result['state'] === 'SIN_DDL', 'Falló sin DDL');
    check($result['reason'] === 'AUTORIZACION_O_PLAN_AUSENTE', 'Motivo acotado');
});
test('Identidad efectiva: puerto, cuenta, esquema, rol, versión y restricciones', function (): void {
    $base = Nucleo::json(Nucleo::PACKAGE.'/inventario-antes.json');
    $id = $base['identity'] + ['timezone' => 'SYSTEM', 'isolation_level' => 'REPEATABLE-READ'];
    Operacion::validarIdentidad($id, 'kscertmig', $base, '127.0.0.1 via TCP/IP');
    check(true, 'Identidad certificada aceptada');
    foreach (['port' => 3306, 'db' => 'otro', 'account' => 'root@localhost', 'active_role' => 'admin',
        'version' => 'otra', 'fk' => 0, 'checks' => 0, 'datadir' => 'otro', 'timezone' => '+00:00', 'isolation_level' => 'READ-COMMITTED'] as $key => $value) {
        $bad = $id;
        $bad[$key] = $value;
        rejected(fn () => Operacion::validarIdentidad($bad, 'kscertmig', $base, '127.0.0.1 via TCP/IP'));
    }
    rejected(fn () => Operacion::validarIdentidad($id, 'kscertmig', $base, 'localhost via socket'));
    rejected(fn () => Operacion::validarIdentidad($id, 'root', $base, '127.0.0.1 via TCP/IP'));
});
test('Privilegios: baseline exacto, sin ampliaciones ni reducciones', function (): void {
    $base = Nucleo::json(Nucleo::PACKAGE.'/inventario-antes.json');
    Operacion::validarPrivilegios($base['grants'], 'kscertmig', $base);
    check(true, 'Privilegios originales aceptados');
    rejected(fn () => Operacion::validarPrivilegios(array_slice($base['grants'], 1), 'kscertmig', $base));
    rejected(fn () => Operacion::validarPrivilegios([...$base['grants'], 'GRANT ALL PRIVILEGES ON *.* TO x'], 'kscertmig', $base));
    rejected(fn () => Operacion::validarPrivilegios($base['grants'], 'kscertrun', $base));
});
test('Inventario distinto, estructuras parciales o migraciones alteradas bloquean', function (): void {
    $base = Nucleo::json(Nucleo::PACKAGE.'/inventario-antes.json');
    Operacion::compararInicial($base, $base);
    check(true, 'Baseline original aceptado');
    foreach (['logical', 'definitions', 'migrations'] as $part) {
        $bad = $base;
        $bad[$part] = [];
        rejected(fn () => Operacion::compararInicial($base, $bad));
    }
    $partial = $base;
    $partial['definitions']['tables']['roles'] .= ' `canonical_code`';
    rejected(fn () => Operacion::compararInicial($base, $partial));
});
echo json_encode(['ok' => true, 'tests' => $tests, 'assertions' => $assertions, 'drivers' => PDO::getAvailableDrivers(),
    'database' => ':memory:', 'mariadb_connections' => 0], JSON_THROW_ON_ERROR)."\n";
