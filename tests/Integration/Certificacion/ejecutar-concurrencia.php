<?php

use Illuminate\Database\QueryException;
use PHPUnit\TextUI\Application;
use Tests\Integration\Certificacion\ConcurrenciaGrpMariaDbTest;
use Tests\Integration\Certificacion\Support\Concurrencia\CampaniaConcurrencia;
use Tests\Integration\Certificacion\Support\Concurrencia\EnsayoConcurrente;
use Tests\Integration\Certificacion\Support\Concurrencia\EntornoConcurrencia;
use Tests\Integration\Certificacion\Support\Concurrencia\PlanConcurrencia;
use Tests\Integration\Certificacion\Support\Concurrencia\RegistroEnsayo;
use Tests\Integration\Certificacion\Support\InspeccionAdministrativa;
use Tests\Integration\Certificacion\Support\RegistroFixtures;
use Tests\Integration\Certificacion\Support\ResultadoSeleccion;

require dirname(__DIR__, 3).'/vendor/autoload.php';
ini_set('display_errors', '0');
ini_set('log_errors', '0');
ini_set('zend.exception_ignore_args', '1');
$input = [];
$exit = 20;
try {
    if (PHP_SAPI !== 'cli' || $argc !== 1) {
        throw new RuntimeException;
    }
    $input = json_decode(stream_get_contents(STDIN, 262144), true, 32, JSON_THROW_ON_ERROR);
    $allowed = ['modo', 'caso', 'variante', 'password', 'app_key', 'autorizacion', 'inspeccion', 'directorio',
        'orden', 'namespace', 'participante', 'op', 'ids', 'manifiesto_fixtures', 'primero', 'solo_lectura', 'proposito_lectura', 'ventana', 'revision_esperada', 'pasaron'];
    if (! is_array($input) || array_diff(array_keys($input), $allowed) !== []) {
        throw new RuntimeException;
    }
    $f = PlanConcurrencia::seleccionar($input['caso'], $input['variante']);
    EnsayoConcurrente::validarDirectorio($input['directorio']);
    InspeccionAdministrativa::validar($input['inspeccion'], 'C');
    if (($input['modo'] ?? '') === 'preflight') {
        if (($input['solo_lectura'] ?? null) !== true || $input['caso'].'/'.$input['variante'] !== PlanConcurrencia::PRIMERA_VARIANTE) {
            throw new RuntimeException;
        }
        $dir = $input['directorio'].'/lectura';
        mkdir($dir, 0700);
        EntornoConcurrencia::iniciar($input, $dir, new RegistroFixtures, 'BMC3-0123456789abcdef-lectura', 'C', fn () => throw new RuntimeException('No hay commits de lectura.'));
        $app = EntornoConcurrencia::aplicacion();
        $state = $app['db']->table('role_module_state')->where('id', 1)->first();
        $b = PlanConcurrencia::BASELINE;
        if ($state?->phase !== $b['fase'] || (int) $state?->revision !== $b['revision']) {
            throw new RuntimeException('Fase o revisión distinta del baseline v4.');
        }
        $pdo = $app['db']->connection()->getPdo();
        $snapshot = RegistroEnsayo::snapshot($pdo);
        EnsayoConcurrente::baseline($pdo, $snapshot);
        if ((int) $pdo->query('SELECT COUNT(*) FROM kinesiosoftcert.migrations')->fetchColumn() !== $b['migraciones']) {
            throw new RuntimeException('Cantidad de migraciones distinta del baseline v4.');
        }
        echo json_encode(['estado' => 'PREFLIGHT_APLICACION_LECTURA', 'phase' => $state->phase, 'revision' => $state->revision,
            'tablas' => count($snapshot), 'filas' => array_sum(array_column($snapshot, 'filas_originales')), 'migraciones' => $b['migraciones'],
            'integridad_baseline' => true, 'paquete_sha256' => PlanConcurrencia::hash(),
            'cuenta' => 'kscertrun', 'default' => $app['config']->get('database.default'), 'env' => $app->environment(),
            'cacheada' => $app->configurationIsCached(), 'dml_habilitado' => false, 'commits_habilitados' => false,
            'storage' => $app->storagePath(), 'servicios_externos' => 'bloqueados/simulados'], JSON_THROW_ON_ERROR);
        $exit = 0;
    } else {
        PlanConcurrencia::autorizar($input['autorizacion'] ?? [], $input['caso'], $input['variante']);
        if (($input['solo_lectura'] ?? false) !== false) {
            throw new RuntimeException;
        }
        $mode = $input['modo'] ?? '';
        if ($mode === 'caso') {
            if (($input['revision_esperada'] ?? null) !== PlanConcurrencia::revisionSiguiente($input['caso'].'/'.$input['variante'], $input['pasaron'] ?? [])) {
                throw new RuntimeException('Revisión inicial distinta del programa v4.');
            }
            CampaniaConcurrencia::iniciar($input);
            $s = ['clase' => ConcurrenciaGrpMariaDbTest::class, 'metodo' => $f['metodo'], 'dataset' => null];
            $filter = '~\A'.preg_quote($s['clase'].'::'.$s['metodo'], '~').'\z~D';
            $j = $input['directorio'].'/junit.xml';
            $args = ['phpunit-bm3c', '--no-configuration', '--do-not-cache-result', '--fail-on-empty-test-suite', '--fail-on-warning', '--fail-on-risky',
                '--fail-on-incomplete', '--fail-on-skipped', '--stop-on-defect', '--log-junit', $j, '--filter', $filter, __DIR__.'/ConcurrenciaGrpMariaDbTest.php'];
            $_SERVER['argv'] = $args;
            $_SERVER['argc'] = count($args);
            $code = (new Application)->run($args);
            $xml = str_replace($input['password'], '[REDACTADO]', file_get_contents($j));
            file_put_contents($j, $xml);
            $summary = ResultadoSeleccion::validar($xml, $s, $code);
            RegistroEnsayo::escribir($input['directorio'].'/resultado.json', [...$summary, 'caso' => $input['caso'], 'variante' => $input['variante'],
                'paquete_sha256' => $input['autorizacion']['paquete_sha256'], 'junit_sha256' => hash('sha256', $xml), 'utc' => gmdate('c')]);
            $exit = 0;
        } elseif ($mode === 'episodio') {
            echo json_encode(EnsayoConcurrente::episodio($input), JSON_THROW_ON_ERROR);
            $exit = 0;
        } elseif ($mode === 'trabajador') {
            echo json_encode(EnsayoConcurrente::trabajador($input), JSON_THROW_ON_ERROR);
            $exit = 0;
        } elseif ($mode === 'recuperar') {
            echo json_encode(EnsayoConcurrente::recuperar($input), JSON_THROW_ON_ERROR);
            $exit = 0;
        } else {
            throw new RuntimeException;
        }
    }
} catch (Throwable $e) {
    $info = $e instanceof PDOException || $e instanceof QueryException ? ($e->errorInfo ?? []) : [];
    $safe = ['estado' => 'FAIL_O_BLOQUEADO', 'tipo' => get_class($e), 'archivo' => basename($e->getFile()), 'linea' => $e->getLine(),
        'sqlstate' => $info[0] ?? null, 'codigo_nativo' => $info[1] ?? null, 'sin_reintento' => true];
    echo json_encode($safe, JSON_THROW_ON_ERROR);
} finally {
    unset($input);
}
exit($exit);
