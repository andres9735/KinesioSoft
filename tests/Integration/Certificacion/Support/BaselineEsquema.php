<?php

namespace Tests\Integration\Certificacion\Support;

use PDO;
use RuntimeException;

/** Expectativas revisadas offline: no descubre ni adopta automáticamente el estado del servidor. */
final class BaselineEsquema
{
    public const GRP1 = '2026_11_30_000001_add_role_identity_and_name_reservations';

    public const GRP2 = '2026_11_30_000002_complete_role_management';

    public static function manifiesto(): array
    {
        return json_decode(file_get_contents(__DIR__.'/baseline-grp.json'), true, 512, JSON_THROW_ON_ERROR);
    }

    public static function esperado(string $estado): array
    {
        if (! in_array($estado, ['A', 'B', 'C'], true)) {
            throw new RuntimeException('Certificación: estado de esquema no admitido.');
        }
        $m = self::manifiesto();
        $migraciones = array_keys($m['migraciones']);
        if ($estado !== 'C') {
            $migraciones = array_values(array_diff($migraciones, [self::GRP2]));
        }
        if ($estado === 'A') {
            $migraciones = array_values(array_diff($migraciones, [self::GRP1]));
        }
        $tablas = $m['tablasHistoricas'];
        if ($estado !== 'A') {
            array_push($tablas, 'role_name_reservations', 'role_module_state', 'role_operation_receipts');
        }
        sort($migraciones);
        sort($tablas);

        return ['estado' => $estado, 'tablas' => $tablas, 'migraciones' => $migraciones];
    }

    public static function locales(string $raiz): void
    {
        $actual = [];
        foreach (glob($raiz.'/database/migrations/*.php') as $ruta) {
            $actual[basename($ruta, '.php')] = hash_file('sha256', $ruta);
        }
        ksort($actual);
        if ($actual !== self::manifiesto()['migraciones']) {
            throw new RuntimeException('Certificación: migraciones locales distintas del manifiesto revisado.');
        }
    }

    /** Datos de information_schema, sin PDO ni efectos; también permite probar estados negativos offline. */
    public static function validar(string $estado, array $tablas, array $migraciones, array $columnas, array $indices = [], array $fks = [], array $checks = []): void
    {
        $e = self::esperado($estado);
        $nombres = array_keys($tablas);
        sort($nombres);
        sort($migraciones);
        if ($nombres !== $e['tablas'] || $migraciones !== $e['migraciones']
            || array_unique(array_values($tablas)) !== ['InnoDB']) {
            throw new RuntimeException('Certificación: tablas, motor o migraciones no corresponden al estado elegido.');
        }
        $c = [];
        foreach ($columnas as $fila) {
            $c[$fila['tabla'].'.'.$fila['columna']] = $fila;
        }
        if ($estado === 'A') {
            if (isset($c['roles.canonical_code']) || isset($c['roles.deleted_at'])) {
                throw new RuntimeException('Certificación: estado histórico parcialmente migrado.');
            }

            return;
        }
        $requisitos = [
            'roles.canonical_code' => ['varchar', 32, 'YES'],
            'roles.deleted_at' => ['timestamp', null, 'YES'],
            'role_name_reservations.normalized_key' => ['varbinary', 1600, 'NO'],
            'role_operation_receipts.auditoria_id' => ['bigint', null, $estado === 'C' ? 'YES' : 'NO'],
        ];
        foreach ($requisitos as $nombre => [$tipo, $longitud, $nullable]) {
            $v = $c[$nombre] ?? [];
            if (($v['tipo'] ?? null) !== $tipo || ($v['nullable'] ?? null) !== $nullable
                || ($longitud !== null && (int) ($v['longitud'] ?? 0) !== $longitud)) {
                throw new RuntimeException('Certificación: columnas GRP incompletas o de otra versión.');
            }
        }
        if (($c['roles.name']['cotejamiento'] ?? null) !== 'utf8mb4_bin') {
            throw new RuntimeException('Certificación: comparación del nombre distinta del contrato.');
        }
        foreach ([['roles', 'canonical_code'], ['role_name_reservations', 'normalized_key'], ['role_operation_receipts', 'id']] as [$tabla, $columna]) {
            $grupos = [];
            foreach ($indices as $i) {
                if ($i['tabla'] === $tabla && (int) $i['no_unico'] === 0) {
                    $grupos[$i['indice']][] = $i;
                }
            }
            $valido = false;
            foreach ($grupos as $grupo) {
                $valido = $valido || (count($grupo) === 1 && $grupo[0]['columna'] === $columna && $grupo[0]['prefijo'] === null);
            }
            if (! $valido) {
                throw new RuntimeException('Certificación: falta índice único completo GRP.');
            }
        }
        foreach ([['role_name_reservations', 'role_id', 'roles'], ['role_operation_receipts', 'actor_user_id', 'users'], ['role_operation_receipts', 'auditoria_id', 'auditorias']] as [$t, $col, $ref]) {
            $ok = array_filter($fks, fn ($f) => $f['tabla'] === $t && $f['columna'] === $col && $f['referencia'] === $ref
                && $f['columna_referencia'] === 'id' && ($f['esquema_referencia'] ?? null) === GuardasCertificacion::ESQUEMA && in_array($f['borrado'], ['RESTRICT', 'NO ACTION'], true));
            if ($ok === []) {
                throw new RuntimeException('Certificación: falta FK histórica restrictiva GRP.');
            }
        }
        $clausulas = array_map(fn ($c) => strtolower(preg_replace('/[\s\x60()]+/', '', $c)), $checks);
        if (! in_array('id=1', $clausulas, true) || ! in_array('revision>=0', $clausulas, true)) {
            throw new RuntimeException('Certificación: CHECK de coordinación ausente.');
        }
    }

    public static function objetos(array $triggers, array $vistas, array $formatos): void
    {
        $esperados = self::manifiesto()['evidenciaHistorica']['triggers'];
        usort($triggers, fn ($a, $b) => $a['name'] <=> $b['name']);
        usort($esperados, fn ($a, $b) => $a['name'] <=> $b['name']);
        if ($vistas !== [] || $triggers !== $esperados || array_unique($formatos) !== ['Dynamic']) {
            throw new RuntimeException('Certificación: vistas, triggers o formato fuera del inventario revisado.');
        }
    }

    /** Sólo lectura, destinada a una futura corrida autorizada; nunca se invoca en B-A. */
    public static function inspeccionar(PDO $pdo, string $estado, array $inspeccion): void
    {
        $s = GuardasCertificacion::ESQUEMA;
        $leer = static function (string $sql) use ($pdo, $s): array {
            $q = $pdo->prepare($sql);
            $q->execute([$s]);

            return $q->fetchAll(PDO::FETCH_ASSOC);
        };
        $tablas = $leer("SELECT TABLE_NAME tabla, ENGINE motor, ROW_FORMAT formato FROM information_schema.TABLES WHERE TABLE_SCHEMA=? AND TABLE_TYPE='BASE TABLE'");
        $triggers = $leer('SELECT TRIGGER_NAME name,EVENT_OBJECT_TABLE table_name,DEFINER definer,SHA2(ACTION_STATEMENT,256) body_sha256 FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=? ORDER BY TRIGGER_NAME');
        $vistas = $leer('SELECT TABLE_NAME FROM information_schema.VIEWS WHERE TABLE_SCHEMA=?');
        InspeccionAdministrativa::contrastarVisibles($triggers, $inspeccion, $estado);
        self::objetos($inspeccion['triggers'], $vistas, array_column($tablas, 'formato'));
        $cols = $leer("SELECT TABLE_NAME tabla,COLUMN_NAME columna,DATA_TYPE tipo,CHARACTER_MAXIMUM_LENGTH longitud,IS_NULLABLE nullable,COLLATION_NAME cotejamiento FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME IN ('roles','role_name_reservations','role_operation_receipts')");
        $idx = $leer("SELECT TABLE_NAME tabla,INDEX_NAME indice,COLUMN_NAME columna,NON_UNIQUE no_unico,SUB_PART prefijo FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=? AND TABLE_NAME IN ('roles','role_name_reservations','role_operation_receipts') ORDER BY TABLE_NAME,INDEX_NAME,SEQ_IN_INDEX");
        $fk = $leer("SELECT k.TABLE_NAME tabla,k.COLUMN_NAME columna,k.REFERENCED_TABLE_NAME referencia,k.REFERENCED_TABLE_SCHEMA esquema_referencia,k.REFERENCED_COLUMN_NAME columna_referencia,r.DELETE_RULE borrado FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME AND r.TABLE_NAME=k.TABLE_NAME WHERE k.CONSTRAINT_SCHEMA=? AND k.TABLE_NAME IN ('role_name_reservations','role_operation_receipts')");
        $checks = $leer("SELECT CHECK_CLAUSE clausula FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=? AND TABLE_NAME='role_module_state'");
        $registradas = $pdo->query('SELECT migration FROM kinesiosoftcert.migrations ORDER BY migration')->fetchAll(PDO::FETCH_COLUMN);
        self::validar($estado, array_column($tablas, 'motor', 'tabla'), $registradas, $cols, $idx, $fk, array_column($checks, 'clausula'));
    }
}
