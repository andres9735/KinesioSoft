<?php

namespace Tests\Integration\Certificacion\Support;

use DOMDocument;
use DOMXPath;
use RuntimeException;

final class ResultadoSeleccion
{
    /** Un caso exacto, aserciones positivas y salida limpia; cero nunca es PASS. */
    public static function validar(string $xml, array $seleccion, int $salida): array
    {
        $d = new DOMDocument;
        if ($salida !== 0 || stripos($xml, '<!DOCTYPE') !== false || ! $d->loadXML($xml, LIBXML_NONET)) {
            throw new RuntimeException('Certificación: proceso o evidencia no satisfactorios.');
        }
        $x = new DOMXPath($d);
        $casos = $x->query('//testcase');
        if ($casos->length !== 1 || $x->query('//failure | //error | //skipped')->length !== 0) {
            throw new RuntimeException('Certificación: selección vacía, múltiple o defectuosa.');
        }
        $c = $casos->item(0);
        if ($c->getAttribute('class') !== $seleccion['clase'] || $c->getAttribute('name') !== SeleccionCertificacion::nombre($seleccion)
            || (int) $c->getAttribute('assertions') < 1) {
            throw new RuntimeException('Certificación: JUnit no acredita el método y dataset solicitados.');
        }

        return ['estado' => 'PASS', 'casos' => 1, 'aserciones' => (int) $c->getAttribute('assertions')];
    }
}
