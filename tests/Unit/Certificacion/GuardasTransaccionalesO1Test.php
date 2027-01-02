<?php

namespace Tests\Unit\Certificacion;

use PDO;
use PDOStatement;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use RuntimeException;
use Tests\Integration\Certificacion\Support\Concurrencia\ConexionConcurrencia;
use Tests\Integration\Certificacion\Support\Concurrencia\EntornoConcurrencia;
use Tests\Integration\Certificacion\Support\Concurrencia\PlanConcurrencia;
use Tests\Integration\Certificacion\Support\Concurrencia\RegistroEnsayo;
use Tests\Integration\Certificacion\Support\GuardasCertificacion;
use Tests\Integration\Certificacion\Support\RegistroFixtures;

final class GuardasTransaccionalesO1Test extends TestCase
{
    private PdoGuardaObservado $pdo;

    private ConexionConcurrencia $conexion;

    private array $inspeccionAnterior;

    protected function setUp(): void
    {
        $this->assertSame(['sqlite'], PDO::getAvailableDrivers());
        $area = getenv('BM3C_OFFLINE_AREA');
        $this->assertTrue(is_string($area) && is_dir($area));
        $dir = $area.'/o1-'.bin2hex(random_bytes(8));
        mkdir($dir, 0700);
        $inspeccion = new ReflectionProperty(EntornoConcurrencia::class, 'inspeccion');
        $this->inspeccionAnterior = $inspeccion->getValue();
        $inspeccion->setValue(null, ['vence_utc' => gmdate('c', time() + 600)]);
        $this->pdo = new PdoGuardaObservado;
        $registro = new RegistroFixtures;
        $registro->registrar('users', 1);
        $id = EntornoConcurrencia::verificarPdo($this->pdo);
        $this->conexion = new ConexionConcurrencia($this->pdo, ['name' => 'cert'],
            fn () => EntornoConcurrencia::verificarPdo($this->pdo, conexionEsperada: $id),
            $registro, 'BMC3-0123456789abcdef-a', RegistroEnsayo::callback($dir, 'B'));
        $this->conexion->habilitarEscrituras();
        $this->pdo->sql = [];
    }

    protected function tearDown(): void
    {
        if (isset($this->inspeccionAnterior)) {
            (new ReflectionProperty(EntornoConcurrencia::class, 'inspeccion'))->setValue(null, $this->inspeccionAnterior);
        }
        parent::tearDown();
    }

    private function mutex(): void
    {
        $row = $this->conexion->table('role_module_state')->where('id', 1)->lockForUpdate()->first();
        $this->assertSame(8, $row->revision);
    }

    public function test_secuencia_del_marcador_metadatos_mutex_y_savepoint(): void
    {
        $lectura = 'select id from users';
        $this->conexion->select($lectura);
        $this->assertSame(['identidad', PdoGuardaObservado::MARCADOR, 'grants', $lectura], $this->pdo->sql);

        $this->conexion->beginTransaction();
        $this->conexion->beginTransaction();
        $this->assertSame(2, $this->conexion->transactionLevel());
        $this->pdo->sql = [];
        $this->assertTrue($this->conexion->getSchemaBuilder()->hasTable('role_module_state'));
        $this->assertSame(['deleted_at'], $this->conexion->getSchemaBuilder()->getColumnListing('roles'));
        $this->mutex();
        $guarda = ['identidad', PdoGuardaObservado::COMPARTIDA, 'grants'];
        $this->assertSame([...$guarda, 'existencia', ...$guarda, 'columnas', ...$guarda, PdoGuardaObservado::MUTEX],
            array_slice($this->pdo->sql, 0, 12));
        $this->assertSame(array_map(fn ($tabla) => 'SELECT * FROM `'.$tabla.'`', PlanConcurrencia::TABLAS),
            array_slice($this->pdo->sql, 12));

        $this->conexion->commit(); // Sólo termina el nivel anidado.
        $this->assertSame(0, $this->pdo->commits);
        $this->conexion->beginTransaction();
        $this->conexion->update('update `users` set `activo` = ? where `id` = ?', [0, 1]);
        $this->conexion->rollBack();
        $this->assertSame(1, $this->conexion->transactionLevel());
        $this->assertSame(1, $this->conexion->table('users')->value('activo'));
        $this->pdo->sql = [];
        $this->conexion->select($lectura);
        $this->assertSame([...$guarda, $lectura], $this->pdo->sql);
        $this->pdo->sql = [];
        $this->conexion->commit();
        $this->assertSame(1, $this->pdo->commits);
        $this->assertSame($guarda, array_slice($this->pdo->sql, 0, count($guarda)));
        $this->assertFalse($this->pdo->inTransaction());
        $this->assertSame(0, $this->conexion->transactionLevel());
        $this->pdo->sql = [];
        $this->conexion->select($lectura);
        $this->assertSame(['identidad', PdoGuardaObservado::MARCADOR, 'grants', $lectura], $this->pdo->sql);
    }

    public static function consultasPrematuras(): array
    {
        return [
            'lectura funcional' => ['select id from users', [], 'select'],
            'DML propio' => ['update `users` set `activo` = ? where `id` = ?', [0, 1], 'update'],
            'otra fila del mutex' => [PdoGuardaObservado::MUTEX, [2], 'select'],
            'otro predicado' => ['select * from `role_module_state` where `revision` = ? limit 1 for update', [1], 'select'],
            'metadatos ajenos a la plantilla' => ['select id from users where exists (select 1 from information_schema.tables)', [], 'select'],
        ];
    }

    #[DataProvider('consultasPrematuras')]
    public function test_rechaza_sin_delegar_sql_antes_del_mutex(string $sql, array $bindings, string $metodo): void
    {
        $this->expectException(RuntimeException::class);
        try {
            $this->conexion->transaction(fn () => $this->conexion->{$metodo}($sql, $bindings));
        } finally {
            $this->assertSame(['identidad', PdoGuardaObservado::COMPARTIDA, 'grants'], $this->pdo->sql);
            $this->assertFalse($this->pdo->inTransaction());
            $this->assertSame(0, $this->pdo->commits);
        }
    }

    public static function fallosIdentidad(): array
    {
        return [
            'marcador ausente' => ['DELETE FROM marcador', 'identidad efectiva'],
            'marcador adicional' => ['INSERT INTO marcador SELECT * FROM marcador', 'identidad efectiva'],
            'marcador alterado' => ["UPDATE marcador SET proposito='otro'", 'identidad efectiva'],
            'privilegios inesperados' => ["INSERT INTO grants VALUES ('GRANT ALL ON otro.* TO sintetico')", 'privilegios fuera del perfil'],
            'sesión distinta con el mismo objeto PDO' => ['UPDATE identidad SET conexion=2', 'Sesión PDO distinta'],
        ];
    }

    #[DataProvider('fallosIdentidad')]
    public function test_una_guarda_fallida_incluso_capturada_impide_confirmar(string $alteracion, string $mensaje): void
    {
        $this->expectExceptionMessage('Operación detenida por una guarda anterior');
        try {
            $this->conexion->transaction(function () use ($alteracion, $mensaje): void {
                $this->mutex();
                $this->conexion->update('update `users` set `activo` = ? where `id` = ?', [0, 1]);
                $this->pdo->exec($alteracion);
                $this->pdo->sql = [];
                try {
                    $this->conexion->select('select id from users');
                    $this->fail('Una guarda inválida permitió consultar.');
                } catch (RuntimeException $error) {
                    $this->assertStringContainsString($mensaje, $error->getMessage());
                }
                $this->assertNotContains('select id from users', $this->pdo->sql);
            });
        } finally {
            $this->assertSame(0, $this->pdo->commits);
            $this->assertFalse($this->pdo->inTransaction());
            $this->assertSame(1, $this->pdo->query('SELECT activo FROM users')->fetchColumn());
        }
    }

    public function test_revalida_vigencia_al_confirmar_el_exterior(): void
    {
        $this->expectExceptionMessage('Inspección administrativa vencida');
        try {
            $this->conexion->transaction(function (): void {
                $this->mutex();
                (new ReflectionProperty(EntornoConcurrencia::class, 'inspeccion'))->setValue(null, ['vence_utc' => gmdate('c', time() - 5)]);
            });
        } finally {
            $this->assertSame(0, $this->pdo->commits);
            $this->assertFalse($this->pdo->inTransaction());
        }
    }

    public function test_preflight_completo_en_transaccion_falla_antes_de_consultar(): void
    {
        $this->expectExceptionMessage('preflight completo');
        $this->pdo->beginTransaction();
        try {
            EntornoConcurrencia::verificarPdo($this->pdo, true);
        } finally {
            $this->assertSame([], $this->pdo->sql);
            $this->pdo->rollBack();
        }
    }

    public function test_pdo_ausente_se_rechaza_antes_de_validar_el_original(): void
    {
        $this->assertSame($this->pdo, $this->conexion->getReadPdo());
        $this->conexion->disconnect();
        $this->expectExceptionMessage('PDO reemplazado');
        try {
            $this->conexion->select('select id from users');
        } finally {
            $this->assertSame([], $this->pdo->sql);
        }
    }

    public static function settersPdo(): array
    {
        return [['setPdo'], ['setReadPdo']];
    }

    #[DataProvider('settersPdo')]
    public function test_rechaza_sustituir_el_pdo_autorizado(string $setter): void
    {
        $this->expectException(RuntimeException::class);
        try {
            $this->conexion->{$setter}(new PDO('sqlite::memory:'));
        } finally {
            $this->assertSame($this->pdo, $this->conexion->getRawPdo());
            $this->assertSame($this->pdo, $this->conexion->getReadPdo());
            $this->assertSame([], $this->pdo->sql);
        }
    }

    public static function desajustes(): array
    {
        return ['sólo PDO' => [false], 'sólo Laravel' => [true]];
    }

    #[DataProvider('desajustes')]
    public function test_desacuerdo_laravel_pdo_falla_antes_de_leer(bool $soloLaravel): void
    {
        if ($soloLaravel) {
            $this->conexion->beginTransaction();
            $this->pdo->rollBack();
        } else {
            $this->pdo->beginTransaction();
        }
        $this->expectExceptionMessage('no concuerda con el PDO');
        try {
            $this->conexion->select('select id from users');
        } finally {
            $this->assertSame([], $this->pdo->sql);
            $this->assertSame(0, $this->pdo->commits);
        }
    }
}

/** SQLite ejecuta transacciones y savepoints. Sólo se traducen las consultas específicas de MariaDB. */
final class PdoGuardaObservado extends PDO
{
    public const MARCADOR = 'SELECT id,entorno_id,proposito FROM kinesiosoftcert.kscert_entorno';

    public const COMPARTIDA = self::MARCADOR.' LOCK IN SHARE MODE';

    public const MUTEX = 'select * from `role_module_state` where `id` = ? limit 1 for update';

    public array $sql = [];

    public int $commits = 0;

    public function __construct()
    {
        parent::__construct('sqlite::memory:');
        foreach (PlanConcurrencia::TABLAS as $tabla) {
            $extra = match ($tabla) {
                'role_module_state' => ', phase TEXT, revision INTEGER',
                'users' => ', activo INTEGER',
                default => '',
            };
            $this->exec('CREATE TABLE '.$tabla.' (id INTEGER PRIMARY KEY'.$extra.')');
        }
        $this->exec("INSERT INTO role_module_state VALUES (1,'identidades_preparadas',8)");
        $this->exec('INSERT INTO users VALUES (1,1)');
        $this->exec("CREATE TABLE identidad AS SELECT 1 conexion,'kinesiosoftcert' db,3307 port,'10.11.19-MariaDB' version,
            'kscertrun@localhost' login,'kscertrun@127.0.0.1' cuenta,NULL rol,'REPEATABLE-READ' aislamiento,'InnoDB' motor,1 fk,1 checks,1 autocommit");
        $this->exec("CREATE TABLE marcador AS SELECT 1 id,'".GuardasCertificacion::ENTORNO_ID."' entorno_id,'CERTIFICACION_SINTETICA' proposito");
        $this->exec("CREATE TABLE grants AS SELECT 'GRANT USAGE ON *.* TO sintetico' UNION ALL SELECT 'GRANT SELECT, UPDATE, INSERT, DELETE ON `kinesiosoftcert`.* TO sintetico'");
    }

    public function getAttribute(int $attribute): mixed
    {
        return $attribute === PDO::ATTR_CONNECTION_STATUS ? '127.0.0.1 via TCP/IP' : parent::getAttribute($attribute);
    }

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        if (str_starts_with($query, 'SELECT CONNECTION_ID() conexion,DATABASE() db,')) {
            $this->sql[] = 'identidad';

            return parent::query('SELECT * FROM identidad');
        }
        if ($query === 'SHOW GRANTS FOR CURRENT_USER()') {
            $this->sql[] = 'grants';

            return parent::query('SELECT * FROM grants');
        }
        $this->sql[] = $query;
        if (in_array($query, [self::MARCADOR, self::COMPARTIDA], true)) {
            return parent::query('SELECT * FROM marcador');
        }

        return parent::query($query, $fetchMode, ...$fetchModeArgs);
    }

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        if (str_starts_with($query, 'select exists (select 1 from information_schema.tables')) {
            $this->sql[] = 'existencia';

            return parent::prepare("select (? = 'kinesiosoftcert' and ? = 'role_module_state')", $options);
        }
        if (str_contains($query, 'from information_schema.columns')) {
            $this->sql[] = 'columnas';

            return parent::prepare("select 'deleted_at' name, 'timestamp' type_name, 'timestamp' type,
                NULL collation, 'YES' nullable, NULL `default`, '' extra, '' comment, NULL expression
                where ? = 'kinesiosoftcert' and ? = 'roles'", $options);
        }
        $this->sql[] = $query;

        return parent::prepare($query === self::MUTEX ? str_replace(' for update', '', $query) : $query, $options);
    }

    public function commit(): bool
    {
        $this->commits++;

        return parent::commit();
    }
}
