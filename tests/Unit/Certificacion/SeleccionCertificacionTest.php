<?php

namespace Tests\Unit\Certificacion;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\TestSuite;
use PHPUnit\Runner\Filter\Factory;
use RuntimeException;
use Tests\Integration\Certificacion\Support\ContextoCertificacion;
use Tests\Integration\Certificacion\Support\ResultadoSeleccion;
use Tests\Integration\Certificacion\Support\SeleccionCertificacion as S;

final class SeleccionCertificacionTest extends TestCase
{
    public static function casos(): array
    {
        return array_map(fn ($f) => [$f], S::catalogo());
    }

    #[DataProvider('casos')]
    public function test_correspondencia_archivo_metodo_dataset_y_filtro_exacto(array $f): void
    {
        S::verificarMetodo($f);
        $this->assertSame($f, S::resolver($f['caso'], $f['variante']));
        $porMetodo = S::porMetodo($f['archivo'], $f['metodo'], $f['dataset']);
        $this->assertSame($f['metodo'], $porMetodo['metodo']);
        $this->assertSame($porMetodo, S::porMetodo($f['clase'], $f['metodo'], $f['dataset']));
        // Descubrimiento y filtrado reales de PHPUnit; no se llama run(), setUp() ni createApplication().
        $suite = TestSuite::fromClassReflector(new \ReflectionClass($f['clase']));
        $factory = new Factory;
        $factory->addIncludeNameFilter(S::filtro($f));
        $suite->injectFilter($factory);
        $recolectar = function (TestSuite $s) use (&$recolectar): array {
            $casos = [];
            foreach ($s as $test) {
                array_push($casos, ...($test instanceof TestSuite ? $recolectar($test) : [$test]));
            }

            return $casos;
        };
        $seleccionados = $recolectar($suite);
        $this->assertCount(1, $seleccionados);
        $this->assertSame($f['metodo'], $seleccionados[0]->name());
        $this->assertSame(S::nombre($f), $seleccionados[0]->nameWithDataSet());
        $nombre = $f['clase'].'::'.S::nombre($f);
        $this->assertSame(1, preg_match(S::filtro($f), $nombre));
        $this->assertSame(0, preg_match(S::filtro($f), $nombre.' extra'));
        $this->assertSame(0, preg_match(S::filtro($f), 'otra-clase::'.S::nombre($f)));
        if ($f['estado'] === 'pendiente-bm') {
            $this->expectException(RuntimeException::class);
        }
        S::exigirEjecutable($f);
    }

    public function test_configuracion_real_solo_descubre_archivos_cerrados(): void
    {
        S::validarXml(file_get_contents(dirname(__DIR__, 3).'/phpunit.cert.xml'));
        $this->assertCount(9, S::archivos());
    }

    public static function entradasInvalidas(): array
    {
        return [
            [['caso' => 'MC01', 'variante' => 'unica', 'estadoEsquema' => 'A', 'phpunit' => '--bootstrap otro.php']],
            [['caso' => '--filter', 'variante' => 'unica', 'estadoEsquema' => 'A']],
            [['caso' => 'MC01', 'variante' => 'unica', 'estadoEsquema' => 'automatico']],
            [['caso' => 'MA01', 'variante' => 'administrador', 'estadoEsquema' => 'A']],
            [['archivo' => '../Feature/UserControllerTest.php', 'metodo' => 'test_x', 'estadoEsquema' => 'C']],
            [['archivo' => S::catalogo()[0]['archivo'], 'metodo' => S::catalogo()[0]['metodo'].'|.*', 'estadoEsquema' => 'A']],
            [['archivo' => S::catalogo()[0]['archivo'], 'metodo' => S::catalogo()[0]['metodo'], 'dataset' => 9, 'estadoEsquema' => 'A']],
            [['caso' => 'MC01', 'variante' => 'unica', 'archivo' => 'otro.php', 'estadoEsquema' => 'A']],
            [['caso' => 'MC01', 'variante' => ['unica'], 'estadoEsquema' => 'A']],
            [['caso' => 'MC01', 'variante' => 'unica', 'estadoEsquema' => 'A', 'destino' => 'otro']],
        ];
    }

    #[DataProvider('entradasInvalidas')]
    public function test_entrada_no_puede_ampliar_alcance_ni_destino(array $entrada): void
    {
        $this->expectException(RuntimeException::class);
        S::entrada($entrada);
    }

    public static function configuracionesInvalidas(): array
    {
        return [['bootstrap'], ['directory'], ['extra-file'], ['zero-pass'], ['doctype']];
    }

    #[DataProvider('configuracionesInvalidas')]
    public function test_xml_no_elude_el_preflight(string $cambio): void
    {
        $xml = file_get_contents(dirname(__DIR__, 3).'/phpunit.cert.xml');
        $xml = match ($cambio) {
            'bootstrap' => str_replace('Certificacion/bootstrap.php', 'Certificacion/otro.php', $xml),
            'directory' => str_replace('</testsuite>', '<directory>tests/Feature</directory></testsuite>', $xml),
            'extra-file' => str_replace('</testsuite>', '<file>tests/Feature/UserControllerTest.php</file></testsuite>', $xml),
            'zero-pass' => str_replace('failOnEmptyTestSuite="true"', 'failOnEmptyTestSuite="false"', $xml),
            default => str_replace('<phpunit ', '<!DOCTYPE phpunit SYSTEM "https://example.invalid/test.dtd"><phpunit ', $xml),
        };
        $this->expectException(RuntimeException::class);
        S::validarXml($xml);
    }

    public function test_junit_exige_un_caso_correcto_con_aserciones(): void
    {
        $f = S::resolver('MC01', 'unica');
        $this->assertSame(['estado' => 'PASS', 'casos' => 1, 'aserciones' => 3], ResultadoSeleccion::validar(self::junit($f), $f, 0));
    }

    public static function resultadosInvalidos(): array
    {
        return [['cero'], ['dos'], ['fallo'], ['error'], ['skip'], ['clase'], ['metodo'], ['dataset'], ['aserciones'], ['salida']];
    }

    #[DataProvider('resultadosInvalidos')]
    public function test_nunca_acredita_cero_casos_ni_otro_test(string $cambio): void
    {
        $f = S::resolver('MC01', 'unica');
        $xml = self::junit($f);
        $xml = match ($cambio) {
            'cero' => '<testsuites/>',
            'dos' => str_replace('</testsuite>', '<testcase/></testsuite>', $xml),
            'fallo' => str_replace('</testcase>', '<failure/></testcase>', $xml),
            'error' => str_replace('</testcase>', '<error/></testcase>', $xml),
            'skip' => str_replace('</testcase>', '<skipped/></testcase>', $xml),
            'clase' => str_replace($f['clase'], 'OtraClase', $xml),
            'metodo' => str_replace($f['metodo'], 'otro_metodo', $xml),
            'dataset' => str_replace($f['metodo'], $f['metodo'].' with data set #1', $xml),
            'aserciones' => str_replace('assertions="3"', 'assertions="0"', $xml),
            default => $xml,
        };
        $this->expectException(RuntimeException::class);
        ResultadoSeleccion::validar($xml, $f, $cambio === 'salida' ? 1 : 0);
    }

    public function test_no_hay_contexto_operativo_ni_conexion_por_descubrir_catalogo(): void
    {
        $this->assertNotContains('mysql', \PDO::getAvailableDrivers());
        S::entrada(['caso' => 'MC01', 'variante' => 'unica', 'estadoEsquema' => 'A']);
        $this->expectException(RuntimeException::class);
        ContextoCertificacion::exigir();
    }

    private static function junit(array $f): string
    {
        return '<testsuites><testsuite><testcase class="'.$f['clase'].'" name="'.S::nombre($f).'" assertions="3"></testcase></testsuite></testsuites>';
    }
}
