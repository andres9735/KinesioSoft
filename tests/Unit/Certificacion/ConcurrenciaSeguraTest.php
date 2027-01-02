<?php

namespace Tests\Unit\Certificacion;

use App\Models\User;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Integration\Certificacion\Support\Concurrencia\CanalBarreras;
use Tests\Integration\Certificacion\Support\Concurrencia\ConexionConcurrencia;
use Tests\Integration\Certificacion\Support\Concurrencia\DiarioTransaccion;
use Tests\Integration\Certificacion\Support\Concurrencia\GuardasConcurrencia;
use Tests\Integration\Certificacion\Support\Concurrencia\PlanConcurrencia;
use Tests\Integration\Certificacion\Support\Concurrencia\ProcesosConcurrencia;
use Tests\Integration\Certificacion\Support\Concurrencia\RegistroEnsayo;
use Tests\Integration\Certificacion\Support\RegistroFixtures;

final class ConcurrenciaSeguraTest extends TestCase
{
    public function test_seleccion_cerrada_preserva_trece_contratos_y_bloquea_clinicos(): void
    {
        $this->assertSame(['sqlite'], PDO::getAvailableDrivers());
        $this->assertCount(13, PlanConcurrencia::filas());
        $this->assertCount(10, PlanConcurrencia::paquete()['variantes']);
        $this->assertSame(14, array_sum(array_map(fn ($f) => count($f['ordenes']), PlanConcurrencia::filas())));
        $this->assertFalse(PlanConcurrencia::paquete()['clinica_escribible']);
        $this->expectException(RuntimeException::class);
        PlanConcurrencia::seleccionar('MDB-09', 'revocacion-primero');
    }

    public static function permisosInvalidos(): array
    {
        return [['commits'], ['residuos_inmutables'], ['ventana_exclusiva'], ['paquete_sha256'], ['origen'], ['extra'], ['seleccion']];
    }

    #[DataProvider('permisosInvalidos')]
    public function test_autorizacion_incompleta_no_habilita_commits(string $field): void
    {
        $a = ['proposito' => PlanConcurrencia::PROPOSITO, 'paquete_sha256' => PlanConcurrencia::hash(), 'seleccion' => 'MDB-03/creacion', 'commits' => true,
            'residuos_inmutables' => true, 'ventana_exclusiva' => true, 'origen' => 'Sólo fixture de validación pura'];
        if ($field === 'extra') {
            $a['extra'] = true;
        } elseif ($field === 'origen') {
            $a[$field] = '';
        } elseif ($field === 'paquete_sha256') {
            $a[$field] = str_repeat('0', 64);
        } elseif ($field === 'seleccion') {
            $a[$field] = 'MDB-03/replay';
        } else {
            $a[$field] = false;
        }
        $this->expectException(RuntimeException::class);
        PlanConcurrencia::autorizar($a, 'MDB-03', 'creacion');
    }

    public function test_programa_v4_empieza_por_replay_y_acumula_revisiones_de_cada_orden(): void
    {
        $this->assertSame(8, PlanConcurrencia::revisionSiguiente('MDB-03/replay', []));
        $this->assertSame(11, PlanConcurrencia::revisionSiguiente('MDB-03/creacion', ['MDB-03/replay']));
        $this->assertSame(17, PlanConcurrencia::revisionSiguiente('MDB-03/revocacion', ['MDB-03/replay', 'MDB-03/creacion']));
        $this->expectExceptionMessage('requiere PASS de todas las variantes precedentes');
        PlanConcurrencia::revisionSiguiente('MDB-03/creacion', []);
    }

    public function test_sql_propio_y_revision_monotona_se_validan_sin_driver(): void
    {
        $registry = new RegistroFixtures;
        $registry->registrar('users', 700);
        $registry->registrar('roles', 800);
        $g = new GuardasConcurrencia($registry, 'BMC3-0123456789abcdef-a');
        $g->sql('delete from `model_has_roles` where `model_has_roles`.`model_id` = ? and `model_type` = ?', [700, User::class], true, 4);
        $g->sql('update `role_module_state` set `revision` = ? where `id` = ?', [5, 1], true, 4);
        $g->sql('update `role_module_state` set `revision` = `revision` + 1 where `id` = ?', [1], true, 4);
        $this->addToAssertionCount(3);
    }

    public static function sqlProhibido(): array
    {
        return [
            ['delete from `roles` where `id` = ?', [800], true, 4],
            ['delete from `auditorias` where `id` = ?', [900], true, 4],
            ['delete from `model_has_roles` where `model_has_roles`.`model_id` = ? and `model_type` = ?', [701, User::class], true, 4],
            ['update `role_module_state` set `revision` = ? where `id` = ?', [1, 1], true, 4],
            ['update `role_module_state` set `revision` = `revision` + 1 where `id` = ?', [1], true, null],
            ['update `role_module_state` set `revision` = `revision` + 1 where `id` = ?', [1], false, 4],
            ['insert into `model_has_permissions` (`permission_id`, `model_type`, `model_id`) values (?, ?, ?)', [28, User::class, 700], true, 4],
            ['insert into `role_has_permissions` (`permission_id`, `role_id`) values (?, ?)', [28, 800], true, 4],
            ['select * from `historias_clinicas`', [], true, 4],
            ['ALTER TABLE roles ADD test INT', [], true, 4],
            ['update `users` set `password` = ? where `id` = ?', ['SINTETICO_NO_CREDENCIAL', 700], true, 4],
            ['update `roles` set `canonical_code` = ? where `id` = ?', ['administrador', 800], true, 4],
            ['insert into `roles` (`name`, `guard_name`, `canonical_code`) values (?, ?, ?)', ['AJENO', 'web', null], true, 4],
            ['insert into `roles` (`name`, `guard_name`, `canonical_code`) values (?, ?, ?)', ['BMC3-0123456789abcdef-a-Rol', 'api', null], true, 4],
            ['insert into `roles` (`name`, `guard_name`, `canonical_code`) values (?, ?, ?)', ['BMC3-0123456789abcdef-a-Rol', 'web', 'administrador'], true, 4],
        ];
    }

    #[DataProvider('sqlProhibido')]
    public function test_no_habilita_ajenos_historia_clinica_reset_ni_ddl(string $sql, array $bindings, bool $tx, ?int $revision): void
    {
        $r = new RegistroFixtures;
        $r->registrar('users', 700);
        $r->registrar('roles', 800);
        $r->registrar('auditorias', 900);
        $g = new GuardasConcurrencia($r, 'BMC3-0123456789abcdef-a');
        $this->expectException(RuntimeException::class);
        $g->sql($sql, $bindings, $tx, $revision);
    }

    public function test_canonico_no_puede_declararse_propio(): void
    {
        $r = new RegistroFixtures;
        $r->registrar('roles', 10);
        $this->expectException(RuntimeException::class);
        new GuardasConcurrencia($r, 'BMC3-0123456789abcdef-a');
    }

    public function test_presupuesto_impide_confirmar_mas_identidades_que_las_autorizadas(): void
    {
        $this->expectException(RuntimeException::class);
        GuardasConcurrencia::presupuesto(['users' => [1, 2, 3, 4]]);
    }

    public function test_tiempo_sin_condicion_nunca_es_barrera_cumplida(): void
    {
        $time = 0;
        $clock = function () use (&$time) {
            return $time += 1000000000;
        };
        $this->expectException(RuntimeException::class);
        CanalBarreras::esperar(fn () => null, 1, $clock, fn () => null);
    }

    public function test_senales_identifican_conexiones_y_no_transportan_contextos(): void
    {
        $dir = getenv('BM3C_OFFLINE_AREA').'/barrera-'.bin2hex(random_bytes(6));
        mkdir($dir, 0700);
        $c = new CanalBarreras($dir);
        $this->assertNull($c->leer('A', 'lock_adquirido'));
        $c->publicar('A', 'lock_adquirido', 123);
        $r = CanalBarreras::esperar(fn () => $c->leer('A', 'lock_adquirido'));
        $this->assertSame(123, $r['conexion']);
        $this->assertSame(['participante', 'evento', 'conexion', 'monotono_ns', 'utc'], array_keys($r));
        $this->expectException(RuntimeException::class);
        $c->leer('../A', 'liberar');
    }

    public function test_retiro_no_confunde_inmutables_con_residuos_operativos(): void
    {
        $state = ['hijos_finalizados' => true, 'conexiones_hijas_ausentes' => true, 'usuarios_activos' => 0,
            'membresias' => 0, 'permisos_directos' => 0, 'roles_vigentes' => 0, 'historia_eliminada' => false,
            'originales_iguales' => true, 'revision_antes' => 1, 'revision_despues' => 4];
        PlanConcurrencia::retiro($state);
        $this->addToAssertionCount(1);
        $state['usuarios_activos'] = 1;
        $this->expectException(RuntimeException::class);
        PlanConcurrencia::retiro($state);
    }

    public function test_preflight_no_puede_habilitar_escrituras(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects($this->never())->method('prepare');
        $pdo->expects($this->never())->method('commit');
        $c = new ConexionConcurrencia($pdo, ['name' => 'cert'], fn () => null, new RegistroFixtures, 'BMC3-0123456789abcdef-a', fn () => null, false);
        $this->expectException(RuntimeException::class);
        $c->habilitarEscrituras();
    }

    public function test_commit_solo_tras_diario_y_rollback_descarta_revision_anterior(): void
    {
        [$pdo, $registry, $saveReal] = $this->diarioSqlite();
        $stages = [];
        $save = function ($ids, $stage, $op, $detalle) use ($pdo, &$stages, $saveReal): array {
            $stages[] = [$stage, $pdo->inTransaction()];

            return $saveReal($ids, $stage, $op, $detalle);
        };
        $c = new ConexionConcurrencia($pdo, ['name' => 'cert'], fn () => null, $registry, 'BMC3-0123456789abcdef-a', $save);
        $c->habilitarEscrituras();
        $c->beginTransaction();
        // Resultado de lock simulado para comprobar la máquina de estados, no locks MariaDB.
        $lock = new \ReflectionProperty($c, 'revisionBloqueada');
        $lock->setValue($c, 1);
        (new \ReflectionProperty($c, 'antesMutacion'))->setValue($c, DiarioTransaccion::huellas($pdo));
        $c->update('update `role_module_state` set `revision` = ? where `id` = ?', [2, 1]);
        $c->commit();
        $this->assertSame([['OPERACION_PREPARADA', false], ['COMMIT_SOLICITADO', true], ['COMMIT_CONFIRMADO', false]], $stages);
        $this->assertSame(2, (int) $pdo->query('SELECT revision FROM role_module_state')->fetchColumn());
        $c->beginTransaction();
        $lock->setValue($c, 2);
        $c->update('update `role_module_state` set `revision` = ? where `id` = ?', [3, 1]);
        $c->rollBack();
        $this->assertNull($lock->getValue($c));
        $this->assertSame(2, (int) $pdo->query('SELECT revision FROM role_module_state')->fetchColumn());
        $c->beginTransaction();
        try {
            $this->expectException(RuntimeException::class);
            $c->commit();
        } finally {
            $c->rollBack();
        }
    }

    public function test_diario_fallido_impide_commit_real_sqlite(): void
    {
        [$pdo, $registry, $saveReal] = $this->diarioSqlite();
        $save = fn ($ids, $stage, $op, $detail) => $stage === 'COMMIT_SOLICITADO' ? throw new RuntimeException('Fallo sintetico de diario') : $saveReal($ids, $stage, $op, $detail);
        $c = new ConexionConcurrencia($pdo, ['name' => 'cert'], fn () => null, $registry, 'BMC3-0123456789abcdef-a', $save);
        $c->habilitarEscrituras();
        $c->beginTransaction();
        (new \ReflectionProperty($c, 'revisionBloqueada'))->setValue($c, 1);
        (new \ReflectionProperty($c, 'antesMutacion'))->setValue($c, DiarioTransaccion::huellas($pdo));
        $c->update('update `role_module_state` set `revision` = ? where `id` = ?', [2, 1]);
        try {
            $c->commit();
            $this->fail('No confirmar sin diario durable.');
        } catch (RuntimeException) {
            $this->assertFalse($pdo->inTransaction());
        } finally {
            $c->rollBack();
        }
        $this->assertSame(1, (int) $pdo->query('SELECT revision FROM role_module_state')->fetchColumn());
    }

    private function diarioSqlite(): array
    {
        $pdo = new PDO('sqlite::memory:');
        foreach (PlanConcurrencia::TABLAS as $table) {
            $pdo->exec('CREATE TABLE `'.$table.'` (id INTEGER PRIMARY KEY'.($table === 'role_module_state' ? ', revision INTEGER' : '').')');
        }
        $pdo->exec('INSERT INTO role_module_state VALUES (1,1)');
        $dir = getenv('BM3C_OFFLINE_AREA').'/diario-'.bin2hex(random_bytes(6));
        mkdir($dir, 0700);
        $r = new RegistroFixtures;
        $r->registrar('users', 700);

        return [$pdo, $r, RegistroEnsayo::callback($dir, 'C')];
    }

    public function test_identidades_del_diario_conservan_tipo_para_excluir_solo_fixtures(): void
    {
        $dir = getenv('BM3C_OFFLINE_AREA').'/ids-'.bin2hex(random_bytes(6));
        mkdir($dir, 0700);
        RegistroEnsayo::escribir($dir.'/ids-A-1.json', ['ids' => ['users' => ['700'], 'roles' => ['800'], 'role_operation_receipts' => ['00000000-0000-4000-8000-000000000001']]]);
        RegistroEnsayo::escribir($dir.'/ids-A-2.json', ['ids' => ['users' => [700]]]);
        $this->assertSame(['users' => [700], 'roles' => [800], 'role_operation_receipts' => ['00000000-0000-4000-8000-000000000001']], RegistroEnsayo::ids($dir));
    }

    public function test_counter_no_oculta_mutacion_de_datos_o_ddl_originales(): void
    {
        $a = ['roles' => ['filas_originales' => 4, 'datos_sha256' => 'A', 'ddl_sha256' => 'B', 'auto_increment' => '40']];
        $b = $a;
        $b['roles']['auto_increment'] = '41';
        $this->assertTrue(RegistroEnsayo::comparar($a, $b)['originales_iguales']);
        $b['roles']['datos_sha256'] = 'C';
        $this->assertFalse(RegistroEnsayo::comparar($a, $b)['originales_iguales']);
        $b = $a;
        $b['roles']['ddl_sha256'] = 'C';
        $this->assertFalse(RegistroEnsayo::comparar($a, $b)['originales_iguales']);
    }

    public function test_salida_hija_mayor_que_el_pipe_no_se_bloquea(): void
    {
        $p = proc_open([PHP_BINARY, '-n', '-r', 'echo json_encode(["estado"=>"FINALIZADO","datos"=>str_repeat("x",32768)]);'], [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes, null, null, ['bypass_shell' => true, 'create_new_console' => false]);
        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);
        $r = ProcesosConcurrencia::cerrar(['proceso' => $p, 'out' => $pipes[1], 'err' => $pipes[2]]);
        $this->assertSame(32768, strlen($r['datos']));
    }

    public function test_residuos_esperados_suman_paquete_sin_duplicar_variantes(): void
    {
        $counts = ['users' => 0, 'roles' => 0, 'role_name_reservations' => 0, 'role_operation_receipts' => 0, 'auditorias' => 0];
        foreach (PlanConcurrencia::filas() as $f) {
            foreach (PlanConcurrencia::esperados($f['caso'].'/'.$f['variante']) as $t => $n) {
                $counts[$t] += $n * count($f['ordenes']);
            }
        }
        $this->assertSame(['users' => 23, 'roles' => 17, 'role_name_reservations' => 19, 'role_operation_receipts' => 11, 'auditorias' => 22], $counts);
        $this->assertSame(PlanConcurrencia::paquete()['residuo_esperado_filas'], array_sum($counts));
    }
}
