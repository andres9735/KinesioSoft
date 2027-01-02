<?php

namespace Tests\Integration\Certificacion\Support\Concurrencia;

use RuntimeException;

final class CampaniaConcurrencia
{
    private static ?array $input = null;

    public static function iniciar(array $input): void
    {
        if (self::$input !== null) {
            throw new RuntimeException('Una selección por proceso.');
        }
        PlanConcurrencia::autorizar($input['autorizacion'] ?? [], $input['caso'] ?? '', $input['variante'] ?? '');
        self::$input = $input;
    }

    public static function seleccion(): array
    {
        if (self::$input === null) {
            throw new RuntimeException('Usar sólo el lanzador concurrente protegido.');
        }

        return PlanConcurrencia::seleccionar(self::$input['caso'], self::$input['variante']);
    }

    public static function ejecutar(string $metodo): array
    {
        $f = self::seleccion();
        if ($metodo !== $f['metodo']) {
            throw new RuntimeException('Método distinto de la selección cerrada.');
        }
        $in = self::$input;
        $out = [];
        foreach ($f['ordenes'] as $index => $order) {
            $dir = $in['directorio'].'/orden-'.$order;
            if (is_dir($dir)) {
                throw new RuntimeException('Ensayo ya iniciado; no repetir.');
            }
            mkdir($dir, 0700);
            $c = ProcesosConcurrencia::abrir([...$in, 'modo' => 'episodio', 'orden' => $order, 'directorio' => $dir, 'revision_esperada' => $in['revision_esperada'] + 3 * $index]);
            try {
                $r = ProcesosConcurrencia::cerrar($c, 60);
                if (($r['estado'] ?? '') !== 'FINALIZADO') {
                    throw new RuntimeException('Episodio sin cierre verificable.');
                }
                $out[] = $r;
            } finally {
                ProcesosConcurrencia::terminar($c);
            }
        }

        return $out;
    }
}
