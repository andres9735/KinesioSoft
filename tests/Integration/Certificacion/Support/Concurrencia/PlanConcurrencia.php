<?php

namespace Tests\Integration\Certificacion\Support\Concurrencia;

use RuntimeException;
use Tests\Integration\Certificacion\Support\SeleccionCertificacion;

/** Régimen separado de B-M.3B: preparar no autoriza commits ni borra historia. */
final class PlanConcurrencia
{
    public const PROPOSITO = 'grp-bm3c-commits-v4';

    public const AREA = 'storage/framework/testing/grp-bm3c-v4-20261209';

    public const PRIMERA_VARIANTE = 'MDB-03/replay';

    public const EVIDENCIA_BASELINE = 'storage/framework/testing/grp-bm3c-aftercommit-20261207-7c61f8d2/estado-final-campania-v3.json';

    private const SHA_BASELINE = '592542a26db96f0e5f05045130d5e8aecb6872e39e6b9a90dd34175fbd46eb3a';

    public const EVIDENCIA_5C = 'storage/framework/testing/grp-bm3c-5c-offline-mxg68lb4/integral-5c.xml';

    private const SHA_5C = '1a38035f41f1f573adfd285b39ac6ccaaaf3d2a2bc8f4637ff23eff2febc3cbd';

    public const BASELINE = ['tablas' => 68, 'migraciones' => 64, 'filas' => 206, 'revision' => 8,
        'fase' => 'identidades_preparadas', 'rol_retirado' => 77, 'usuarios_retirados' => [
            ['id' => 900156, 'nombre' => 'BMC3-92cc2b34f0180f32-a-actorA'],
            ['id' => 900157, 'nombre' => 'BMC3-3d536a615b0ba00d-a-actorA'],
            ['id' => 900158, 'nombre' => 'BMC3-53d47f6c7a082ea5-a-actorA'],
        ]];

    public const TABLAS = ['users', 'roles', 'model_has_roles', 'model_has_permissions', 'role_has_permissions',
        'role_name_reservations', 'role_operation_receipts', 'auditorias', 'role_module_state'];

    /** Límites por subensayo, incluidos los dos posibles resultados de los hijos. */
    public const LIMITES = ['users' => 2, 'roles' => 3, 'reservas' => 3, 'comprobantes' => 2,
        'auditorias' => 2, 'revision' => 4, 'hijos' => 2, 'segundos_barrera' => 15];

    private const COMMITS_POR_SUBENSAYO = 4;

    private const REVISIONES_POR_SUBENSAYO_CONFORME = 3;

    public static function esperados(string $id): array
    {
        $u = in_array($id, ['MDB-03/replay', 'MDB-04/renombrar', 'MDB-04/permisos'], true) ? 1 : 2;
        $r = match (true) {
            $id === 'MDB-03/revocacion', str_starts_with($id, 'MDB-08/') => 0,
            str_starts_with($id, 'MDB-05/') => 2, $id === 'MDB-07/simultanea' => 3, default => 1
        };
        $inactive = $id === 'MDB-03/revocacion' || str_starts_with($id, 'MDB-08/');
        $conflict = str_starts_with($id, 'MDB-04/') || str_starts_with($id, 'MDB-05/') || $id === 'MDB-07/simultanea';

        return ['users' => $u, 'roles' => $r, 'role_name_reservations' => $r + ($id === 'MDB-04/renombrar' ? 1 : 0),
            'role_operation_receipts' => $inactive ? 0 : 1, 'auditorias' => $conflict ? 2 : 1];
    }

    public static function filas(): array
    {
        $ordenes = [
            'MDB-03/creacion' => ['A', 'B'], 'MDB-03/replay' => ['A'], 'MDB-03/revocacion' => ['B'],
            'MDB-04/renombrar' => ['A', 'B'], 'MDB-04/permisos' => ['A', 'B'],
            'MDB-05/asignacion-primero' => ['A'], 'MDB-05/baja-primero' => ['B'],
            'MDB-07/simultanea' => ['A', 'B'], 'MDB-08/orden-a' => ['A'], 'MDB-08/orden-b' => ['B'],
        ];
        $filas = [];
        foreach (SeleccionCertificacion::catalogo() as $f) {
            if ($f['modalidad'] !== 'concurrencia') {
                continue;
            }
            $id = $f['caso'].'/'.$f['variante'];
            $f['ordenes'] = $ordenes[$id] ?? [];
            $f['clasificacion'] = isset($ordenes[$id]) ? 'indispensable-condicionada' : 'no-ejecutable-segura';
            $f['motivo_bloqueo'] = isset($ordenes[$id]) ? null : 'MDB-09: fixtures clínicos inmutables, fase clínica y recuperación persistente no resueltas; no forzar AT-10.';
            $f['ejecutable'] = false;
            $filas[] = $f;
        }

        return $filas;
    }

    public static function seleccionar(string $caso, string $variante): array
    {
        $filas = array_values(array_filter(self::filas(), fn ($f) => $f['caso'] === $caso && $f['variante'] === $variante));
        if (count($filas) !== 1 || $filas[0]['ordenes'] === []) {
            throw new RuntimeException('Selección concurrente bloqueada antes de credenciales.');
        }

        return $filas[0];
    }

    public static function programa(): array
    {
        $programa = [];
        foreach (self::filas() as $fila) {
            if ($fila['ordenes'] === []) {
                continue;
            }
            $id = $fila['caso'].'/'.$fila['variante'];
            $ordenes = count($fila['ordenes']);
            $residuos = self::esperados($id);
            $u = $residuos['users'];
            $r = $residuos['roles'];
            $inactivacion = $id === 'MDB-03/revocacion' || str_starts_with($id, 'MDB-08/');
            $sustitucion = in_array($id, ['MDB-05/asignacion-primero', 'MDB-07/simultanea'], true) ? 1 : 0;
            $composicion = match ($id) {
                'MDB-04/permisos' => 2, // El orden A usa un permiso y el orden B usa dos.
                'MDB-07/simultanea' => 3,
                default => 0,
            };
            $programa[$id] = [
                'metodo' => $fila['metodo'], 'criterio' => $fila['criterio'], 'ordenes' => $fila['ordenes'],
                'commits_maximos' => self::COMMITS_POR_SUBENSAYO * $ordenes,
                'commits_previstos_si_conforme' => (self::COMMITS_POR_SUBENSAYO - (int) str_starts_with($id, 'MDB-08/')) * $ordenes,
                'revision_adicional_si_conforme' => self::REVISIONES_POR_SUBENSAYO_CONFORME * $ordenes,
                'residuos_por_subensayo' => $residuos,
                'filas_dml_previstas_por_subensayo_si_conforme' => [
                    'users' => ['insert' => $u, 'update' => $u + (int) $inactivacion],
                    'roles' => ['insert' => $r, 'update' => $r + (int) ($id === 'MDB-04/renombrar')],
                    'model_has_roles' => ['insert' => $u + $sustitucion, 'delete' => $u + $sustitucion],
                    'model_has_permissions' => ['delete' => 0],
                    'role_has_permissions' => ['insert' => $composicion, 'delete' => $composicion],
                    'role_name_reservations' => ['insert' => $residuos['role_name_reservations']],
                    'role_operation_receipts' => ['insert' => $residuos['role_operation_receipts']],
                    'auditorias' => ['insert' => $residuos['auditorias']],
                    'role_module_state' => ['update' => self::REVISIONES_POR_SUBENSAYO_CONFORME],
                ],
            ];
            if ($id === 'MDB-04/permisos') {
                $programa[$id]['excepcion_dml_orden_A'] = ['role_has_permissions' => ['insert' => 1, 'delete' => 1]];
            }
        }

        return [self::PRIMERA_VARIANTE => $programa[self::PRIMERA_VARIANTE]] + $programa;
    }

    /** Sólo un prefijo completo de resultados conformes permite seleccionar el caso siguiente. */
    public static function revisionSiguiente(string $seleccion, array $pasaron): int
    {
        $programa = self::programa();
        $variantes = array_keys($programa);
        $hechas = array_slice($variantes, 0, count($pasaron));
        $revision = self::BASELINE['revision'];
        if (! array_is_list($pasaron) || array_filter($pasaron, fn ($id) => ! is_string($id)) !== []
            || count(array_unique($pasaron)) !== count($pasaron)
            || array_diff($pasaron, $hechas) !== [] || ($variantes[count($pasaron)] ?? null) !== $seleccion) {
            throw new RuntimeException('Orden físico bloqueado: requiere PASS de todas las variantes precedentes.');
        }
        foreach ($hechas as $id) {
            $revision += $programa[$id]['revision_adicional_si_conforme'];
        }

        return $revision;
    }

    public static function paquete(): array
    {
        $root = dirname(__DIR__, 5);
        $matrix = $root.'/docs/implementacion/gestion-roles-permisos/matriz-academica-pruebas-v1.1.md';
        if (hash_file('sha256', $matrix) !== 'db53f6e8d55f2515d405d710a8abaeb2283bb201b23faa4145ecb0768e010620') {
            throw new RuntimeException('Matriz académica alterada; no habilitar paquete.');
        }
        if (hash_file('sha256', $root.'/'.self::EVIDENCIA_BASELINE) !== self::SHA_BASELINE
            || hash_file('sha256', $root.'/'.self::EVIDENCIA_5C) !== self::SHA_5C) {
            throw new RuntimeException('Evidencia histórica alterada; no habilitar paquete.');
        }
        $sources = [...glob(__DIR__.'/*.php'), $root.'/tests/Integration/Certificacion/ejecutar-concurrencia.php',
            $root.'/tests/Integration/Certificacion/seleccionar-concurrencia.php', $root.'/tests/Integration/Certificacion/ConcurrenciaGrpMariaDbTest.php',
            $root.'/tests/Integration/Certificacion/Ejecutar-Concurrencia.ps1',
            ...glob($root.'/app/Actions/RolesPermisos/*.php'), ...glob($root.'/app/Services/RolesPermisos/*.php'),
            $root.'/app/Actions/Usuarios/CambiarEstadoUsuarioAction.php', $root.'/app/Models/User.php', $root.'/app/Models/Role.php',
            $root.'/app/Models/Auditoria.php', $root.'/app/Policies/UserPolicy.php', $root.'/app/Services/AuditoriaService.php',
            $root.'/app/Http/Middleware/EnsureAdminOrSuperadmin.php', $root.'/app/Http/Controllers/UserController.php',
            $root.'/app/Actions/Pacientes/CrearPerfilPacienteAction.php', $root.'/resources/views/roles/error.blade.php',
            ...glob($root.'/routes/*.php'), ...glob($root.'/config/*.php'), $root.'/bootstrap/providers.php',
            ...glob($root.'/database/migrations/*.php'),
            $root.'/tests/Integration/Certificacion/Support/GuardasCertificacion.php', $root.'/tests/Integration/Certificacion/Support/RegistroFixtures.php',
            $root.'/tests/Integration/Certificacion/Support/casos-grp.json', $root.'/tests/Integration/Certificacion/Support/baseline-grp.json',
            $root.'/tests/Integration/Certificacion/Support/InspeccionAdministrativa.php', $root.'/tests/Integration/Certificacion/Support/BaselineEsquema.php',
            $root.'/tests/Integration/Certificacion/Support/ResultadoSeleccion.php', $root.'/tests/Integration/Certificacion/Support/SeleccionCertificacion.php',
            $root.'/scripts/Certificacion/Respaldo.Common.ps1', $root.'/bootstrap/app.php', $root.'/app/Providers/AppServiceProvider.php',
            $root.'/composer.lock', $root.'/AGENTS.md', $matrix,
            $root.'/vendor/laravel/framework/src/Illuminate/Database/Concerns/ManagesTransactions.php',
            $root.'/vendor/laravel/framework/src/Illuminate/Database/DatabaseManager.php', $root.'/vendor/laravel/framework/src/Illuminate/Database/DatabaseTransactionsManager.php',
            $root.'/tests/Unit/Certificacion/AfterCommitConcurrenciaTest.php',
            $root.'/tests/Unit/Certificacion/GuardasTransaccionalesO1Test.php', $root.'/tests/Unit/Certificacion/InactivacionConcurrenteO2Test.php',
            $root.'/tests/Unit/Certificacion/ConcurrenciaSeguraTest.php', $root.'/tests/Unit/Certificacion/DiarioConcurrenciaTest.php',
            $root.'/docs/referencias/roles-permisos/KinesioSoft_Diseno_Tecnico_Consolidado_AT01-AT10.md'];
        $sources[] = $root.'/'.self::EVIDENCIA_BASELINE;
        $sources[] = $root.'/'.self::EVIDENCIA_5C;
        $sources[] = dirname($root.'/'.self::EVIDENCIA_5C).'/seleccion-verificada.json';
        $sources[] = dirname($root.'/'.self::EVIDENCIA_5C).'/preservacion.json';
        $hashes = [];
        foreach ($sources as $file) {
            if (! is_file($file)) {
                throw new RuntimeException('Paquete todavía incompleto.');
            }
            $hashes[str_replace('\\', '/', substr($file, strlen($root) + 1))] = hash_file('sha256', $file);
        }
        ksort($hashes);

        $programa = self::programa();
        $subensayos = array_sum(array_map(fn ($f) => count($f['ordenes']), $programa));
        $residuos = array_fill_keys(array_keys(self::esperados(self::PRIMERA_VARIANTE)), 0);
        foreach ($programa as $f) {
            foreach ($f['residuos_por_subensayo'] as $tabla => $filas) {
                $residuos[$tabla] += $filas * count($f['ordenes']);
            }
        }
        $revisiones = array_sum(array_column($programa, 'revision_adicional_si_conforme'));
        $revisionMaximaAdicional = $subensayos * self::LIMITES['revision'];

        return ['formato' => 2, 'proposito' => self::PROPOSITO, 'host' => '127.0.0.1', 'port' => 3307,
            'database' => 'kinesiosoftcert', 'cuenta' => 'kscertrun', 'estado' => 'C', 'fase' => 'identidades_preparadas',
            'baseline_operativo' => self::BASELINE, 'area_evidencia' => self::AREA,
            'variantes' => array_keys($programa), 'programa' => $programa,
            'primera_variante' => self::PRIMERA_VARIANTE, 'autorizacion_por_variante' => true,
            'bloqueadas' => array_values(array_filter(self::filas(), fn ($fila) => $fila['ordenes'] === [])),
            'subensayos' => $subensayos, 'limites_por_subensayo' => self::LIMITES, 'tablas_dml' => self::TABLAS,
            'commits_maximos' => array_sum(array_column($programa, 'commits_maximos')),
            'commits_previstos_si_conforme' => array_sum(array_column($programa, 'commits_previstos_si_conforme')),
            'residuos_esperados_por_tabla' => $residuos, 'residuo_esperado_filas' => array_sum($residuos),
            'revision_esperada_adicional' => $revisiones,
            'filas_finales_previstas' => self::BASELINE['filas'] + array_sum($residuos),
            'revision_final_prevista' => self::BASELINE['revision'] + $revisiones,
            'revision_final_maxima' => self::BASELINE['revision'] + $revisionMaximaAdicional,
            'retirar' => ['privilegios_de_fixtures', 'membresias_de_fixtures', 'vigencia_de_roles_propios'],
            'conservar' => ['auditorias_inmutables', 'comprobantes', 'reservas', 'usuarios_inactivos_sin_roles', 'roles_retirados'],
            'revision_maxima_adicional' => $revisionMaximaAdicional, 'auto_increment' => 'no_reiniciar',
            'clinica_escribible' => false, 'ddl' => false, 'at10' => false, 'restauracion' => false,
            'timeouts_sesion' => ['innodb_lock_wait_timeout' => 10, 'lock_wait_timeout' => 10, 'max_statement_time' => 15],
            'fuentes_sha256' => $hashes];
    }

    public static function hash(): string
    {
        return hash('sha256', json_encode(self::paquete(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
    }

    public static function autorizar(array $a, string $caso, string $variante): array
    {
        $f = self::seleccionar($caso, $variante);
        $required = ['proposito', 'paquete_sha256', 'seleccion', 'commits', 'residuos_inmutables', 'ventana_exclusiva', 'origen'];
        if (count($a) !== count($required) || array_diff(array_keys($a), $required) !== []
            || $a['proposito'] !== self::PROPOSITO || ! is_string($a['paquete_sha256']) || ! hash_equals(self::hash(), $a['paquete_sha256'])
            || $a['seleccion'] !== $caso.'/'.$variante
            || $a['commits'] !== true || $a['residuos_inmutables'] !== true || $a['ventana_exclusiva'] !== true
            || ! is_string($a['origen']) || trim($a['origen']) === '') {
            throw new RuntimeException('Falta autorización agrupada de commits, residuos y ventana.');
        }

        return $f;
    }

    /** Comprobar el estado terminal permitido; no ejecuta UPDATE/DELETE. */
    public static function retiro(array $estado): void
    {
        if (($estado['hijos_finalizados'] ?? null) !== true || ($estado['conexiones_hijas_ausentes'] ?? null) !== true
            || ($estado['usuarios_activos'] ?? null) !== 0 || ($estado['membresias'] ?? null) !== 0
            || ($estado['permisos_directos'] ?? null) !== 0 || ($estado['roles_vigentes'] ?? null) !== 0
            || ($estado['historia_eliminada'] ?? null) !== false || ($estado['originales_iguales'] ?? null) !== true
            || ! is_int($estado['revision_antes'] ?? null) || ! is_int($estado['revision_despues'] ?? null)
            || $estado['revision_despues'] < $estado['revision_antes']
            || self::LIMITES['revision'] < $estado['revision_despues'] - $estado['revision_antes']) {
            throw new RuntimeException('Retiro incompleto o efecto fuera del paquete; no declarar PASS.');
        }
    }
}
