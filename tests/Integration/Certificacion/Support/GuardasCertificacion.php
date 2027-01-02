<?php

namespace Tests\Integration\Certificacion\Support;

use App\Services\RolesPermisos\NormalizarDenominacionRol;
use RuntimeException;

final class GuardasCertificacion
{
    public const ESQUEMA = 'kinesiosoftcert';

    public const CUENTA = 'kscertrun';

    public const ENTORNO_ID = 'ad8ba66e-4dd6-45c4-9aa5-aa1861dc6929';

    public const TABLAS_ESCRIBIBLES = [
        'users', 'roles', 'permissions', 'model_has_roles',
        'model_has_permissions', 'role_has_permissions', 'auditorias',
    ];

    /** Proyección exacta de MySqlGrammar::compileColumns en Laravel 12.55.1. */
    private const FORMATO_COLUMNAS = 'select column_name as `name`, data_type as `type_name`, column_type as `type`, '
        .'collation_name as `collation`, is_nullable as `nullable`, '
        .'column_default as `default`, column_comment as `comment`, '
        .'generation_expression as `expression`, extra as `extra` '
        .'from information_schema.columns where table_schema = %s and table_name = %s '
        .'order by ordinal_position asc';

    private const TABLAS_INTROSPECCION = ['roles', 'permissions'];

    /** Existencia consultada por el dominio; no permite inventarios de otros objetos. */
    private const TABLAS_EXISTENCIA = ['role_module_state', 'role_name_reservations'];

    private const FORMATO_EXISTENCIA = 'select exists (select 1 from information_schema.tables where '
        ."table_schema = %s and table_name = %s and table_type in ('BASE TABLE', 'SYSTEM VERSIONED')) as `exists`";

    /** No ampliar schema(): sólo adaptar las plantillas verificadas del ORM a valores explícitos. */
    public static function prepararColumnas(string $sql, array $bindings): array
    {
        if ($bindings === []) {
            foreach (self::TABLAS_EXISTENCIA as $tabla) {
                foreach (['schema()', "'".self::ESQUEMA."'"] as $esquema) {
                    if ($sql === sprintf(self::FORMATO_EXISTENCIA, $esquema, "'$tabla'")) {
                        return [sprintf(self::FORMATO_EXISTENCIA, '?', '?'), [self::ESQUEMA, $tabla]];
                    }
                }
            }
            foreach (self::TABLAS_INTROSPECCION as $tabla) {
                foreach (['schema()', "'".self::ESQUEMA."'"] as $esquema) {
                    if ($sql === sprintf(self::FORMATO_COLUMNAS, $esquema, "'$tabla'")) {
                        return [sprintf(self::FORMATO_COLUMNAS, '?', '?'), [self::ESQUEMA, $tabla]];
                    }
                }
            }
        }

        return [$sql, $bindings];
    }

    /** Validación pura: no carga Laravel ni abre una conexión. */
    public static function configuracion(string $entorno, bool $cacheada, string $predeterminada, array $conexiones): void
    {
        $c = $conexiones['cert'] ?? [];
        if ($entorno !== 'testing' || $cacheada || $predeterminada !== 'cert'
            || array_keys($conexiones) !== ['cert']
            || ($c['driver'] ?? null) !== 'mysql'
            || ($c['host'] ?? null) !== '127.0.0.1'
            || (string) ($c['port'] ?? '') !== '3307'
            || ($c['database'] ?? null) !== self::ESQUEMA
            || ($c['username'] ?? null) !== self::CUENTA
            || ! is_string($c['password'] ?? null) || $c['password'] === ''
            || ($c['engine'] ?? null) !== 'InnoDB'
            || ($c['prefix'] ?? '') !== ''
            || ! empty($c['url']) || ! empty($c['unix_socket'])
            || ! empty($c['read']) || ! empty($c['write'])) {
            throw new RuntimeException('Certificación bloqueada: configuración de conexión no autorizada.');
        }
    }

    public static function identidad(array $s, array $marcadores, string $transporte): void
    {
        if (($s['db'] ?? null) !== self::ESQUEMA
            || (int) ($s['port'] ?? 0) !== 3307
            || ($s['version'] ?? null) !== '10.11.19-MariaDB'
            || ($s['cuenta'] ?? null) !== self::CUENTA.'@127.0.0.1'
            || ! preg_match('/\Akscertrun@(localhost|127\.0\.0\.1)\z/D', $s['login'] ?? '')
            || ! array_key_exists('rol', $s) || $s['rol'] !== null
            || ($s['aislamiento'] ?? null) !== 'REPEATABLE-READ'
            || ($s['motor'] ?? null) !== 'InnoDB'
            || (int) ($s['fk'] ?? 0) !== 1 || (int) ($s['checks'] ?? 0) !== 1
            || (int) ($s['autocommit'] ?? 0) !== 1
            || $transporte !== '127.0.0.1 via TCP/IP'
            || count($marcadores) !== 1
            || (int) ($marcadores[0]['id'] ?? 0) !== 1
            || ($marcadores[0]['entorno_id'] ?? null) !== self::ENTORNO_ID
            || ($marcadores[0]['proposito'] ?? null) !== 'CERTIFICACION_SINTETICA') {
            throw new RuntimeException('Certificación bloqueada: identidad efectiva no verificada.');
        }
    }

    /** No devuelve ni incorpora a excepciones el material de autenticación de SHOW GRANTS. */
    public static function privilegios(array $grants): void
    {
        $esperados = ['*.*' => ['USAGE'], '`kinesiosoftcert`.*' => ['DELETE', 'INSERT', 'SELECT', 'UPDATE']];
        $actuales = [];
        foreach ($grants as $grant) {
            if (! is_string($grant) || str_contains(strtoupper($grant), 'WITH GRANT OPTION')
                || ! preg_match('/\AGRANT ([A-Z, ]+) ON (\S+) TO /D', $grant, $m)
                || isset($actuales[$m[2]])) {
                throw new RuntimeException('Certificación bloqueada: concesiones inesperadas.');
            }
            $privilegios = explode(', ', $m[1]);
            sort($privilegios);
            $actuales[$m[2]] = $privilegios;
        }
        ksort($actuales);
        ksort($esperados);
        if ($actuales !== $esperados) {
            throw new RuntimeException('Certificación bloqueada: privilegios fuera del perfil DML auditado.');
        }
    }

    /** Lista conservadora para pruebas ordinarias, no un intérprete de SQL arbitrario. */
    public static function sql(string $sql, bool $enTransaccion, array $bindings = [], ?RegistroFixtures $registro = null): void
    {
        if (preg_match('/;|--|#|\/\*|\bkinesiosoft_db\b|\b(?:mysql|performance_schema|sys)\s*\.|\b(?:outfile|dumpfile|load_file|get_lock|release_lock|sleep|benchmark)\b/i', $sql)) {
            throw new RuntimeException('Certificación bloqueada: SQL fuera del perfil ordinario.');
        }
        if (preg_match('/\binformation_schema\b/i', $sql)) {
            if ($sql === sprintf(self::FORMATO_EXISTENCIA, '?', '?')
                && array_is_list($bindings) && count($bindings) === 2
                && $bindings[0] === self::ESQUEMA
                && in_array($bindings[1], self::TABLAS_EXISTENCIA, true)) {
                return;
            }
            if ($sql === sprintf(self::FORMATO_COLUMNAS, '?', '?')
                && array_is_list($bindings) && count($bindings) === 2
                && $bindings[0] === self::ESQUEMA
                && in_array($bindings[1], self::TABLAS_INTROSPECCION, true)) {
                return;
            }
            throw new RuntimeException('Certificación bloqueada: SQL fuera del perfil ordinario.');
        }
        preg_match_all('/\b(?:from|join|into|update)\s+((?:`?[a-zA-Z0-9_]+`?\s*\.\s*)?`?[a-zA-Z0-9_]+`?)/i', $sql, $referencias);
        foreach ($referencias[1] as $referencia) {
            $partes = preg_split('/\s*\.\s*/', str_replace('`', '', $referencia));
            if (count($partes) > 1 && (count($partes) !== 2 || $partes[0] !== self::ESQUEMA)) {
                throw new RuntimeException('Certificación bloqueada: referencia a otra conexión o esquema.');
            }
        }
        if (preg_match('/\A\s*select\b/i', $sql) && ! preg_match('/\binto\b/i', $sql)) {
            $lecturas = [...self::TABLAS_ESCRIBIBLES, 'role_name_reservations', 'role_module_state', 'role_operation_receipts', ...($registro?->tablasSql() ?? [])];
            foreach ($referencias[1] as $referencia) {
                $partes = preg_split('/\s*\.\s*/', str_replace(chr(96), '', $referencia));
                if (! in_array(end($partes), $lecturas, true)) {
                    throw new RuntimeException('Certificación: lectura fuera de las tablas revisadas.');
                }
            }
            if (str_contains($sql, '@') || str_contains($sql, ':=')) {
                throw new RuntimeException('Certificación: efectos de sesión fuera del perfil.');
            }

            return;
        }
        if (preg_match('/\b(?:role_name_reservations|role_operation_receipts|role_module_state)\b/i', $sql)) {
            self::escrituraGrp02($sql, $enTransaccion, $bindings);

            return;
        }
        if (! $enTransaccion
            || ! preg_match('/\A\s*(insert\s+into|update|delete\s+from)\s+`?([a-z_]+)`?\s*(?=\(|set\b|where\b)/i', $sql, $m)
            || ! in_array(strtolower($m[2]), [...self::TABLAS_ESCRIBIBLES, ...($registro?->tablasSql() ?? [])], true)
            || preg_match('/\bselect\b/i', $sql)
            || (strtolower($m[1]) !== 'insert into' && ! preg_match('/\bwhere\b/i', $sql))) {
            throw new RuntimeException('Certificación bloqueada: escritura sin transacción o fuera de las tablas permitidas.');
        }
    }

    private static function escrituraGrp02(string $sql, bool $transaccion, array $bindings): void
    {
        $permitida = false;
        if ($transaccion && array_is_list($bindings)) {
            if ($sql === 'update `role_module_state` set `revision` = ? where `id` = ?' && count($bindings) === 2) {
                $permitida = is_int($bindings[0]) && $bindings[0] >= 0 && $bindings[1] === 1;
            } elseif ($sql === 'insert into `role_name_reservations` (`role_id`, `denomination`, `normalized_key`, `normalizer_version`, `registered_at`) values (?, ?, ?, ?, ?)' && count($bindings) === 5) {
                [$rol, $nombre, $clave, $version, $fecha] = $bindings;
                if (is_int($rol) && $rol > 0 && is_string($nombre) && is_string($clave) && $version === 1 && self::fechaGrp02($fecha)) {
                    $normalizado = (new NormalizarDenominacionRol)->normalizar($nombre);
                    $permitida = $normalizado['nombre'] === $nombre && $normalizado['clave'] === $clave;
                }
            } elseif ($sql === 'insert into `role_operation_receipts` (`id`, `actor_user_id`, `operation`, `request_fingerprint`, `result`, `auditoria_id`, `created_at`) values (?, ?, ?, ?, ?, ?, ?)' && count($bindings) === 7) {
                [$id, $actor, $operacion, $huella, $resultado, $auditoria, $fecha] = $bindings;
                $datos = is_string($resultado) ? json_decode($resultado, true) : null;
                $permitida = is_string($id) && preg_match('/\A[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\z/D', $id)
                    && is_int($actor) && $actor > 0 && in_array($operacion, ['crear_rol', 'renombrar', 'baja', 'permisos', 'asignar'], true) && is_string($huella)
                    && preg_match('/\A[0-9a-f]{64}\z/D', $huella) && is_array($datos)
                    && self::resultadoOperacion($operacion, $datos)
                    && (($operacion !== 'crear_rol' && ($datos['modificado'] ?? null) === false) ? $auditoria === null : (is_int($auditoria) && $auditoria > 0)) && self::fechaGrp02($fecha);
            }
        }
        if (! $permitida) {
            throw new RuntimeException('Certificación bloqueada: escritura GRP-02 fuera de su plantilla y parámetros autorizados.');
        }
    }

    private static function resultadoOperacion(string $operacion, array $datos): bool
    {
        if ($operacion === 'crear_rol') {
            return array_keys($datos) === ['role_id', 'denominacion'] && is_int($datos['role_id']) && $datos['role_id'] > 0 && is_string($datos['denominacion']);
        }
        $claves = $operacion === 'asignar' ? ['role_id', 'user_id', 'modificado'] : ['role_id', 'modificado'];

        return array_keys($datos) === $claves && is_int($datos['role_id']) && $datos['role_id'] > 0
            && ($operacion !== 'asignar' || (is_int($datos['user_id']) && $datos['user_id'] > 0)) && is_bool($datos['modificado']);
    }

    private static function fechaGrp02(mixed $fecha): bool
    {
        return $fecha instanceof \DateTimeInterface
            || (is_string($fecha) && preg_match('/\A\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\z/D', $fecha));
    }
}
