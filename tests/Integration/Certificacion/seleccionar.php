<?php

use Tests\Integration\Certificacion\Support\BaselineEsquema;
use Tests\Integration\Certificacion\Support\InspeccionAdministrativa;
use Tests\Integration\Certificacion\Support\SeleccionCertificacion;

require dirname(__DIR__, 3).'/vendor/autoload.php';
ini_set('zend.exception_ignore_args', '1');
try {
    if (PHP_SAPI !== 'cli' || $argc !== 1 || (class_exists(PDO::class) && in_array('mysql', PDO::getAvailableDrivers(), true))) {
        throw new RuntimeException;
    }
    $entrada = json_decode(stream_get_contents(STDIN, 196608), true, 32, JSON_THROW_ON_ERROR);
    if (isset($entrada['seleccion'])) {
        if (array_diff(array_keys($entrada), ['seleccion', 'inspeccion_base64', 'sha256']) !== []) {
            throw new RuntimeException;
        }
        $f = SeleccionCertificacion::entrada($entrada['seleccion']);
        $bytes = base64_decode($entrada['inspeccion_base64'] ?? '', true);
        if (! is_string($bytes)) {
            throw new RuntimeException;
        }
        InspeccionAdministrativa::leer($bytes, $entrada['sha256'] ?? '', $f['estadoEsquema']);
    } else {
        $f = SeleccionCertificacion::entrada($entrada);
    }
    SeleccionCertificacion::verificarMetodo($f);
    BaselineEsquema::locales(dirname(__DIR__, 3));
    SeleccionCertificacion::validarXml(file_get_contents(dirname(__DIR__, 3).'/phpunit.cert.xml'));
    echo json_encode(['estado' => 'VALIDADO_OFFLINE', 'seleccion' => $f], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE).PHP_EOL;
    exit(0);
} catch (Throwable) {
    fwrite(STDERR, "Selección bloqueada antes de credenciales, aplicación y PDO.\n");
    exit(1);
}
