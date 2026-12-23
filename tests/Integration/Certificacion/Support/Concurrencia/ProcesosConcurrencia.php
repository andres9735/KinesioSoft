<?php

namespace Tests\Integration\Certificacion\Support\Concurrencia;

use PDO;
use RuntimeException;

final class ProcesosConcurrencia
{
    public static function abrir(array $input): array
    {
        $root = dirname(__DIR__, 5);
        $proc = proc_open(['C:/xampp/php/php.exe', '-d', 'display_errors=0', '-d', 'log_errors=0', '-d', 'zend.exception_ignore_args=1',
            $root.'/tests/Integration/Certificacion/ejecutar-concurrencia.php'], [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes, $root, null,
            ['bypass_shell' => true, 'create_new_console' => false]);
        if (! is_resource($proc)) {
            throw new RuntimeException('Hijo no iniciado.');
        }
        $bytes = json_encode($input, JSON_THROW_ON_ERROR);
        if (fwrite($pipes[0], $bytes) !== strlen($bytes)) {
            throw new RuntimeException('Entrada incompleta.');
        }
        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        return ['proceso' => $proc, 'out' => $pipes[1], 'err' => $pipes[2],
            'directorio' => $input['directorio'] ?? null, 'tag' => $input['participante'] ?? ($input['modo'] ?? 'hijo')];
    }

    public static function cerrar(array $p, int $segundos = 15): array
    {
        if ($segundos < 1 || $segundos > 60) {
            throw new RuntimeException('Plazo de proceso no permitido.');
        }
        $end = hrtime(true) + $segundos * 1000000000;
        $out = '';
        $err = '';
        do {
            $out .= stream_get_contents($p['out']);
            $err .= stream_get_contents($p['err']);
            if (strlen($out) > 131072 || strlen($err) > 16384) {
                throw new RuntimeException('Salida hija excedida.');
            }
            $status = proc_get_status($p['proceso']);
            if (! $status['running']) {
                break;
            }
            usleep(10000);
        } while (hrtime(true) < $end);
        if ($status['running']) {
            throw new RuntimeException('Proceso agotó plazo; FAIL/INCONCLUSO.');
        }
        $out .= stream_get_contents($p['out']);
        $err .= stream_get_contents($p['err']);
        fclose($p['out']);
        fclose($p['err']);
        proc_close($p['proceso']);
        if ($status['exitcode'] !== 0 || $err !== '' || strlen($out) > 131072) {
            if (isset($p['directorio']) && is_dir($p['directorio'])) {
                $d = json_decode($out, true);
                $safe = is_array($d) ? array_intersect_key($d, array_flip(['estado', 'tipo', 'archivo', 'linea', 'sqlstate', 'codigo_nativo', 'sin_reintento'])) : [];
                RegistroEnsayo::escribir($p['directorio'].'/hijo-'.$p['tag'].'-fallo-'.bin2hex(random_bytes(4)).'.json',
                    ['salida' => $status['exitcode'], 'stderr_retenido' => $err !== '', 'stdout_sha256' => hash('sha256', $out), 'diagnostico' => $safe]);
            }
            throw new RuntimeException('Hijo fallido; no repetir.');
        }
        $r = json_decode($out, true, 32, JSON_THROW_ON_ERROR);
        if (! is_array($r) || ($r['estado'] ?? '') !== 'FINALIZADO') {
            throw new RuntimeException('Hijo incompleto.');
        }

        return $r;
    }

    public static function consultaBloqueante(PDO $pdo, int $id): ?array
    {
        $q = $pdo->prepare("SELECT ID, DB, INFO, STATE FROM information_schema.PROCESSLIST WHERE ID=? AND USER='kscertrun'");
        $q->execute([$id]);
        $r = $q->fetch(PDO::FETCH_ASSOC);
        if (! $r || $r['DB'] !== 'kinesiosoftcert' || ! is_string($r['INFO'])) {
            return null;
        }
        if (! preg_match('/\Aselect \* from `role_module_state` where `id` = (?:1|\?) limit 1 for update\z/iD', $r['INFO'])) {
            return null;
        }

        return ['conexion' => (int) $r['ID'], 'sql_sha256' => hash('sha256', $r['INFO']), 'observada_utc' => gmdate('c')];
    }

    public static function ausentes(PDO $pdo, array $ids): bool
    {
        foreach ($ids as $id) {
            $q = $pdo->prepare("SELECT COUNT(*) FROM information_schema.PROCESSLIST WHERE ID=? AND USER='kscertrun'");
            $q->execute([$id]);
            if ((int) $q->fetchColumn() !== 0) {
                return false;
            }
        }

        return true;
    }

    public static function terminar(array $p): void
    {
        if (! is_resource($p['proceso'])) {
            return;
        }
        $s = proc_get_status($p['proceso']);
        if ($s['running']) {
            proc_terminate($p['proceso']);
        }
        foreach (['out', 'err'] as $k) {
            if (is_resource($p[$k])) {
                fclose($p[$k]);
            }
        }
        proc_close($p['proceso']);
    }
}
