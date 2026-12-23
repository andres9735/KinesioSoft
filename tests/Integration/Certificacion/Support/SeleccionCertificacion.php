<?php

namespace Tests\Integration\Certificacion\Support;

use DOMDocument;
use DOMXPath;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use RuntimeException;

final class SeleccionCertificacion
{
    public static function catalogo(): array
    {
        return json_decode(file_get_contents(__DIR__.'/casos-grp.json'), true, 512, JSON_THROW_ON_ERROR);
    }

    public static function resolver(string $caso, string $variante): array
    {
        $filas = array_values(array_filter(self::catalogo(), fn ($f) => $f['caso'] === $caso && $f['variante'] === $variante));
        if (count($filas) !== 1) {
            throw new RuntimeException('Certificación: caso o variante no admitidos.');
        }

        return $filas[0];
    }

    public static function porMetodo(string $archivoOClase, string $metodo, ?int $dataset): array
    {
        // Las equivalencias MDB-01/MA01 se resuelven al identificador académico MDB-01.
        $filas = array_values(array_filter(self::catalogo(), fn ($f) => in_array($archivoOClase, [$f['archivo'], $f['clase']], true)
            && $f['metodo'] === $metodo && $f['dataset'] === $dataset));
        if ($filas === []) {
            throw new RuntimeException('Certificación: archivo, clase, método o dataset no admitidos.');
        }
        foreach ($filas as $f) {
            if ($f['caso'] === 'MDB-01') {
                return $f;
            }
        }

        return $filas[0];
    }

    public static function entrada(array $entrada): array
    {
        if (array_diff(array_keys($entrada), ['caso', 'variante', 'archivo', 'metodo', 'dataset', 'estadoEsquema']) !== []
            || ! is_string($entrada['estadoEsquema'] ?? null)) {
            throw new RuntimeException('Certificación: argumentos fuera del contrato cerrado.');
        }
        if (isset($entrada['caso'], $entrada['variante']) && is_string($entrada['caso']) && is_string($entrada['variante']) && array_diff(array_keys($entrada), ['caso', 'variante', 'estadoEsquema']) === []) {
            $f = self::resolver($entrada['caso'], $entrada['variante']);
        } elseif (isset($entrada['archivo'], $entrada['metodo']) && is_string($entrada['archivo']) && is_string($entrada['metodo']) && array_diff(array_keys($entrada), ['archivo', 'metodo', 'dataset', 'estadoEsquema']) === []) {
            if (isset($entrada['dataset']) && (! is_int($entrada['dataset']) || $entrada['dataset'] < 0)) {
                throw new RuntimeException('Certificación: dataset no admitido.');
            }
            $f = self::porMetodo($entrada['archivo'], $entrada['metodo'], $entrada['dataset'] ?? null);
        } else {
            throw new RuntimeException('Certificación: selección incompleta o ambigua.');
        }
        if (! in_array($entrada['estadoEsquema'], $f['estados'], true)) {
            throw new RuntimeException('Certificación: estado de esquema incompatible con el caso.');
        }
        $f['estadoEsquema'] = $entrada['estadoEsquema'];

        return $f;
    }

    public static function exigirEjecutable(array $f): void
    {
        if ($f['estado'] !== 'implementado' || $f['modalidad'] !== 'transaccional') {
            throw new RuntimeException('Certificación: protocolo físico pendiente de B-M; no acceder a credenciales.');
        }
        self::verificarMetodo($f);
    }

    public static function verificarMetodo(array $f): void
    {
        $r = new ReflectionMethod($f['clase'], $f['metodo']);
        $clase = new \ReflectionClass($f['clase']);
        $traits = [
            'Tests\\Integration\\Certificacion\\IdentidadesRolesMariaDbTest' => 'ContratosIdentidades.php',
            'Tests\\Integration\\Certificacion\\ConfigurarPermisosMariaDbTest' => 'ContratosComposicion.php',
            'Tests\\Integration\\Certificacion\\SustituirRolMariaDbTest' => 'ContratosSustitucion.php',
        ];
        $archivo = str_replace('\\', '/', dirname(__DIR__, 4).'/'.$f['archivo']);
        $origenes = [$archivo];
        if (isset($traits[$f['clase']])) {
            $origenes[] = str_replace('\\', '/', __DIR__.'/'.$traits[$f['clase']]);
        }
        if (! $r->isPublic() || $r->isStatic() || $r->getDeclaringClass()->getName() !== $f['clase']
            || str_replace('\\', '/', $clase->getFileName()) !== $archivo
            || ! in_array(str_replace('\\', '/', $r->getFileName()), $origenes, true)) {
            throw new RuntimeException('Certificación: método no corresponde al archivo admitido.');
        }
        foreach ($r->getAttributes() as $atributo) {
            if (str_starts_with($atributo->getName(), 'PHPUnit\\Framework\\Attributes\\Depends')) {
                throw new RuntimeException('Certificación: el método individual no puede depender de otro test.');
            }
        }
        $providers = $r->getAttributes(DataProvider::class);
        if ($f['dataset'] === null && ($providers !== [] || $r->getNumberOfRequiredParameters() !== 0)) {
            throw new RuntimeException('Certificación: falta dataset obligatorio.');
        }
        if ($f['dataset'] !== null) {
            if (count($providers) !== 1) {
                throw new RuntimeException('Certificación: proveedor no admitido.');
            }
            $nombre = $providers[0]->getArguments()[0];
            $datos = $f['clase']::$nombre();
            if (! is_array($datos) || ! array_is_list($datos) || ! array_key_exists($f['dataset'], $datos)) {
                throw new RuntimeException('Certificación: dataset no existe.');
            }
        }
    }

    public static function nombre(array $f): string
    {
        return $f['metodo'].($f['dataset'] === null ? '' : ' with data set #'.$f['dataset']);
    }

    public static function filtro(array $f): string
    {
        return '~\A'.preg_quote($f['clase'].'::'.self::nombre($f), '~').'\z~D';
    }

    public static function archivos(): array
    {
        return array_values(array_unique(array_column(self::catalogo(), 'archivo')));
    }

    public static function validarXml(string $xml): void
    {
        $d = new DOMDocument;
        if (stripos($xml, '<!DOCTYPE') !== false || ! $d->loadXML($xml, LIBXML_NONET)) {
            throw new RuntimeException('Certificación: XML no admitido.');
        }
        $x = new DOMXPath($d);
        $archivos = [];
        foreach ($x->query('/phpunit/testsuites/testsuite/file') as $f) {
            if ($f->attributes->length !== 0 || $f->childNodes->length !== 1) {
                throw new RuntimeException('Certificación: descubrimiento alterado.');
            }
            $archivos[] = $f->textContent;
        }
        $esperados = self::archivos();
        sort($archivos);
        sort($esperados);
        if ($d->documentElement->tagName !== 'phpunit'
            || $x->evaluate('string(/phpunit/@bootstrap)') !== 'tests/Integration/Certificacion/bootstrap.php'
            || $x->query('/phpunit/*[not(self::testsuites)] | /phpunit/testsuites/*[not(self::testsuite)] | /phpunit/testsuites/testsuite/*[not(self::file)]')->length !== 0
            || $x->query('/phpunit/testsuites/testsuite')->length !== 1 || $archivos !== $esperados) {
            throw new RuntimeException('Certificación: descubrimiento fuera de la lista cerrada.');
        }
        foreach (['failOnEmptyTestSuite', 'failOnSkipped', 'failOnIncomplete', 'failOnRisky', 'failOnWarning'] as $a) {
            if ($x->evaluate('string(/phpunit/@'.$a.')') !== 'true') {
                throw new RuntimeException('Certificación: política de resultado debilitada.');
            }
        }
        if (! $d->schemaValidate(dirname(__DIR__, 4).'/vendor/phpunit/phpunit/phpunit.xsd')) {
            throw new RuntimeException('Certificación: configuración PHPUnit inválida.');
        }
    }
}
