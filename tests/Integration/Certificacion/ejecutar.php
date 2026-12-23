<?php

use PHPUnit\TextUI\Application;
use Tests\Integration\Certificacion\Support\ContextoCertificacion;
use Tests\Integration\Certificacion\Support\ResultadoSeleccion;
use Tests\Integration\Certificacion\Support\SeleccionCertificacion;

require dirname(__DIR__, 3).'/vendor/autoload.php';
ini_set('display_errors', '0');
ini_set('log_errors', '0');
ini_set('zend.exception_ignore_args', '1');
$salida = 1;
$directorio = null;
$resumen = ['estado' => 'BLOQUEADO', 'fecha_utc' => gmdate('c')];
$entrada = [];
try {
    if (PHP_SAPI !== 'cli' || $argc !== 1) {
        throw new RuntimeException;
    }
    $entrada = json_decode(stream_get_contents(STDIN, 196608), true, 32, JSON_THROW_ON_ERROR);
    if (! is_array($entrada) || array_diff(array_keys($entrada), ['proposito', 'usuario', 'password', 'seleccion', 'autorizacionOperativa', 'inspeccion', 'autorizarRolCompartido']) !== []) {
        throw new RuntimeException;
    }
    $f = SeleccionCertificacion::entrada($entrada['seleccion'] ?? []);
    SeleccionCertificacion::exigirEjecutable($f);
    $raiz = dirname(__DIR__, 3);
    SeleccionCertificacion::validarXml(file_get_contents($raiz.'/phpunit.cert.xml'));
    ContextoCertificacion::iniciar($entrada);
    $directorio = ContextoCertificacion::exigir();
    $argumentos = ['phpunit-cert', '--configuration', $raiz.'/phpunit.cert.xml', '--do-not-cache-result',
        '--stop-on-defect', '--log-junit', $directorio.'/junit.xml', '--filter', SeleccionCertificacion::filtro($f), $raiz.'/'.$f['archivo']];
    $_SERVER['argv'] = $argumentos;
    $_SERVER['argc'] = count($argumentos);
    $codigo = (new Application)->run($argumentos);
    if (! is_file($directorio.'/junit.xml')) {
        throw new RuntimeException;
    }
    $junit = file_get_contents($directorio.'/junit.xml');
    $junit = str_replace($entrada['password'], '[REDACTADO]', $junit);
    file_put_contents($directorio.'/junit.xml', $junit);
    $resumen = [...$resumen, ...ResultadoSeleccion::validar($junit, $f, $codigo)];
    $e = ContextoCertificacion::evidencia();
    if (! $e['preflight_fisico'] || ! $e['limpieza_verificada']) {
        throw new RuntimeException;
    }
    $salida = 0;
} catch (Throwable) {
    $resumen['estado'] = 'BLOQUEADO_O_FALLIDO';
    fwrite(STDERR, "Certificación bloqueada o fallida: revisar selección, JUnit y preflight sanitizado.\n");
} finally {
    if ($directorio !== null) {
        if (is_file($directorio.'/junit.xml') && is_string($entrada['password'] ?? null) && $entrada['password'] !== '') {
            file_put_contents($directorio.'/junit.xml', str_replace($entrada['password'], '[REDACTADO]', file_get_contents($directorio.'/junit.xml')));
        }
        file_put_contents($directorio.'/resultado.json', json_encode([...$resumen, ...ContextoCertificacion::evidencia(), 'salida' => $salida], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
    unset($entrada);
}
exit($salida);
