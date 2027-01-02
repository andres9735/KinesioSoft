<?php

declare(strict_types=1);

require __DIR__.'/RespaldoCertificacion.php';

const RESTORE_HASH = 'e6e7dd4a8b12179445ab30a9eb830d55631d12df478cc39600fc2746bacb30cd';
const RESTORE_PACKAGE = 'C:/Users/Asus/KinesioSoft-Respaldos/certificacion/cert-20261130T164232Z-ab10d9bb4f3b439ab91b7e25e4cb74ae';

function restorePath(string $path): string
{
    return strtolower(rtrim(str_replace('\\', '/', $path), '/'));
}

function restoreAudit(): array
{
    $inventory = json_decode(file_get_contents(RESTORE_PACKAGE.'/inventario-antes.json'), true, 64, JSON_THROW_ON_ERROR);
    $path = RESTORE_PACKAGE.'/kinesiosoftcert.sql';
    if (filesize($path) !== 134037 || hash_file('sha256', $path) !== RESTORE_HASH) {
        throw new RuntimeException('RESPALDO_ORIGINAL_DISTINTO');
    }
    $verified = RespaldoCertificacion::verify($path, $inventory);
    $tokens = RespaldoCertificacion::tokens(file_get_contents($path));
    $normalized = implode("\x1f", $tokens);
    // Excluir únicamente las definiciones exactas ya verificadas, para revisar
    // las instrucciones restantes sin interpretar/mostrar datos de las filas.
    foreach ($inventory['definitions'] as $definitions) {
        foreach ($definitions as $definition) {
            $normalized = str_replace(implode("\x1f", RespaldoCertificacion::tokens($definition)), '', $normalized);
        }
    }
    $remaining = explode("\x1f", $normalized);
    foreach ($remaining as $token) {
        if (in_array($token, ['ALTER', 'DROP', 'DELETE', 'UPDATE', 'REPLACE', 'TRUNCATE', 'CREATE', 'CALL', 'PREPARE', 'EXECUTE', 'LOAD', 'OUTFILE', 'INFILE', 'FUNCTION', 'PROCEDURE', 'EVENT', 'SHUTDOWN'], true)) {
            throw new RuntimeException('INSTRUCCION_EXTRA_NO_ADMITIDA');
        }
    }
    return ['ok' => true, 'dump' => $verified, 'external_schemas' => false, 'use_or_create_database' => false,
        'original_definers_preserved' => true, 'scope' => 'DDL y triggers exactos del inventario; datos INSERT y SET de sesión del dump'];
}

function restoreConnection(array $input): PDO
{
    $run = str_replace('\\', '/', $input['run'] ?? '');
    if (($input['port'] ?? null) !== 3310 || ! preg_match('~\AC:/Users/Asus/KinesioSoft-Recuperacion/ensayo-[0-9]{8}T[0-9]{6}Z-[a-f0-9]{32}\z~D', $run)
        || ! is_int($input['pid'] ?? null) || $input['pid'] <= 0 || ! is_int($input['server_id'] ?? null)) {
        throw new RuntimeException('DESTINO_TEMPORAL_NO_ADMITIDO');
    }
    $pdo = new PDO('mysql:host=127.0.0.1;port=3310;charset=utf8mb4', 'restorecert', $input['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false, PDO::ATTR_TIMEOUT => 5, PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
    ]);
    $identity = $pdo->query('SELECT @@port port, @@datadir datadir, @@pid_file pid_file, @@server_id server_id, @@bind_address bind_address, VERSION() version, CURRENT_USER() account')->fetch(PDO::FETCH_ASSOC);
    if ((int) $identity['port'] !== 3310 || restorePath($identity['datadir']) !== restorePath($run.'/data')
        || restorePath($identity['pid_file']) !== restorePath($run.'/mysqld.pid')
        || (int) trim(file_get_contents($run.'/mysqld.pid')) !== $input['pid']
        || (int) $identity['server_id'] !== $input['server_id'] || $identity['bind_address'] !== '127.0.0.1'
        || $identity['version'] !== '10.11.19-MariaDB' || $identity['account'] !== 'restorecert@127.0.0.1'
        || $pdo->getAttribute(PDO::ATTR_CONNECTION_STATUS) !== '127.0.0.1 via TCP/IP') {
        throw new RuntimeException('IDENTIDAD_TEMPORAL_NO_CONFIRMADA');
    }
    return $pdo;
}

function prepareRestore(PDO $pdo, string $definerPassword): array
{
    $schemas = $pdo->query('SHOW DATABASES')->fetchAll(PDO::FETCH_COLUMN);
    if (array_diff($schemas, ['information_schema', 'mysql', 'performance_schema', 'sys', 'test']) !== []) {
        throw new RuntimeException('INSTANCIA_NO_VACIA');
    }
    if (! preg_match('/\A[a-f0-9]{64}\z/D', $definerPassword)) {
        throw new RuntimeException('CREDENCIAL_TEMPORAL_NO_ADMITIDA');
    }
    $pdo->exec('CREATE DATABASE kinesiosoftcert CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    // Cuenta nueva de esta instancia, sin copiar secretos de certificación.
    $pdo->exec("CREATE USER 'kscertmig'@'127.0.0.1' IDENTIFIED BY '".$definerPassword."' ACCOUNT LOCK");
    foreach ([
        'SELECT, CREATE, REFERENCES, INDEX, ALTER, TRIGGER ON `kinesiosoftcert`.*',
        'UPDATE, CREATE ON `kinesiosoftcert`.`auditorias`',
        'INSERT, CREATE ON `kinesiosoftcert`.`migrations`',
        'INSERT, CREATE ON `kinesiosoftcert`.`historias_clinicas`',
        'INSERT, UPDATE, CREATE ON `kinesiosoftcert`.`revisiones_enlace_asistencia_turno`',
    ] as $grant) {
        $pdo->exec('GRANT '.$grant." TO 'kscertmig'@'127.0.0.1'");
    }
    $count = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='kinesiosoftcert'")->fetchColumn();
    if ($count !== 0) {
        throw new RuntimeException('ESQUEMA_DESTINO_NO_VACIO');
    }
    return ['ok' => true, 'tables_before' => $count, 'schemas_before' => $schemas,
        'identity' => $pdo->query('SELECT @@port port, @@datadir datadir, @@pid_file pid_file, @@server_id server_id, CURRENT_USER() account')->fetch(PDO::FETCH_ASSOC),
        'definer_account' => 'kscertmig@127.0.0.1, nueva y bloqueada para login'];
}

function compareRestore(PDO $pdo): array
{
    $before = json_decode(file_get_contents(RESTORE_PACKAGE.'/inventario-antes.json'), true, 64, JSON_THROW_ON_ERROR);
    $tables = $pdo->query("SELECT TABLE_NAME name, ENGINE engine, TABLE_TYPE type FROM information_schema.TABLES WHERE TABLE_SCHEMA='kinesiosoftcert' ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_ASSOC);
    $names = array_column($tables, 'name');
    if ($names !== array_keys($before['definitions']['tables']) || count($tables) !== 65) {
        throw new RuntimeException('TABLAS_DISTINTAS');
    }
    $logical = [];
    $schemaHashes = [];
    $differences = [];
    foreach ($tables as $table) {
        $name = $table['name'];
        if (! preg_match('/\A[a-z0-9_]+\z/D', $name) || $table['engine'] !== 'InnoDB' || $table['type'] !== 'BASE TABLE') {
            throw new RuntimeException('TABLA_NO_ADMITIDA');
        }
        $qualified = '`kinesiosoftcert`.`'.$name.'`';
        $definition = $pdo->query('SHOW CREATE TABLE '.$qualified)->fetch(PDO::FETCH_NUM)[1];
        $expected = RespaldoCertificacion::tokens($before['definitions']['tables'][$name]);
        $actual = RespaldoCertificacion::tokens($definition);
        $schemaHashes[$name] = hash('sha256', serialize($actual));
        if ($actual !== $expected) {
            $differences[] = 'estructura:'.$name;
        }
        $hashes = [];
        $rows = $pdo->query('SELECT * FROM '.$qualified);
        while (($row = $rows->fetch(PDO::FETCH_NUM)) !== false) {
            $hash = hash_init('sha256');
            foreach ($row as $cell) {
                hash_update($hash, $cell === null ? 'N;' : 'V'.strlen((string) $cell).':'.(string) $cell.';');
            }
            $hashes[] = hash_final($hash);
        }
        sort($hashes, SORT_STRING);
        $logical[$name] = ['rows' => count($hashes), 'sha256' => hash('sha256', implode('', $hashes))];
        if ($logical[$name] !== $before['logical'][$name]) {
            $differences[] = 'contenido:'.$name;
        }
    }
    $triggers = $pdo->query("SELECT TRIGGER_NAME name, EVENT_OBJECT_TABLE table_name, DEFINER definer, SHA2(ACTION_STATEMENT,256) body_sha256 FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA='kinesiosoftcert' ORDER BY TRIGGER_NAME")->fetchAll(PDO::FETCH_ASSOC);
    if ($triggers !== $before['triggers']) {
        $differences[] = 'triggers:metadatos';
    }
    foreach ($triggers as $trigger) {
        $row = $pdo->query('SHOW CREATE TRIGGER `kinesiosoftcert`.`'.$trigger['name'].'`')->fetch(PDO::FETCH_ASSOC);
        if (! isset($before['definitions']['triggers'][$trigger['name']])
            || RespaldoCertificacion::tokens($row['SQL Original Statement']) !== RespaldoCertificacion::tokens($before['definitions']['triggers'][$trigger['name']])) {
            $differences[] = 'trigger:'.$trigger['name'];
        }
    }
    $marker = $pdo->query('SELECT id, entorno_id, proposito FROM kinesiosoftcert.kscert_entorno')->fetchAll(PDO::FETCH_ASSOC);
    $migrations = $pdo->query('SELECT migration, batch FROM kinesiosoftcert.migrations ORDER BY migration')->fetchAll(PDO::FETCH_ASSOC);
    if ($marker !== $before['marker'] || $migrations !== $before['migrations']) {
        $differences[] = 'marcador_o_migraciones';
    }
    $objects = [];
    foreach (['VIEWS' => 'TABLE_SCHEMA', 'ROUTINES' => 'ROUTINE_SCHEMA', 'EVENTS' => 'EVENT_SCHEMA'] as $kind => $column) {
        $objects[$kind] = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.$kind WHERE $column='kinesiosoftcert'")->fetchColumn();
        if ($objects[$kind] !== 0) {
            $differences[] = 'objetos_extra:'.$kind;
        }
    }
    $constraints = [
        'pk' => (int) $pdo->query("SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA='kinesiosoftcert' AND CONSTRAINT_TYPE='PRIMARY KEY'")->fetchColumn(),
        'unique' => (int) $pdo->query("SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA='kinesiosoftcert' AND CONSTRAINT_TYPE='UNIQUE'")->fetchColumn(),
        'fk' => (int) $pdo->query("SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA='kinesiosoftcert' AND CONSTRAINT_TYPE='FOREIGN KEY'")->fetchColumn(),
        'check' => (int) $pdo->query("SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA='kinesiosoftcert' AND CONSTRAINT_TYPE='CHECK'")->fetchColumn(),
    ];
    return ['ok' => $differences === [], 'differences' => $differences, 'tables' => count($tables),
        'rows' => array_sum(array_column($logical, 'rows')), 'migrations' => count($migrations), 'triggers' => $triggers,
        'constraints' => $constraints, 'other_objects' => $objects, 'logical' => $logical, 'schema_hashes' => $schemaHashes,
        'marker_equal' => $marker === $before['marker'], 'spatie' => array_intersect_key($logical, array_flip(['roles', 'permissions', 'model_has_roles', 'model_has_permissions', 'role_has_permissions'])),
        'auditorias_equal' => $logical['auditorias'] === $before['logical']['auditorias'],
        'physical_note' => 'Comparación de SHOW CREATE incluye tipos, collations, PK, FK, UNIQUE, CHECK y AUTO_INCREMENT; no compara archivos físicos InnoDB.'];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    ini_set('display_errors', '0');
    ini_set('log_errors', '0');
    ini_set('zend.exception_ignore_args', '1');
    try {
        $input = json_decode(stream_get_contents(STDIN), true, 32, JSON_THROW_ON_ERROR);
        if (($input['mode'] ?? '') === 'audit') {
            $result = restoreAudit();
        } else {
            $pdo = restoreConnection($input);
            $result = match ($input['mode']) {
                'prepare' => prepareRestore($pdo, $input['definer_password']),
                'compare' => compareRestore($pdo),
                'shutdown' => (function () use ($pdo) { $pdo->exec('SHUTDOWN'); return ['ok' => true]; })(),
                default => throw new RuntimeException('MODO_NO_ADMITIDO'),
            };
        }
        unset($input);
        echo json_encode($result, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        exit($result['ok'] ? 0 : 20);
    } catch (Throwable $e) {
        $safe = preg_match('/\A[A-Z][A-Z0-9_]+\z/D', $e->getMessage()) ? $e->getMessage() : 'OPERACION_TEMPORAL_FALLIDA';
        echo json_encode(['ok' => false, 'error' => $safe, 'sqlstate' => $e instanceof PDOException ? $e->getCode() : null]);
        exit(21);
    }
}
