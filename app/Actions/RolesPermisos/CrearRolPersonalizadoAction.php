<?php

namespace App\Actions\RolesPermisos;

use App\Models\Role;
use App\Models\User;
use App\Services\AuditoriaService;
use App\Services\RolesPermisos\AccesoCreacionRoles;
use App\Services\RolesPermisos\ContextoCreacionRol;
use App\Services\RolesPermisos\DisponibilidadDenominacionRol;
use App\Services\RolesPermisos\EstadoGestionRoles;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

final class CrearRolPersonalizadoAction
{
    public function ejecutar(User $actor, string $contexto, string $sesion): Role
    {
        $datos = app(ContextoCreacionRol::class)->leer($contexto, $actor, $sesion);
        try {
            return DB::transaction(function () use ($actor, $datos): Role {
                $estado = app(EstadoGestionRoles::class)->exigir(true);
                $actual = app(AccesoCreacionRoles::class)->autorizar($actor, true);
                $huella = hash('sha256', json_encode($datos, JSON_THROW_ON_ERROR));
                $previo = DB::table('role_operation_receipts')->where('id', $datos['comprobante'])->lockForUpdate()->first();
                if ($previo) {
                    abort_unless((int) $previo->actor_user_id === (int) $actual->id && $previo->operation === 'crear_rol'
                        && hash_equals($previo->request_fingerprint, $huella), 409, 'El comprobante corresponde a otra solicitud.');
                    $resultado = json_decode($previo->result, true, 8, JSON_THROW_ON_ERROR);

                    return Role::findOrFail($resultado['role_id']);
                }
                abort_if($datos['vence'] <= now()->getTimestamp() || $datos['revision'] !== (int) $estado->revision,
                    409, 'La propuesta está desactualizada o vencida. Volvé a revisar la creación.');
                app(EstadoGestionRoles::class)->verificarReservas();
                app(DisponibilidadDenominacionRol::class)->exigir($datos['nombre']);
                $rol = Role::create(['name' => $datos['nombre']['nombre'], 'guard_name' => 'web']);
                DB::table('role_name_reservations')->insert(['role_id' => $rol->id, 'denomination' => $rol->name,
                    'normalized_key' => $datos['nombre']['clave'], 'normalizer_version' => $datos['nombre']['version'], 'registered_at' => now()]);
                $auditoria = app(AuditoriaService::class)->registrar('rol_creado', 'Roles y permisos', $rol,
                    valoresNuevos: ['role_id' => $rol->id, 'denominacion' => $rol->name, 'tipo' => 'personalizado',
                        'permisos' => [], 'usuarios' => [], 'resultado' => 'creado', 'operacion_id' => $datos['comprobante'],
                        'revision' => (int) $estado->revision + 1], actor: $actual);
                DB::table('role_operation_receipts')->insert(['id' => $datos['comprobante'], 'actor_user_id' => $actual->id,
                    'operation' => 'crear_rol', 'request_fingerprint' => $huella,
                    'result' => json_encode(['role_id' => $rol->id, 'denominacion' => $rol->name], JSON_THROW_ON_ERROR),
                    'auditoria_id' => $auditoria->id, 'created_at' => now()]);
                DB::table('role_module_state')->where('id', 1)->update(['revision' => (int) $estado->revision + 1]);
                DB::afterCommit(function (): void {
                    try {
                        app(PermissionRegistrar::class)->forgetCachedPermissions();
                    } catch (Throwable) {
                        Log::warning('No se pudo invalidar la caché de permisos después de crear un rol. No repetir la modificación.');
                    }
                });

                return $rol;
            }, 1);
        } catch (UniqueConstraintViolationException) {
            abort(409, 'La denominación o el comprobante ya fue utilizado. Volvé a revisar el estado vigente.');
        }
    }
}
