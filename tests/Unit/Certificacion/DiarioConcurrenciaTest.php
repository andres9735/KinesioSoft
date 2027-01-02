<?php

namespace Tests\Unit\Certificacion;

use App\Models\User;
use PDO;
use PDOStatement;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Integration\Certificacion\Support\Concurrencia\ConexionConcurrencia;
use Tests\Integration\Certificacion\Support\Concurrencia\DiarioTransaccion;
use Tests\Integration\Certificacion\Support\Concurrencia\EnsayoConcurrente;
use Tests\Integration\Certificacion\Support\Concurrencia\GuardasConcurrencia;
use Tests\Integration\Certificacion\Support\Concurrencia\PlanConcurrencia;
use Tests\Integration\Certificacion\Support\Concurrencia\ProcesosConcurrencia;
use Tests\Integration\Certificacion\Support\Concurrencia\RegistroEnsayo;
use Tests\Integration\Certificacion\Support\RegistroFixtures;

/** DB::transaction usa este mismo recorrido del framework. Sin PDO MySQL ni conexiones externas. */
final class DiarioConcurrenciaTest extends TestCase
{
    private function entorno(?string $fallo = null, ?\Closure $decorar = null, bool $compartido = false): array
    {
        $this->assertSame(['sqlite'], PDO::getAvailableDrivers());
        $dir = getenv('BM3C_OFFLINE_AREA').'/componente-'.bin2hex(random_bytes(8));
        mkdir($dir, 0700);
        $pdo = new PdoCommitObservado($compartido ? $dir.'/compartida.sqlite' : ':memory:');
        $pdo->fallo = $fallo;
        foreach (PlanConcurrencia::TABLAS as $table) {
            $extra = match ($table) {
                'users' => ', name TEXT, email TEXT, activo INTEGER, remember_token TEXT, updated_at TEXT',
                'auditorias' => ', actor_user_id INTEGER, auditable_type TEXT, auditable_id INTEGER, evento TEXT',
                'model_has_roles', 'model_has_permissions' => ', model_id INTEGER, model_type TEXT, role_id INTEGER',
                'roles' => ', canonical_code TEXT, deleted_at TEXT',
                'role_has_permissions' => ', role_id INTEGER',
                'role_module_state' => ', revision INTEGER, phase TEXT',
                'role_operation_receipts' => ', actor_user_id INTEGER',
                default => '',
            };
            $pdo->exec('CREATE TABLE `'.$table.'` (id INTEGER PRIMARY KEY'.$extra.')');
        }
        $pdo->exec("INSERT INTO role_module_state VALUES (1,3,'identidades_preparadas')");
        $registry = new RegistroFixtures;
        $save = RegistroEnsayo::callback($dir, 'C');
        if ($decorar) {
            $save = $decorar($save);
        }
        $c = new ConexionConcurrencia($pdo, ['name' => 'cert'], fn () => null, $registry, 'BMC3-0123456789abcdef-a', $save);
        $c->habilitarEscrituras();
        $pdo->antesCommit = function () use ($dir): void {
            $requests = glob($dir.'/ids-C-*-0002.json');
            $this->assertCount(1, $requests);
            $r = DiarioTransaccion::leer($requests[0]);
            $this->assertSame('COMMIT_SOLICITADO', $r['etapa']);
            $this->assertNotEmpty($r['ids']['users']);
            $this->assertSame([], glob($dir.'/ids-C-*-0003.json'));
        };

        return [$pdo, $c, $registry, $dir];
    }

    private function mutexSimulado(ConexionConcurrencia $c, PDO $pdo): void
    {
        $this->assertTrue($pdo->inTransaction());
        $c->table('role_module_state')->where('id', 1)->lockForUpdate()->first();
    }

    private function insertar(ConexionConcurrencia $c): void
    {
        $c->insert('insert into `users` (`name`, `email`) values (?, ?)', ['BMC3-0123456789abcdef-a-actor', 'actor@example.invalid']);
        $c->insert('insert into `model_has_roles` (`model_id`, `model_type`, `role_id`) values (?, ?, ?)', [1, User::class, 35]);
        $c->update('update `role_module_state` set `revision` = ? where `id` = ?', [4, 1]);
    }

    public function test_transaction_real_laravel_registra_antes_del_pdo_y_propaga_manifiesto(): void
    {
        [$pdo, $c, $registry, $dir] = $this->entorno();
        $calls = 0;
        $c->transaction(function () use ($c, $pdo, &$calls): void {
            $calls++;
            $this->mutexSimulado($c, $pdo);
            $this->insertar($c);
        }, 8); // El arnes fuerza un intento, incluso si el invocador pide varios.
        $this->assertSame(1, $calls);
        $this->assertSame(1, $pdo->commits);
        $this->assertSame(['users' => [1]], $registry->ids());
        $this->assertSame(['users' => [1]], RegistroEnsayo::ids($dir));
        $states = array_map(fn ($p) => DiarioTransaccion::leer($p)['etapa'], glob($dir.'/ids-C-*.json'));
        $this->assertSame(['OPERACION_PREPARADA', 'COMMIT_SOLICITADO', 'COMMIT_CONFIRMADO'], $states);
        $m = RegistroEnsayo::manifiestoTrabajadores($dir);
        RegistroEnsayo::validarManifiesto($dir, json_decode(json_encode($m), true), ['users' => [1]]);
        $childRegistry = new RegistroFixtures;
        RegistroEnsayo::importar($childRegistry, $m['contenido']['ids']);
        $g = new GuardasConcurrencia($childRegistry, 'BMC3-0123456789abcdef-a');
        $g->sql('insert into `model_has_roles` (`model_id`, `model_type`, `role_id`) values (?, ?, ?)', [1, User::class, 35], true, 4);
        $this->assertTrue($childRegistry->propio('users', 1));
        $this->assertSame(4, (int) $pdo->query('SELECT revision FROM role_module_state')->fetchColumn());
        $this->expectException(RuntimeException::class);
        RegistroEnsayo::validarManifiesto($dir, $m, ['users' => [2]]);
    }

    public function test_sin_fixtures_registrados_no_llega_al_commit_nativo(): void
    {
        [$pdo, $c] = $this->entorno();
        try {
            $c->transaction(function () use ($c, $pdo): void {
                $this->mutexSimulado($c, $pdo);
                $c->update('update `role_module_state` set `revision` = ? where `id` = ?', [4, 1]);
            });
            $this->fail('Debia bloquear el COMMIT sin fixtures.');
        } catch (RuntimeException) {
            $this->assertSame(0, $pdo->commits);
            $this->assertSame(3, (int) $pdo->query('SELECT revision FROM role_module_state')->fetchColumn());
        }
    }

    public static function fallosDiario(): array
    {
        return [['OPERACION_PREPARADA'], ['COMMIT_SOLICITADO']];
    }

    #[DataProvider('fallosDiario')]
    public function test_fallo_diario_impide_pdo_commit(string $stage): void
    {
        [$pdo, $c, , $dir] = $this->entorno(null, fn ($save) => function ($ids, $s, $op, $detail) use ($save, $stage) {
            if ($s === $stage) {
                throw new RuntimeException('Fallo sintetico de almacenamiento.');
            }

            return $save($ids, $s, $op, $detail);
        });
        try {
            $c->transaction(function () use ($c, $pdo): void {
                $this->mutexSimulado($c, $pdo);
                $this->insertar($c);
            });
            $this->fail('No confirmar sin diario.');
        } catch (RuntimeException) {
            $this->assertSame(0, $pdo->commits);
            $this->assertSame(0, (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn());
            $this->assertFalse($pdo->inTransaction());
        }
    }

    public static function commitsInciertos(): array
    {
        return [['antes', 'SIN_EFECTO_DISTINGUIBLE', 0], ['despues', 'EFECTO_OBSERVADO', 1]];
    }

    #[DataProvider('commitsInciertos')]
    public function test_error_nativo_no_reintenta_y_exige_contraste_durable(string $fallo, string $expected, int $rows): void
    {
        [$pdo, $c, , $dir] = $this->entorno($fallo);
        $calls = 0;
        try {
            $c->transaction(function () use ($c, $pdo, &$calls): void {
                $calls++;
                $this->mutexSimulado($c, $pdo);
                $this->insertar($c);
            }, 10);
            $this->fail('Debe propagar resultado incierto.');
        } catch (RuntimeException) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $this->assertSame(1, $calls);
            $this->assertSame($rows, (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn());
            // Nuevo proceso logico: recupera todos los IDs desde disco, sin registro en memoria.
            $this->assertSame(['users' => [1]], RegistroEnsayo::ids($dir));
            $this->assertSame([$expected], array_values(DiarioTransaccion::verificarPendientes($pdo, $dir)));
            $this->assertSame([$expected], array_values(DiarioTransaccion::verificarPendientes($pdo, $dir)));
        }
        $this->expectException(RuntimeException::class);
        $c->transaction(fn () => $this->fail('No reejecutar una conexion de resultado incierto.'));
    }

    public function test_fallo_del_diario_posterior_se_recupera_desde_registro_previo(): void
    {
        [$pdo, $c, , $dir] = $this->entorno(null, fn ($save) => fn ($ids, $s, $op, $detail) => $s === 'COMMIT_CONFIRMADO' ? throw new RuntimeException('Fallo posterior sintetico') : $save($ids, $s, $op, $detail));
        try {
            $c->transaction(function () use ($c, $pdo): void {
                $this->mutexSimulado($c, $pdo);
                $this->insertar($c);
            });
            $this->fail('No declarar exito sin evidencia posterior.');
        } catch (RuntimeException) {
            $this->assertSame(1, $pdo->commits);
            $this->assertSame(['users' => [1]], RegistroEnsayo::ids($dir));
            $this->assertSame(['EFECTO_OBSERVADO'], array_values(DiarioTransaccion::verificarPendientes($pdo, $dir)));
        }
    }

    public function test_discrepancia_persistida_impide_compensar_un_commit_incierto(): void
    {
        [$pdo, $c, , $dir] = $this->entorno('despues');
        try {
            $c->transaction(function () use ($c, $pdo): void {
                $this->mutexSimulado($c, $pdo);
                $this->insertar($c);
            });
        } catch (RuntimeException) {
        }
        $pdo->exec('UPDATE role_module_state SET revision=55'); // Divergencia sintética sólo en memoria.
        $this->expectException(RuntimeException::class);
        DiarioTransaccion::verificarPendientes($pdo, $dir);
    }

    public static function recuperacionesExplicitas(): array
    {
        return [
            'confirmados en orden B, luego A' => ['confirmados', 'CONTRASTE_CONFORME'],
            'retiro anterior y cierre revalidable' => ['retiro-previo', 'CONTRASTE_CONFORME'],
            'discrepancia en el último confirmado' => ['divergencia', 'BLOQUEADA_POR_DISCREPANCIA'],
            'discrepancia intermedia pese a estado final concordante' => ['cadena-divergente', 'BLOQUEADA_POR_DISCREPANCIA'],
            'bloqueo previo aunque las huellas actuales coincidan' => ['bloqueo-previo', 'BLOQUEADA_POR_DISCREPANCIA'],
            'efecto incierto observado en el antes del siguiente' => ['efecto', 'CONTRASTE_CONFORME'],
            'operación incierta sin efecto' => ['sin-efecto', 'CONTRASTE_CONFORME'],
            'operación incierta con estado inexplicado' => ['incierto', 'BLOQUEADA_POR_INCERTIDUMBRE'],
            'rollback acreditado del segundo' => ['revertido', 'CONTRASTE_CONFORME'],
            'fixture ajeno' => ['ajeno', 'RECUPERACION_INCOMPLETA'],
            'sesión propia abierta' => ['sesion', 'RECUPERACION_INCOMPLETA'],
            'hijos sin cierre acreditado' => ['hijos', 'RECUPERACION_INCOMPLETA'],
        ];
    }

    #[DataProvider('recuperacionesExplicitas')]
    public function test_recuperacion_explicita_contrasta_antes_de_habilitar_el_retiro(string $caso, string $esperado): void
    {
        [$pdo, , , $base] = $this->entorno();
        $dir = $base.'/orden-B';
        mkdir($dir, 0700);
        $ns = 'BMC3-0123456789abcdef-b';
        RegistroEnsayo::escribir($base.'/proceso.json', ['modo' => 'caso', 'salida' => 20]);
        RegistroEnsayo::escribir($dir.'/fallo-sanitizado.json', [
            'hijos_ausentes' => $caso !== 'hijos', 'contraste_huellas_pendiente' => $caso === 'bloqueo-previo',
        ]);
        $pdo->sesiones = $caso === 'sesion' ? 1 : 0;
        $pdo->exec("INSERT INTO users (id,name,email,activo) VALUES (9,'Ajeno','ajeno@example.invalid',1)");
        $inicial = DiarioTransaccion::huellas($pdo);
        $nombre = $caso === 'ajeno' ? 'No registrado' : $ns.'-actor';
        $pdo->prepare("INSERT INTO users (id,name,email,activo) VALUES (1,?,'propio@example.invalid',1)")->execute([$nombre]);
        $preparado = DiarioTransaccion::huellas($pdo);
        $ids = ['users' => [1]];
        $this->registrarHuella($dir, 'C', $ids, $inicial, $preparado, idsIniciales: []);

        $pdo->exec('UPDATE role_module_state SET revision=4');
        $trasB = DiarioTransaccion::huellas($pdo);
        $estadoB = in_array($caso, ['efecto', 'sin-efecto', 'incierto'], true) ? 'COMMIT_INCIERTO' : 'COMMIT_CONFIRMADO';
        $opB = $this->registrarHuella($dir, 'B', $ids, $preparado, $trasB, $estadoB);
        if ($caso === 'revertido') {
            $opA = str_repeat('a', 32);
            DiarioTransaccion::guardar($dir, 'A', $opA, $ids, 'OPERACION_PREPARADA');
            DiarioTransaccion::guardar($dir, 'A', $opA, $ids, 'TRANSACCION_REVERTIDA');
        } elseif (! in_array($caso, ['sin-efecto', 'incierto'], true)) {
            $pdo->exec("INSERT INTO auditorias (id,actor_user_id,evento) VALUES (11,1,'gestion_roles_rechazada')");
            $this->registrarHuella($dir, 'A', $ids + ['auditorias' => [11]],
                $caso === 'cadena-divergente' ? $preparado : $trasB, DiarioTransaccion::huellas($pdo));
        }
        if ($caso === 'retiro-previo') {
            $antesRetiro = DiarioTransaccion::huellas($pdo);
            $pdo->exec('UPDATE users SET activo=0 WHERE id=1');
            $pdo->exec('UPDATE role_module_state SET revision=5');
            $this->registrarHuella($dir, 'REC', $ids, $antesRetiro, DiarioTransaccion::huellas($pdo));
        }
        if ($caso === 'sin-efecto') {
            $pdo->exec('UPDATE role_module_state SET revision=3');
        }
        if (in_array($caso, ['divergencia', 'incierto'], true)) {
            $pdo->exec('UPDATE role_module_state SET revision=10');
        }

        $antesContraste = DiarioTransaccion::huellas($pdo);
        $archivos = glob($dir.'/*.json');
        $hashes = array_map(fn ($ruta) => hash_file('sha256', $ruta), $archivos);
        try {
            $aptos = EnsayoConcurrente::verificarRecuperacion($pdo, $base, $dir, 'B', $ns);
            $this->assertSame('CONTRASTE_CONFORME', $esperado);
            $this->assertSame([1], $aptos['users']);
        } catch (RuntimeException $error) {
            $this->assertNotSame('CONTRASTE_CONFORME', $esperado, $error->getMessage());
        }
        $contrastes = glob($base.'/contraste-previo-retiro-*.json');
        $this->assertCount(1, $contrastes);
        $contraste = json_decode(file_get_contents($contrastes[0]), true, 32, JSON_THROW_ON_ERROR);
        $this->assertSame($esperado, $contraste['estado']);
        $this->assertSame($antesContraste, DiarioTransaccion::huellas($pdo));
        $this->assertSame($hashes, array_map(fn ($ruta) => hash_file('sha256', $ruta), $archivos));
        $this->assertSame(0, $pdo->commits);
        $this->assertSame(1, $pdo->query('SELECT activo FROM users WHERE id=9')->fetchColumn());

        if (in_array($caso, ['efecto', 'sin-efecto', 'incierto'], true)) {
            $diario = DiarioTransaccion::leer(glob($dir.'/ids-B-*-0004.json')[0]);
            $estado = match ($caso) {
                'efecto' => 'EFECTO_OBSERVADO',
                'sin-efecto' => 'SIN_EFECTO_DISTINGUIBLE',
                'incierto' => 'INCIERTO',
            };
            $this->assertSame('VERIFICACION_POSTERIOR', $diario['etapa']);
            $this->assertSame($estado, $diario['detalle']['resultado']);
            $this->assertSame($opB, $diario['operacion']);
        } elseif ($caso === 'revertido') {
            $this->assertSame('TRANSACCION_REVERTIDA', $contraste['operaciones'][$opA]);
        } elseif ($caso === 'confirmados') {
            $this->assertSame('COMMIT_CONFIRMADO', $contraste['operaciones'][$opB]);
        }
    }

    public function test_manifiesto_vacio_o_anterior_al_commit_no_se_entrega(): void
    {
        [, , , $dir] = $this->entorno();
        $this->expectException(RuntimeException::class);
        RegistroEnsayo::manifiestoTrabajadores($dir);
    }

    public function test_cadena_del_diario_alterada_no_habilita_trabajador(): void
    {
        [$pdo, $c, , $dir] = $this->entorno();
        $c->transaction(function () use ($c, $pdo): void {
            $this->mutexSimulado($c, $pdo);
            $this->insertar($c);
        });
        $m = RegistroEnsayo::manifiestoTrabajadores($dir);
        $file = glob($dir.'/ids-C-*-0001.json')[0];
        file_put_contents($file, str_replace('OPERACION_PREPARADA', 'COMMIT_CONFIRMADO', file_get_contents($file)));
        $this->expectException(RuntimeException::class);
        RegistroEnsayo::validarManifiesto($dir, $m, ['users' => [1]]);
    }

    public function test_id_operacion_no_se_puede_repetir_tras_interrupcion(): void
    {
        [, , , $dir] = $this->entorno();
        $op = str_repeat('a', 32);
        DiarioTransaccion::guardar($dir, 'C', $op, [], 'OPERACION_PREPARADA');
        $this->expectException(RuntimeException::class);
        DiarioTransaccion::guardar($dir, 'C', $op, [], 'OPERACION_PREPARADA');
    }

    public function test_baseline_conserva_usuario_retirado_y_bloquea_su_privilegio_residual(): void
    {
        [$pdo] = $this->entorno();
        $b = PlanConcurrencia::BASELINE;
        $s = $pdo->prepare('INSERT INTO users(id,name,activo,remember_token) VALUES (?,?,0,NULL)');
        foreach ($b['usuarios_retirados'] as $retirado) {
            $s->execute([$retirado['id'], $retirado['nombre']]);
        }
        $s = $pdo->prepare('INSERT INTO roles(id,deleted_at) VALUES (?,?)');
        $s->execute([$b['rol_retirado'], '2026-12-07 00:00:00']);
        $evidence = json_decode(file_get_contents(dirname(__DIR__, 3).'/'.PlanConcurrencia::EVIDENCIA_BASELINE), true);
        EnsayoConcurrente::baseline($pdo, $evidence['tablas']);
        $this->addToAssertionCount(1);
        $pdo->exec('UPDATE roles SET deleted_at=NULL');
        try {
            EnsayoConcurrente::baseline($pdo, $evidence['tablas']);
            $this->fail('El rol histórico vigente no cumple el baseline.');
        } catch (RuntimeException $error) {
            $this->assertStringContainsString('Rol histórico retirado', $error->getMessage());
        }
        $pdo->exec("UPDATE roles SET deleted_at='2026-12-07 00:00:00'");
        $q = $pdo->prepare('INSERT INTO model_has_roles(model_id,model_type,role_id) VALUES (?,?,35)');
        $q->execute([$b['usuarios_retirados'][0]['id'], User::class]);
        $this->expectExceptionMessage('Usuario historico retirado conserva privilegios.');
        EnsayoConcurrente::baseline($pdo, $evidence['tablas']);
    }

    public function test_autorizaciones_anteriores_no_se_reutilizan_y_baseline_es_206_8(): void
    {
        $plan = PlanConcurrencia::paquete();
        $this->assertSame(206, $plan['baseline_operativo']['filas']);
        $this->assertSame(8, $plan['baseline_operativo']['revision']);
        $this->assertSame(298, $plan['filas_finales_previstas']);
        $this->assertSame(50, $plan['revision_final_prevista']);
        $this->assertSame(56, $plan['commits_maximos']);
        $this->assertSame(54, $plan['commits_previstos_si_conforme']);
        $this->assertSame(5, array_sum($plan['programa']['MDB-03/replay']['residuos_por_subensayo']));
        foreach (['grp-bm3c-commits-v1' => '34db0f3db4de319e0c3ac60ea9fe786335f0123eba9e1477f2559f3b21ba835a',
            'grp-bm3c-commits-v2' => 'a8cfec64d3877f7a0a8f2c6c194a51674a94c7e348e71fad269fa90faaf842df',
            'grp-bm3c-commits-v3' => 'ad487713da3da12ae885a0f320b9bbba91b1aa32d5fbbb79a87d114d419480f4'] as $purpose => $hash) {
            try {
                PlanConcurrencia::autorizar(['proposito' => $purpose, 'paquete_sha256' => $hash, 'seleccion' => 'MDB-03/replay',
                    'commits' => true, 'residuos_inmutables' => true, 'ventana_exclusiva' => true, 'origen' => 'Autorizacion anterior real, no reutilizable'], 'MDB-03', 'replay');
                $this->fail('No reutilizar autorizaciones anteriores.');
            } catch (RuntimeException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_rechazo_anidado_revierte_savepoint_y_permite_auditoria_del_exterior(): void
    {
        [$pdo, $c, , $dir] = $this->entorno();
        $c->transaction(function () use ($c, $pdo): void {
            $this->mutexSimulado($c, $pdo);
            $this->insertar($c);
            try {
                $c->transaction(function () use ($c): void {
                    $c->update('update `users` set `activo` = ? where `id` = ?', [1, 1]);
                    throw new RuntimeException('Rechazo de dominio sintetico dentro de savepoint.');
                });
                $this->fail('Debia propagar el rechazo anidado.');
            } catch (RuntimeException) {
                $this->assertSame(1, $c->transactionLevel());
                $this->assertTrue($pdo->inTransaction());
                $this->assertNull($pdo->query('SELECT activo FROM users WHERE id=1')->fetchColumn());
            }
            $c->insert('insert into `auditorias` (`id`, `actor_user_id`, `auditable_type`, `auditable_id`, `evento`) values (?, ?, ?, ?, ?)', [10, 1, User::class, 1, 'gestion_roles_rechazada']);
        });
        $this->assertSame(1, $pdo->commits);
        $this->assertSame(1, (int) $pdo->query('SELECT COUNT(*) FROM auditorias')->fetchColumn());
        $this->assertCount(3, glob($dir.'/ids-C-*.json'));
    }

    public function test_transaccion_anidada_no_duplica_diario_ni_commit_fisico(): void
    {
        [$pdo, $c, , $dir] = $this->entorno();
        $antes = DiarioTransaccion::huellas($pdo);
        $pdo->capturas = 0;
        $capturasAlPedirMutex = [];
        $c->beforeExecuting(function (string $sql) use ($pdo, &$capturasAlPedirMutex): void {
            if (str_ends_with($sql, 'for update')) {
                $capturasAlPedirMutex[] = $pdo->capturas;
            }
        });
        $c->transaction(function () use ($c, $pdo): void {
            $this->assertSame(0, $pdo->capturas);
            $this->mutexSimulado($c, $pdo);
            $this->assertSame(1, $pdo->capturas);
            $c->transaction(function () use ($c, $pdo): void {
                $this->mutexSimulado($c, $pdo);
                $this->assertSame(1, $pdo->capturas);
                $this->insertar($c);
            });
            $this->assertSame(0, $pdo->commits);
        });
        $this->assertSame(1, $pdo->commits);
        $this->assertSame(2, $pdo->capturas);
        $this->assertSame([0, 1], $capturasAlPedirMutex);
        $this->assertCount(3, glob($dir.'/ids-C-*.json'));
        $solicitado = DiarioTransaccion::leer(glob($dir.'/ids-C-*-0002.json')[0]);
        $this->assertSame($antes, $solicitado['detalle']['antes']);
        $this->assertSame(DiarioTransaccion::huellas($pdo), $solicitado['detalle']['previsto']);
        $this->assertNotSame($antes, $solicitado['detalle']['previsto']);
    }

    public function test_revision_divergente_bloquea_dml_y_commit_aunque_se_capture(): void
    {
        [$pdo, $c, , $dir] = $this->entorno();
        $pdo->revisionDivergente = true;
        $dml = [];
        $c->beforeExecuting(function (string $sql) use (&$dml): void {
            if (str_starts_with($sql, 'insert')) {
                $dml[] = $sql;
            }
        });
        $this->expectExceptionMessage('Operación detenida por una guarda anterior');
        try {
            $c->transaction(function () use ($c, $pdo): void {
                try {
                    $this->mutexSimulado($c, $pdo);
                    $this->fail('Una revisión divergente no puede acreditar la huella inicial.');
                } catch (RuntimeException $error) {
                    $this->assertStringContainsString('difiere del mutex', $error->getMessage());
                }
                $this->insertar($c);
            });
        } finally {
            $this->assertSame([], $dml);
            $this->assertSame(0, $pdo->commits);
            $this->assertFalse($pdo->inTransaction());
            $this->assertSame([], glob($dir.'/ids-C-*-0003.json'));
            $this->assertSame('TRANSACCION_REVERTIDA', DiarioTransaccion::leer(glob($dir.'/ids-C-*-0002.json')[0])['etapa']);
        }
    }

    public static function contrastesReplay(): array
    {
        return [
            'cadena íntegra' => ['integra', null],
            'B observa una vista anterior' => ['antigua', 'Huellas no encadenadas'],
            'B agrega un efecto' => ['efecto', 'efecto persistente adicional'],
            'el observador ve otra revisión' => ['persistido', 'estado independiente previo al retiro'],
            'el observador está en transacción' => ['transaccion', 'lectura independiente actual'],
            'B recuperado por coincidencia histórica' => ['incierto', 'cierre transaccional apto para certificar'],
        ];
    }

    #[DataProvider('contrastesReplay')]
    public function test_contraste_replay_antes_del_retiro(string $variante, ?string $error): void
    {
        [$escritor, , , $dir] = $this->entorno(compartido: true);
        RegistroEnsayo::escribir($dir.'/caso.json', ['namespace' => 'BMC3-0123456789abcdef-a']);
        $inicial = DiarioTransaccion::huellas($escritor);
        $escritor->exec('INSERT INTO users (id,activo) VALUES (1,1)');
        $preparado = DiarioTransaccion::huellas($escritor);
        $actor = ['users' => [1]];
        $this->registrarHuella($dir, 'C', $actor, $inicial, $preparado);

        $escritor->exec('INSERT INTO roles (id) VALUES (11)');
        $escritor->exec('INSERT INTO role_name_reservations (id) VALUES (21)');
        $escritor->exec('INSERT INTO role_operation_receipts (id,actor_user_id) VALUES (31,1)');
        $escritor->exec("INSERT INTO auditorias (id,actor_user_id,evento) VALUES (41,1,'rol_creado')");
        $escritor->exec('UPDATE role_module_state SET revision=4');
        $creado = DiarioTransaccion::huellas($escritor);
        $this->registrarHuella($dir, 'A', $actor + ['roles' => [11], 'role_name_reservations' => [21],
            'role_operation_receipts' => ['31'], 'auditorias' => [41]], $preparado, $creado);
        if ($variante === 'efecto') {
            $escritor->exec('UPDATE users SET activo=0');
        }
        $opB = $this->registrarHuella($dir, 'B', $actor, $variante === 'antigua' ? $preparado : $creado,
            DiarioTransaccion::huellas($escritor), $variante === 'incierto' ? 'COMMIT_INCIERTO' : 'COMMIT_CONFIRMADO');
        if ($variante === 'incierto') {
            $historico = DiarioTransaccion::guardar($dir, 'B', $opB, $actor, 'VERIFICACION_POSTERIOR',
                ['resultado' => 'CONFIRMADO_POR_ESTADO', 'actual' => $creado]);
            $this->assertSame('CONFIRMADO_POR_ESTADO', DiarioTransaccion::leer($historico['archivo'])['detalle']['resultado']);
            $this->assertSame($historico['sha256'], hash_file('sha256', $historico['archivo']));
        }
        if ($variante === 'persistido') {
            $escritor->exec('UPDATE role_module_state SET revision=5');
        }
        $observador = new PDO('sqlite:'.$dir.'/compartida.sqlite');
        $this->assertNotSame($escritor, $observador);
        if ($variante === 'transaccion') {
            $observador->beginTransaction();
        }
        if ($error !== null) {
            $this->expectExceptionMessage($error);
        }
        $salida = ['outcome' => 'confirmado', 'resultado' => ['role_id' => 11]];
        $check = EnsayoConcurrente::verificarAntesDelRetiro($observador, 'MDB-03/replay', [], ['A' => $salida, 'B' => $salida], 'A', $dir);
        $this->assertSame([], $check['errores']);
        $this->assertSame(1, $check['eventos_cambio']);
        $this->assertSame($creado, $check['huellas_antes_del_retiro']['persistido']);
        $this->assertSame(['C', 'A', 'B'], array_keys($check['huellas_antes_del_retiro']['operaciones']));
    }

    private function registrarHuella(string $dir, string $parte, array $ids, array $antes, array $previsto, string $terminal = 'COMMIT_CONFIRMADO', ?array $idsIniciales = null): string
    {
        $op = str_repeat($parte === 'REC' ? 'd' : strtolower($parte), 32);
        DiarioTransaccion::guardar($dir, $parte, $op, $idsIniciales ?? $ids, 'OPERACION_PREPARADA');
        DiarioTransaccion::guardar($dir, $parte, $op, $ids, 'COMMIT_SOLICITADO', compact('antes', 'previsto'));
        DiarioTransaccion::guardar($dir, $parte, $op, $ids, $terminal);

        return $op;
    }

    public static function desenlacesSegundoTrabajador(): array
    {
        return [[false, 'TRANSACCION_REVERTIDA'], [true, 'COMMIT_CONFIRMADO']];
    }

    #[DataProvider('desenlacesSegundoTrabajador')]
    public function test_contraste_en_orden_b_atribuye_el_ultimo_efecto_al_trabajador_correcto(bool $auditoria, string $etapa): void
    {
        [$escritor, , , $dir] = $this->entorno(compartido: true);
        $inicial = DiarioTransaccion::huellas($escritor);
        $actor = ['users' => [1]];
        $escritor->exec('INSERT INTO users (id,activo) VALUES (1,1)');
        $preparado = DiarioTransaccion::huellas($escritor);
        $this->registrarHuella($dir, 'C', $actor, $inicial, $preparado);
        $escritor->exec('UPDATE users SET activo=0');
        $trasB = DiarioTransaccion::huellas($escritor);
        $this->registrarHuella($dir, 'B', $actor, $preparado, $trasB);

        if ($auditoria) {
            $escritor->exec("INSERT INTO auditorias (id,actor_user_id,evento) VALUES (41,1,'gestion_roles_rechazada')");
            $this->registrarHuella($dir, 'A', $actor + ['auditorias' => [41]], $trasB, DiarioTransaccion::huellas($escritor));
        } else {
            $op = str_repeat('a', 32);
            DiarioTransaccion::guardar($dir, 'A', $op, $actor, 'OPERACION_PREPARADA');
            DiarioTransaccion::guardar($dir, 'A', $op, $actor, 'TRANSACCION_REVERTIDA');
        }
        $observador = new PDO('sqlite:'.$dir.'/compartida.sqlite');
        $check = DiarioTransaccion::verificarConfirmados($observador, $dir, 'B', false);
        $this->assertSame(['C', 'B', 'A'], array_keys($check['operaciones']));
        $this->assertSame($etapa, $check['operaciones']['A']['etapa']);
        $this->assertSame($auditoria ? 1 : 0, $check['persistido']['auditorias']['filas']);
        $this->assertSame($trasB['users'], $check['persistido']['users']);
    }

    public function test_manifiesto_se_recupera_en_dos_procesos_sin_mysql(): void
    {
        [$pdo, $c, , $dir] = $this->entorno();
        $c->transaction(function () use ($c, $pdo): void {
            $this->mutexSimulado($c, $pdo);
            $this->insertar($c);
        });
        $m = RegistroEnsayo::manifiestoTrabajadores($dir);
        $autoload = var_export(dirname(__DIR__, 3).'/vendor/autoload.php', true);
        $program = 'require '.$autoload.'; $i=json_decode(stream_get_contents(STDIN),true);'
            .'Tests\\Integration\\Certificacion\\Support\\Concurrencia\\RegistroEnsayo::validarManifiesto($i["dir"],$i["m"],$i["ids"]);'
            .'$r=new Tests\\Integration\\Certificacion\\Support\\RegistroFixtures;'
            .'Tests\\Integration\\Certificacion\\Support\\Concurrencia\\RegistroEnsayo::importar($r,$i["ids"]);'
            .'echo json_encode(["estado"=>"FINALIZADO","ids"=>$r->ids(),"mysql"=>in_array("mysql",PDO::getAvailableDrivers(),true)]);';
        foreach (['A', 'B'] as $part) {
            $proc = proc_open([PHP_BINARY, '-n', '-r', $program], [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes, null, null, ['bypass_shell' => true, 'create_new_console' => false]);
            fwrite($pipes[0], json_encode(['dir' => $dir, 'm' => $m, 'ids' => ['users' => [1]]]));
            fclose($pipes[0]);
            stream_set_blocking($pipes[1], false);
            stream_set_blocking($pipes[2], false);
            $out = ProcesosConcurrencia::cerrar(['proceso' => $proc, 'out' => $pipes[1], 'err' => $pipes[2]]);
            $this->assertSame(['users' => [1]], $out['ids'], $part);
            $this->assertFalse($out['mysql']);
        }
    }

    private function entornoRetiro(): array
    {
        [$pdo, $c, $registry, $dir] = $this->entorno();
        $pdo->exec("INSERT INTO users(id,name,activo) VALUES (1,'BMC3-0123456789abcdef-a-actor',1),(9,'Ajeno',1)");
        $st = $pdo->prepare('INSERT INTO model_has_roles(model_id,model_type,role_id) VALUES (?,?,35)');
        foreach ([1, 9] as $id) {
            $st->execute([$id, User::class]);
        }
        $registry->registrar('users', 1);

        return [$pdo, $c, $dir];
    }

    public function test_retiro_autorizado_confirma_solo_cambios_propios(): void
    {
        [$pdo, $c, $dir] = $this->entornoRetiro();
        $usuarioAjeno = $pdo->query('SELECT * FROM users WHERE id=9')->fetch(PDO::FETCH_ASSOC);
        $membresiaAjena = $pdo->query('SELECT * FROM model_has_roles WHERE model_id=9')->fetch(PDO::FETCH_ASSOC);
        $c->transaction(function () use ($c, $pdo): void {
            $this->mutexSimulado($c, $pdo);
            $c->delete('delete from `model_has_roles` where `model_id` = ? and `model_type` = ?', [1, User::class]);
            $c->update('update `users` set `activo` = ? where `id` = ?', [0, 1]);
            $c->update('update `role_module_state` set `revision` = ? where `id` = ?', [4, 1]);
        });
        $this->assertSame(1, $pdo->commits);
        $this->assertSame(0, $c->transactionLevel());
        $this->assertFalse($pdo->inTransaction());
        $this->assertSame(4, $pdo->query('SELECT revision FROM role_module_state WHERE id=1')->fetchColumn());
        $this->assertSame('COMMIT_CONFIRMADO', DiarioTransaccion::leer(glob($dir.'/ids-C-*-0003.json')[0])['etapa']);
        $this->assertSame(0, (int) $pdo->query('SELECT activo FROM users WHERE id=1')->fetchColumn());
        $this->assertSame(0, (int) $pdo->query('SELECT COUNT(*) FROM model_has_roles WHERE model_id=1')->fetchColumn());
        $this->assertSame($usuarioAjeno, $pdo->query('SELECT * FROM users WHERE id=9')->fetch(PDO::FETCH_ASSOC));
        $this->assertSame($membresiaAjena, $pdo->query('SELECT * FROM model_has_roles WHERE model_id=9')->fetch(PDO::FETCH_ASSOC));
    }

    public function test_retiro_prohibido_invalida_la_transaccion_y_revierte_los_cambios_propios(): void
    {
        [$pdo, $c, $dir] = $this->entornoRetiro();
        $antes = DiarioTransaccion::huellas($pdo);
        $escrituras = [];
        $c->beforeExecuting(function (string $sql, array $bindings) use (&$escrituras): void {
            if (str_starts_with($sql, 'delete ') || str_starts_with($sql, 'update ')) {
                $escrituras[] = $bindings;
            }
        });

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Operación detenida por una guarda anterior.');
        try {
            $c->transaction(function () use ($c, $pdo): void {
                $this->mutexSimulado($c, $pdo);
                $c->delete('delete from `model_has_roles` where `model_id` = ? and `model_type` = ?', [1, User::class]);
                $c->update('update `users` set `activo` = ? where `id` = ?', [0, 1]);
                $this->assertSame(0, $pdo->query('SELECT activo FROM users WHERE id=1')->fetchColumn());
                try {
                    $c->delete('delete from `model_has_roles` where `model_id` = ? and `model_type` = ?', [9, User::class]);
                    $this->fail('La guarda permitió retirar una membresía ajena.');
                } catch (RuntimeException $error) {
                    $this->assertSame('Certificación: UPDATE/DELETE no delimitado por una identidad propia.', $error->getMessage());
                    $this->assertSame(1, $pdo->query('SELECT COUNT(*) FROM model_has_roles WHERE model_id=9')->fetchColumn());
                }
                try {
                    $c->update('update `role_module_state` set `revision` = ? where `id` = ?', [4, 1]);
                    $this->fail('La guarda permitió escribir tras invalidar la transacción.');
                } catch (RuntimeException $error) {
                    $this->assertSame('Operación detenida por una guarda anterior.', $error->getMessage());
                }
                // El retorno normal del callback hace que Laravel intente el commit exterior.
            });
        } finally {
            $this->assertSame([[1, User::class], [0, 1]], $escrituras);
            $this->assertSame(0, $pdo->commits);
            $this->assertSame(0, $c->transactionLevel());
            $this->assertFalse($pdo->inTransaction());
            $this->assertSame($antes, DiarioTransaccion::huellas($pdo));
            $etapas = array_map(fn ($file) => DiarioTransaccion::leer($file)['etapa'], glob($dir.'/ids-C-*.json'));
            $this->assertSame(['OPERACION_PREPARADA', 'COMMIT_FALLIDO'], $etapas);
        }
    }
}

final class PdoCommitObservado extends PDO
{
    public int $commits = 0;

    public ?string $fallo = null;

    public ?\Closure $antesCommit = null;

    public int $capturas = 0;

    public bool $revisionDivergente = false;

    public int $sesiones = 0;

    public function __construct(string $archivo = ':memory:')
    {
        parent::__construct('sqlite:'.$archivo);
    }

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        if ($query === 'select * from `role_module_state` where `id` = ? limit 1 for update') {
            $query = $this->revisionDivergente
                ? 'select id, phase, revision + 1 as revision from role_module_state where id = ?'
                : 'select * from role_module_state where id = ?';
        }

        return parent::prepare($query, $options);
    }

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        if ($query === "SELECT COUNT(*) FROM information_schema.PROCESSLIST WHERE USER='kscertrun' AND ID<>CONNECTION_ID()") {
            return parent::query('SELECT '.$this->sesiones);
        }
        if ($query === 'SELECT * FROM `role_module_state`') {
            $this->capturas++;
        }

        return parent::query($query, $fetchMode, ...$fetchModeArgs);
    }

    public function commit(): bool
    {
        ($this->antesCommit)();
        if ($this->fallo === 'antes') {
            throw new RuntimeException('Fallo nativo sintetico antes de confirmar.');
        }
        $result = parent::commit();
        $this->commits++;
        if ($this->fallo === 'despues') {
            throw new RuntimeException('Respuesta perdida despues de confirmar.');
        }

        return $result;
    }
}
