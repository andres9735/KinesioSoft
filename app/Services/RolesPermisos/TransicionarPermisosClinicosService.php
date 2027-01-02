<?php

namespace App\Services\RolesPermisos;

use App\Models\Role;
use App\Models\User;
use App\Services\AuditoriaService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

final class TransicionarPermisosClinicosService
{
    public function inventariar(User $actor): array
    {
        app(EstadoGestionRoles::class)->exigir();
        $actual = app(AccesoCreacionRoles::class)->autorizar($actor);
        abort_unless($actual->esSuperadmin(), 403);

        return ['comprobante' => (string) Str::uuid(), 'actor' => (int) $actual->id, 'inventario' => $this->snapshot()];
    }

    private function snapshot(bool $bloquear = false): array
    {
        $conexion = config('database.default');
        $destino = collect(config('database.connections.'.$conexion))->only(['driver', 'host', 'port', 'database', 'unix_socket'])->all();
        $destino['identidad_efectiva'] = DB::getDriverName() === 'mysql'
            ? (array) DB::selectOne('SELECT DATABASE() AS esquema, @@hostname AS servidor, @@port AS puerto, CURRENT_USER() AS identidad')
            : array_map(fn ($fila) => (array) $fila, DB::select('PRAGMA database_list'));
        $rol = Role::query()->useWritePdo()->where('canonical_code', 'kinesiologo')->sole();
        $query = DB::table('permissions')->useWritePdo()->where('guard_name', 'web')
            ->whereIn('name', app(CatalogoPermisosFuncionales::class)->nombresObligatorios())->orderBy('id');
        $permisos = ($bloquear ? $query->lockForUpdate() : $query)->get()->map(fn ($p) => ['id' => (int) $p->id, 'name' => $p->name])->all();
        $query = DB::table('model_has_permissions')->useWritePdo()->orderBy('model_type')->orderBy('model_id')->orderBy('permission_id');
        $directos = ($bloquear ? $query->lockForUpdate() : $query)->get()->map(fn ($p) => (array) $p)->all();
        $query = DB::table('model_has_roles')->useWritePdo()->where('role_id', $rol->id)->orderBy('model_type')->orderBy('model_id');
        $miembros = ($bloquear ? $query->lockForUpdate() : $query)->get()->map(fn ($p) => (array) $p)->all();
        $profesionales = DB::table('kinesiologas')->useWritePdo()->whereIn('user_id', array_column($miembros, 'model_id'))
            ->orderBy('id')->get(['id', 'user_id'])->map(fn ($p) => (array) $p)->all();

        return ['destino' => $destino, 'revision' => (int) DB::table('role_module_state')->useWritePdo()->where('id', 1)->value('revision'),
            'role_id' => (int) $rol->id, 'permisos' => $permisos, 'directos' => $directos, 'miembros' => $miembros, 'profesionales' => $profesionales,
            'heredados' => app(ResolverPermisosEfectivos::class)->permisos($rol, $bloquear)];
    }

    public function aplicar(User $actor, array $revisado): array
    {
        abort_unless(($revisado['actor'] ?? null) === (int) $actor->id && is_string($revisado['comprobante'] ?? null)
            && Str::isUuid($revisado['comprobante']) && is_array($revisado['inventario'] ?? null), 409, 'Inventario no válido.');

        return DB::transaction(function () use ($actor, $revisado): array {
            abort_unless(app(EstadoGestionRoles::class)->estructuraDisponible(), 503, 'El esquema de roles no está preparado.');
            $estado = DB::table('role_module_state')->where('id', 1)->lockForUpdate()->first();
            abort_unless($estado, 503, 'Falta el estado de conciliación.');
            $ids = [(int) $actor->id, ...array_column($revisado['inventario']['miembros'] ?? [], 'model_id'), ...array_column($revisado['inventario']['directos'] ?? [], 'model_id')];
            User::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
            $actual = app(AccesoCreacionRoles::class)->autorizar($actor, true);
            abort_unless($actual->esSuperadmin(), 403);
            $huella = hash('sha256', json_encode($revisado, JSON_THROW_ON_ERROR));
            $previo = DB::table('role_operation_receipts')->where('id', $revisado['comprobante'])->lockForUpdate()->first();
            if ($previo) {
                abort_unless($previo->operation === 'transicion_clinica' && (int) $previo->actor_user_id === (int) $actual->id
                    && hash_equals($previo->request_fingerprint, $huella), 409, 'El comprobante pertenece a otra solicitud.');

                return json_decode($previo->result, true, 8, JSON_THROW_ON_ERROR);
            }
            abort_unless($estado->phase === 'identidades_preparadas', 409, 'La transición ya se ejecutó o no está preparada.');
            app(EstadoGestionRoles::class)->verificarReservas();
            $inventario = $this->snapshot(true);
            abort_unless($inventario === $revisado['inventario'], 409, 'Cambió el destino o el inventario. No se modifica ninguna concesión.');
            $idsPermisos = array_column($inventario['permisos'], 'id');
            $clinicos = array_values(array_filter($inventario['directos'], fn ($p) => in_array((int) $p['permission_id'], $idsPermisos, true)));
            abort_unless(count($idsPermisos) === 3 && count($clinicos) === 15
                && count(array_unique(array_column($clinicos, 'model_id'))) === 5, 409, 'Se requieren exactamente las quince concesiones clínicas revisadas de cinco profesionales.');
            $resolver = app(ResolverPermisosEfectivos::class);
            $rol = Role::findOrFail($inventario['role_id']);
            foreach ($clinicos as $concesion) {
                $usuario = User::query()->whereKey($concesion['model_id'])->first();
                abort_unless($concesion['model_type'] === (new User)->getMorphClass() && $usuario
                    && (int) $resolver->rol($usuario, true)?->id === (int) $rol->id
                    && $usuario->kinesiologa()->exists(), 409, 'Hay una concesión no verificable.');
            }
            foreach ($inventario['miembros'] as $miembro) {
                $usuario = User::query()->whereKey($miembro['model_id'])->first();
                abort_unless($miembro['model_type'] === (new User)->getMorphClass() && $usuario
                    && (int) $resolver->rol($usuario, true)?->id === (int) $rol->id, 409, 'Hay miembros con asignaciones inconsistentes.');
            }
            $rol->givePermissionTo($idsPermisos);
            abort_unless(array_diff(app(CatalogoPermisosFuncionales::class)->nombresObligatorios(), $resolver->permisos($rol, true)) === [], 409, 'No se comprobó la herencia.');
            $eliminadas = 0;
            foreach ($clinicos as $concesion) {
                $eliminadas += DB::table('model_has_permissions')->where($concesion)->delete();
            }
            abort_unless($eliminadas === 15, 409, 'El inventario directo no coincide. Se revierte la transición.');
            $auditoria = app(AuditoriaService::class)->registrar('permisos_clinicos_transicionados', 'Roles y permisos', $rol,
                ['concesiones_directas' => $clinicos], ['permisos' => $idsPermisos, 'miembros' => $inventario['miembros'], 'operacion_id' => $revisado['comprobante']], $actual);
            DB::table('role_module_state')->where('id', 1)->update(['phase' => 'herencia_pendiente_verificacion', 'revision' => (int) $estado->revision + 1]);
            $resultado = ['role_id' => (int) $rol->id, 'directos_retirados' => 15, 'phase' => 'herencia_pendiente_verificacion'];
            DB::table('role_operation_receipts')->insert(['id' => $revisado['comprobante'], 'actor_user_id' => $actual->id,
                'operation' => 'transicion_clinica', 'request_fingerprint' => $huella, 'result' => json_encode($resultado, JSON_THROW_ON_ERROR),
                'auditoria_id' => $auditoria->id, 'created_at' => now()]);
            DB::afterCommit(function (): void {
                try {
                    app(PermissionRegistrar::class)->forgetCachedPermissions();
                } catch (Throwable) {
                    Log::warning('La transición clínica está confirmada. Se requiere recuperar la caché; no repetir concesiones.');
                }
            });

            return $resultado;
        }, 1);
    }

    public function verificar(User $actor, array $revisado): array
    {
        return DB::transaction(function () use ($actor, $revisado): array {
            $estado = DB::table('role_module_state')->where('id', 1)->lockForUpdate()->first();
            $actual = app(AccesoCreacionRoles::class)->autorizar($actor, true);
            abort_unless($actual->esSuperadmin() && ($revisado['actor'] ?? null) === (int) $actual->id, 403);
            $huella = hash('sha256', json_encode($revisado, JSON_THROW_ON_ERROR));
            $verificado = DB::table('role_operation_receipts')->where('operation', 'verificar_transicion')
                ->where('actor_user_id', $actual->id)->where('request_fingerprint', $huella)->lockForUpdate()->first();
            if ($verificado) {
                return json_decode($verificado->result, true, 8, JSON_THROW_ON_ERROR);
            }
            $comprobante = DB::table('role_operation_receipts')->where('id', $revisado['comprobante'] ?? '')->lockForUpdate()->first();
            abort_unless($comprobante && $comprobante->operation === 'transicion_clinica' && hash_equals($comprobante->request_fingerprint, $huella)
                && $estado?->phase === 'herencia_pendiente_verificacion', 409, 'No hay una transición confirmada pendiente de esta verificación.');
            $previo = $revisado['inventario'];
            $nuevo = $this->snapshot(true);
            $ids = array_column($previo['permisos'], 'id');
            $restantes = array_values(array_filter($previo['directos'], fn ($p) => ! in_array((int) $p['permission_id'], $ids, true)));
            $heredados = array_values(array_unique([...$previo['heredados'], ...array_column($previo['permisos'], 'name')]));
            sort($heredados);
            abort_unless($nuevo['destino'] == $previo['destino'] && $nuevo['role_id'] === $previo['role_id']
                && $nuevo['permisos'] === $previo['permisos'] && $nuevo['directos'] === $restantes
                && $nuevo['miembros'] === $previo['miembros'] && $nuevo['profesionales'] === $previo['profesionales']
                && $nuevo['heredados'] === $heredados, 409, 'La verificación posterior no coincide. Las escrituras administrativas siguen suspendidas.');
            $rol = Role::findOrFail($nuevo['role_id']);
            $auditoria = app(AuditoriaService::class)->registrar('transicion_clinica_verificada', 'Roles y permisos', $rol,
                ['phase' => 'herencia_pendiente_verificacion'], ['phase' => 'herencia_activa', 'comprobante_transicion' => $comprobante->id], $actual);
            $resultado = ['role_id' => (int) $rol->id, 'phase' => 'herencia_activa'];
            DB::table('role_module_state')->where('id', 1)->update(['phase' => 'herencia_activa', 'revision' => (int) $estado->revision + 1]);
            DB::table('role_operation_receipts')->insert(['id' => (string) Str::uuid(), 'actor_user_id' => $actual->id, 'operation' => 'verificar_transicion',
                'request_fingerprint' => $huella, 'result' => json_encode($resultado, JSON_THROW_ON_ERROR), 'auditoria_id' => $auditoria->id, 'created_at' => now()]);

            return $resultado;
        }, 1);
    }
}
