<?php

namespace Tests\Integration\Certificacion\Aislada;

use Closure;
use PDO;
use Tests\Integration\Certificacion\Support\Concurrencia\CanalBarreras;

final class ObservadorInnoDb
{
    // MariaDB 10.11 requiere más de 100 ms sin leer la caché de estas tres tablas.
    private const PAUSA_MICROSEGUNDOS = 150_000;

    public function __construct(private readonly PDO $pdo) {}

    public function esperar(int $bloqueado, int $bloqueante, string $tabla, Closure $registrar, ?Closure $reloj = null, ?Closure $dormir = null): array
    {
        $reloj ??= static fn () => hrtime(true);
        $dormir ??= usleep(...);
        $sesion = $this->pdo->prepare("SELECT ID AS conexion, STATE AS estado, INFO AS sentencia FROM information_schema.PROCESSLIST
            WHERE ID=? AND USER='grpaislada' AND DB=?");
        $espera = $this->pdo->prepare('SELECT rx.trx_mysql_thread_id pid_espera, bx.trx_mysql_thread_id pid_bloqueante, l.lock_table tabla
            FROM information_schema.INNODB_LOCK_WAITS w JOIN information_schema.INNODB_TRX rx ON rx.trx_id=w.requesting_trx_id
            JOIN information_schema.INNODB_TRX bx ON bx.trx_id=w.blocking_trx_id
            JOIN information_schema.INNODB_LOCKS l ON l.lock_id=w.requested_lock_id WHERE rx.trx_mysql_thread_id=? AND bx.trx_mysql_thread_id=?');

        return CanalBarreras::esperar(
            static function () use ($sesion, $espera, $bloqueado, $bloqueante, $tabla, $registrar, $reloj): ?array {
                $sesion->execute([$bloqueado, Entorno::BASE]);
                $proceso = $sesion->fetch(PDO::FETCH_ASSOC);
                $sesion->closeCursor();
                $muestra = [
                    'processlist_ns' => $reloj(),
                    'conexion_observada' => $proceso === false ? null : (int) $proceso['conexion'],
                    'estado' => self::estado($proceso['estado'] ?? null),
                    'sentencia' => self::sentencia($proceso['sentencia'] ?? null, $tabla),
                    'innodb_inicio_ns' => $reloj(),
                ];

                $fila = null;
                try {
                    $espera->execute([$bloqueado, $bloqueante]);
                    $fila = $espera->fetch(PDO::FETCH_ASSOC);
                    $espera->closeCursor();
                } finally {
                    $muestra['innodb_fin_ns'] = $reloj();
                    $muestra['resultado_innodb'] = match (true) {
                        $fila === null => 'consulta_interrumpida',
                        $fila === false => 'sin_coincidencia',
                        default => 'relacion_observada',
                    };
                    $registrar($muestra);
                }

                if ($fila === false) {
                    return null;
                }
                Entorno::exigir(str_replace(chr(96), '', $fila['tabla']) === Entorno::BASE.'.'.$tabla, 'LOCK_FUERA_DE_OBJETIVO');

                return $fila;
            },
            10,
            $reloj,
            static fn () => $dormir(self::PAUSA_MICROSEGUNDOS),
        );
    }

    private static function estado(?string $estado): string
    {
        return match (strtolower($estado ?? '')) {
            '' => 'sin_estado',
            'opening tables' => 'apertura_tablas',
            'statistics' => 'estadisticas',
            'sending data' => 'ejecucion',
            'waiting for table metadata lock' => 'espera_metadatos',
            'waiting for table level lock' => 'espera_tabla',
            default => 'otro',
        };
    }

    private static function sentencia(?string $sql, string $tabla): string
    {
        if ($sql === null || $sql === '') {
            return 'sin_sentencia';
        }

        return preg_match('/\Aselect .* from \x60'.preg_quote($tabla, '/').'\x60 .*for update\z/isD', trim($sql)) === 1
            ? 'for_update_objetivo'
            : 'otra_sentencia';
    }
}
