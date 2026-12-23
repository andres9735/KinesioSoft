<?php

declare(strict_types=1);

use Tests\Integration\Certificacion\Aislada\Campania;
use Tests\Integration\Certificacion\Aislada\Entorno;
use Tests\Integration\Certificacion\Aislada\Operaciones;

require_once dirname(__DIR__, 4).'/vendor/autoload.php';

ini_set('display_errors', '0');
ini_set('log_errors', '0');
ini_set('zend.exception_ignore_args', '1');

try {
    if ($argc === 2 && $argv[1] === 'listar') {
        echo json_encode(Entorno::CASOS, JSON_THROW_ON_ERROR).PHP_EOL;
        exit(0);
    }
    Entorno::exigir($argc === 2 && $argv[1] === 'trabajador', 'USAR_PHPUNIT_AISLADO');
    $in = json_decode(stream_get_contents(STDIN, 65537), true, 32, JSON_THROW_ON_ERROR);
    $a = Entorno::validar($in['autorizacion'], $in['autorizacion']['caso']);
    Entorno::exigir($in['evidencia'] === $a['directorio'].'/evidencia' && is_dir($in['evidencia']) && ! is_link($in['evidencia'])
        && preg_match('/\A[A-Za-z0-9-]{1,32}\z/D', $in['tag']) === 1, 'TRABAJADOR_NO_AUTORIZADO');
    $pdo = Entorno::conectar($a, $in['clave']);
    unset($in['clave']);
    Entorno::laravel($pdo, $a['marca']);
    echo json_encode(Operaciones::trabajador($pdo, $in), JSON_THROW_ON_ERROR).PHP_EOL;
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['estado' => 'ERROR', 'diagnostico' => Campania::diagnostico($e)], JSON_THROW_ON_ERROR).PHP_EOL;
    exit(1);
}
