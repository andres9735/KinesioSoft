<?php

declare(strict_types=1);
use Tests\Integration\Certificacion\Support\BaselineEsquema;

// Independiente de Laravel: no carga .env, providers, configuración ni autoload.
final class RespaldoCertificacion
{
    public const SCHEMA = 'kinesiosoftcert';

    public const MARKER = 'ad8ba66e-4dd6-45c4-9aa5-aa1861dc6929';

    public static function grant(array $grants, string $privilege, string $scope): bool
    {
        foreach ($grants as $grant) {
            if (preg_match('/^GRANT (.+) ON (.+) TO /i', $grant, $m)
                && $m[2] === $scope && in_array($privilege, explode(', ', $m[1]), true)) {
                return true;
            }
        }

        return false;
    }

    public static function coverage(array $grants, bool $eventsReadable, bool $administrativeAbsence = false): array
    {
        $issues = [];
        foreach (['SELECT', 'TRIGGER'] as $privilege) {
            if (! self::grant($grants, $privilege, '`kinesiosoftcert`.*')) {
                $issues[] = 'FALTA_'.$privilege.'_EN_ESQUEMA';
            }
        }
        if ((! self::grant($grants, 'EVENT', '`kinesiosoftcert`.*') || ! $eventsReadable) && ! $administrativeAbsence) {
            $issues[] = 'INVENTARIO_EVENTOS_NO_ACREDITADO';
        }
        // MariaDB 10.11 filtra ROUTINES por propietario/privilegios. Un resultado
        // vacío no acredita ausencia. Sólo se examinan grants, nunca mysql.proc.
        if (! self::grant($grants, 'SELECT', '`mysql`.`proc`') && ! $administrativeAbsence) {
            $issues[] = 'INVENTARIO_RUTINAS_NO_ACREDITADO';
        }
        foreach ($grants as $grant) {
            if (preg_match('/^GRANT (.+) ON \*\.\* TO /', $grant, $m) && $m[1] !== 'USAGE') {
                $issues[] = 'PRIVILEGIOS_GLOBALES_NO_ADMITIDOS';
            }
        }

        return array_values(array_unique($issues));
    }

    private static function validateAdministrativeAbsence(array $evidence, array $identity, array $tables, array $triggers, array $migrations): void
    {
        $registered = strtotime($evidence['registered_at_utc'] ?? '');
        $expires = strtotime($evidence['valid_until_utc'] ?? '');
        if (($evidence['format_version'] ?? null) !== 1
            || ! preg_match('/\A[0-9a-f-]{36}\z/D', $evidence['evidence_id'] ?? '')
            || ! is_string($evidence['source'] ?? null) || $evidence['source'] === ''
            || ! is_string($evidence['scope'] ?? null) || $evidence['scope'] === ''
            || ! $registered || ! $expires || $registered > time() + 60 || $expires < time()
            || $expires <= $registered || $expires - $registered > 7200
            || ($evidence['host'] ?? null) !== '127.0.0.1' || ($evidence['port'] ?? null) !== 3307
            || ($evidence['schema'] ?? null) !== self::SCHEMA
            || ($evidence['server_version'] ?? null) !== $identity['version']
            || strcasecmp(str_replace('/', '\\', $evidence['datadir'] ?? ''), str_replace('/', '\\', $identity['datadir'])) !== 0
            || ($evidence['marker_id'] ?? null) !== 1 || ($evidence['marker_purpose'] ?? null) !== 'CERTIFICACION_SINTETICA'
            || ($evidence['marker_identity'] ?? null) !== self::MARKER
            || ($evidence['administrative_identity'] ?? null) !== 'root@localhost'
            || ($evidence['administrative_global_all_privileges'] ?? null) !== true) {
            throw new RuntimeException('EVIDENCIA_ADMINISTRATIVA_NO_VINCULABLE_O_VENCIDA');
        }
        $required = [
            ['sql' => 'SELECT CURRENT_USER(), DATABASE()', 'current_user' => 'root@localhost', 'database' => self::SCHEMA],
            ['sql' => 'SHOW GRANTS', 'scope' => '*.*', 'all_privileges' => true],
            ['sql' => 'SHOW EVENTS FROM kinesiosoftcert', 'rows' => 0],
            ['sql' => "SHOW PROCEDURE STATUS WHERE Db = 'kinesiosoftcert'", 'rows' => 0],
            ['sql' => "SHOW FUNCTION STATUS WHERE Db = 'kinesiosoftcert'", 'rows' => 0],
        ];
        if (($evidence['observations'] ?? null) !== $required
            || ($evidence['expected_table_names'] ?? null) !== array_column($tables, 'name')
            || ($evidence['expected_migrations'] ?? null) !== array_column($migrations, 'migration')
            || ($evidence['expected_triggers'] ?? null) !== $triggers) {
            throw new RuntimeException('EVIDENCIA_O_BASELINE_INCOMPATIBLE');
        }
    }

    private static function identifier(string $name): string
    {
        if (! preg_match('/\A[a-z0-9_]+\z/D', $name)) {
            throw new RuntimeException('IDENTIFICADOR_NO_ADMITIDO');
        }

        return '`'.self::SCHEMA.'`.`'.$name.'`';
    }

    public static function inventory(string $password, bool $snapshot, ?array $evidence = null, ?string $evidenceSha256 = null, string $expectedState = 'A', ?array $expectedRoles = null): array
    {
        require_once dirname(__DIR__, 2).'/tests/Integration/Certificacion/Support/GuardasCertificacion.php';
        require_once dirname(__DIR__, 2).'/tests/Integration/Certificacion/Support/BaselineEsquema.php';
        $expected = BaselineEsquema::esperado($expectedState);
        BaselineEsquema::locales(dirname(__DIR__, 2));
        $pdo = new PDO('mysql:host=127.0.0.1;port=3307;dbname=kinesiosoftcert;charset=utf8mb4', 'kscertmig', $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false, PDO::ATTR_TIMEOUT => 5,
            PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
        ]);
        $identity = $pdo->query('SELECT DATABASE() db, @@port port, VERSION() version, CURRENT_USER() account, CURRENT_ROLE() active_role, @@datadir datadir, @@foreign_key_checks fk, @@check_constraint_checks checks')->fetch(PDO::FETCH_ASSOC);
        if ($identity['db'] !== self::SCHEMA || (int) $identity['port'] !== 3307
            || $identity['version'] !== '10.11.19-MariaDB' || $identity['account'] !== 'kscertmig@127.0.0.1'
            || $identity['active_role'] !== null || (int) $identity['fk'] !== 1 || (int) $identity['checks'] !== 1
            || $pdo->getAttribute(PDO::ATTR_CONNECTION_STATUS) !== '127.0.0.1 via TCP/IP') {
            throw new RuntimeException('IDENTIDAD_NO_ADMITIDA');
        }
        $marker = $pdo->query('SELECT id, entorno_id, proposito FROM kinesiosoftcert.kscert_entorno')->fetchAll(PDO::FETCH_ASSOC);
        if (count($marker) !== 1 || (int) $marker[0]['id'] !== 1 || $marker[0]['entorno_id'] !== self::MARKER
            || $marker[0]['proposito'] !== 'CERTIFICACION_SINTETICA') {
            throw new RuntimeException('MARCADOR_NO_ADMITIDO');
        }
        $rawGrants = $pdo->query('SHOW GRANTS FOR CURRENT_USER()')->fetchAll(PDO::FETCH_COLUMN);
        $grants = array_map(fn ($g) => preg_replace('/\s+IDENTIFIED\s+.*$/i', ' [AUTENTICACION OMITIDA]', $g), $rawGrants);
        unset($rawGrants);
        $tables = $pdo->query("SELECT TABLE_NAME name, TABLE_TYPE type, ENGINE engine, ROW_FORMAT row_format, COALESCE(DATA_LENGTH,0)+COALESCE(INDEX_LENGTH,0) bytes FROM information_schema.TABLES WHERE TABLE_SCHEMA='kinesiosoftcert' ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_ASSOC);
        $triggers = $pdo->query("SELECT TRIGGER_NAME name, EVENT_OBJECT_TABLE table_name, DEFINER definer, SHA2(ACTION_STATEMENT,256) body_sha256 FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA='kinesiosoftcert' ORDER BY TRIGGER_NAME")->fetchAll(PDO::FETCH_ASSOC);
        $views = $pdo->query("SELECT TABLE_NAME FROM information_schema.VIEWS WHERE TABLE_SCHEMA='kinesiosoftcert' ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_COLUMN);
        $routines = $pdo->query("SELECT ROUTINE_NAME name, ROUTINE_TYPE type FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA='kinesiosoftcert' ORDER BY ROUTINE_NAME")->fetchAll(PDO::FETCH_ASSOC);
        $eventsReadable = true;
        $events = [];
        $eventError = null;
        try {
            $events = $pdo->query('SHOW EVENTS FROM kinesiosoftcert')->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) !== 1044 && ($e->errorInfo[1] ?? null) !== 1142) {
                throw $e;
            }
            $eventsReadable = false;
            $eventError = ['sqlstate' => $e->getCode(), 'native' => $e->errorInfo[1]];
        }
        $migrations = $pdo->query('SELECT migration, batch FROM kinesiosoftcert.migrations ORDER BY migration')->fetchAll(PDO::FETCH_ASSOC);
        if ($evidence !== null) {
            if (! is_string($evidenceSha256) || ! preg_match('/\A[0-9a-f]{64}\z/iD', $evidenceSha256)) {
                throw new RuntimeException('EVIDENCIA_SIN_HUELLA');
            }
            self::validateAdministrativeAbsence($evidence, $identity, $tables, $triggers, $migrations);
        }
        $issues = self::coverage($grants, $eventsReadable, $evidence !== null);
        $names = array_column($tables, 'name');
        $migrationNames = array_column($migrations, 'migration');
        sort($names);
        sort($migrationNames);
        if ($names !== $expected['tablas'] || $migrationNames !== $expected['migraciones'] || count($triggers) !== 6) {
            $issues[] = 'BASELINE_ELEGIDO_DIFERENTE_REQUIERE_REVISION';
        }
        foreach ($tables as $table) {
            if ($table['type'] !== 'BASE TABLE' || $table['engine'] !== 'InnoDB') {
                $issues[] = 'OBJETO_NO_INNODB_O_VISTA_REQUIERE_REVISION';
            }
        }
        // No se exportan parcialmente tipos de objetos no revisados por este perfil.
        if ($views !== [] || $routines !== [] || $events !== []) {
            $issues[] = 'RUTINAS_O_EVENTOS_REQUIEREN_PERFIL_REVISADO';
        }
        $roles = $pdo->query('SELECT id, name, guard_name FROM kinesiosoftcert.roles ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
        $expectedRoles ??= [['id' => 10, 'name' => 'kinesiologo', 'guard_name' => 'web']];
        if (! array_is_list($expectedRoles) || $expectedRoles === [] || $roles !== $expectedRoles) {
            $issues[] = 'INVENTARIO_ROLES_DIFERENTE_REQUIERE_REVISION';
        }
        $knownDdl = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.PROCESSLIST WHERE DB='kinesiosoftcert' AND ID<>CONNECTION_ID() AND INFO REGEXP '^[[:space:]]*(ALTER|CREATE|DROP|RENAME|TRUNCATE)' ")->fetchColumn();
        if ($knownDdl > 0) {
            $issues[] = 'DDL_CONCURRENTE_VISIBLE';
        }
        $result = ['expected_state' => $expectedState, 'ok' => $issues === [], 'issues' => array_values(array_unique($issues)), 'identity' => $identity,
            'marker' => $marker, 'grants' => $grants, 'tables' => $tables, 'triggers' => $triggers,
            'migrations' => $migrations, 'roles' => $roles, 'visible_routines' => count($routines),
            'events_readable' => $eventsReadable, 'event_error' => $eventError, 'visible_events' => count($events),
            'views' => $views, 'administrative_evidence' => $evidence, 'evidence_sha256' => $evidenceSha256,
            'absence_basis' => $evidence !== null ? 'Constatacion administrativa aportada por el usuario; no conexion root' : 'Privilegios de inventario completo',
            'ddl_visibility' => 'sólo sesiones visibles; requiere ventana confirmada por operador'];
        if (! $snapshot || $issues !== []) {
            return $result;
        }
        // Lecturas estables; ninguna escritura, lock global o cambio de servidor.
        $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $pdo->exec('SET TRANSACTION READ ONLY');
        $pdo->beginTransaction();
        try {
            $result['definitions'] = [];
            $result['logical'] = [];
            foreach ($tables as $table) {
                $name = $table['name'];
                $sql = $pdo->query('SHOW CREATE TABLE '.self::identifier($name))->fetch(PDO::FETCH_NUM)[1];
                $result['definitions']['tables'][$name] = $sql;
                $hashes = [];
                $rows = $pdo->query('SELECT * FROM '.self::identifier($name));
                while (($row = $rows->fetch(PDO::FETCH_NUM)) !== false) {
                    $hash = hash_init('sha256');
                    foreach ($row as $cell) {
                        hash_update($hash, $cell === null ? 'N;' : 'V'.strlen((string) $cell).':'.(string) $cell.';');
                    }
                    $hashes[] = hash_final($hash);
                }
                sort($hashes, SORT_STRING);
                $result['logical'][$name] = ['rows' => count($hashes), 'sha256' => hash('sha256', implode('', $hashes))];
            }
            foreach ($triggers as $trigger) {
                $row = $pdo->query('SHOW CREATE TRIGGER '.self::identifier($trigger['name']))->fetch(PDO::FETCH_ASSOC);
                $result['definitions']['triggers'][$trigger['name']] = $row['SQL Original Statement'];
            }
        } finally {
            $pdo->rollBack();
        }

        return $result;
    }

    /** Lexer de inspección: conserva literales para hashes, nunca los publica. */
    public static function tokens(string $sql): array
    {
        $tokens = [];
        $length = strlen($sql);
        for ($i = 0; $i < $length;) {
            $c = $sql[$i];
            if (ctype_space($c)) {
                $i++;
            } elseif ($c === '#' || (substr($sql, $i, 2) === '--' && ($i + 2 === $length || ctype_space($sql[$i + 2])))) {
                $i = strpos($sql, "\n", $i) ?: $length;
            } elseif (substr($sql, $i, 2) === '/*') {
                $end = strpos($sql, '*/', $i + 2);
                if ($end === false) {
                    throw new RuntimeException('COMENTARIO_INCOMPLETO');
                }
                $comment = substr($sql, $i + 2, $end - $i - 2);
                if (preg_match('/\A(?:M)?!\d{5,6}\s*(.*)\z/s', $comment, $m)) {
                    if (trim($m[1]) !== '\\- enable the sandbox mode') {
                        array_push($tokens, ...self::tokens($m[1]));
                    }
                }
                $i = $end + 2;
            } elseif (in_array($c, ["'", '"', '`'], true)) {
                $start = $i++;
                $closed = false;
                while ($i < $length) {
                    if ($sql[$i] === '\\' && $c !== '`') {
                        $i += 2;
                    } elseif ($sql[$i++] === $c) {
                        if ($i < $length && $sql[$i] === $c) {
                            $i++;
                        } else {
                            $closed = true;
                            break;
                        }
                    }
                }
                if (! $closed) {
                    throw new RuntimeException('LITERAL_INCOMPLETO');
                }
                $tokens[] = substr($sql, $start, $i - $start);
            } elseif (preg_match('/\G(?:0x[0-9a-f]+|[0-9]+(?:\.[0-9]+)?(?:e[+-]?[0-9]+)?|[a-z_][a-z0-9_$]*)/Ai', $sql, $m, 0, $i)) {
                $tokens[] = strtoupper($m[0]);
                $i += strlen($m[0]);
            } else {
                $tokens[] = $c;
                $i++;
            }
        }

        return $tokens;
    }

    public static function verify(string $path, array $before): array
    {
        if (($before['ok'] ?? false) !== true || ! isset($before['definitions'], $before['logical'])) {
            throw new RuntimeException('INVENTARIO_INCOMPLETO');
        }
        if (! is_file($path) || filesize($path) === 0 || filesize($path) > 128 * 1024 * 1024) {
            throw new RuntimeException('TAMANO_NO_ADMITIDO');
        }
        $sql = file_get_contents($path);
        if ($sql === false || ! preg_match('//u', $sql)) {
            throw new RuntimeException('LECTURA_UTF8_FALLIDA');
        }
        $tokens = self::tokens($sql);
        foreach ($tokens as $i => $token) {
            if ($token === '.' && isset($tokens[$i - 1], $tokens[$i + 1])) {
                $qualifier = strtolower(trim($tokens[$i - 1], '`'));
                if (! in_array($qualifier, [self::SCHEMA, 'new', 'old'], true)) {
                    throw new RuntimeException('REFERENCIA_CALIFICADA_NO_ADMITIDA');
                }
            }
            if (in_array($token, ['USE', 'DATABASE', 'DATABASES', 'GRANT', 'REVOKE', 'OUTFILE', 'INFILE', 'GLOBAL', 'SOURCE', 'CONNECT', 'SYSTEM'], true)) {
                throw new RuntimeException('INSTRUCCION_NO_ADMITIDA');
            }
        }
        $normalized = implode("\x1f", $tokens);
        if (count(array_filter($tokens, fn ($t) => $t === 'TRIGGER')) !== count($before['definitions']['triggers'])) {
            throw new RuntimeException('INVENTARIO_TRIGGERS_DIFERENTE');
        }
        $verified = ['tables' => [], 'triggers' => []];
        foreach ($before['definitions'] as $kind => $definitions) {
            foreach ($definitions as $name => $definition) {
                $needle = implode("\x1f", self::tokens($definition));
                if (substr_count($normalized, $needle) !== 1) {
                    throw new RuntimeException('DEFINICION_AUSENTE_DISTINTA_O_DUPLICADA');
                }
                $verified[$kind][] = $name;
            }
        }
        preg_match_all('/^CREATE TABLE `([a-z0-9_]+)`/m', $sql, $created);
        $expected = array_keys($before['definitions']['tables']);
        $actual = $created[1];
        sort($expected);
        sort($actual);
        if ($actual !== $expected) {
            throw new RuntimeException('INVENTARIO_TABLAS_DIFERENTE');
        }
        // El perfil usa un INSERT por fila y nombres de columnas explícitos.
        // No se interpretan valores ni se publican registros del dump.
        $dataNormalized = $normalized;
        foreach ($before['definitions']['triggers'] as $definition) {
            $dataNormalized = str_replace(implode("\x1f", self::tokens($definition)), '', $dataNormalized);
        }
        $dataTokens = explode("\x1f", $dataNormalized);
        $insertCounts = [];
        foreach ($dataTokens as $i => $token) {
            if ($token === 'INSERT' && ($dataTokens[$i + 1] ?? null) === 'INTO') {
                $name = trim($dataTokens[$i + 2] ?? '', '`');
                if (! isset($before['logical'][$name])) {
                    throw new RuntimeException('INSERT_FUERA_DEL_INVENTARIO');
                }
                if ($name === 'kscert_entorno') {
                    $columns = [];
                    $values = [];
                    $j = $i + 3;
                    if (($dataTokens[$j++] ?? '') !== '(') {
                        throw new RuntimeException('MARCADOR_SIN_COLUMNAS');
                    }
                    while (isset($dataTokens[$j]) && $dataTokens[$j] !== ')') {
                        if ($dataTokens[$j] !== ',') {
                            $columns[] = trim($dataTokens[$j], '`');
                        }
                        $j++;
                    }
                    if (($dataTokens[++$j] ?? '') !== 'VALUES' || ($dataTokens[++$j] ?? '') !== '(') {
                        throw new RuntimeException('MARCADOR_SIN_VALORES');
                    }
                    while (isset($dataTokens[++$j]) && $dataTokens[$j] !== ')') {
                        if ($dataTokens[$j] !== ',') {
                            $values[] = $dataTokens[$j];
                        }
                    }
                    if (count($columns) !== count($values)) {
                        throw new RuntimeException('MARCADOR_AMBIGUO');
                    }
                    $marker = array_combine($columns, $values);
                    if (($marker['id'] ?? '') !== '1' || ($marker['entorno_id'] ?? '') !== "'".self::MARKER."'"
                        || ($marker['proposito'] ?? '') !== "'CERTIFICACION_SINTETICA'") {
                        throw new RuntimeException('MARCADOR_DEL_DUMP_DIFERENTE');
                    }
                }
                $insertCounts[$name] = ($insertCounts[$name] ?? 0) + 1;
            }
        }
        foreach ($before['logical'] as $name => $logical) {
            if (($insertCounts[$name] ?? 0) !== $logical['rows']) {
                throw new RuntimeException('RECUENTO_DUMP_DIFERENTE');
            }
        }
        foreach (['migrations', 'kscert_entorno', 'auditorias'] as $required) {
            if (! isset($before['definitions']['tables'][$required])) {
                throw new RuntimeException('TABLA_OBLIGATORIA_AUSENTE');
            }
        }

        // Inspección estructural; NO autoriza ejecutar el SQL ni acredita restauración.
        return ['ok' => true, 'sha256' => hash_file('sha256', $path), 'bytes' => filesize($path),
            'objects' => $verified, 'rows' => array_sum(array_column($before['logical'], 'rows')),
            'restoration' => 'PENDIENTE', 'sql_execution_authorized' => false];
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    ini_set('display_errors', '0');
    ini_set('log_errors', '0');
    ini_set('zend.exception_ignore_args', '1');
    try {
        $input = json_decode(stream_get_contents(STDIN), true, 32, JSON_THROW_ON_ERROR);
        $result = match ($input['mode'] ?? '') {
            'preflight', 'snapshot' => RespaldoCertificacion::inventory($input['password'], $input['mode'] === 'snapshot', $input['evidence'] ?? null, $input['evidence_sha256'] ?? null, $input['expected_state'] ?? 'A', $input['expected_roles'] ?? null),
            'verify' => RespaldoCertificacion::verify($input['dump'], json_decode(file_get_contents($input['inventory']), true, 64, JSON_THROW_ON_ERROR)),
            default => throw new RuntimeException('MODO_NO_ADMITIDO'),
        };
        unset($input);
        echo json_encode($result, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        exit($result['ok'] ? 0 : 20);
    } catch (Throwable $e) {
        echo json_encode(['ok' => false, 'error' => $e instanceof PDOException ? 'LECTURA_MARIADB_FALLIDA' : 'VERIFICACION_BLOQUEADA',
            'sqlstate' => $e instanceof PDOException ? $e->getCode() : null]);
        exit(21);
    }
}
