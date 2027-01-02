<?php

namespace Tests\Integration\Certificacion\Support\Concurrencia;

use PDO;
use RuntimeException;

/** Evidencia durable del recorrido real de Laravel; nunca transporta valores de filas. */
final class DiarioTransaccion
{
    public const DISCREPANCIA = 1;

    public const INCERTIDUMBRE = 2;

    public const ESTADOS = ['OPERACION_PREPARADA', 'COMMIT_SOLICITADO', 'COMMIT_CONFIRMADO',
        'COMMIT_INCIERTO', 'COMMIT_FALLIDO', 'TRANSACCION_REVERTIDA', 'VERIFICACION_POSTERIOR'];

    public static function guardar(string $dir, string $parte, string $op, array $ids, string $etapa, array $detalle = []): array
    {
        if (! preg_match('/\A[a-f0-9]{32}\z/D', $op) || ! in_array($parte, ['A', 'B', 'C', 'REC'], true)
            || ! in_array($etapa, self::ESTADOS, true)) {
            throw new RuntimeException('Identidad o estado de diario no valido.');
        }
        GuardasConcurrencia::presupuesto($ids);
        $files = glob($dir.'/ids-'.$parte.'-'.$op.'-*.json') ?: [];
        sort($files, SORT_STRING);
        $last = $files === [] ? null : self::leer(end($files));
        $prev = $last['etapa'] ?? null;
        $allowed = match ($etapa) {
            'OPERACION_PREPARADA' => $prev === null,
            'COMMIT_SOLICITADO' => $prev === 'OPERACION_PREPARADA',
            'COMMIT_CONFIRMADO', 'COMMIT_INCIERTO' => $prev === 'COMMIT_SOLICITADO',
            'COMMIT_FALLIDO', 'TRANSACCION_REVERTIDA' => $prev === 'OPERACION_PREPARADA',
            'VERIFICACION_POSTERIOR' => in_array($prev, ['COMMIT_SOLICITADO', 'COMMIT_INCIERTO'], true),
            default => false,
        };
        if (! $allowed) {
            throw new RuntimeException('Operacion ya registrada o transicion no permitida.');
        }
        $record = ['formato' => 2, 'operacion' => $op, 'participante' => $parte, 'etapa' => $etapa,
            'ids' => $ids, 'detalle' => $detalle, 'anterior_sha256' => $last === null ? null : hash_file('sha256', end($files)), 'utc' => gmdate('c')];
        $file = $dir.'/ids-'.$parte.'-'.$op.'-'.sprintf('%04d', count($files) + 1).'.json';
        RegistroEnsayo::escribir($file, $record);
        $ticket = ['archivo' => $file, 'sha256' => hash_file('sha256', $file)];
        self::ticket($ticket, $op, $etapa, $ids);

        return $ticket;
    }

    public static function leer(string $file): array
    {
        $r = json_decode(file_get_contents($file), true, 32, JSON_THROW_ON_ERROR);
        if (($r['formato'] ?? null) !== 2 || ! preg_match('/\A[a-f0-9]{32}\z/D', $r['operacion'] ?? '')
            || ! in_array($r['etapa'] ?? '', self::ESTADOS, true) || ! is_array($r['ids'] ?? null)) {
            throw new RuntimeException('Diario incompleto o invalido.');
        }
        GuardasConcurrencia::presupuesto($r['ids']);
        $files = glob(dirname($file).'/ids-'.$r['participante'].'-'.$r['operacion'].'-*.json') ?: [];
        sort($files, SORT_STRING);
        $previous = null;
        $found = false;
        foreach ($files as $index => $candidate) {
            $item = json_decode(file_get_contents($candidate), true, 32, JSON_THROW_ON_ERROR);
            if (($item['operacion'] ?? '') !== $r['operacion'] || ($item['anterior_sha256'] ?? null) !== $previous
                || basename($candidate) !== 'ids-'.$r['participante'].'-'.$r['operacion'].'-'.sprintf('%04d', $index + 1).'.json') {
                throw new RuntimeException('Cadena del diario alterada o incompleta.');
            }
            $previous = hash_file('sha256', $candidate);
            if ($candidate === $file) {
                $found = true;
                break;
            }
        }
        if (! $found) {
            throw new RuntimeException('Registro ajeno a la cadena de operacion.');
        }

        return $r;
    }

    public static function ticket(mixed $ticket, string $op, string $etapa, array $ids): array
    {
        if (! is_array($ticket) || ! is_file($ticket['archivo'] ?? '') || ! is_string($ticket['sha256'] ?? null)
            || ! hash_equals($ticket['sha256'], hash_file('sha256', $ticket['archivo']))) {
            throw new RuntimeException('Diario previo no escrito o no validado.');
        }
        $r = self::leer($ticket['archivo']);
        if ($r['operacion'] !== $op || $r['etapa'] !== $etapa || $r['ids'] !== $ids) {
            throw new RuntimeException('Ticket no corresponde a la operacion y fixtures.');
        }

        return $r;
    }

    /** Todas las filas de las nueve tablas: sólo hashes; una discrepancia conserva el bloqueo. */
    public static function huellas(PDO $pdo, ?int $revisionBloqueada = null): array
    {
        $out = [];
        foreach (PlanConcurrencia::TABLAS as $table) {
            $rows = $pdo->query('SELECT * FROM `'.$table.'`')->fetchAll(PDO::FETCH_ASSOC);
            if ($revisionBloqueada !== null && $table === 'role_module_state'
                && (count($rows) !== 1 || ($rows[0]['id'] ?? null) !== 1 || ($rows[0]['revision'] ?? null) !== $revisionBloqueada)) {
                throw new RuntimeException('La revisión de la huella inicial difiere del mutex.');
            }
            $hashes = array_map(fn ($r) => hash('sha256', serialize($r)), $rows);
            sort($hashes, SORT_STRING);
            $out[$table] = ['filas' => count($rows), 'sha256' => hash('sha256', implode("\n", $hashes))];
        }

        return $out;
    }

    private static function operaciones(string $dir): array
    {
        $ops = [];
        foreach (glob($dir.'/ids-*.json') ?: [] as $file) {
            $r = self::leer($file);
            $ops[$r['operacion']][$file] = $r;
        }
        foreach ($ops as &$records) {
            ksort($records, SORT_STRING);
        }

        return $ops;
    }

    /** Preparación y trabajadores, en el orden acreditado por las barreras. */
    public static function verificarConfirmados(PDO $observador, string $dir, string $primero, bool $replay): array
    {
        if ($observador->inTransaction()) {
            throw new RuntimeException('La verificación requiere lectura independiente actual.');
        }
        if (! in_array($primero, ['A', 'B'], true)) {
            throw new RuntimeException('Orden de trabajadores no válido para contrastar el diario.');
        }
        $operaciones = [];
        foreach (self::operaciones($dir) as $op => $records) {
            $participante = reset($records)['participante'];
            if (isset($operaciones[$participante])) {
                throw new RuntimeException('Más de una operación por participante antes del retiro.');
            }
            $operaciones[$participante] = ['operacion' => $op, 'registros' => array_values($records)];
        }
        $segundo = $primero === 'A' ? 'B' : 'A';
        $orden = ['C', $primero, $segundo];
        if (count($operaciones) !== 3 || array_diff($orden, array_keys($operaciones)) !== []) {
            throw new RuntimeException('Diario incompleto antes del retiro.');
        }
        $previsto = null;
        $evidencia = [];
        foreach ($orden as $participante) {
            $operacion = $operaciones[$participante];
            $registros = $operacion['registros'];
            $etapas = array_column($registros, 'etapa');
            $evidencia[$participante] = ['operacion' => $operacion['operacion'], 'etapa' => end($registros)['etapa']];
            if (! $replay && $participante === $segundo && $etapas === ['OPERACION_PREPARADA', 'TRANSACCION_REVERTIDA']) {
                continue;
            }
            if ($etapas !== ['OPERACION_PREPARADA', 'COMMIT_SOLICITADO', 'COMMIT_CONFIRMADO']) {
                throw new RuntimeException('La cadena no acredita un cierre transaccional apto para certificar.');
            }
            ['antes' => $antes, 'previsto' => $siguiente] = $registros[1]['detalle'] + ['antes' => null, 'previsto' => null];
            if (! is_array($antes) || ! is_array($siguiente)
                || array_keys($antes) !== PlanConcurrencia::TABLAS || array_keys($siguiente) !== PlanConcurrencia::TABLAS
                || ($previsto !== null && $antes !== $previsto)) {
                throw new RuntimeException('Huellas no encadenadas entre preparación y trabajadores.');
            }
            if ($replay && $participante === $segundo && $antes !== $siguiente) {
                throw new RuntimeException('El replay produjo un efecto persistente adicional.');
            }
            $previsto = $siguiente;
        }

        $actual = self::huellas($observador);
        if ($actual !== $previsto) {
            throw new RuntimeException('El estado independiente previo al retiro difiere del último commit.');
        }

        return ['operaciones' => $evidencia, 'persistido' => $actual];
    }

    /** Se usa sólo con conexiones originales ausentes y un observador fuera de transacción. */
    public static function verificarPendientes(PDO $pdo, string $dir, string $primero = 'A'): array
    {
        if ($pdo->inTransaction() || ! in_array($primero, ['A', 'B'], true)) {
            throw new RuntimeException('La recuperación requiere una lectura independiente y un orden válido.');
        }
        $results = [];
        $ordenadas = [];
        foreach (self::operaciones($dir) as $op => $records) {
            $inicio = reset($records);
            $last = end($records);
            $etapas = array_column($records, 'etapa');
            $solicitud = array_values($records)[1] ?? [];
            $parte = $last['participante'];
            if ($inicio['etapa'] !== 'OPERACION_PREPARADA' || array_unique(array_column($records, 'participante')) !== [$parte]) {
                throw new RuntimeException('Cadena de recuperación sin participante o preparación válidos.');
            }
            if ($etapas === ['OPERACION_PREPARADA'] || $etapas === ['OPERACION_PREPARADA', 'COMMIT_FALLIDO']
                || $etapas === ['OPERACION_PREPARADA', 'TRANSACCION_REVERTIDA']) {
                // Las sesiones originales ya no existen y sin SOLICITADO no se invoca el COMMIT nativo.
                $results[$op] = $last['etapa'] === 'OPERACION_PREPARADA' ? 'SIN_COMMIT_SOLICITADO' : $last['etapa'];

                continue;
            }
            if (! in_array(array_slice($etapas, 1), [
                ['COMMIT_SOLICITADO'],
                ['COMMIT_SOLICITADO', 'COMMIT_CONFIRMADO'],
                ['COMMIT_SOLICITADO', 'COMMIT_INCIERTO'],
                ['COMMIT_SOLICITADO', 'VERIFICACION_POSTERIOR'],
                ['COMMIT_SOLICITADO', 'COMMIT_INCIERTO', 'VERIFICACION_POSTERIOR'],
            ], true)) {
                throw new RuntimeException('Cierre de diario incompatible con la recuperación.');
            }
            $antes = $solicitud['detalle']['antes'] ?? null;
            $previsto = $solicitud['detalle']['previsto'] ?? null;
            if ($solicitud['etapa'] !== 'COMMIT_SOLICITADO' || ! is_array($antes) || ! is_array($previsto)
                || array_keys($antes) !== PlanConcurrencia::TABLAS || array_keys($previsto) !== PlanConcurrencia::TABLAS) {
                throw new RuntimeException('Faltan huellas verificables para recuperar.');
            }
            $observado = match ($last['detalle']['resultado'] ?? null) {
                'CONFIRMADO_POR_ESTADO' => 'EFECTO_OBSERVADO',
                'SIN_EFECTO_CONFIRMADO' => 'SIN_EFECTO_DISTINGUIBLE',
                default => $last['detalle']['resultado'] ?? null,
            };
            // Orden del mutex: preparación de C, trabajadores, retiro de C y retiros REC.
            // Los intentos REC con ausencia de efecto acreditada preceden al cierre efectivo.
            $posicion = match ($parte) {
                'C' => ($inicio['ids']['users'] ?? []) === [] ? 0 : 3,
                'A', 'B' => $parte === $primero ? 1 : 2,
                'REC' => $observado === 'SIN_EFECTO_DISTINGUIBLE' ? 4 : 5,
                default => throw new RuntimeException('Participante fuera del orden de recuperación.'),
            };
            if ($posicion !== 4 && isset($ordenadas[$posicion])) {
                throw new RuntimeException('No se puede establecer un orden único de recuperación.');
            }
            $ordenadas[$posicion][$op] = compact('last', 'antes', 'previsto', 'observado');
        }
        if (! isset($ordenadas[0])) {
            throw new RuntimeException('Preparación sin huellas verificables; recuperación incompleta.');
        }

        // Leer el estado actual una vez y retroceder por el orden de adquisición del mutex.
        // El antes de un sucesor ya contrastado es la evidencia para el commit precedente.
        $actual = self::huellas($pdo);
        krsort($ordenadas);
        $observaciones = [];
        foreach ($ordenadas as $operaciones) {
            foreach ($operaciones as $op => ['last' => $last, 'antes' => $antes, 'previsto' => $previsto, 'observado' => $observado]) {
                if ($last['etapa'] === 'COMMIT_CONFIRMADO') {
                    if ($actual !== $previsto) {
                        throw new RuntimeException('Huellas divergentes de un COMMIT_CONFIRMADO; retiro bloqueado.', self::DISCREPANCIA);
                    }
                    $results[$op] = 'COMMIT_CONFIRMADO';
                } else {
                    $estado = $actual === $antes ? 'SIN_EFECTO_DISTINGUIBLE'
                        : ($actual === $previsto ? 'EFECTO_OBSERVADO' : 'INCIERTO');
                    if ($last['etapa'] === 'VERIFICACION_POSTERIOR') {
                        if ($observado === 'INCIERTO' || $observado !== $estado || ($last['detalle']['actual'] ?? null) !== $actual) {
                            throw new RuntimeException('Observación previa incierta o divergente; retiro bloqueado.', self::INCERTIDUMBRE);
                        }
                    } else {
                        if ($estado === 'INCIERTO') {
                            self::guardar($dir, $last['participante'], $op, $last['ids'], 'VERIFICACION_POSTERIOR', ['resultado' => $estado, 'actual' => $actual]);
                            throw new RuntimeException('Persistencia no coincide con estados previstos; no compensar.', self::INCERTIDUMBRE);
                        }
                        $observaciones[$op] = [$last, ['resultado' => $estado, 'actual' => $actual]];
                    }
                    $results[$op] = $estado;
                }
                $actual = $antes;
            }
        }
        foreach ($observaciones as $op => [$last, $detalle]) {
            self::guardar($dir, $last['participante'], $op, $last['ids'], 'VERIFICACION_POSTERIOR', $detalle);
        }

        return $results;
    }
}
