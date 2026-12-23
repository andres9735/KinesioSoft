<?php

namespace Tests\Integration\Certificacion\Support\Concurrencia;

use PDO;
use RuntimeException;
use Tests\Integration\Certificacion\Support\BaselineEsquema;
use Tests\Integration\Certificacion\Support\RegistroFixtures;

/** Diario sin valores clínicos o credenciales. No implementa borrado de historia. */
final class RegistroEnsayo
{
    public static function escribir(string $ruta, array $datos): void
    {
        $bytes = json_encode($datos, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        $f = @fopen($ruta, 'x+b');
        if ($f === false) {
            throw new RuntimeException('Evidencia existente o no escribible.');
        }
        try {
            if (fwrite($f, $bytes) !== strlen($bytes) || ! fflush($f) || ! fsync($f)) {
                throw new RuntimeException('Diario no durable; no confirmar.');
            }
        } finally {
            fclose($f);
        }
    }

    public static function ids(string $dir): array
    {
        $all = [];
        foreach (glob($dir.'/ids-*.json') ?: [] as $file) {
            $d = json_decode(file_get_contents($file), true, 16, JSON_THROW_ON_ERROR);
            foreach ($d['ids'] ?? [] as $table => $ids) {
                foreach ($ids as $id) {
                    $all[$table][(string) $id] = $table === 'role_operation_receipts' ? (string) $id : (int) $id;
                }
            }
        }

        return array_map('array_values', $all);
    }

    public static function callback(string $dir, string $participante): \Closure
    {
        return function (array $ids, string $etapa, string $op, array $detalle = []) use ($dir, $participante): array {
            $all = self::ids($dir);
            foreach ($ids as $table => $values) {
                $all[$table] = array_values(array_unique([...($all[$table] ?? []), ...$values], SORT_REGULAR));
            }
            GuardasConcurrencia::presupuesto($all);

            return DiarioTransaccion::guardar($dir, $participante, $op, $ids, $etapa, $detalle);
        };
    }

    public static function manifiestoTrabajadores(string $dir): array
    {
        $confirmed = [];
        foreach (glob($dir.'/ids-C-*.json') ?: [] as $file) {
            $r = DiarioTransaccion::leer($file);
            if ($r['etapa'] === 'COMMIT_CONFIRMADO') {
                $confirmed[$file] = $r;
            }
        }
        if (count($confirmed) !== 1) {
            throw new RuntimeException('Preparacion sin un unico commit confirmado y recuperable.');
        }
        $record = reset($confirmed);
        $ids = self::ids($dir);
        if (($ids['users'] ?? []) === [] || $record['ids'] !== $ids) {
            throw new RuntimeException('Manifiesto vacio o distinto del diario confirmado.');
        }
        $m = ['formato' => 2, 'operacion' => $record['operacion'], 'ids' => $ids,
            'diario' => key($confirmed), 'diario_sha256' => hash_file('sha256', key($confirmed))];
        self::escribir($dir.'/manifiesto-fixtures.json', $m);

        return ['archivo_sha256' => hash_file('sha256', $dir.'/manifiesto-fixtures.json'), 'contenido' => $m];
    }

    public static function validarManifiesto(string $dir, array $m, array $ids): void
    {
        $file = $dir.'/manifiesto-fixtures.json';
        if (! is_file($file) || ! hash_equals($m['archivo_sha256'] ?? '', hash_file('sha256', $file))) {
            throw new RuntimeException('Manifiesto ausente o alterado.');
        }
        $disk = json_decode(file_get_contents($file), true, 16, JSON_THROW_ON_ERROR);
        if ($disk !== ($m['contenido'] ?? null) || ($disk['ids'] ?? null) !== $ids || ($ids['users'] ?? []) === []) {
            throw new RuntimeException('Trabajador recibio otro manifiesto de fixtures.');
        }
        DiarioTransaccion::ticket(['archivo' => $disk['diario'], 'sha256' => $disk['diario_sha256']], $disk['operacion'], 'COMMIT_CONFIRMADO', $ids);
    }

    public static function importar(RegistroFixtures $r, array $ids): void
    {
        foreach ($ids as $table => $values) {
            foreach ($values as $id) {
                $r->registrar($table, $id);
            }
        }
    }

    public static function propio(PDO $pdo, array $ids, string $ns): void
    {
        foreach (['users' => 'name', 'roles' => 'name'] as $table => $col) {
            foreach ($ids[$table] ?? [] as $id) {
                $q = $pdo->prepare('SELECT * FROM `'.$table.'` WHERE id=?');
                $q->execute([$id]);
                $row = $q->fetch(PDO::FETCH_ASSOC);
                if ($row && (! str_starts_with($row[$col], $ns)
                    || ($table === 'roles' && $row['canonical_code'] !== null)
                    || ($table === 'users' && ! str_ends_with($row['email'], '@example.invalid')))) {
                    throw new RuntimeException('Identidad ajena en diario; detener retiro.');
                }
            }
        }
    }

    public static function snapshot(PDO $pdo, array $excluir = []): array
    {
        $out = [];
        foreach (BaselineEsquema::esperado('C')['tablas'] as $table) {
            if (! preg_match('/\A[a-z0-9_]+\z/D', $table)) {
                throw new RuntimeException;
            }
            $rows = $pdo->query('SELECT * FROM `kinesiosoftcert`.`'.$table.'`')->fetchAll(PDO::FETCH_ASSOC);
            $hashes = [];
            foreach ($rows as $row) {
                if (isset($row['id']) && in_array($row['id'], $excluir[$table] ?? [], true)) {
                    continue;
                }
                if ($table === 'role_module_state') {
                    $row['revision'] = 'REVISION_CONTROLADA';
                }
                $hashes[] = hash('sha256', serialize($row));
            }
            sort($hashes, SORT_STRING);
            $ddl = $pdo->query('SHOW CREATE TABLE `kinesiosoftcert`.`'.$table.'`')->fetch(PDO::FETCH_NUM)[1];
            preg_match('/\bAUTO_INCREMENT=(\d+)/', $ddl, $auto);
            $out[$table] = ['filas_originales' => count($hashes), 'datos_sha256' => hash('sha256', implode("\n", $hashes)),
                'ddl_sha256' => hash('sha256', preg_replace('/\bAUTO_INCREMENT=\d+\s*/', '', $ddl)), 'auto_increment' => $auto[1] ?? null];
        }

        return $out;
    }

    public static function comparar(array $antes, array $despues): array
    {
        $diff = [];
        $auto = [];
        foreach ($antes as $table => $a) {
            $d = $despues[$table] ?? [];
            if (($a['auto_increment'] ?? null) !== ($d['auto_increment'] ?? null)) {
                $auto[$table] = [$a['auto_increment'], $d['auto_increment'] ?? null];
            }
            unset($a['auto_increment'], $d['auto_increment']);
            if ($a !== $d) {
                $diff[] = $table;
            }
        }

        return ['originales_iguales' => $diff === [], 'tablas_diferentes' => $diff, 'auto_increment' => $auto];
    }
}
