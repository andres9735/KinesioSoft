<?php

namespace Tests\Unit\Certificacion;

use Illuminate\Database\MySqlConnection;
use Illuminate\Database\Schema\Grammars\MySqlGrammar;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Integration\Certificacion\Support\ConexionCertificacion;
use Tests\Integration\Certificacion\Support\ContextoCertificacion;
use Tests\Integration\Certificacion\Support\GuardasCertificacion;

final class GuardasCertificacionTest extends TestCase
{
    public function test_perfil_exacto_se_valida_sin_abrir_conexiones(): void
    {
        GuardasCertificacion::configuracion('testing', false, 'cert', ['cert' => self::conexion()]);
        GuardasCertificacion::identidad(self::servidor(), self::marcador(), '127.0.0.1 via TCP/IP');
        GuardasCertificacion::privilegios(self::grants());
        $this->addToAssertionCount(3);
    }

    public static function destinosInseguros(): array
    {
        return [
            'desarrollo' => [['database' => 'kinesiosoft_db']],
            'otro puerto' => [['port' => 3310]],
            'host ambiguo' => [['host' => 'localhost']],
            'socket' => [['unix_socket' => '/tmp/mysql.sock']],
            'URL' => [['url' => 'mysql://destino-ajeno']],
            'replica' => [['read' => ['host' => 'otro']]],
            'write override' => [['write' => ['database' => 'otro']]],
            'migrador' => [['username' => 'kscertmig']],
            'administrador global' => [['username' => 'root']],
            'sin clave' => [['password' => '']],
            'otro motor' => [['engine' => 'MyISAM']],
            'otro driver' => [['driver' => 'sqlite']],
            'prefijo' => [['prefix' => 'otro.']],
        ];
    }

    #[DataProvider('destinosInseguros')]
    public function test_rechaza_redirecciones_antes_de_conectar(array $cambios): void
    {
        $this->expectException(RuntimeException::class);
        GuardasCertificacion::configuracion('testing', false, 'cert', ['cert' => array_replace(self::conexion(), $cambios)]);
    }

    public static function entornosInseguros(): array
    {
        return [
            ['local', false, 'cert', false], ['testing', true, 'cert', false],
            ['testing', false, 'mysql', false], ['testing', false, 'cert', true],
        ];
    }

    #[DataProvider('entornosInseguros')]
    public function test_rechaza_entorno_cache_y_conexiones_secundarias(string $entorno, bool $cacheada, string $default, bool $secundaria): void
    {
        $conexiones = ['cert' => self::conexion()];
        if ($secundaria) {
            $conexiones['otra'] = self::conexion();
        }
        $this->expectException(RuntimeException::class);
        GuardasCertificacion::configuracion($entorno, $cacheada, $default, $conexiones);
    }

    public static function servidoresInseguros(): array
    {
        return [
            [['db' => 'kinesiosoft_db']], [['port' => 3306]], [['version' => '8.0.0']],
            [['cuenta' => 'kscertmig@127.0.0.1']], [['login' => 'root@localhost']], [['rol' => 'administrador']],
            [['aislamiento' => 'READ-COMMITTED']], [['motor' => 'MyISAM']], [['fk' => 0]], [['checks' => 0]], [['autocommit' => 0]],
        ];
    }

    #[DataProvider('servidoresInseguros')]
    public function test_rechaza_identidad_efectiva_distinta(array $cambios): void
    {
        $this->expectException(RuntimeException::class);
        GuardasCertificacion::identidad(array_replace(self::servidor(), $cambios), self::marcador(), '127.0.0.1 via TCP/IP');
    }

    public static function marcadoresInseguros(): array
    {
        return [[[]], [[['id' => 1, 'entorno_id' => 'otro', 'proposito' => 'CERTIFICACION_SINTETICA']]],
            [[['id' => 1, 'entorno_id' => GuardasCertificacion::ENTORNO_ID, 'proposito' => 'DESARROLLO']]],
            [[...self::marcador(), ...self::marcador()]]];
    }

    #[DataProvider('marcadoresInseguros')]
    public function test_rechaza_marcador_incorrecto_o_ambiguo(array $marcadores): void
    {
        $this->expectException(RuntimeException::class);
        GuardasCertificacion::identidad(self::servidor(), $marcadores, '127.0.0.1 via TCP/IP');
    }

    public function test_rechaza_transporte_no_tcp(): void
    {
        $this->expectException(RuntimeException::class);
        GuardasCertificacion::identidad(self::servidor(), self::marcador(), 'localhost via UNIX socket');
    }

    public static function concesionesInseguras(): array
    {
        return [
            ["GRANT ALL PRIVILEGES ON *.* TO 'kscertrun'@'127.0.0.1'"],
            ["GRANT SELECT, INSERT, UPDATE, DELETE ON `kinesiosoft%`.* TO 'kscertrun'@'127.0.0.1'"],
            ["GRANT SELECT, INSERT, UPDATE, DELETE ON `kinesiosoft_cert`.* TO 'kscertrun'@'127.0.0.1'"],
            ["GRANT SELECT, INSERT, UPDATE, DELETE, DROP ON `kinesiosoftcert`.* TO 'kscertrun'@'127.0.0.1'"],
            ["GRANT SELECT, INSERT, UPDATE, DELETE ON `kinesiosoftcert`.* TO 'kscertrun'@'127.0.0.1' WITH GRANT OPTION"],
            ["GRANT `operador` TO 'kscertrun'@'127.0.0.1'"],
        ];
    }

    #[DataProvider('concesionesInseguras')]
    public function test_rechaza_permisos_globales_comodines_ddl_y_roles(string $grant): void
    {
        $this->expectException(RuntimeException::class);
        GuardasCertificacion::privilegios([self::grants()[0], $grant]);
    }

    public function test_no_expone_material_de_autenticacion_al_rechazar_un_grant(): void
    {
        try {
            GuardasCertificacion::privilegios(["GRANT ALL ON *.* TO 'kscertrun'@'127.0.0.1' IDENTIFIED BY PASSWORD 'SECRETO-SINTETICO'"]);
            $this->fail('Debió rechazar privilegios no autorizados.');
        } catch (RuntimeException $e) {
            $this->assertStringNotContainsString('SECRETO-SINTETICO', $e->getMessage());
        }
    }

    public static function sqlInseguro(): array
    {
        return [
            ['CREATE TABLE ejemplo (id INT)', true], ['ALTER TABLE roles ADD ejemplo INT', true],
            ['TRUNCATE TABLE roles', true], ['RENAME TABLE roles TO otra', true],
            ['SET FOREIGN_KEY_CHECKS=0', true], ['COMMIT', true], ['START TRANSACTION', true],
            ['DELETE FROM roles', true], ['UPDATE users SET activo=0', true],
            ['INSERT INTO roles (name) VALUES (?)', false],
            ['UPDATE migrations SET batch=0 WHERE id=?', true], ['DELETE FROM kscert_entorno WHERE id=1', true],
            ['INSERT INTO pacientes (id) VALUES (?)', true],
            ['SELECT * FROM kinesiosoft_db.users', true], ['SELECT * FROM `otro` . `users`', true],
            ['SELECT * FROM information_schema.TABLES', true],
            ['SELECT * FROM roles; DELETE FROM roles', true], ['SELECT 1 /* comentario */', true],
            ['SELECT * INTO OUTFILE ? FROM users', true], ['SELECT GET_LOCK(?, 0)', true],
            ['INSERT INTO roles (name) SELECT name FROM roles', true],
        ];
    }

    #[DataProvider('sqlInseguro')]
    public function test_bloquea_sql_peligroso_sin_ejecutarlo(string $sql, bool $transaccion): void
    {
        $this->expectException(RuntimeException::class);
        GuardasCertificacion::sql($sql, $transaccion);
    }

    public function test_admite_lecturas_y_dml_acotado_del_orm(): void
    {
        foreach (['select count(*) as aggregate from `roles` where `name` like ?',
            'select * from `users` inner join `model_has_roles` on `users`.`id` = `model_has_roles`.`model_id`',
            'insert into `roles` (`name`, `guard_name`) values (?, ?)',
            'update `users` set `activo` = ? where `id` = ?',
            'delete from `model_has_roles` where `model_id` = ?'] as $sql) {
            GuardasCertificacion::sql($sql, true);
            $this->addToAssertionCount(1);
        }
    }

    public function test_sin_lanzador_el_contexto_falla_antes_de_abrir_pdo(): void
    {
        $this->expectException(RuntimeException::class);
        ContextoCertificacion::exigir();
    }

    public function test_conexion_impide_commit_exterior_y_revierte_dml_sqlite_en_memoria(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->exec('CREATE TABLE roles (id INTEGER PRIMARY KEY, name TEXT)');
        $conexion = new ConexionCertificacion($pdo, ['name' => 'cert'], fn () => null);
        $conexion->beginTransaction();
        $conexion->insert('insert into `roles` (`id`, `name`) values (?, ?)', [1, 'Sintetico']);
        $this->assertSame(1, (int) $pdo->query('SELECT COUNT(*) FROM roles')->fetchColumn());
        try {
            $conexion->commit();
            $this->fail('El commit exterior debe estar bloqueado.');
        } catch (RuntimeException) {
            $this->assertTrue($pdo->inTransaction());
        } finally {
            $conexion->rollBack();
        }
        $this->assertSame(0, (int) $pdo->query('SELECT COUNT(*) FROM roles')->fetchColumn());
        $this->expectException(RuntimeException::class);
        $conexion->beginTransaction();
    }

    public function test_conexion_impide_sustituir_el_pdo(): void
    {
        $conexion = new ConexionCertificacion(new PDO('sqlite::memory:'), ['name' => 'cert'], fn () => null);
        $this->expectException(RuntimeException::class);
        $conexion->setPdo(new PDO('sqlite::memory:'));
    }

    public function test_transaccion_anidada_no_confirma_los_cambios_del_test(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->exec('CREATE TABLE roles (id INTEGER PRIMARY KEY, name TEXT)');
        $conexion = new ConexionCertificacion($pdo, ['name' => 'cert'], fn () => null);
        $conexion->beginTransaction();
        $conexion->transaction(fn ($db) => $db->insert('insert into `roles` (`id`, `name`) values (?, ?)', [1, 'Sintetico']));
        $this->assertSame(1, $conexion->transactionLevel());
        $this->assertTrue($pdo->inTransaction());
        $conexion->rollBack();
        $this->assertSame(0, (int) $pdo->query('SELECT COUNT(*) FROM roles')->fetchColumn());
    }

    public function test_transaccion_de_accion_sin_transaccion_exterior_esta_bloqueada(): void
    {
        $conexion = new ConexionCertificacion(new PDO('sqlite::memory:'), ['name' => 'cert'], fn () => null);
        $this->expectException(RuntimeException::class);
        $conexion->transaction(fn () => $this->fail('No debe ejecutar la Action.'));
    }

    public function test_commit_prematuro_dentro_de_action_no_puede_confirmar_el_exterior(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->exec('CREATE TABLE roles (id INTEGER PRIMARY KEY, name TEXT)');
        $conexion = new ConexionCertificacion($pdo, ['name' => 'cert'], fn () => null);
        $conexion->beginTransaction();
        try {
            $conexion->transaction(function ($db) {
                $db->insert('insert into `roles` (`id`, `name`) values (?, ?)', [1, 'Sintetico']);
                $db->commit();
            });
            $this->fail('Una Action que altera el nivel transaccional debe fallar.');
        } catch (RuntimeException) {
            $this->assertSame(0, (int) $pdo->query('SELECT COUNT(*) FROM roles')->fetchColumn());
        } finally {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
        }
    }

    public function test_ddl_se_rechaza_en_la_conexion_antes_de_llegar_al_driver(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $conexion = new ConexionCertificacion($pdo, ['name' => 'cert'], fn () => null);
        try {
            $conexion->statement('CREATE TABLE roles (id INTEGER)');
            $this->fail('DDL debe ser rechazado.');
        } catch (RuntimeException) {
            $this->assertSame(0, (int) $pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE name='roles'")->fetchColumn());
        }
    }

    public function test_escritura_sin_transaccion_se_rechaza_antes_del_driver(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->exec('CREATE TABLE roles (id INTEGER PRIMARY KEY, name TEXT)');
        $conexion = new ConexionCertificacion($pdo, ['name' => 'cert'], fn () => null);
        try {
            $conexion->insert('insert into `roles` (`id`, `name`) values (?, ?)', [1, 'Sintetico']);
            $this->fail('Escritura fuera de transacción debe ser rechazada.');
        } catch (RuntimeException) {
            $this->assertSame(0, (int) $pdo->query('SELECT COUNT(*) FROM roles')->fetchColumn());
        }
    }

    public function test_rechaza_replica_antes_de_utilizarla(): void
    {
        $conexion = new ConexionCertificacion(new PDO('sqlite::memory:'), ['name' => 'cert'], fn () => null);
        $this->expectException(RuntimeException::class);
        $conexion->setReadPdo(new PDO('sqlite::memory:'));
    }

    public static function columnasLaravel(): array
    {
        return [[null, 'roles'], [null, 'permissions'], ['kinesiosoftcert', 'roles'], ['kinesiosoftcert', 'permissions']];
    }

    #[DataProvider('columnasLaravel')]
    public function test_adapta_solo_las_plantillas_reales_a_esquema_y_tabla_vinculados(?string $esquema, string $tabla): void
    {
        $original = self::columnasCompiladas($esquema, $tabla);
        [$sql, $bindings] = GuardasCertificacion::prepararColumnas($original, []);

        $this->assertSame(self::columnasVinculadas(), $sql);
        $this->assertSame(['kinesiosoftcert', $tabla], $bindings);
        $this->assertStringNotContainsString('schema()', $sql);
        GuardasCertificacion::sql($sql, false, $bindings);
        $this->addToAssertionCount(1);
    }

    public static function tablasDeColumnas(): array
    {
        return [['roles'], ['permissions']];
    }

    #[DataProvider('tablasDeColumnas')]
    public function test_schema_builder_real_llega_a_la_consulta_validada_sin_ejecutar_sql(string $tabla): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->method('inTransaction')->willReturn(false);
        $pdo->method('quote')->willReturnCallback(fn (string $valor) => "'".str_replace("'", "''", $valor)."'");
        $pdo->expects($this->never())->method('prepare');
        $conexion = new ConexionCertificacion($pdo, ['name' => 'cert'], fn () => null);
        $observadas = [];
        $conexion->beforeExecuting(function ($sql, $bindings) use (&$observadas): void {
            $observadas[] = [$sql, $bindings];
        });
        $registro = $conexion->pretend(fn ($db) => $db->getSchemaBuilder()->getColumnListing($tabla));

        $this->assertSame([[self::columnasVinculadas(), ['kinesiosoftcert', $tabla]]], $observadas);
        $this->assertCount(1, $registro);
        // Laravel interpola únicamente el registro de pretend; el callback
        // anterior conserva la consulta parametrizada y sus bindings reales.
        $this->assertSame(self::columnasCompiladas('kinesiosoftcert', $tabla), $registro[0]['query']);
        $this->assertSame(['kinesiosoftcert', $tabla], $registro[0]['bindings']);
    }

    public static function metadatosInseguros(): array
    {
        $q = self::columnasVinculadas();
        $b = ['kinesiosoftcert', 'roles'];

        return [
            'desarrollo vinculado' => [$q, ['kinesiosoft_db', 'roles']],
            'otro esquema vinculado' => [$q, ['otro', 'roles']],
            'comodin vinculado' => [$q, ['kinesiosoft%', 'roles']],
            'esquema NULL' => [$q, [null, 'roles']],
            'esquema booleano' => [$q, [true, 'roles']],
            'esquema numerico' => [$q, [1, 'roles']],
            'esquema con espacios' => [$q, ['kinesiosoftcert ', 'roles']],
            'esquema con nul' => [$q, ["kinesiosoftcert\0", 'roles']],
            'faltan parametros' => [$q, []],
            'falta tabla' => [$q, ['kinesiosoftcert']],
            'parametro extra' => [$q, [...$b, 'extra']],
            'parametros intercambiados' => [$q, ['roles', 'kinesiosoftcert']],
            'parametros nominales' => [$q, ['esquema' => 'kinesiosoftcert', 'tabla' => 'roles']],
            'indices ambiguos' => [$q, [1 => 'kinesiosoftcert', 2 => 'roles']],
            'tabla fuera del alcance' => [$q, ['kinesiosoftcert', 'users']],
            'tabla calificada' => [$q, ['kinesiosoftcert', 'otro.roles']],
            'tabla manipulada' => [$q, ['kinesiosoftcert', "roles' OR 1=1"]],
            'tabla NULL' => [$q, ['kinesiosoftcert', null]],
            'tabla con nul' => [$q, ['kinesiosoftcert', "roles\0"]],
            'sin filtro de esquema' => [str_replace('table_schema = ? and ', '', $q), ['roles']],
            'esquema implicito sin adaptador' => [self::columnasCompiladas(null, 'roles'), []],
            'esquema literal diferente' => [self::columnasCompiladas('otro', 'roles'), []],
            'proyeccion indiscriminada' => ['select * from information_schema.columns where table_schema = ? and table_name = ?', $b],
            'otra tabla de metadatos' => [str_replace('information_schema.columns', 'information_schema.tables', $q), $b],
            'metadatos con comillas no verificados' => [str_replace('information_schema.columns', '`information_schema`.`columns`', $q), $b],
            'filtro OR ambiguo' => [str_replace('and table_name = ?', 'or table_name = ?', $q), $b],
            'disyuncion agregada' => [$q.' OR 1=1', $b],
            'segunda consulta' => [$q.'; SELECT 1', $b],
            'modificacion encubierta' => [$q.'; DELETE FROM roles', $b],
            'DDL con metadatos' => ['CREATE TABLE copia AS '.$q, $b],
            'union con otro esquema' => [$q.' UNION SELECT * FROM otro.users', $b],
            'comentario agregado' => [$q.' /* comentario */', $b],
            'comentario de linea' => [$q.' -- comentario', $b],
            'version ejecutable' => [$q.' /*!50000 UNION SELECT 1 */', $b],
            'parametros nominales en SQL' => [str_replace(['table_schema = ?', 'table_name = ?'], ['table_schema = :esquema', 'table_name = :tabla'], $q), $b],
        ];
    }

    #[DataProvider('metadatosInseguros')]
    public function test_rechaza_metadatos_fuera_de_la_forma_y_valores_autorizados(string $sql, array $bindings): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Certificación bloqueada: SQL fuera del perfil ordinario.');
        GuardasCertificacion::sql($sql, false, $bindings);
    }

    public static function fuentesDeColumnasNoAdaptables(): array
    {
        return [
            [self::columnasCompiladas('otro', 'roles'), []],
            [self::columnasCompiladas('kinesiosoftcert', 'users'), []],
            [self::columnasCompiladas(null, 'users'), []],
            [self::columnasCompiladas(null, 'roles'), ['no ignorar']],
            [self::columnasCompiladas('kinesiosoftcert', 'roles'), ['no ignorar']],
            [self::columnasCompiladas(null, 'roles').' OR 1=1', []],
            [self::columnasCompiladas(null, 'roles').'; SELECT 1', []],
        ];
    }

    #[DataProvider('fuentesDeColumnasNoAdaptables')]
    public function test_no_reescribe_fuentes_no_verificadas_ni_descarta_bindings(string $sql, array $bindings): void
    {
        $this->assertSame([$sql, $bindings], GuardasCertificacion::prepararColumnas($sql, $bindings));
        $this->expectException(RuntimeException::class);
        GuardasCertificacion::sql($sql, false, $bindings);
    }

    public function test_binding_alterado_por_callback_se_rechaza_antes_de_pdo(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->method('inTransaction')->willReturn(false);
        $pdo->expects($this->never())->method('prepare');
        $conexion = new ConexionCertificacion($pdo, ['name' => 'cert'], fn () => null);
        $conexion->beforeExecuting(function ($sql, &$bindings): void {
            $bindings[0] = 'otro';
        });

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Certificación bloqueada: SQL fuera del perfil ordinario.');
        $conexion->selectFromWriteConnection(self::columnasVinculadas(), ['kinesiosoftcert', 'roles']);
    }

    private static function columnasCompiladas(?string $esquema, string $tabla): string
    {
        // Gramática instalada real y PDO perezoso que jamás debe abrirse.
        $conexion = new MySqlConnection(fn () => throw new RuntimeException('No abrir PDO en esta prueba.'), 'kinesiosoftcert');

        return (new MySqlGrammar($conexion))->compileColumns($esquema, $tabla);
    }

    private static function columnasVinculadas(): string
    {
        return str_replace(["table_schema = 'kinesiosoftcert'", "table_name = 'roles'"], ['table_schema = ?', 'table_name = ?'], self::columnasCompiladas('kinesiosoftcert', 'roles'));
    }

    private static function conexion(): array
    {
        return ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3307, 'database' => 'kinesiosoftcert',
            'username' => 'kscertrun', 'password' => 'solo-fixture-no-credencial', 'engine' => 'InnoDB'];
    }

    private static function servidor(): array
    {
        return ['db' => 'kinesiosoftcert', 'port' => 3307, 'version' => '10.11.19-MariaDB',
            'cuenta' => 'kscertrun@127.0.0.1', 'login' => 'kscertrun@localhost', 'rol' => null,
            'aislamiento' => 'REPEATABLE-READ', 'motor' => 'InnoDB', 'fk' => 1, 'checks' => 1, 'autocommit' => 1];
    }

    private static function marcador(): array
    {
        return [['id' => 1, 'entorno_id' => GuardasCertificacion::ENTORNO_ID, 'proposito' => 'CERTIFICACION_SINTETICA']];
    }

    private static function grants(): array
    {
        return ["GRANT USAGE ON *.* TO 'kscertrun'@'127.0.0.1' IDENTIFIED BY PASSWORD 'HASH-SINTETICO'",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON `kinesiosoftcert`.* TO 'kscertrun'@'127.0.0.1'"];
    }
}
