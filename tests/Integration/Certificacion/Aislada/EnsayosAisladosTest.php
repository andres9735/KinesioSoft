<?php

namespace Tests\Integration\Certificacion\Aislada;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Throwable;

#[Group('mariadb-grp-aislada')]
final class EnsayosAisladosTest extends TestCase
{
    public function test_ensayo_fisico_expresamente_autorizado(): void
    {
        $file = getenv('KSGRP_AISLADA_AUTORIZACION');
        $caso = getenv('KSGRP_AISLADA_CASO');
        self::assertIsString($file);
        self::assertIsString($caso);
        self::assertFileExists($file);
        Entorno::exigir(is_file($file) && ! is_link($file) && filesize($file) <= 8192, 'ARCHIVO_AUTORIZACION');
        $a = Entorno::validar(json_decode(file_get_contents($file), true, 8, JSON_THROW_ON_ERROR), $caso);
        $clave = stream_get_contents(STDIN, 2049);
        Entorno::exigir(strlen($clave) <= 2048 && $clave !== '', 'CREDENCIAL_AISLADA');

        ini_set('zend.exception_ignore_args', '1');
        try {
            $r = (new Campania($a, $clave))->ejecutar();
        } catch (Throwable $e) {
            self::fail('Ensayo aislado detenido. Diagnóstico: '.Campania::diagnostico($e)['codigo']);
        }
        self::assertSame('PASS', $r['estado']);
        self::assertSame($caso, $r['caso']);
        self::assertNotEmpty($r['evidencia']);
    }
}
