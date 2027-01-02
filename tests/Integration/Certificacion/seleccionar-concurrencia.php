<?php

use Tests\Integration\Certificacion\ConcurrenciaGrpMariaDbTest;
use Tests\Integration\Certificacion\Support\BaselineEsquema;
use Tests\Integration\Certificacion\Support\Concurrencia\PlanConcurrencia;
use Tests\Integration\Certificacion\Support\InspeccionAdministrativa;

require dirname(__DIR__, 3).'/vendor/autoload.php';
ini_set('zend.exception_ignore_args', '1');
try {
    if (PHP_SAPI !== 'cli' || $argc !== 1 || in_array('mysql', PDO::getAvailableDrivers(), true)) {
        throw new RuntimeException;
    }
    $i = json_decode(stream_get_contents(STDIN, 262144), true, 32, JSON_THROW_ON_ERROR);
    if (! is_array($i) || array_diff(array_keys($i), ['caso', 'variante', 'inspeccion_base64', 'sha256', 'autorizacion', 'pasaron']) !== []) {
        throw new RuntimeException;
    }
    $f = PlanConcurrencia::seleccionar($i['caso'], $i['variante']);
    $m = new ReflectionMethod(ConcurrenciaGrpMariaDbTest::class, $f['metodo']);
    if (! $m->isPublic() || $m->isStatic() || $m->getNumberOfParameters() !== 0 || $m->getDeclaringClass()->getName() !== ConcurrenciaGrpMariaDbTest::class) {
        throw new RuntimeException;
    }
    BaselineEsquema::locales(dirname(__DIR__, 3));
    if (isset($i['inspeccion_base64']) || isset($i['sha256'])) {
        $bytes = base64_decode($i['inspeccion_base64'] ?? '', true);
        if (! is_string($bytes)) {
            throw new RuntimeException;
        }
        InspeccionAdministrativa::leer($bytes, $i['sha256'] ?? '', 'C');
    }
    if (isset($i['autorizacion'])) {
        PlanConcurrencia::autorizar($i['autorizacion'], $i['caso'], $i['variante']);
    }
    $revision = null;
    if (array_key_exists('pasaron', $i)) {
        if (! isset($i['autorizacion']) || ! is_array($i['pasaron'])) {
            throw new RuntimeException;
        }
        $revision = PlanConcurrencia::revisionSiguiente($i['caso'].'/'.$i['variante'], $i['pasaron']);
    }
    echo json_encode(['estado' => 'VALIDADO_OFFLINE_NO_EJECUTADO', 'clase' => ConcurrenciaGrpMariaDbTest::class,
        'metodo' => $f['metodo'], 'criterio' => $f['criterio'], 'ordenes' => $f['ordenes'], 'revision_esperada' => $revision,
        'paquete' => PlanConcurrencia::paquete(), 'paquete_sha256' => PlanConcurrencia::hash()], JSON_THROW_ON_ERROR);
} catch (Throwable) {
    fwrite(STDERR, "Selección bloqueada sin credenciales ni PDO MySQL.\n");
    exit(20);
}
