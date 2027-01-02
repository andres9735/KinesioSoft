<?php

namespace Tests\Integration\Certificacion\Support\Concurrencia;

use App\Models\Role;
use App\Models\User;
use RuntimeException;
use Tests\Integration\Certificacion\Support\GuardasCertificacion;
use Tests\Integration\Certificacion\Support\RegistroFixtures;

/** Propiedad y presupuesto adicionales; no altera las guardas transaccionales existentes. */
final class GuardasConcurrencia
{
    public function __construct(public readonly RegistroFixtures $registro, private readonly string $namespace)
    {
        if (! preg_match('/\ABMC3-[a-f0-9]{16}-[a-z0-9]+\z/D', $namespace)) {
            throw new RuntimeException('Namespace no autorizado.');
        }
        if (array_intersect([10, 34, 35, 36], $registro->ids()['roles'] ?? []) !== []) {
            throw new RuntimeException('Un canónico nunca es fixture propio.');
        }
    }

    public function sql(string $sql, array $bindings, bool $transaccion, ?int $revisionBloqueada): void
    {
        if ($sql === 'update `role_module_state` set `revision` = `revision` + 1 where `id` = ?') {
            if (! $transaccion || $bindings !== [1] || $revisionBloqueada === null) {
                throw new RuntimeException('Incremento sin coordinación bloqueante.');
            }

            return;
        }
        GuardasCertificacion::sql($sql, $transaccion, $bindings, $this->registro);
        $this->registro->validar($sql, $bindings);
        if (preg_match('/\A\s*select\b/i', $sql)) {
            return;
        }
        if (preg_match('/\Aupdate `role_module_state` set `revision` = \? where `id` = \?\z/D', $sql)) {
            if ($revisionBloqueada === null || $bindings !== [$revisionBloqueada + 1, 1]) {
                throw new RuntimeException('Revisión distinta del incremento autorizado.');
            }

            return;
        }
        if (! preg_match('/\A(?:insert into|update|delete from) `([a-z_]+)`/D', $sql, $m)
            || ! in_array($m[1], PlanConcurrencia::TABLAS, true)) {
            throw new RuntimeException('Tabla fuera del paquete concurrente.');
        }
        $table = $m[1];
        if (str_starts_with($sql, 'update ') && in_array($table, ['users', 'roles'], true)) {
            $set = substr($sql, strpos($sql, ' set ') + 5, strpos($sql, ' where ') - strpos($sql, ' set ') - 5);
            preg_match_all('/`([a-z_]+)` = \?/', $set, $columns);
            $allowed = $table === 'users' ? ['activo', 'remember_token', 'updated_at'] : ['name', 'deleted_at', 'updated_at'];
            if ($columns[1] === [] || array_diff($columns[1], $allowed) !== []) {
                throw new RuntimeException('Campo fuera del ensayo o retiro.');
            }
        }
        if ($table === 'model_has_permissions' && ! str_starts_with($sql, 'delete from ')) {
            throw new RuntimeException('El paquete no crea ni modifica concesiones directas.');
        }
        if ($table === 'role_has_permissions' && str_starts_with($sql, 'delete from ')
            && ! $this->registro->propio('roles', $bindings[0] ?? null)) {
            throw new RuntimeException('No retirar composición canónica compartida.');
        }
        if (str_starts_with($sql, 'delete from ')
            && ! in_array($table, ['model_has_roles', 'model_has_permissions', 'role_has_permissions'], true)) {
            throw new RuntimeException('El retiro no elimina usuarios, roles ni historia inmutable.');
        }
        if (str_starts_with($sql, 'update ') && in_array($table, ['auditorias', 'role_name_reservations', 'role_operation_receipts'], true)) {
            throw new RuntimeException('Historia inmutable.');
        }
        if (! str_starts_with($sql, 'insert into ')) {
            return;
        }
        preg_match('/\Ainsert into `[a-z_]+` \(([^)]+)\) values /D', $sql, $columns);
        $keys = array_map(fn ($c) => trim($c, ' '.chr(96)), explode(',', $columns[1] ?? ''));
        if ($keys === [] || count($bindings) % count($keys) !== 0) {
            throw new RuntimeException('INSERT no reconocible.');
        }
        foreach (array_chunk($bindings, count($keys)) as $row) {
            $d = array_combine($keys, $row);
            if (($table === 'roles' && (! str_starts_with($d['name'] ?? '', $this->namespace) || ($d['canonical_code'] ?? null) !== null || ($d['guard_name'] ?? null) !== 'web'))
                || ($table === 'users' && (! str_starts_with($d['name'] ?? '', $this->namespace) || ! str_ends_with($d['email'] ?? '', '@example.invalid')))
                || ($table === 'role_name_reservations' && ! str_starts_with($d['denomination'] ?? '', $this->namespace))) {
                throw new RuntimeException('Fixture sin marca propia o identidad canónica nueva.');
            }
            if ($table === 'role_has_permissions' && (! $this->registro->propio('roles', $d['role_id'] ?? null)
                || ! in_array($d['permission_id'] ?? null, [34, 35], true))) {
                throw new RuntimeException('Composición compartida o permiso fuera de Catálogos.');
            }
            if ($table === 'model_has_roles' && ! $this->registro->propio('roles', $d['role_id'] ?? null)
                && ! in_array($d['role_id'] ?? null, [34, 35], true)) {
                throw new RuntimeException('Rol de fixture no permitido.');
            }
            if ($table === 'auditorias') {
                $type = $d['auditable_type'] ?? null;
                $target = $type === User::class ? 'users' : ($type === Role::class ? 'roles' : '');
                if (! $this->registro->propio($target, $d['auditable_id'] ?? null)
                    || ! in_array($d['evento'] ?? null, ['rol_creado', 'rol_renombrado', 'rol_dado_baja', 'permisos_rol_modificados', 'rol_cambiado', 'gestion_roles_rechazada', 'usuario_inactivado'], true)) {
                    throw new RuntimeException('Auditoría ajena al subensayo.');
                }
            }
        }
    }

    public static function presupuesto(array $ids): void
    {
        foreach (['users' => 'users', 'roles' => 'roles', 'role_name_reservations' => 'reservas',
            'role_operation_receipts' => 'comprobantes', 'auditorias' => 'auditorias'] as $table => $limit) {
            if (count(array_unique($ids[$table] ?? [])) > PlanConcurrencia::LIMITES[$limit]) {
                throw new RuntimeException('Presupuesto excedido; abortar antes del commit.');
            }
        }
    }
}
