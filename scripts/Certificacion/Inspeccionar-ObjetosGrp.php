<?php

use Tests\Integration\Certificacion\Support\InspeccionAdministrativa;

require __DIR__.'/RespaldoCertificacion.php';
require_once dirname(__DIR__, 2).'/tests/Integration/Certificacion/Support/GuardasCertificacion.php';
require_once dirname(__DIR__, 2).'/tests/Integration/Certificacion/Support/BaselineEsquema.php';
require_once dirname(__DIR__, 2).'/tests/Integration/Certificacion/Support/InspeccionAdministrativa.php';

ini_set('display_errors', '0');
ini_set('log_errors', '0');
ini_set('zend.exception_ignore_args', '1');
try {
    $i = json_decode(stream_get_contents(STDIN, 131072), true, 32, JSON_THROW_ON_ERROR);
    if (PHP_SAPI !== 'cli' || $argc !== 1 || ($i['autorizado'] ?? null) !== true || ($i['ventana'] ?? null) !== true) {
        throw new RuntimeException;
    }
    $inventario = RespaldoCertificacion::inventory($i['password'], false, $i['evidence'] ?? null, $i['evidence_sha256'] ?? null,
        $i['estado'], $i['expected_roles'] ?? null);
    if (! $inventario['ok']) {
        echo json_encode(['estado' => 'BLOQUEADO', 'faltantes' => $inventario['issues']], JSON_THROW_ON_ERROR);
        exit(20);
    }
    $e = InspeccionAdministrativa::desdeInventario($inventario, $i['estado'], true);
    unset($i);
    echo json_encode(['estado' => 'INSPECCION_COMPLETA', 'inspeccion' => $e], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    exit(0);
} catch (Throwable) {
    echo json_encode(['estado' => 'BLOQUEADO', 'faltantes' => ['IDENTIDAD_COBERTURA_O_EVIDENCIA_NO_VERIFICADAS']]);
    exit(21);
}
