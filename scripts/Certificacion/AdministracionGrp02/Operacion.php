<?php

declare(strict_types=1);

namespace Certificacion\Grp02;

use Illuminate\Database\QueryException;
use PDO;
use RespaldoCertificacion;
use RuntimeException;
use Throwable;

final class Operacion
{
    public static function archivos(): array
    {
        return [
            'scripts/Certificacion/AdministracionGrp02/Nucleo.php',
            'scripts/Certificacion/AdministracionGrp02/Operacion.php',
            'scripts/Certificacion/AdministracionGrp02/ejecutar.php',
            'scripts/Certificacion/Preparar-IdentidadesGrp02.ps1',
            'scripts/Certificacion/Respaldo.Common.ps1',
            'scripts/Certificacion/RespaldoCertificacion.php',
            'app/Models/Role.php', 'app/Enums/RoleEnum.php',
            'app/Services/RolesPermisos/ConciliarIdentidadRolesService.php',
            'app/Services/RolesPermisos/NormalizarDenominacionRol.php',
            'app/Services/RolesPermisos/EstadoGestionRoles.php',
            'database/migrations/'.Nucleo::MIGRATION.'.php', 'composer.lock', 'vendor/composer/installed.json',
        ];
    }

    public static function plan(): array
    {
        $files = [];
        foreach (self::archivos() as $file) {
            $files[$file] = hash_file('sha256', Nucleo::root().'/'.$file);
        }
        $evidence = [];
        foreach ([Nucleo::PACKAGE.'/inventario-antes.json', Nucleo::PACKAGE.'/manifiesto.json',
            Nucleo::RECOVERY.'/resultado.json', Nucleo::RECOVERY.'/comparacion.json', Nucleo::RECOVERY.'/importacion.json'] as $file) {
            $evidence[$file] = hash_file('sha256', $file);
        }

        return ['format' => 1, 'destination' => '127.0.0.1:3307/kinesiosoftcert',
            'marker' => RespaldoCertificacion::MARKER, 'migration' => Nucleo::MIGRATION,
            'files' => $files, 'evidence' => $evidence, 'ddl' => Nucleo::ddl()];
    }

    public static function verificarPlan(array $plan): array
    {
        Nucleo::exigir($plan === self::plan(), 'PLAN_O_FUENTES_MODIFICADOS');
        $dump = Nucleo::PACKAGE.'/kinesiosoftcert.sql';
        Nucleo::exigir(filesize($dump) === 134037 && hash_file('sha256', $dump) === Nucleo::DUMP_HASH, 'RESPALDO_MODIFICADO');
        $recovery = Nucleo::json(Nucleo::RECOVERY.'/resultado.json');
        Nucleo::exigir($recovery['ok'] === true && $recovery['classification'] === 'RECUPERACION_VERIFICADA'
            && $recovery['tables'] === 65 && $recovery['rows'] === 186 && $recovery['original_backup_unchanged'] === true, 'RECUPERACION_NO_ACREDITADA');
        $base = Nucleo::json(Nucleo::PACKAGE.'/inventario-antes.json');
        $verified = RespaldoCertificacion::verify($dump, $base);
        Nucleo::exigir($verified['ok'] === true, 'RESPALDO_NO_VERIFICADO');

        return $base;
    }

    public static function pdo(string $user, string $password, array $base): array
    {
        Nucleo::exigir(in_array($user, ['kscertmig', 'kscertrun'], true) && $password !== '', 'CREDENCIAL_NO_ADMITIDA');
        $pdo = new PDO('mysql:host=127.0.0.1;port=3307;dbname=kinesiosoftcert;charset=utf8mb4', $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false, PDO::ATTR_TIMEOUT => 5, PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
        ]);
        $id = $pdo->query('SELECT DATABASE() db, @@port port, VERSION() version, CURRENT_USER() account, CURRENT_ROLE() active_role, @@datadir datadir, @@foreign_key_checks fk, @@check_constraint_checks checks, @@session.time_zone timezone, @@session.tx_isolation isolation_level')->fetch(PDO::FETCH_ASSOC);
        self::validarIdentidad($id, $user, $base, $pdo->getAttribute(PDO::ATTR_CONNECTION_STATUS));
        $marker = $pdo->query('SELECT id, entorno_id, proposito FROM kinesiosoftcert.kscert_entorno')->fetchAll(PDO::FETCH_ASSOC);
        Nucleo::exigir($marker === $base['marker'], 'MARCADOR_DIFERENTE');
        $storage = $pdo->query('SELECT @@innodb_page_size page_size, @@innodb_default_row_format row_format, @@character_set_database charset, @@collation_database collation, @@sql_mode sql_mode, @@innodb_strict_mode strict_mode, @@explicit_defaults_for_timestamp explicit_timestamp')->fetch(PDO::FETCH_ASSOC);
        Nucleo::exigir((int) $storage['page_size'] === 16384 && strtolower($storage['row_format']) === 'dynamic'
            && $storage['charset'] === 'utf8mb4' && $storage['collation'] === 'utf8mb4_unicode_ci'
            && (int) $storage['strict_mode'] === 1 && (int) $storage['explicit_timestamp'] === 1
            && preg_match('/(?:^|,)STRICT_(?:TRANS|ALL)_TABLES(?:,|$)/', $storage['sql_mode']) === 1, 'PERFIL_INNODB_O_COLLATION_INCOMPATIBLE');
        $grants = array_map(fn ($g) => preg_replace('/\s+IDENTIFIED\s+.*$/i', ' [AUTENTICACION OMITIDA]', $g), $pdo->query('SHOW GRANTS FOR CURRENT_USER()')->fetchAll(PDO::FETCH_COLUMN));
        self::validarPrivilegios($grants, $user, $base);
        // Sólo límites de esta sesión; nunca parámetros globales ni desactivar restricciones.
        $pdo->exec('SET SESSION lock_wait_timeout=10');
        $pdo->exec('SET SESSION innodb_lock_wait_timeout=10');
        Nucleo::exigir((int) $pdo->query("SELECT COUNT(*) FROM information_schema.PROCESSLIST WHERE DB='kinesiosoftcert' AND ID<>CONNECTION_ID() AND INFO REGEXP '^[[:space:]]*(ALTER|CREATE|DROP|RENAME|TRUNCATE)' ")->fetchColumn() === 0, 'DDL_CONCURRENTE_VISIBLE');

        return [$pdo, ['identity' => $id, 'storage' => $storage, 'grants' => $grants, 'marker' => $marker]];
    }

    public static function validarIdentidad(array $id, string $user, array $base, string $transport): void
    {
        Nucleo::exigir(in_array($user, ['kscertmig', 'kscertrun'], true)
            && $id['db'] === 'kinesiosoftcert' && (int) $id['port'] === 3307 && $id['version'] === '10.11.19-MariaDB'
            && $id['account'] === $user.'@127.0.0.1' && $id['active_role'] === null
            && $id['datadir'] === $base['identity']['datadir'] && (int) $id['fk'] === 1 && (int) $id['checks'] === 1
            && $id['timezone'] === 'SYSTEM' && $id['isolation_level'] === 'REPEATABLE-READ'
            && $transport === '127.0.0.1 via TCP/IP', 'IDENTIDAD_EFECTIVA_NO_ADMITIDA');
    }

    public static function validarPrivilegios(array $grants, string $user, array $base): void
    {
        Nucleo::exigir(in_array($user, ['kscertmig', 'kscertrun'], true), 'USUARIO_NO_ADMITIDO');
        $expected = $base['grants'];
        if ($user === 'kscertrun') {
            $expected = ['GRANT USAGE ON *.* TO `kscertrun`@`127.0.0.1` [AUTENTICACION OMITIDA]',
                'GRANT SELECT, INSERT, UPDATE, DELETE ON `kinesiosoftcert`.* TO `kscertrun`@`127.0.0.1`'];
        }
        sort($grants);
        sort($expected);
        Nucleo::exigir($grants === $expected, 'PRIVILEGIOS_DIFERENTES');
    }

    public static function nombre(string $name): string
    {
        Nucleo::exigir(preg_match('/\A[a-z0-9_]+\z/D', $name) === 1, 'IDENTIFICADOR_INVALIDO');

        return '`kinesiosoftcert`.`'.$name.'`';
    }

    public static function inventario(PDO $pdo, bool $readTriggers = true): array
    {
        $tables = $pdo->query("SELECT TABLE_NAME name, TABLE_TYPE type, ENGINE engine FROM information_schema.TABLES WHERE TABLE_SCHEMA='kinesiosoftcert' ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_ASSOC);
        $out = ['definitions' => ['tables' => [], 'triggers' => []], 'logical' => [], 'tables' => $tables];
        foreach ($tables as $table) {
            Nucleo::exigir($table['type'] === 'BASE TABLE' && $table['engine'] === 'InnoDB', 'VISTA_O_MOTOR_NO_ADMITIDO');
            $name = $table['name'];
            $out['definitions']['tables'][$name] = $pdo->query('SHOW CREATE TABLE '.self::nombre($name))->fetch(PDO::FETCH_NUM)[1];
            $out['logical'][$name] = Nucleo::huella($pdo->query('SELECT * FROM '.self::nombre($name))->fetchAll(PDO::FETCH_NUM));
        }
        // kscertrun no tiene TRIGGER. Su perfil no se amplía para leer definidores.
        $triggers = $readTriggers ? $pdo->query("SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA='kinesiosoftcert' ORDER BY TRIGGER_NAME")->fetchAll(PDO::FETCH_COLUMN) : [];
        foreach ($triggers as $trigger) {
            $out['definitions']['triggers'][$trigger] = $pdo->query('SHOW CREATE TRIGGER '.self::nombre($trigger))->fetch(PDO::FETCH_ASSOC)['SQL Original Statement'];
        }
        $out['migrations'] = $pdo->query('SELECT migration, batch FROM kinesiosoftcert.migrations ORDER BY migration')->fetchAll(PDO::FETCH_ASSOC);
        $out['roles'] = $pdo->query('SELECT * FROM kinesiosoftcert.roles ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);

        return $out;
    }

    public static function compararInicial(array $base, array $actual): void
    {
        Nucleo::exigir(count($actual['tables']) === 65 && count($actual['migrations']) === 62
            && $base['definitions'] === $actual['definitions'] && $base['logical'] === $actual['logical']
            && $base['migrations'] === $actual['migrations'], 'BASELINE_PROTEGIDO_DIFERENTE');
        Nucleo::exigir(! array_intersect(Nucleo::NEW_TABLES, array_keys($actual['logical']))
            && ! str_contains($actual['definitions']['tables']['roles'], '`canonical_code`')
            && ! str_contains($actual['definitions']['tables']['roles'], '`deleted_at`'), 'ESTRUCTURA_PARCIAL');
    }

    public static function sinContador(string $ddl): string
    {
        return preg_replace('/ AUTO_INCREMENT=\d+/', '', $ddl);
    }

    /** B: diferencias estructurales acotadas, nunca se infiere éxito del número de tablas. */
    public static function estructura(PDO $pdo, array $base, array $actual): void
    {
        $names = array_merge(array_keys($base['logical']), Nucleo::NEW_TABLES);
        sort($names);
        Nucleo::exigir(array_keys($actual['logical']) === $names && $actual['definitions']['triggers'] === $base['definitions']['triggers'], 'OBJETOS_INESPERADOS');
        foreach ($base['definitions']['tables'] as $name => $ddl) {
            if ($name !== 'roles') {
                Nucleo::exigir(self::sinContador($actual['definitions']['tables'][$name]) === self::sinContador($ddl), 'DDL_HISTORICO_MODIFICADO:'.$name);
            }
        }
        $before = explode("\n", self::sinContador($base['definitions']['tables']['roles']));
        $after = explode("\n", self::sinContador($actual['definitions']['tables']['roles']));
        $before = array_map(fn ($line) => rtrim(str_replace('`name` varchar(255) NOT NULL', '`name` varchar(255) COLLATE utf8mb4_bin NOT NULL', $line), ','), $before);
        $after = array_map(fn ($line) => rtrim(str_replace(' CHARACTER SET utf8mb4 COLLATE utf8mb4_bin', ' COLLATE utf8mb4_bin', $line), ','), $after);
        array_push($before, '  `canonical_code` varchar(32) DEFAULT NULL', '  `deleted_at` timestamp NULL DEFAULT NULL', '  UNIQUE KEY `roles_canonical_code_unique` (`canonical_code`)');
        sort($before);
        sort($after);
        Nucleo::exigir($before === $after, 'ALTER_ROLES_NO_ES_EL_PREVISTO');
        $expected = [
            'role_name_reservations' => ['id' => 'bigint(20) unsigned', 'role_id' => 'bigint(20) unsigned', 'denomination' => 'varchar(255)',
                'normalized_key' => 'varbinary(1600)', 'normalizer_version' => 'smallint(5) unsigned', 'registered_at' => 'timestamp'],
            'role_module_state' => ['id' => 'int(11)', 'phase' => 'varchar(40)', 'revision' => 'bigint(20)'],
            'role_operation_receipts' => ['id' => 'char(36)', 'actor_user_id' => 'bigint(20) unsigned', 'operation' => 'varchar(40)',
                'request_fingerprint' => 'char(64)', 'result' => 'longtext', 'auditoria_id' => 'bigint(20) unsigned', 'created_at' => 'timestamp'],
        ];
        $stmt = $pdo->prepare("SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLLATION_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='kinesiosoftcert' AND TABLE_NAME=? ORDER BY ORDINAL_POSITION");
        foreach ($expected as $name => $columns) {
            $stmt->execute([$name]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            Nucleo::exigir(array_column($rows, 'COLUMN_NAME') === array_keys($columns)
                && array_column($rows, 'COLUMN_TYPE') === array_values($columns)
                && array_unique(array_column($rows, 'IS_NULLABLE')) === ['NO'], 'COLUMNAS_NUEVAS_INCOMPATIBLES');
            foreach ($rows as $column) {
                $text = preg_match('/^(?:var)?char|^longtext/', $column['COLUMN_TYPE']);
                $collation = $text ? ($column['COLUMN_NAME'] === 'result' ? 'utf8mb4_bin' : 'utf8mb4_unicode_ci') : null;
                Nucleo::exigir($column['COLLATION_NAME'] === $collation, 'COLLATION_NUEVA_INCOMPATIBLE');
            }
            Nucleo::exigir(str_contains($actual['definitions']['tables'][$name], 'ENGINE=InnoDB'), 'NUEVA_TABLA_NO_INNODB');
        }
        $r = strtolower($actual['definitions']['tables']['role_name_reservations']);
        foreach (['`normalized_key` varbinary(1600) not null', 'unique key `role_name_reservations_normalized_key_unique` (`normalized_key`)',
            'foreign key (`role_id`) references `roles` (`id`)', '`role_id` bigint(20) unsigned not null', '`normalizer_version` smallint(5) unsigned not null'] as $fragment) {
            Nucleo::exigir(str_contains($r, $fragment), 'RESERVAS_ESTRUCTURA_INCOMPATIBLE');
        }
        $fks = $pdo->query("SELECT TABLE_NAME, REFERENCED_TABLE_NAME, DELETE_RULE, UPDATE_RULE FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA='kinesiosoftcert' AND TABLE_NAME IN ('role_name_reservations','role_operation_receipts') ORDER BY TABLE_NAME, CONSTRAINT_NAME")->fetchAll(PDO::FETCH_ASSOC);
        Nucleo::exigir(count($fks) === 3 && array_column($fks, 'REFERENCED_TABLE_NAME') === ['roles', 'users', 'auditorias'], 'FK_NUEVAS_INCOMPATIBLES');
        foreach ($fks as $fk) {
            Nucleo::exigir($fk['DELETE_RULE'] === 'RESTRICT' && $fk['UPDATE_RULE'] === 'RESTRICT', 'FK_SIN_RESTRICT');
        }
        $s = strtolower($actual['definitions']['tables']['role_module_state']);
        Nucleo::exigir(str_contains($s, 'primary key (`id`)') && str_contains($s, 'check (`id` = 1)') && str_contains($s, 'check (`revision` >= 0)'), 'CHECK_COORDINADOR_INCOMPATIBLE');
        $receipt = strtolower($actual['definitions']['tables']['role_operation_receipts']);
        Nucleo::exigir(str_contains($receipt, 'primary key (`id`)') && str_contains($receipt, 'json_valid(`result`)'), 'COMPROBANTES_ESTRUCTURA_INCOMPATIBLE');
        $indexes = $pdo->query("SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, COLUMN_NAME, SUB_PART FROM information_schema.STATISTICS WHERE TABLE_SCHEMA='kinesiosoftcert' AND TABLE_NAME IN ('role_module_state','role_name_reservations','role_operation_receipts') ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX")->fetchAll(PDO::FETCH_ASSOC);
        $expectedIndexes = [
            ['role_module_state', 'PRIMARY', 0, 'id', null],
            ['role_name_reservations', 'PRIMARY', 0, 'id', null],
            ['role_name_reservations', 'role_name_reservations_normalized_key_unique', 0, 'normalized_key', null],
            ['role_name_reservations', 'role_name_reservations_role_id_foreign', 1, 'role_id', null],
            ['role_operation_receipts', 'PRIMARY', 0, 'id', null],
            ['role_operation_receipts', 'role_operation_receipts_actor_user_id_foreign', 1, 'actor_user_id', null],
            ['role_operation_receipts', 'role_operation_receipts_auditoria_id_foreign', 1, 'auditoria_id', null],
        ];
        Nucleo::exigir(array_map('array_values', $indexes) === $expectedIndexes, 'INDICES_NUEVOS_INCOMPATIBLES');
    }

    public static function conservar(PDO $pdo, array $base, array $actual, int $batch, bool $final): void
    {
        $oldMigrations = array_values(array_filter($actual['migrations'], fn ($m) => $m['migration'] !== Nucleo::MIGRATION));
        $new = array_values(array_filter($actual['migrations'], fn ($m) => $m['migration'] === Nucleo::MIGRATION));
        Nucleo::exigir($oldMigrations === $base['migrations'] && $new === [['migration' => Nucleo::MIGRATION, 'batch' => $batch]], 'MIGRACIONES_MODIFICADAS');
        foreach ($base['logical'] as $name => $hash) {
            if (! in_array($name, ['roles', 'migrations'], true)) {
                Nucleo::exigir($actual['logical'][$name] === $hash, 'DATOS_HISTORICOS_MODIFICADOS:'.$name);
            }
        }
        $oldRoles = $pdo->query('SELECT id, name, guard_name, created_at, updated_at FROM kinesiosoftcert.roles WHERE id=10')->fetchAll(PDO::FETCH_NUM);
        Nucleo::exigir(Nucleo::huella($oldRoles) === $base['logical']['roles'], 'ROL_10_MODIFICADO');
        if (! $final) {
            Nucleo::exigir(count($actual['roles']) === 1 && $actual['roles'][0]['canonical_code'] === null
                && $actual['roles'][0]['deleted_at'] === null, 'ROL_10_ALTERADO_DURANTE_DDL');
            foreach (Nucleo::NEW_TABLES as $name) {
                Nucleo::exigir($actual['logical'][$name]['rows'] === 0, 'DATOS_INESPERADOS_TRAS_DDL');
            }
        }
    }

    public static function ejecutar(array $input, callable $record): array
    {
        $phase = 'A';
        $ddlStarted = false;
        $ddlApplied = false;
        $committed = false;
        $run = null;
        $beforeDml = null;
        try {
            $planPath = __DIR__.'/plan.json';
            Nucleo::exigir(($input['authorization'] ?? '') === 'APLICAR-GRP02-kinesiosoftcert'
                && ($input['quiet_window'] ?? false) === true && ($input['history_reviewed'] ?? false) === true
                && ($input['plan_sha256'] ?? '') === hash_file('sha256', $planPath), 'AUTORIZACION_O_PLAN_AUSENTE');
            $plan = Nucleo::json($planPath);
            $base = self::verificarPlan($plan); // Sin credenciales ni conexiones antes de esto.
            $evidencePath = $input['administrative_evidence'] ?? '';
            Nucleo::exigir(is_file($evidencePath) && hash_file('sha256', $evidencePath) === ($input['evidence_sha256'] ?? ''), 'EVIDENCIA_ADMINISTRATIVA_MODIFICADA');
            $fresh = Nucleo::json($evidencePath);
            $observed = strtotime($fresh['observation_time_utc'] ?? '');
            Nucleo::exigir(($fresh['scope'] ?? '') === 'GRP02_PREPARACION_IDENTIDADES_UNICA_EJECUCION'
                && ($fresh['evidence_id'] ?? '') !== ($base['administrative_evidence']['evidence_id'] ?? '')
                && $observed !== false && $observed <= time() + 60 && time() - $observed <= 7200,
                'CONSTATACION_GRP02_ACTUAL_REQUERIDA');
            // Reutilización sólo de la lectura certificada: exige constatación vigente, no renueva la antigua.
            $before = RespaldoCertificacion::inventory($input['mig_password'], true, $fresh, $input['evidence_sha256']);
            Nucleo::exigir($before['ok'] === true, 'PREFLIGHT_INVENTARIO_RECHAZADO');
            self::compararInicial($base, $before);
            [$migPdo, $migIdentity] = self::pdo('kscertmig', $input['mig_password'], $base);
            [$runPdo, $runIdentity] = self::pdo('kscertrun', $input['run_password'], $base);
            $input['mig_password'] = $input['run_password'] = null;
            self::compararInicial($base, self::inventario($migPdo));
            Nucleo::exigir((int) $migPdo->query("SELECT GET_LOCK('kinesiosoftcert:grp02:administracion',0)")->fetchColumn() === 1, 'OTRO_EJECUTOR_ADMINISTRATIVO');
            $record('A', ['preflight' => 'PASS', 'accounts' => [$migIdentity, $runIdentity], 'tables' => 65, 'rows' => 186,
                'backup_sha256' => Nucleo::DUMP_HASH, 'administrative_evidence_sha256' => $input['evidence_sha256'],
                'logical' => $before['logical'], 'schema_sha256' => hash('sha256', json_encode($before['definitions'], JSON_THROW_ON_ERROR))]);
            $batch = max(array_column($base['migrations'], 'batch')) + 1;
            $ddlPolicy = new Politica('ddl', $plan['ddl'], $batch);
            $mig = new Conexion($migPdo, $ddlPolicy);
            Nucleo::contexto($mig);
            $phase = 'B';
            $record('B-inicio', ['warning' => 'DDL con commits implicitos; sin rollback global']);
            $ddlStarted = true;
            Nucleo::migration()->up();
            Nucleo::exigir($ddlPolicy->ddlPosition === 11, 'DDL_INCOMPLETO');
            self::estructura($migPdo, $base, self::inventario($migPdo));
            $mig->table('migrations')->insert(['migration' => Nucleo::MIGRATION, 'batch' => $batch]);
            $ddlApplied = true;
            $afterDdl = self::inventario($migPdo);
            self::estructura($migPdo, $base, $afterDdl);
            self::conservar($migPdo, $base, $afterDdl, $batch, false);
            $record('B', ['result' => 'PASS', 'ddl_statements' => 11, 'tables' => 68, 'migrations' => 63]);
            $policy = new Politica('dml');
            $run = new Conexion($runPdo, $policy);
            Nucleo::contexto($run);
            $beforeDml = self::inventario($runPdo, false);
            $comparisonDdl = $afterDdl;
            $comparisonDdl['definitions']['triggers'] = [];
            Nucleo::exigir($beforeDml === $comparisonDdl, 'CAMBIO_ENTRE_FASES');
            $phase = 'C';
            $result = Nucleo::identidades($run, $policy, function () use ($runPdo, $base, $afterDdl, $batch): void {
                $actual = self::inventario($runPdo, false);
                self::conservar($runPdo, $base, $actual, $batch, true);
                foreach ($afterDdl['definitions']['tables'] as $name => $ddl) {
                    Nucleo::exigir(self::sinContador($actual['definitions']['tables'][$name]) === self::sinContador($ddl), 'ESQUEMA_CAMBIADO_EN_DML');
                }
            }, function (string $point) use (&$phase, $record): void {
                $phase = str_starts_with($point, 'identidad:') ? 'C' : (str_starts_with($point, 'verificacion') ? 'E' : 'D');
                $record('paso-'.$point, ['transaction' => 'ABIERTA_SIN_COMMIT']);
            });
            $committed = true;
            $phase = 'E';
            // Conexión de lectura distinta de la transacción que confirmó: visibilidad persistente.
            $after = self::inventario($migPdo);
            self::estructura($migPdo, $base, $after);
            self::conservar($migPdo, $base, $after, $batch, true);
            Nucleo::contexto($mig);
            Nucleo::comprobarEstado(Nucleo::estado($mig), $result['ids']);
            Nucleo::exigir(array_sum(array_column($after['logical'], 'rows')) === 196, 'RECUENTO_FINAL_INCOMPATIBLE');
            $record('E', ['result' => 'PASS', 'tables' => 68, 'rows' => 196, 'migrations' => 63,
                'logical' => $after['logical'], 'schema_sha256' => hash('sha256', json_encode($after['definitions'], JSON_THROW_ON_ERROR)),
                'auto_increment' => 'Puede avanzar; no se revierte', 'conciliation' => $result]);

            return ['ok' => true, 'classification' => 'MIGRACION_E_IDENTIDADES_PREPARADAS', 'phase' => 'E', 'committed' => true];
        } catch (Throwable $e) {
            $integrity = 'NO_COMPROBADA';
            if ($run !== null && $beforeDml !== null) {
                try {
                    $now = self::inventario($run->getPdo(), false);
                    $integrity = $now['logical'] === $beforeDml['logical'] ? 'DML_REVERTIDO_SIN_CAMBIOS_LOGICOS' : 'DIFERENCIAS_O_COMMIT_INCIERTO';
                } catch (Throwable) {
                    $integrity = 'LECTURA_POSTERIOR_FALLIDA';
                }
            }
            // No SQL, bindings, datos ni mensajes PDO (pueden contener secretos).
            $reason = $e instanceof RuntimeException && preg_match('/\A[A-Z_0-9:]+\z/D', $e->getMessage()) ? $e->getMessage() : 'ERROR_INTERNO_REVISAR_PUNTO_Y_FUENTES';
            $result = ['ok' => false, 'phase' => $phase, 'reason' => $reason, 'exception' => get_class($e),
                'ddl_started' => $ddlStarted, 'migration_recorded' => $ddlApplied, 'dml_commit_returned' => $committed,
                'state' => ! $ddlStarted ? 'SIN_DDL' : (! $ddlApplied ? 'DDL_PARCIAL_O_REGISTRO_INCIERTO' : 'MIGRACION_APLICADA'),
                'dml_integrity' => $integrity, 'retry' => false, 'repair' => false];
            $cause = $e instanceof QueryException ? $e->getPrevious() : $e;
            if ($cause instanceof \PDOException) {
                $result['sqlstate'] = $cause->errorInfo[0] ?? $cause->getCode();
                $result['native_error'] = $cause->errorInfo[1] ?? null;
            }
            $result['ddl_statements_accepted'] = isset($ddlPolicy) ? $ddlPolicy->ddlPosition : 0;
            if (isset($migPdo)) {
                try {
                    $observed = self::inventario($migPdo);
                    $result['observed'] = ['tables' => count($observed['tables']), 'migrations' => count($observed['migrations']),
                        'logical' => $observed['logical'], 'schema_sha256' => hash('sha256', json_encode($observed['definitions'], JSON_THROW_ON_ERROR))];
                } catch (Throwable) {
                    $result['observed'] = 'LECTURA_FINAL_INCIERTA';
                }
            }
            $record('fallo', $result);

            return $result;
        }
    }
}
