<?php

namespace Tests\Unit\Certificacion;

use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Integration\Certificacion\Support\ConexionCertificacion;
use Tests\Integration\Certificacion\Support\GuardasCertificacion as G;
use Tests\Integration\Certificacion\Support\PlanEnsayosEspeciales;
use Tests\Integration\Certificacion\Support\RegistroFixtures as R;

final class PerfilesTransaccionalesTest extends TestCase
{
    public function test_composicion_acotada_y_rollback_real_en_sqlite_temporal(): void
    {
        $this->assertSame(['sqlite'], PDO::getAvailableDrivers());
        $pdo = new PDO('sqlite::memory:');
        $this->assertSame('', $pdo->query('PRAGMA database_list')->fetch(PDO::FETCH_ASSOC)['file']);
        $pdo->exec('CREATE TABLE role_has_permissions (permission_id INTEGER NOT NULL, role_id INTEGER NOT NULL, PRIMARY KEY(permission_id,role_id))');
        $pdo->exec('INSERT INTO role_has_permissions VALUES(1,10),(2,10),(3,99)');
        $antes = $pdo->query('SELECT * FROM role_has_permissions ORDER BY role_id,permission_id')->fetchAll(PDO::FETCH_ASSOC);
        $r = new R(true);
        $r->autorizarComposicionCompartida('MDB-06', true, 10, [1, 2, 4]);
        $c = new ConexionCertificacion($pdo, ['name' => 'cert'], fn () => null, $r);
        $c->beginTransaction();
        try {
            $c->delete('delete from '.chr(96).'role_has_permissions'.chr(96).' where '.chr(96).'role_id'.chr(96).' = ?', [10]);
            $c->insert('insert into '.chr(96).'role_has_permissions'.chr(96).' ('.chr(96).'permission_id'.chr(96).', '.chr(96).'role_id'.chr(96).') values (?, ?)', [4, 10]);
            $this->assertSame(1, (int) $pdo->query('SELECT COUNT(*) FROM role_has_permissions WHERE role_id=99')->fetchColumn());
            try {
                $c->commit();
                $this->fail('No puede confirmar el exterior.');
            } catch (RuntimeException) {
                $this->assertTrue($pdo->inTransaction());
            }
        } finally {
            $c->rollBack();
            $r->cerrarComposicionCompartida();
        }
        $this->assertSame($antes, $pdo->query('SELECT * FROM role_has_permissions ORDER BY role_id,permission_id')->fetchAll(PDO::FETCH_ASSOC));
        $this->expectException(RuntimeException::class);
        $r->validar('delete from '.chr(96).'role_has_permissions'.chr(96).' where '.chr(96).'role_id'.chr(96).' = ?', [10]);
    }

    public static function capacidadesInvalidas(): array
    {
        return [['MDB-07', true, 10, [1]], ['MDB-06', false, 10, [1]], ['MDB-06', true, 0, [1]],
            ['MDB-06', true, 10, []], ['MDB-06', true, 10, ['1']]];
    }

    #[DataProvider('capacidadesInvalidas')]
    public function test_no_concede_capacidad_por_inferencia(string $caso, bool $autorizado, int $rol, array $permisos): void
    {
        $this->expectException(RuntimeException::class);
        (new R)->autorizarComposicionCompartida($caso, $autorizado, $rol, $permisos);
    }

    public static function mutacionesAjenas(): array
    {
        $q = chr(96);

        return [
            ["insert into {$q}role_has_permissions{$q} ({$q}permission_id{$q}, {$q}role_id{$q}) values (?, ?)", [9, 10]],
            ["delete from {$q}role_has_permissions{$q} where {$q}role_id{$q} = ?", [99]],
            ["delete from {$q}role_has_permissions{$q} where {$q}role_id{$q} = ? or 1=1", [10]],
            ["update {$q}roles{$q} set {$q}name{$q} = ? where {$q}id{$q} = ?", ['Cambio', 10]],
            ["insert into {$q}pacientes{$q} ({$q}user_id{$q}) values (?)", [99]],
            ["insert into {$q}revisiones_enlace_asistencia_turno{$q} ({$q}turno_id{$q}) values (?)", [1]],
            ["update {$q}historias_clinicas{$q} set {$q}activa{$q} = ? where {$q}id{$q} = ?", [0, 1]],
        ];
    }

    #[DataProvider('mutacionesAjenas')]
    public function test_ampliacion_no_habilita_datos_ajenos(string $sql, array $bindings): void
    {
        $r = new R(true);
        $r->autorizarComposicionCompartida('MDB-06', true, 10, [1, 2]);
        $r->registrar('users', 1);
        $r->registrar('historias_clinicas', 1);
        $this->expectException(RuntimeException::class);
        $r->validar($sql, $bindings);
    }

    public function test_perfil_clinico_es_optativo_y_captura_identidades_propias(): void
    {
        $sql = 'insert into '.chr(96).'pacientes'.chr(96).' ('.chr(96).'user_id'.chr(96).') values (?)';
        $r = new R(true);
        $r->registrar('users', 1);
        G::sql($sql, true, [1], $r);
        $r->validar($sql, [1]);
        $r->capturar($sql, [1], '20');
        $this->assertTrue($r->propio('pacientes', 20));
        $this->expectException(RuntimeException::class);
        G::sql($sql, true, [1], new R);
    }

    public function test_conexion_valida_y_captura_insercion_clinica_antes_y_despues_de_callbacks(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->exec('CREATE TABLE pacientes (id INTEGER PRIMARY KEY, user_id INTEGER NOT NULL)');
        $r = new R(true);
        $r->registrar('users', 1);
        $c = new ConexionCertificacion($pdo, ['name' => 'cert'], fn () => null, $r);
        $c->beginTransaction();
        try {
            $sql = 'insert into '.chr(96).'pacientes'.chr(96).' ('.chr(96).'user_id'.chr(96).') values (?)';
            $c->insert($sql, [1]);
            $this->assertTrue($r->propio('pacientes', 1));
            $c->beforeExecuting(function ($sql, &$bindings): void {
                $bindings[0] = 99;
            });
            try {
                $c->insert($sql, [1]);
                $this->fail('El callback no puede cambiar el padre al de otro usuario.');
            } catch (RuntimeException) {
                $this->assertSame(1, (int) $pdo->query('SELECT COUNT(*) FROM pacientes')->fetchColumn());
            }
        } finally {
            $c->rollBack();
        }
        $this->assertSame(0, (int) $pdo->query('SELECT COUNT(*) FROM pacientes')->fetchColumn());
    }

    public function test_mdb08_planifica_ambos_ordenes_sin_habilitar_commits(): void
    {
        $a = PlanEnsayosEspeciales::ultimoSuperadmin([], [101, 102], 'A');
        $b = PlanEnsayosEspeciales::ultimoSuperadmin([], [101, 102], 'B');
        $this->assertSame(101, $a['primera']['objetivo']);
        $this->assertSame(102, $b['primera']['objetivo']);
        $this->assertSame($a['primera']['objetivo'], $b['segunda']['objetivo']);
        $this->assertFalse($a['habilita_ejecucion']);
        $this->assertSame('rechazada_ultimo_superadmin', $b['segunda']['esperado']);
        $this->expectException(RuntimeException::class);
        PlanEnsayosEspeciales::ultimoSuperadmin([7], [101, 102], 'A');
    }
}
