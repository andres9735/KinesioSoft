<?php

declare(strict_types=1);

use Tests\Integration\Certificacion\Mdb11\Contrato;
use Tests\Integration\Certificacion\Mdb11\Ensayo;
use Tests\Integration\Certificacion\Mdb11\Entorno;

require_once dirname(__DIR__, 4).'/vendor/autoload.php';

ini_set('zend.exception_ignore_args', '1');

function guardarJunitMdb11(Ensayo $ensayo, string $carpeta, string $caso, array $resultado): void
{
    $ensayo->guardar('resultado.json', $resultado);
    $xml = new DOMDocument('1.0', 'UTF-8');
    $suite = $xml->appendChild($xml->createElement('testsuite'));
    $suite->setAttribute('name', 'MDB-11 MariaDB');
    $suite->setAttribute('tests', '1');
    $suite->setAttribute('failures', '0');
    $suite->setAttribute('errors', $resultado['estado'] === 'ERROR' ? '1' : '0');
    $suite->setAttribute('skipped', $resultado['estado'] === 'DDL_PARCIAL_DETECTADO' ? '1' : '0');
    $casoXml = $suite->appendChild($xml->createElement('testcase'));
    $casoXml->setAttribute('name', 'MDB-11/'.$caso);
    $casoXml->setAttribute('assertions', (string) $resultado['aserciones']);
    if ($resultado['estado'] === 'ERROR') {
        $casoXml->appendChild($xml->createElement('error', $resultado['control'] ?? 'Ver resultado.json'));
    } elseif ($resultado['estado'] === 'DDL_PARCIAL_DETECTADO') {
        $casoXml->appendChild($xml->createElement('skipped', 'DDL parcial detectado. La recuperación se acredita en otra instancia.'));
    }
    $xml->formatOutput = true;
    Contrato::exigir($xml->save($carpeta.'/junit.xml') !== false, 'JUNIT_NO_ESCRITO');
}

try {
    $comando = $argv[1] ?? '';
    if ($comando === 'validar') {
        Contrato::exigir($argc === 3 && in_array($argv[2], Contrato::CASOS, true), 'SELECTOR_OFFLINE_INVALIDO');
        $compilado = Contrato::compilacion();
        echo json_encode(['estado' => 'OFFLINE', 'caso' => $argv[2], 'migraciones_previas' => count(Contrato::archivos()) - 2,
            'sentencias' => count($compilado[$argv[2] === 'parcial' ? '000001' : $argv[2]]), 'pdo_mysql' => false], JSON_THROW_ON_ERROR).PHP_EOL;
        exit(0);
    }
    Contrato::exigir($argc === 2 && in_array($comando, ['campania', 'recuperar', 'apagar'], true), 'COMANDO_NO_AUTORIZADO');
    $entrada = json_decode(stream_get_contents(STDIN, 32769), true, 32, JSON_THROW_ON_ERROR);
    Contrato::exigir(is_array($entrada), 'AUTORIZACION_INVALIDA');
    $entorno = new Entorno($entrada, $comando);
    if ($comando === 'apagar') {
        $entorno->conectar()->exec('SHUTDOWN');
        exit(0);
    }
    $ensayo = new Ensayo($entorno);
    $caso = $entrada['casos'][0];
    try {
        $resultado = $ensayo->ejecutar($caso, $comando, $entrada['huella_previa']);
    } catch (Throwable $error) {
        $resultado = $ensayo->diagnostico($error);
    }
    guardarJunitMdb11($ensayo, $entorno->carpeta(), $caso, $resultado);
    echo json_encode($resultado, JSON_THROW_ON_ERROR).PHP_EOL;
    exit($resultado['estado'] === 'ERROR' ? 1 : 0);
} catch (Throwable $error) {
    echo json_encode(['estado' => 'ERROR', 'tipo' => get_class($error),
        'control' => preg_match('/\A[A-Z0-9_]+\z/D', $error->getMessage()) === 1 ? $error->getMessage() : null], JSON_THROW_ON_ERROR).PHP_EOL;
    exit(1);
}
