<?php

declare(strict_types=1);

namespace Tests\Integration\Certificacion\Mdb11;

use App\Models\User;
use Certificacion\Grp02\Nucleo;
use Closure;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PDO;
use Throwable;

final class Ensayo
{
    private const FECHA = '2026-11-30 00:00:00';

    private int $aserciones = 0;

    public function __construct(private readonly Entorno $entorno) {}

    public function ejecutar(string $caso, string $etapa, string $huellaPrevia): array
    {
        $escritura = $this->entorno->conectar();
        $lectura = $this->entorno->conectar(true);
        $this->afirmar($lectura->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_COLUMN) === ['ksgrp_mdb11_guard'], 'ESQUEMA_NO_VACIO');
        $this->sesiones($escritura, $lectura);
        $archivos = Contrato::archivos();
        $this->guardar('migraciones-fuente.json', array_map(static fn ($archivo) => hash_file('sha256', $archivo), $archivos));
        $migrador = $this->entorno->migrador($escritura);
        $historicas = array_slice($archivos, 0, -2, true);
        $migrador->run(array_values($historicas));
        $this->fixtures();
        $base = $this->inventario($lectura, $escritura);
        $this->afirmar(array_column($base['migraciones'], 'migration') === array_keys($historicas)
            && count($base['ddl']) === 64 && array_keys($base['triggers']) === Contrato::TRIGGERS, 'BASELINE_INCOMPATIBLE');
        $this->afirmar(array_intersect(Contrato::NUEVAS, array_keys($base['ddl'])) === [], 'BASELINE_CON_DDL_GRP');
        $this->guardar('baseline.json', $base);
        $huella = hash('sha256', json_encode($base, JSON_THROW_ON_ERROR));

        if ($etapa === 'recuperar') {
            $this->afirmar(hash_equals($huellaPrevia, $huella), 'RECUPERACION_NO_EQUIVALENTE');
            $this->guardar('recuperacion-verificada.json', ['huella_previa' => $huellaPrevia, 'huella_recuperada' => $huella]);
            $this->sesiones($escritura, $lectura);

            return ['estado' => 'PASS', 'aserciones' => $this->aserciones];
        }

        if ($caso === '000002') {
            $this->aplicar($migrador, $archivos[Contrato::PRIMERA]);
            $preparada = $this->inventario($lectura, $escritura);
            Contrato::validarCambios($base, $preparada, '000001');
            $this->afirmar(array_column($preparada['migraciones'], 'migration') === [...array_keys($historicas), Contrato::PRIMERA]
                && $preparada['roles_originales'] === $base['roles_originales'], 'PREPARACION_000001_INCOMPLETA');
            DB::table('role_operation_receipts')->insert($this->comprobante('1', 61));
        } elseif ($caso === 'parcial') {
            $this->guardar('punto-recuperacion.json', ['huella_previa' => $huella, 'metodo' => 'reconstruir_migraciones_y_fixtures_deterministas']);
            DB::statement('CREATE TABLE role_module_state (centinela INT PRIMARY KEY) ENGINE=InnoDB');
        }

        $this->sesiones($escritura, $lectura);
        $antes = $this->inventario($lectura, $escritura);
        $this->guardar('antes.json', $antes);
        try {
            match ($caso) {
                '000001' => $this->aplicar($migrador, $archivos[Contrato::PRIMERA]),
                '000002' => $this->aplicar($migrador, $archivos[Contrato::SEGUNDA]),
                'parcial' => $this->provocarColision($migrador, $archivos[Contrato::PRIMERA]),
            };
        } finally {
            $despues = $this->inventario($lectura, $escritura);
            $this->guardar('despues.json', $despues);
        }
        Contrato::validarCambios($antes, $despues, $caso);
        $this->afirmar($despues['roles_originales'] === $antes['roles_originales'], 'IDENTIDADES_ALTERADAS');
        $this->afirmar($despues['permisos_originales'] === $antes['permisos_originales'], 'PERMISOS_PREVIOS_ALTERADOS');
        $nueva = $caso === '000002' ? Contrato::SEGUNDA : Contrato::PRIMERA;
        $registro = $despues['migraciones'];
        if ($caso !== 'parcial') {
            $fila = array_pop($registro);
            $this->afirmar(($fila['migration'] ?? null) === $nueva, 'REGISTRO_MIGRACION_FALTANTE');
        }
        $this->afirmar($registro === $antes['migraciones'], 'HISTORIAL_MIGRACIONES_ALTERADO');

        match ($caso) {
            '000001' => $this->comprobarPrimera($lectura, $escritura),
            '000002' => $this->comprobarSegunda($lectura, $escritura),
            'parcial' => $this->afirmar(! isset($despues['ddl']['role_operation_receipts'])
                && str_contains($despues['ddl']['roles'], '`canonical_code`') && str_contains($despues['ddl']['roles'], '`deleted_at`')
                && str_contains($despues['ddl']['roles'], 'utf8mb4_bin')
                && ($despues['filas']['role_name_reservations']['rows'] ?? null) === 0
                && $despues['ddl']['role_module_state'] === $antes['ddl']['role_module_state'], 'DDL_PARCIAL_NO_ACREDITADO'),
        };
        $this->sesiones($escritura, $lectura);
        $this->afirmar($despues === $this->inventario($lectura, $escritura), 'RESIDUO_DE_PRUEBAS_FK_O_CHECK');

        return ['estado' => $caso === 'parcial' ? 'DDL_PARCIAL_DETECTADO' : 'PASS',
            'aserciones' => $this->aserciones, 'huella_previa' => $huella];
    }

    private function afirmar(bool $condicion, string $clave): void
    {
        $this->aserciones++;
        Contrato::exigir($condicion, $clave);
    }

    private function aplicar(Migrator $migrador, string $archivo): void
    {
        $this->afirmar($migrador->run([$archivo]) === [$archivo], 'MIGRACION_NO_SELECCIONADA');
    }

    private function provocarColision(Migrator $migrador, string $archivo): void
    {
        try {
            $this->aplicar($migrador, $archivo);
        } catch (QueryException $e) {
            if (! Contrato::esColision((string) ($e->errorInfo[0] ?? ''), (int) ($e->errorInfo[1] ?? 0), $e->getSql())) {
                throw $e;
            }
            $this->afirmar(true, 'COLISION_IDENTIFICADA');
            $this->guardar('colision.json', ['sqlstate' => $e->errorInfo[0], 'errno' => $e->errorInfo[1], 'objeto' => 'role_module_state']);

            return;
        }
        $this->afirmar(false, 'COLISION_NO_OCURRIO');
    }

    private function fixtures(): void
    {
        DB::transaction(function (): void {
            DB::table('users')->insert(['id' => 31, 'name' => 'Actor MDB-11', 'email' => 'mdb11@example.invalid', 'password' => 'sin-acceso-http']);
            DB::table('roles')->insert([
                ['id' => 41, 'name' => 'administrador', 'guard_name' => 'web'],
                ['id' => 43, 'name' => 'Rol legado MDB-11', 'guard_name' => 'web'],
                ['id' => 44, 'name' => 'Rol sin pivote MDB-11', 'guard_name' => 'web'],
            ]);
            DB::table('permissions')->insert(['id' => 51, 'name' => 'legado.mdb11', 'guard_name' => 'web']);
            DB::table('model_has_roles')->insert(['role_id' => 41, 'model_id' => 31, 'model_type' => User::class]);
            DB::table('model_has_permissions')->insert(['permission_id' => 51, 'model_id' => 31, 'model_type' => User::class]);
            DB::table('role_has_permissions')->insert(['permission_id' => 51, 'role_id' => 43]);
            DB::table('auditorias')->insert(['id' => 61, 'actor_user_id' => 31, 'modulo' => 'mdb11', 'evento' => 'preexistente',
                'auditable_type' => User::class, 'auditable_id' => 31, 'created_at' => self::FECHA]);
        });
    }

    private function comprobante(string $sufijo, ?int $audit): array
    {
        return ['id' => '00000000-0000-4000-8000-00000000000'.$sufijo, 'actor_user_id' => 31,
            'operation' => 'mdb11', 'request_fingerprint' => str_repeat('a', 64), 'result' => '{}',
            'auditoria_id' => $audit, 'created_at' => self::FECHA];
    }

    private function comprobarPrimera(PDO $pdo, PDO $migrador): void
    {
        $cols = $pdo->query('SELECT TABLE_NAME, COLUMN_NAME, IS_NULLABLE, COLLATION_NAME, CHARACTER_OCTET_LENGTH
            FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND ((TABLE_NAME=\'roles\' AND COLUMN_NAME IN (\'name\',\'canonical_code\',\'deleted_at\'))
            OR (TABLE_NAME=\'role_name_reservations\' AND COLUMN_NAME=\'normalized_key\'))')->fetchAll(PDO::FETCH_ASSOC);
        $porNombre = array_column($cols, null, 'COLUMN_NAME');
        $this->afirmar(($porNombre['name']['COLLATION_NAME'] ?? null) === 'utf8mb4_bin'
            && ($porNombre['canonical_code']['IS_NULLABLE'] ?? null) === 'YES' && ($porNombre['deleted_at']['IS_NULLABLE'] ?? null) === 'YES'
            && (int) ($porNombre['normalized_key']['CHARACTER_OCTET_LENGTH'] ?? 0) === 1600, 'COLUMNAS_000001');
        $this->indiceUnicoCompleto($pdo, 'role_name_reservations', 'normalized_key', 'role_name_reservations_normalized_key_unique');
        $this->indiceUnicoCompleto($pdo, 'roles', 'canonical_code', 'roles_canonical_code_unique');
        $this->fk($migrador, 'role_name_reservations', 'role_id', 'roles');
        $this->fk($migrador, 'role_operation_receipts', 'actor_user_id', 'users');
        $this->fk($migrador, 'role_operation_receipts', 'auditoria_id', 'auditorias');
        $this->afirmar((int) $pdo->query('SELECT COUNT(*) FROM roles WHERE canonical_code IS NOT NULL OR deleted_at IS NOT NULL')->fetchColumn() === 0
            && (int) $pdo->query('SELECT COUNT(*) FROM role_module_state')->fetchColumn() === 0, 'CONCILIACION_IMPLICITA');

        $baseClave = str_repeat('a', 1599);
        $reserva = ['role_id' => 44, 'denomination' => 'MDB-11', 'normalizer_version' => 1, 'registered_at' => self::FECHA];
        DB::beginTransaction();
        try {
            DB::table('role_name_reservations')->insert($reserva + ['normalized_key' => $baseClave.'a']);
            DB::table('role_name_reservations')->insert($reserva + ['normalized_key' => $baseClave.'b']);
            $this->rechazo(1062, fn () => DB::table('role_name_reservations')->insert($reserva + ['normalized_key' => $baseClave.'a']));
            $this->rechazo(1451, fn () => DB::table('roles')->where('id', 44)->delete());
            DB::table('role_module_state')->insert(['id' => 1, 'phase' => 'preparacion', 'revision' => 0]);
            $this->rechazo(4025, fn () => DB::table('role_module_state')->insert(['id' => 2, 'phase' => 'preparacion']));
            $this->rechazo(4025, fn () => DB::table('role_module_state')->where('id', 1)->update(['revision' => -1]));
        } finally {
            DB::rollBack();
        }
    }

    private function comprobarSegunda(PDO $pdo, PDO $migrador): void
    {
        $this->afirmar($pdo->query("SELECT IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()
            AND TABLE_NAME='role_operation_receipts' AND COLUMN_NAME='auditoria_id'")->fetchColumn() === 'YES', 'NULABILIDAD_000002');
        $this->fk($migrador, 'role_operation_receipts', 'auditoria_id', 'auditorias');
        $permisos = $pdo->query('SELECT name, guard_name FROM permissions WHERE id <> 51 ORDER BY name')->fetchAll(PDO::FETCH_NUM);
        $this->afirmar($permisos === [['catalogos.consultar', 'web'], ['catalogos.gestionar', 'web']], 'CATALOGO_INESPERADO');
        DB::beginTransaction();
        try {
            DB::table('role_operation_receipts')->insert($this->comprobante('2', null));
            $this->afirmar(DB::table('role_operation_receipts')->whereNull('auditoria_id')->count() === 1, 'COMPROBANTE_NULO_NO_PERSISTIDO');
            $this->rechazo(1452, fn () => DB::table('role_operation_receipts')->insert($this->comprobante('3', 99999)));
        } finally {
            DB::rollBack();
        }
    }

    private function indiceUnicoCompleto(PDO $pdo, string $tabla, string $columna, string $indice): void
    {
        $consulta = $pdo->prepare('SELECT COLUMN_NAME, NON_UNIQUE, SUB_PART FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=? ORDER BY SEQ_IN_INDEX');
        $consulta->execute([$tabla, $indice]);
        $filas = $consulta->fetchAll(PDO::FETCH_NUM);
        $this->afirmar(count($filas) === 1 && $filas[0][0] === $columna && (int) $filas[0][1] === 0 && $filas[0][2] === null, 'INDICE_INCOMPLETO');
    }

    private function fk(PDO $pdo, string $tabla, string $columna, string $referida): void
    {
        // MariaDB omite estas filas de REFERENTIAL_CONSTRAINTS para el lector con solo SELECT.
        $consulta = $pdo->prepare('SELECT k.REFERENCED_TABLE_SCHEMA, k.REFERENCED_TABLE_NAME, k.REFERENCED_COLUMN_NAME, r.DELETE_RULE, r.UPDATE_RULE
            FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r
            ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA AND r.TABLE_NAME=k.TABLE_NAME AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME
            WHERE k.TABLE_SCHEMA=DATABASE() AND k.TABLE_NAME=? AND k.COLUMN_NAME=? AND k.REFERENCED_TABLE_NAME IS NOT NULL');
        $consulta->execute([$tabla, $columna]);
        $this->afirmar($consulta->fetchAll(PDO::FETCH_NUM) === [[Contrato::BASE, $referida, 'id', 'RESTRICT', 'RESTRICT']], 'FK_INESPERADA');
    }

    private function rechazo(int $codigo, Closure $operacion): void
    {
        try {
            $operacion();
        } catch (QueryException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) !== $codigo) {
                throw $e;
            }
            $this->afirmar(true, 'RESTRICCION_CONFIRMADA');

            return;
        }
        $this->afirmar(false, 'RESTRICCION_NO_ENFORZADA');
    }

    private function sesiones(PDO $escritura, PDO $lectura): void
    {
        $ids = [(int) $escritura->query('SELECT CONNECTION_ID()')->fetchColumn(), (int) $lectura->query('SELECT CONNECTION_ID()')->fetchColumn()];
        sort($ids);
        $observados = $lectura->query("SELECT ID FROM information_schema.PROCESSLIST WHERE USER NOT IN ('system user','event_scheduler') ORDER BY ID")->fetchAll(PDO::FETCH_COLUMN);
        $this->afirmar($ids[0] !== $ids[1] && $ids === array_map('intval', $observados) && ! $escritura->inTransaction(), 'SESION_AJENA_O_TRANSACCION_PENDIENTE');
    }

    private function inventario(PDO $pdo, PDO $conPrivilegioTrigger): array
    {
        $tablas = $pdo->query("SELECT TABLE_NAME, TABLE_TYPE, ENGINE FROM information_schema.TABLES
            WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME<>'ksgrp_mdb11_guard' ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_ASSOC);
        $ddl = $filas = [];
        foreach ($tablas as $tabla) {
            $nombre = $tabla['TABLE_NAME'];
            Contrato::exigir($tabla['TABLE_TYPE'] === 'BASE TABLE' && $tabla['ENGINE'] === 'InnoDB'
                && preg_match('/\A[a-z0-9_]+\z/D', $nombre) === 1, 'TABLA_FUERA_DEL_INVENTARIO');
            $ddl[$nombre] = preg_replace('/ AUTO_INCREMENT=\d+/', '', $pdo->query('SHOW CREATE TABLE `'.$nombre.'`')->fetch(PDO::FETCH_NUM)[1]);
            $filas[$nombre] = Nucleo::huella($pdo->query('SELECT * FROM `'.$nombre.'`')->fetchAll(PDO::FETCH_NUM));
        }
        // MariaDB exige TRIGGER para ver las definiciones. El lector conserva sólo SELECT sobre el esquema.
        $triggers = $conPrivilegioTrigger->query('SELECT TRIGGER_NAME, EVENT_MANIPULATION, EVENT_OBJECT_TABLE, ACTION_TIMING, ACTION_STATEMENT, SQL_MODE, DEFINER
            FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() ORDER BY TRIGGER_NAME')->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);

        return ['ddl' => $ddl, 'filas' => $filas, 'triggers' => $triggers,
            'migraciones' => $pdo->query('SELECT * FROM migrations ORDER BY id')->fetchAll(PDO::FETCH_ASSOC),
            'roles_originales' => Nucleo::huella($pdo->query('SELECT id, name, guard_name, created_at, updated_at FROM roles')->fetchAll(PDO::FETCH_NUM)),
            'permisos_originales' => Nucleo::huella($pdo->query('SELECT * FROM permissions WHERE id = 51')->fetchAll(PDO::FETCH_NUM))];
    }

    public function guardar(string $archivo, array $datos): void
    {
        Contrato::exigir(file_put_contents($this->entorno->carpeta().'/'.$archivo, json_encode($datos, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL, LOCK_EX) !== false, 'EVIDENCIA_NO_ESCRITA');
    }

    public function diagnostico(Throwable $error): array
    {
        return ['estado' => 'ERROR', 'aserciones' => $this->aserciones, 'tipo' => get_class($error),
            'codigo' => $error instanceof QueryException ? ($error->errorInfo[1] ?? null) : $error->getCode(),
            'control' => preg_match('/\A[A-Z0-9_]+\z/D', $error->getMessage()) === 1 ? $error->getMessage() : null];
    }
}
