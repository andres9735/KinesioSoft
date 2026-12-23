<?php

declare(strict_types=1);

namespace Tests\Integration\Certificacion\Mdb11;

use Certificacion\Grp02\Nucleo;
use Illuminate\Database\MySqlConnection;
use PDO;
use RuntimeException;

require_once dirname(__DIR__, 4).'/scripts/Certificacion/AdministracionGrp02/Nucleo.php';

final class Contrato
{
    public const BASE = 'kinesiosoft_mdb11';

    public const CASOS = ['000001', '000002', 'parcial'];

    public const PRIMERA = Nucleo::MIGRATION;

    public const SEGUNDA = '2026_11_30_000002_complete_role_management';

    public const NUEVAS = Nucleo::NEW_TABLES;

    public const TRIGGERS = ['revision_enlace_no_eliminar', 'revision_enlace_no_retrocede', 'turnos_enlace_version_actualizar', 'turnos_enlace_version_crear'];

    public static function exigir(bool $ok, string $codigo): void
    {
        if (! $ok) {
            throw new RuntimeException($codigo);
        }
    }

    public static function ruta(string $path): string
    {
        return strtolower(rtrim(str_replace('\\', '/', $path), '/'));
    }

    public static function validar(array $datos, string $comando, int $ahora): void
    {
        $casos = $datos['casos'] ?? null;
        $etapa = $datos['etapa'] ?? null;
        $huella = $datos['huella_previa'] ?? null;
        self::exigir(($datos['base'] ?? null) === self::BASE && ($datos['puerto'] ?? null) === 3318
            && ($datos['autoriza_ddl'] ?? null) === true
            && is_array($casos) && array_keys($casos) === [0] && in_array($casos[0], self::CASOS, true)
            && in_array($etapa, ['campania', 'recuperar'], true) && ($comando === $etapa || $comando === 'apagar')
            && ($etapa === 'campania' ? $huella === '' : ($casos[0] === 'parcial' && is_string($huella) && preg_match('/\A[0-9a-f]{64}\z/D', $huella) === 1)), 'DESTINO_O_SELECTOR_NO_AUTORIZADO');
        self::exigir(is_int($datos['vence'] ?? null) && $datos['vence'] > $ahora && $datos['vence'] <= $ahora + 1200
            && is_int($datos['server_id'] ?? null) && $datos['server_id'] > 1
            && is_string($datos['marca'] ?? null) && preg_match('/\A[0-9a-f]{32}\z/D', $datos['marca']) === 1, 'AUTORIZACION_INVALIDA');
    }

    public static function archivos(): array
    {
        $paths = glob(dirname(__DIR__, 4).'/database/migrations/*.php');
        self::exigir(is_array($paths), 'MIGRACIONES_NO_DISPONIBLES');
        $archivos = [];
        foreach ($paths as $path) {
            $nombre = basename($path, '.php');
            if ($nombre <= self::SEGUNDA) {
                $archivos[$nombre] = $path;
            }
        }
        ksort($archivos);
        self::exigir(count($archivos) === 64 && array_slice(array_keys($archivos), -2) === [self::PRIMERA, self::SEGUNDA], 'INVENTARIO_MIGRACIONES_INESPERADO');

        return $archivos;
    }

    public static function validarIdentidad(array $identidad, array $datos, string $cuenta, string $transporte): void
    {
        $raiz = $datos['raiz'];
        self::exigir($identidad['db'] === self::BASE && $identidad['cuenta'] === $cuenta.'@127.0.0.1' && $identidad['rol'] === null
            && (int) $identidad['puerto'] === 3318 && (int) $identidad['servidor'] === $datos['server_id']
            && $identidad['version'] === '10.11.19-MariaDB' && self::ruta($identidad['dir']) === self::ruta($raiz.'/data')
            && self::ruta($identidad['pid']) === self::ruta($raiz.'/mariadb.pid') && $identidad['bind_ip'] === '127.0.0.1'
            && in_array($identidad['eventos'], ['OFF', 'DISABLED'], true) && (int) $identidad['binlog'] === 0
            && $identidad['aislamiento'] === 'REPEATABLE-READ' && $identidad['motor'] === 'InnoDB' && (int) $identidad['fk'] === 1
            && (int) $identidad['chk'] === 1 && (int) $identidad['auto_commit'] === 1
            && (int) $identidad['general_log'] === 0 && (int) $identidad['slow_log'] === 0
            && $transporte === '127.0.0.1 via TCP/IP', 'IDENTIDAD_FISICA');
    }

    public static function compilacion(): array
    {
        self::exigir(! in_array('mysql', PDO::getAvailableDrivers(), true), 'PDO_MYSQL_NO_PERMITIDO_OFFLINE');
        $archivos = self::archivos();
        $conexion = new class(static fn () => throw new RuntimeException('COMPILACION_INTENTO_PDO'), self::BASE, '', ['driver' => 'mysql', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'prefix' => '']) extends MySqlConnection
        {
            public function isMaria(): bool
            {
                return true;
            }

            public function getServerVersion(): string
            {
                return '10.11.19';
            }

            protected function escapeString($value): string
            {
                // Laravel interpola los bindings en el registro de pretend. Este texto sólo se inspecciona.
                return "'".str_replace("'", "''", (string) $value)."'";
            }
        };
        Nucleo::contexto($conexion);
        $primera = $conexion->pretend(static fn () => (require $archivos[self::PRIMERA])->up());
        $segunda = $conexion->pretend(static fn () => (require $archivos[self::SEGUNDA])->up());
        $sql = array_column($primera, 'query');
        $colision = null;
        foreach ($sql as $i => $query) {
            if (str_starts_with(strtolower($query), 'create table role_module_state ')) {
                $colision = $i;
            }
        }
        self::exigir(count($primera) === 11 && count($segunda) === 3 && $colision > 0
            && str_contains(strtolower(implode(' ', array_slice($sql, 0, $colision))), 'create table `role_name_reservations`')
            && str_contains(strtolower(implode(' ', array_slice($sql, $colision + 1))), 'create table `role_operation_receipts`'), 'ORDEN_DDL_INESPERADO');

        return ['000001' => $primera, '000002' => $segunda, 'colision' => $colision];
    }

    public static function cambios(array $antes, array $despues): array
    {
        $cambios = [];
        foreach (array_unique([...array_keys($antes), ...array_keys($despues)]) as $nombre) {
            if (($antes[$nombre] ?? null) !== ($despues[$nombre] ?? null)) {
                $cambios[] = $nombre;
            }
        }
        sort($cambios);

        return $cambios;
    }

    public static function validarCambios(array $antes, array $despues, string $caso): void
    {
        [$ddl, $filas] = match ($caso) {
            '000001' => [['role_module_state', 'role_name_reservations', 'role_operation_receipts', 'roles'], ['migrations', 'role_module_state', 'role_name_reservations', 'role_operation_receipts', 'roles']],
            '000002' => [['role_operation_receipts'], ['migrations', 'permissions']],
            // El centinela ya existe en el inventario inmediatamente anterior al DDL.
            'parcial' => [['role_name_reservations', 'roles'], ['role_name_reservations', 'roles']],
        };
        self::exigir(self::cambios($antes['ddl'], $despues['ddl']) === $ddl
            && self::cambios($antes['filas'], $despues['filas']) === $filas
            && $antes['triggers'] === $despues['triggers'], 'EFECTOS_FUERA_DEL_CONTRATO');
    }

    public static function esColision(string $estado, int $numero, string $sql): bool
    {
        return $estado === '42S01' && $numero === 1050 && str_starts_with(strtolower($sql), 'create table role_module_state ');
    }
}
