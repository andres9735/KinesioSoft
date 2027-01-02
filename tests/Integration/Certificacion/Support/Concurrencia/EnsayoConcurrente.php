<?php

namespace Tests\Integration\Certificacion\Support\Concurrencia;

use App\Exceptions\Usuarios\NoSePuedeDesactivarUnicoSuperadminException;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\Integration\Certificacion\Support\InspeccionAdministrativa;
use Tests\Integration\Certificacion\Support\RegistroFixtures;
use Throwable;

final class EnsayoConcurrente
{
    private static function observador(string $password): PDO
    {
        $pdo = new PDO('mysql:host=127.0.0.1;port=3307;dbname=kinesiosoftcert;charset=utf8mb4', 'kscertrun', $password,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_STRINGIFY_FETCHES => false,
                PDO::ATTR_TIMEOUT => 5, PDO::MYSQL_ATTR_MULTI_STATEMENTS => false]);
        EntornoConcurrencia::verificarPdo($pdo);

        return $pdo;
    }

    public static function validarDirectorio(string $dir): void
    {
        $root = str_replace('\\', '/', dirname(__DIR__, 5)).'/'.PlanConcurrencia::AREA.'/';
        $p = str_replace('\\', '/', $dir);
        if (! str_starts_with($p, $root) || str_contains(substr($p, strlen($root)), '..')
            || ! preg_match('/\Acorrida-[a-f0-9]{32}(?:\/[a-zA-Z0-9-]+)*\z/D', substr($p, strlen($root))) || is_link($dir)) {
            throw new RuntimeException('Ruta fuera del ejecutor cerrado.');
        }
    }

    public static function episodio(array $in): array
    {
        $f = PlanConcurrencia::autorizar($in['autorizacion'] ?? [], $in['caso'], $in['variante']);
        if (! in_array($in['orden'] ?? null, $f['ordenes'], true)) {
            throw new RuntimeException('Orden no autorizado.');
        }
        InspeccionAdministrativa::validar($in['inspeccion'], 'C');
        $dir = $in['directorio'];
        self::validarDirectorio($dir);
        $ns = 'BMC3-'.bin2hex(random_bytes(8)).'-'.strtolower($in['orden']);
        $registry = new RegistroFixtures;
        if (! is_dir($dir.'/coordinador')) {
            mkdir($dir.'/coordinador', 0700, true);
        }
        EntornoConcurrencia::iniciar($in, $dir.'/coordinador', $registry, $ns, 'C', RegistroEnsayo::callback($dir, 'C'));
        EntornoConcurrencia::aplicacion();
        DB::connection()->habilitarEscrituras();
        $pdo = self::observador($in['password']);
        $pidC = (int) $pdo->query('SELECT CONNECTION_ID()')->fetchColumn();
        RegistroEnsayo::escribir($dir.'/conexiones-C.json', ['aplicacion' => (int) DB::connection()->getPdo()->query('SELECT CONNECTION_ID()')->fetchColumn(), 'observador' => $pidC]);
        $before = RegistroEnsayo::snapshot($pdo);
        $rev0 = (int) $pdo->query('SELECT revision FROM role_module_state WHERE id=1')->fetchColumn();
        if (! is_int($in['revision_esperada'] ?? null) || $in['revision_esperada'] !== $rev0) {
            throw new RuntimeException('Revisión previa diferente del paquete.');
        }
        if ($rev0 === PlanConcurrencia::BASELINE['revision']) {
            self::baseline($pdo, $before);
        }
        RegistroEnsayo::escribir($dir.'/antes.json', ['tablas' => $before, 'revision' => $rev0, 'namespace' => $ns]);
        $children = [];
        $pids = [];
        $out = [];
        $retirado = false;
        $contrastePendiente = false;
        try {
            $id = $in['caso'].'/'.$in['variante'];
            $fixtures = OperacionesEnsayo::preparar($id, $ns);
            $propuestas = OperacionesEnsayo::propuestas($id, $ns, $fixtures);
            RegistroEnsayo::escribir($dir.'/caso.json', ['id' => $id, 'namespace' => $ns, 'orden' => $in['orden'],
                'operaciones_sha256' => array_map(fn ($o) => hash('sha256', json_encode($o, JSON_THROW_ON_ERROR)), $propuestas)]);
            $ids = RegistroEnsayo::ids($dir);
            $manifest = RegistroEnsayo::manifiestoTrabajadores($dir);
            $canal = new CanalBarreras($dir);
            $winner = $in['orden'];
            $loser = $winner === 'A' ? 'B' : 'A';
            foreach ([$winner, $loser] as $part) {
                $payload = [...$in, 'modo' => 'trabajador', 'namespace' => $ns, 'participante' => $part,
                    'op' => $propuestas[$part], 'ids' => $ids, 'manifiesto_fixtures' => $manifest, 'primero' => $winner];
                $children[$part] = ProcesosConcurrencia::abrir($payload);
                $connection = CanalBarreras::esperar(fn () => $canal->leer($part, 'conexion'));
                $pids[$part] = $connection['conexion'];
                $ready = CanalBarreras::esperar(fn () => $canal->leer($part, 'preparado'));
                if ($ready['conexion'] !== $pids[$part]) {
                    throw new RuntimeException('Conexión cambió antes de la barrera.');
                }
                if ($part === $winner) {
                    CanalBarreras::esperar(fn () => $canal->leer($part, 'lock_adquirido'));
                }
            }
            if (count(array_unique([$pidC, ...array_values($pids)])) !== 3) {
                throw new RuntimeException('Conexiones no independientes.');
            }
            $blocked = CanalBarreras::esperar(fn () => ProcesosConcurrencia::consultaBloqueante($pdo, $pids[$loser]));
            if ($canal->leer($loser, 'lock_adquirido') !== null) {
                throw new RuntimeException('No se acreditó espera por el lock.');
            }
            RegistroEnsayo::escribir($dir.'/sql-bloqueante.json', $blocked);
            $canal->publicar('C', 'sql_en_servidor', $pidC);
            $canal->publicar('C', 'liberar', $pidC);
            foreach ([$winner, $loser] as $part) {
                $out[$part] = ProcesosConcurrencia::cerrar($children[$part]);
                unset($children[$part]);
            }
            CanalBarreras::esperar(fn () => ProcesosConcurrencia::ausentes($pdo, $pids));
            $contrastePendiente = true;
            $a = $canal->leer($winner, 'lock_adquirido');
            $b = $canal->leer($loser, 'lock_adquirido');
            $s = $canal->leer('C', 'sql_en_servidor');
            $release = $canal->leer('C', 'liberar');
            if ($a === null || $b === null || $s === null || $release === null
                || ! ($a['monotono_ns'] < $s['monotono_ns'] && $s['monotono_ns'] <= $release['monotono_ns'] && $release['monotono_ns'] < $b['monotono_ns'])) {
                throw new RuntimeException('Orden causal no acreditado.');
            }
            // Nueva conexión, posterior a ambos commits. No reutiliza la vista de preparación.
            $fresh = self::observador($in['password']);
            $checkPid = (int) $fresh->query('SELECT CONNECTION_ID()')->fetchColumn();
            $coordinador = (int) DB::connection()->getPdo()->query('SELECT CONNECTION_ID()')->fetchColumn();
            if ($checkPid < 1 || in_array($checkPid, [$pidC, $coordinador, ...array_values($pids)], true)) {
                throw new RuntimeException('Verificación no independiente.');
            }
            $check = self::verificarAntesDelRetiro($fresh, $id, $fixtures, $out, $winner, $dir);
            $contrastePendiente = false;
            if ($check['errores'] !== []) {
                throw new RuntimeException('Resultado funcional no conforme; conservar evidencia.');
            }
            RegistroEnsayo::escribir($dir.'/verificacion-funcional.json', $check);
            $ids = RegistroEnsayo::ids($dir);
            RegistroEnsayo::propio($fresh, $ids, $ns);
            RegistroEnsayo::importar($registry, $ids);
            OperacionesEnsayo::retirar($ids);
            $retirado = true;
            $terminal = self::terminal($fresh, $ids, $rev0, $before);
            PlanConcurrencia::retiro($terminal['retiro']);
            RegistroEnsayo::escribir($dir.'/retiro-tecnico-verificado.json', ['etapa' => 'RETIRO_TECNICO_EFECTUADO', 'ids' => $ids, 'verificacion_posterior' => $terminal]);
            if ($terminal['retiro']['revision_despues'] !== $rev0 + 3) {
                throw new RuntimeException('Revisión no coincide con preparación/cambio/retiro.');
            }
            $result = ['estado' => 'FINALIZADO', 'orden' => $winner, 'conexiones_independientes' => true,
                'espera_servidor_verificada' => true, 'orden_causal' => true, 'verificacion_nueva_conexion' => true,
                'resultados' => $out, 'funcional' => $check, 'terminal' => $terminal];
            RegistroEnsayo::escribir($dir.'/resultado-episodio.json', $result);

            return $result;
        } catch (Throwable $e) {
            foreach ($children as $child) {
                ProcesosConcurrencia::terminar($child);
            }
            $children = [];
            $safe = false;
            try {
                $safe = CanalBarreras::esperar(fn () => ProcesosConcurrencia::ausentes($pdo, $pids));
            } catch (Throwable) {
            }
            if ($safe && ! $retirado && ! $contrastePendiente) {
                try {
                    $ids = RegistroEnsayo::ids($dir);
                    DiarioTransaccion::verificarPendientes($pdo, $dir, $in['orden']);
                    RegistroEnsayo::propio($pdo, $ids, $ns);
                    RegistroEnsayo::importar($registry, $ids);
                    // Sólo si hubo preparación confirmada: no producir escrituras tras fallo previo.
                    if (($ids['users'] ?? []) !== [] && (int) $pdo->query('SELECT revision FROM role_module_state WHERE id=1')->fetchColumn() > $rev0) {
                        OperacionesEnsayo::retirar($ids);
                        $retirado = true;
                    }
                } catch (Throwable) {
                }
            }
            $terminal = null;
            if ($safe) {
                try {
                    $terminal = self::terminal($pdo, RegistroEnsayo::ids($dir), $rev0, $before);
                } catch (Throwable) {
                }
            }
            RegistroEnsayo::escribir($dir.'/fallo-sanitizado.json', ['estado' => 'FAIL_O_INCONCLUSO', 'tipo' => get_class($e),
                'archivo' => basename($e->getFile()), 'linea' => $e->getLine(), 'terminal' => $terminal,
                'hijos_ausentes' => $safe, 'retiro_intentado_completo' => $retirado,
                'contraste_huellas_pendiente' => $contrastePendiente, 'no_reintentar' => true]);
            throw new RuntimeException('Ensayo concurrente fallido/inconcluso; no reintentar automáticamente.');
        }
    }

    public static function trabajador(array $in): array
    {
        $dir = $in['directorio'];
        self::validarDirectorio($dir);
        RegistroEnsayo::validarManifiesto($dir, $in['manifiesto_fixtures'] ?? [], $in['ids']);
        $r = new RegistroFixtures;
        RegistroEnsayo::importar($r, $in['ids']);
        $part = $in['participante'];
        $case = json_decode(file_get_contents($dir.'/caso.json'), true, 8, JSON_THROW_ON_ERROR);
        if ($case['id'] !== $in['caso'].'/'.$in['variante'] || $case['namespace'] !== $in['namespace'] || $case['orden'] !== $in['primero']
            || ! hash_equals($case['operaciones_sha256'][$part] ?? '', hash('sha256', json_encode($in['op'], JSON_THROW_ON_ERROR)))) {
            throw new RuntimeException('Operación hija distinta del caso delimitado.');
        }
        if (! is_dir($dir.'/'.$part)) {
            mkdir($dir.'/'.$part, 0700);
        }
        EntornoConcurrencia::iniciar($in, $dir.'/'.$part, $r, $in['namespace'], $part, RegistroEnsayo::callback($dir, $part));
        EntornoConcurrencia::aplicacion();
        $pdo = DB::connection()->getPdo();
        RegistroEnsayo::propio($pdo, $in['ids'], $in['namespace']);
        $pid = (int) $pdo->query('SELECT CONNECTION_ID()')->fetchColumn();
        $canal = new CanalBarreras($dir);
        $canal->publicar($part, 'conexion', $pid);
        DB::connection()->habilitarEscrituras();
        // La precarga del actor queda fuera de la transacción funcional.
        $actor = User::findOrFail($in['op']['actor']);
        $actor->load('roles', 'permissions');
        $canal->publicar($part, 'preparado', $pid);
        $out = self::ejecutarOperacion($actor, $in['op'], $canal, $part, $pid, $in['primero'] === $part);

        return ['estado' => 'FINALIZADO', 'conexion' => $pid, ...$out];
    }

    public static function ejecutarOperacion(User $actor, array $op, CanalBarreras $canal, string $part, int $pid, bool $primero): array
    {
        $conexion = DB::connection();
        $pdo = $conexion->getPdo();
        $held = false;
        $conexion->listen(function (QueryExecuted $q) use (&$held, $conexion, $pdo, $canal, $part, $pid, $primero): void {
            if (! $held && $q->connection === $conexion && $pdo->inTransaction()
                && $q->sql === 'select * from `role_module_state` where `id` = ? limit 1 for update' && $q->bindings === [1]) {
                $held = true;
                $canal->publicar($part, 'lock_adquirido', $pid);
                if ($primero) {
                    CanalBarreras::esperar(fn () => $canal->leer('C', 'liberar'));
                }
            }
        });
        Auth::setUser($actor);
        $inactivar = $op['op'] === 'inactivar';
        $ejecutar = function () use ($op, $actor, $inactivar): array {
            try {
                return ['outcome' => 'confirmado', 'resultado' => OperacionesEnsayo::ejecutar($actor, $op)];
            } catch (NoSePuedeDesactivarUnicoSuperadminException) {
                return ['outcome' => 'denegado', 'codigo' => 'ULTIMO_SUPERADMIN'];
            } catch (AuthorizationException) {
                return ['outcome' => 'denegado', 'codigo' => 403];
            } catch (HttpExceptionInterface $e) {
                if ($inactivar && $e->getStatusCode() !== 403) {
                    throw $e;
                }

                return ['outcome' => 'denegado', 'codigo' => $e->getStatusCode()];
            }
        };
        // En inactivar, el middleware abre y cierra la transacción exterior.
        $out = $inactivar ? $ejecutar() : $conexion->transaction($ejecutar);
        if (! $held || $conexion->getRawPdo() !== $pdo || $pdo->inTransaction() || $conexion->transactionLevel() !== 0) {
            throw new RuntimeException('Operación sin mutex acreditado o con cierre transaccional inválido.');
        }
        $canal->publicar($part, $out['outcome'], $pid);

        return $out;
    }

    public static function verificarAntesDelRetiro(PDO $pdo, string $id, array $f, array $out, string $winner, string $dir): array
    {
        $errors = [];
        $loser = $winner === 'A' ? 'B' : 'A';
        $replay = $id === 'MDB-03/replay';
        $huellas = DiarioTransaccion::verificarConfirmados($pdo, $dir, $winner, $replay);
        if ($out[$winner]['outcome'] !== 'confirmado') {
            $errors[] = 'ganador_no_confirmado';
        }
        if ($replay) {
            if ($out[$loser]['outcome'] !== 'confirmado' || $out['A']['resultado'] !== $out['B']['resultado']) {
                $errors[] = 'replay_no_identico';
            }
        } else {
            $expected = str_starts_with($id, 'MDB-08/') ? 'ULTIMO_SUPERADMIN' : ($id === 'MDB-03/revocacion' ? 403 : 409);
            if ($out[$loser]['outcome'] !== 'denegado' || ($out[$loser]['codigo'] ?? null) !== $expected) {
                $errors[] = 'perdedor_no_rechazado_correctamente';
            }
        }
        $ids = RegistroEnsayo::ids($dir);
        if ($replay && [$out[$winner]['resultado']['role_id'] ?? null] !== ($ids['roles'] ?? [])) {
            $errors[] = 'replay_rol_distinto_del_diario';
        }
        $count = static function (string $table, string $field, array $values) use ($pdo): int {
            if ($values === []) {
                return 0;
            }
            $q = $pdo->prepare('SELECT COUNT(*) FROM `'.$table.'` WHERE `'.$field.'` IN ('.implode(',', array_fill(0, count($values), '?')).')');
            $q->execute($values);

            return (int) $q->fetchColumn();
        };
        $receipts = $count('role_operation_receipts', 'actor_user_id', $ids['users'] ?? []);
        $persistedCounts = [];
        foreach (PlanConcurrencia::esperados($id) as $table => $expectedCount) {
            $persistedCounts[$table] = $count($table, 'id', $ids[$table] ?? []);
            if ($persistedCounts[$table] !== $expectedCount) {
                $errors[] = 'recuento_inesperado_'.$table;
            }
        }
        $events = 0;
        if (($ids['users'] ?? []) !== []) {
            $q = $pdo->prepare('SELECT COUNT(*) FROM auditorias WHERE actor_user_id IN ('.implode(',', array_fill(0, count($ids['users']), '?')).") AND evento <> 'gestion_roles_rechazada'");
            $q->execute($ids['users']);
            $events = (int) $q->fetchColumn();
        }
        $inactivate = $id === 'MDB-03/revocacion' || str_starts_with($id, 'MDB-08/');
        if ($events !== 1 || $receipts !== ($inactivate ? 0 : 1)) {
            $errors[] = 'evento_comprobante_no_unicos';
        }
        if (str_starts_with($id, 'MDB-03/') && ! $inactivate && $count('roles', 'id', $ids['roles'] ?? []) !== 1) {
            $errors[] = 'creacion_duplicada';
        }
        $descriptor = json_decode(file_get_contents($dir.'/caso.json'), true, 8, JSON_THROW_ON_ERROR);
        if ($id === 'MDB-04/renombrar') {
            $q = $pdo->prepare('SELECT name FROM roles WHERE id=?');
            $q->execute([$f['rol']]);
            $expectedName = $descriptor['namespace'].'-Nombre'.$winner;
            if ($q->fetchColumn() !== $expectedName || $count('role_name_reservations', 'role_id', [$f['rol']]) !== 2) {
                $errors[] = 'nombre_reservas_no_coinciden';
            }
        }
        if ($id === 'MDB-04/permisos' || $id === 'MDB-07/simultanea') {
            $role = $id === 'MDB-04/permisos' ? $f['rol'] : ($winner === 'A' ? $f['destinoA'] : $f['destinoB']);
            $q = $pdo->prepare('SELECT permission_id FROM role_has_permissions WHERE role_id=? ORDER BY permission_id');
            $q->execute([$role]);
            if ($q->fetchAll(PDO::FETCH_COLUMN) !== ($winner === 'A' ? [34] : [34, 35])) {
                $errors[] = 'composicion_final_inexacta';
            }
        }
        if (str_starts_with($id, 'MDB-05/')) {
            $q = $pdo->prepare('SELECT deleted_at FROM roles WHERE id=?');
            $q->execute([$f['destinoA']]);
            $deleted = $q->fetchColumn();
            if (($winner === 'B') !== ($deleted !== null)) {
                $errors[] = 'baja_final_incorrecta';
            }
        }
        if ($id === 'MDB-03/revocacion') {
            $q = $pdo->prepare('SELECT activo FROM users WHERE id=?');
            $q->execute([$f['actorA']]);
            if ((bool) $q->fetchColumn() || ($ids['roles'] ?? []) !== []) {
                $errors[] = 'revocacion_no_vigente';
            }
        }
        if (str_starts_with($id, 'MDB-08/')) {
            $n = (int) $pdo->query("SELECT COUNT(DISTINCT u.id) FROM users u JOIN model_has_roles m ON m.model_id=u.id JOIN roles r ON r.id=m.role_id WHERE u.activo=1 AND r.name='superadmin' AND r.guard_name='web'")->fetchColumn();
            if ($n !== 1) {
                $errors[] = 'ultimo_superadmin_incorrecto';
            }
        }
        if (isset($f['usuario'])) {
            $q = $pdo->prepare('SELECT role_id FROM model_has_roles WHERE model_id=? AND model_type=? ORDER BY role_id');
            $q->execute([$f['usuario'], User::class]);
            $roles = $q->fetchAll(PDO::FETCH_COLUMN);
            $expected = str_starts_with($id, 'MDB-05/') ? ($winner === 'A' ? $f['destinoA'] : $f['base']) : ($winner === 'A' ? $f['destinoA'] : $f['destinoB']);
            if ($roles !== [$expected]) {
                $errors[] = 'membresia_final_no_unica';
            }
            $q = $pdo->prepare('SELECT deleted_at FROM roles WHERE id=?');
            $q->execute([$expected]);
            if ($q->fetchColumn() !== null) {
                $errors[] = 'asignacion_a_retirado';
            }
        }

        return ['errores' => $errors, 'eventos_cambio' => $events, 'comprobantes' => $receipts, 'recuentos_propios' => $persistedCounts,
            'resultado_persistido_consultado' => true, 'huellas_antes_del_retiro' => $huellas];
    }

    public static function terminal(PDO $pdo, array $ids, int $rev0, array $before): array
    {
        $diff = RegistroEnsayo::comparar($before, RegistroEnsayo::snapshot($pdo, $ids));
        $ownCount = static function (string $table, string $field, array $values, string $extra = '') use ($pdo): int {
            if ($values === []) {
                return 0;
            }
            $q = $pdo->prepare('SELECT COUNT(*) FROM `'.$table.'` WHERE `'.$field.'` IN ('.implode(',', array_fill(0, count($values), '?')).')'.$extra);
            $q->execute($values);

            return (int) $q->fetchColumn();
        };
        $state = ['hijos_finalizados' => true, 'conexiones_hijas_ausentes' => true,
            'usuarios_activos' => $ownCount('users', 'id', $ids['users'] ?? [], ' AND activo=1'),
            'membresias' => $ownCount('model_has_roles', 'model_id', $ids['users'] ?? []),
            'permisos_directos' => $ownCount('model_has_permissions', 'model_id', $ids['users'] ?? []),
            'roles_vigentes' => $ownCount('roles', 'id', $ids['roles'] ?? [], ' AND deleted_at IS NULL'),
            'historia_eliminada' => false, 'originales_iguales' => $diff['originales_iguales'],
            'revision_antes' => $rev0, 'revision_despues' => (int) $pdo->query('SELECT revision FROM role_module_state WHERE id=1')->fetchColumn()];

        return ['retiro' => $state, 'comparacion' => $diff, 'ids_conservados' => $ids];
    }

    public static function recuperar(array $in): array
    {
        $seleccion = PlanConcurrencia::autorizar($in['autorizacion'], $in['caso'], $in['variante']);
        InspeccionAdministrativa::validar($in['inspeccion'], 'C');
        $base = $in['directorio'];
        self::validarDirectorio($base);
        $dirs = array_values(array_filter(glob($base.'/orden-*') ?: [], fn ($d) => is_file($d.'/antes.json') && ! is_file($d.'/resultado-episodio.json')));
        if (count($dirs) !== 1) {
            throw new RuntimeException('Recuperación requiere exactamente un episodio incompleto identificado.');
        }
        $dir = $dirs[0];
        $orden = substr(basename($dir), strlen('orden-'));
        if (! in_array($orden, $seleccion['ordenes'], true)) {
            throw new RuntimeException('Orden del episodio fuera de la recuperación autorizada.');
        }
        $before = json_decode(file_get_contents($dir.'/antes.json'), true, 16, JSON_THROW_ON_ERROR);
        $pdo = self::observador($in['password']);
        $ids = self::verificarRecuperacion($pdo, $base, $dir, $orden, $before['namespace']);
        $terminal = self::terminal($pdo, $ids, $before['revision'], $before['tablas']);
        $s = $terminal['retiro'];
        $clean = $s['usuarios_activos'] === 0 && $s['membresias'] === 0 && $s['permisos_directos'] === 0 && $s['roles_vigentes'] === 0;
        if (! $clean) {
            if (PlanConcurrencia::LIMITES['revision'] <= $s['revision_despues'] - $s['revision_antes']) {
                throw new RuntimeException('Presupuesto de revisión agotado; requiere decisión.');
            }
            $r = new RegistroFixtures;
            RegistroEnsayo::importar($r, $ids);
            $recovery = $base.'/retiro-'.bin2hex(random_bytes(6));
            mkdir($recovery, 0700);
            EntornoConcurrencia::iniciar($in, $recovery, $r, $before['namespace'], 'C', RegistroEnsayo::callback($dir, 'REC'));
            EntornoConcurrencia::aplicacion();
            DB::connection()->habilitarEscrituras();
            OperacionesEnsayo::retirar($ids);
            DiarioTransaccion::verificarPendientes($pdo, $dir, $orden);
            $terminal = self::terminal($pdo, $ids, $before['revision'], $before['tablas']);
        }
        PlanConcurrencia::retiro($terminal['retiro']);
        $result = ['estado' => 'RETIRADO_SIN_CERTIFICAR_ENSAYO', 'terminal' => $terminal, 'nuevo_ensayo' => false];
        $result['etapa'] = 'RETIRO_TECNICO_EFECTUADO_Y_VERIFICADO';
        RegistroEnsayo::escribir($base.'/retiro-verificado-'.bin2hex(random_bytes(4)).'.json', $result);

        return $result;
    }

    /** Empieza sólo cuando el lanzador original y los hijos acreditan cierre. Devuelve IDs aptos para el retiro. */
    public static function verificarRecuperacion(PDO $observador, string $base, string $dir, string $orden, string $namespace): array
    {
        $evidencia = $base.'/contraste-previo-retiro-'.bin2hex(random_bytes(4)).'.json';
        try {
            $proceso = is_file($base.'/proceso.json') ? json_decode(file_get_contents($base.'/proceso.json'), true, 8, JSON_THROW_ON_ERROR) : [];
            $fallo = is_file($dir.'/fallo-sanitizado.json') ? json_decode(file_get_contents($dir.'/fallo-sanitizado.json'), true, 16, JSON_THROW_ON_ERROR) : [];
            if (($proceso['modo'] ?? null) !== 'caso' || ! is_int($proceso['salida'] ?? null) || ($fallo['hijos_ausentes'] ?? null) !== true) {
                throw new RuntimeException('Falta constancia de cierre del lanzador y sus hijos; recuperación incompleta.');
            }
            // Run puede comprobar todas sus sesiones visibles, incluidas las de un retiro previo.
            if ((int) $observador->query("SELECT COUNT(*) FROM information_schema.PROCESSLIST WHERE USER='kscertrun' AND ID<>CONNECTION_ID()")->fetchColumn() !== 0) {
                throw new RuntimeException('Quedan sesiones propias; recuperación incompleta.');
            }
            if (! preg_match('/\ABMC3-[a-f0-9]{16}-[ab]\z/D', $namespace) || ! str_ends_with($namespace, '-'.strtolower($orden))) {
                throw new RuntimeException('Identidad de fixtures no verificable.');
            }
            $ids = RegistroEnsayo::ids($dir);
            RegistroEnsayo::propio($observador, $ids, $namespace);
            $operaciones = DiarioTransaccion::verificarPendientes($observador, $dir, $orden);
            if (($fallo['contraste_huellas_pendiente'] ?? false) !== false) {
                throw new RuntimeException('El contraste previo sigue pendiente de revisión; retiro bloqueado.', DiarioTransaccion::DISCREPANCIA);
            }
        } catch (Throwable $error) {
            $estado = match ($error->getCode()) {
                DiarioTransaccion::DISCREPANCIA => 'BLOQUEADA_POR_DISCREPANCIA',
                DiarioTransaccion::INCERTIDUMBRE => 'BLOQUEADA_POR_INCERTIDUMBRE',
                default => 'RECUPERACION_INCOMPLETA',
            };
            RegistroEnsayo::escribir($evidencia, ['estado' => $estado, 'solo_lectura' => true,
                'tipo' => get_class($error), 'archivo' => basename($error->getFile()), 'linea' => $error->getLine()]);
            throw $error;
        }
        RegistroEnsayo::escribir($evidencia, ['estado' => 'CONTRASTE_CONFORME', 'operaciones' => $operaciones, 'solo_lectura' => true]);

        return $ids;
    }

    /** Sólo lectura sobre el PDO ya verificado, antes de preparar fixtures. */
    public static function baseline(PDO $pdo, array $snapshot): void
    {
        $b = PlanConcurrencia::BASELINE;
        $evidence = json_decode(file_get_contents(dirname(__DIR__, 5).'/'.PlanConcurrencia::EVIDENCIA_BASELINE), true, 32, JSON_THROW_ON_ERROR);
        $comparacion = RegistroEnsayo::comparar($evidence['tablas'], $snapshot);
        if (! $comparacion['originales_iguales'] || $comparacion['auto_increment'] !== []) {
            throw new RuntimeException('Los datos, el DDL o los contadores difieren del cierre físico documentado.');
        }
        if (count($snapshot) !== $b['tablas'] || array_sum(array_column($snapshot, 'filas_originales')) !== $b['filas']) {
            throw new RuntimeException('Conteo de tablas o filas distinto del baseline v4.');
        }
        foreach ($b['usuarios_retirados'] as $retirado) {
            $q = $pdo->prepare('SELECT name,activo,remember_token FROM users WHERE id=?');
            $q->execute([$retirado['id']]);
            $user = $q->fetch(PDO::FETCH_ASSOC);
            if (! $user || $user['name'] !== $retirado['nombre'] || (bool) $user['activo'] || $user['remember_token'] !== null) {
                throw new RuntimeException('Usuario historico retirado no coincidente.');
            }
            foreach (['model_has_roles', 'model_has_permissions'] as $table) {
                $q = $pdo->prepare('SELECT COUNT(*) FROM `'.$table.'` WHERE model_id=? AND model_type=?');
                $q->execute([$retirado['id'], User::class]);
                if ((int) $q->fetchColumn() !== 0) {
                    throw new RuntimeException('Usuario historico retirado conserva privilegios.');
                }
            }
        }
        $q = $pdo->prepare('SELECT canonical_code,deleted_at FROM roles WHERE id=?');
        $q->execute([$b['rol_retirado']]);
        $rol = $q->fetch(PDO::FETCH_ASSOC);
        if (! $rol || $rol['canonical_code'] !== null || $rol['deleted_at'] === null) {
            throw new RuntimeException('Rol histórico retirado no coincidente.');
        }
        foreach (['model_has_roles', 'role_has_permissions'] as $tabla) {
            $q = $pdo->prepare('SELECT COUNT(*) FROM `'.$tabla.'` WHERE role_id=?');
            $q->execute([$b['rol_retirado']]);
            if ((int) $q->fetchColumn() !== 0) {
                throw new RuntimeException('Rol histórico retirado conserva vínculos.');
            }
        }
    }
}
