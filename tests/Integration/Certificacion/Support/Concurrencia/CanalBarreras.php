<?php

namespace Tests\Integration\Certificacion\Support\Concurrencia;

use Closure;
use RuntimeException;

/** Sólo señales, nunca credenciales, contexto cifrado ni datos de aplicación. */
final class CanalBarreras
{
    private const EVENTOS = ['conexion', 'preparado', 'lock_adquirido', 'sql_en_servidor', 'liberar', 'confirmado', 'denegado', 'fallo'];

    public function __construct(private readonly string $directorio)
    {
        if (! is_dir($directorio) || is_link($directorio)) {
            throw new RuntimeException('Directorio de barreras no verificado.');
        }
    }

    private function ruta(string $participante, string $evento): string
    {
        if (! in_array($participante, ['A', 'B', 'C'], true) || ! in_array($evento, self::EVENTOS, true)) {
            throw new RuntimeException('Señal fuera del protocolo cerrado.');
        }

        return $this->directorio.'/'.$participante.'-'.$evento.'.json';
    }

    public function publicar(string $participante, string $evento, int $conexion): void
    {
        if ($conexion < 1) {
            throw new RuntimeException('Identidad de conexión no válida.');
        }
        $file = $this->ruta($participante, $evento);
        $stream = @fopen($file, 'x+b');
        if ($stream === false) {
            throw new RuntimeException('Señal duplicada o no publicable.');
        }
        try {
            $bytes = json_encode(['participante' => $participante, 'evento' => $evento, 'conexion' => $conexion,
                'monotono_ns' => hrtime(true), 'utc' => gmdate('c')], JSON_THROW_ON_ERROR);
            if (fwrite($stream, $bytes) !== strlen($bytes) || ! fflush($stream)) {
                throw new RuntimeException('Señal incompleta.');
            }
        } finally {
            fclose($stream);
        }
    }

    public function leer(string $participante, string $evento): ?array
    {
        $file = $this->ruta($participante, $evento);
        if (! is_file($file)) {
            return null;
        }
        $bytes = file_get_contents($file);
        if ($bytes === false || strlen($bytes) > 2048 || is_link($file)) {
            throw new RuntimeException('Señal alterada.');
        }
        // Un archivo abierto con x puede estar todavía en escritura; no es señal válida.
        try {
            $r = json_decode($bytes, true, 8, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
        if (! is_array($r) || array_keys($r) !== ['participante', 'evento', 'conexion', 'monotono_ns', 'utc']
            || $r['participante'] !== $participante || $r['evento'] !== $evento || ! is_int($r['conexion']) || $r['conexion'] < 1
            || ! is_int($r['monotono_ns']) || $r['monotono_ns'] < 1 || ! is_string($r['utc'])) {
            throw new RuntimeException('Señal incompatible.');
        }

        return $r;
    }

    /** Polling acotado de una condición explícita; el tiempo nunca concede el paso. */
    public static function esperar(Closure $condicion, int $segundos = 15, ?Closure $reloj = null, ?Closure $ceder = null): mixed
    {
        if ($segundos < 1 || $segundos > PlanConcurrencia::LIMITES['segundos_barrera']) {
            throw new RuntimeException('Plazo fuera del protocolo.');
        }
        $reloj ??= static fn () => hrtime(true);
        $ceder ??= static fn () => usleep(10000);
        $fin = $reloj() + $segundos * 1000000000;
        do {
            $r = $condicion();
            if ($r !== false && $r !== null) {
                return $r;
            }
            $ceder();
        } while ($reloj() < $fin);
        throw new RuntimeException('Barrera agotó plazo: FAIL/INCONCLUSO; no avanzar por tiempo.');
    }
}
