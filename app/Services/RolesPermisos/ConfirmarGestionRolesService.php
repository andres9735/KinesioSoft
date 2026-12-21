<?php

namespace App\Services\RolesPermisos;

use App\Actions\RolesPermisos\GestionarDefinicionPermisoAction;
use App\Models\User;
use App\Services\AuditoriaService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

final class ConfirmarGestionRolesService
{
    public function ejecutar(User $actor, string $sesion, string $contexto, string $operacion, int $objetivo, callable $modificar): array
    {
        try {
            $datos = app(ContextoGestionRoles::class)->leer($actor, $sesion, $contexto, $operacion, $objetivo);

            return DB::transaction(function () use ($actor, $datos, $operacion, $objetivo, $modificar): array {
                $estado = app(EstadoGestionRoles::class)->exigir(true);
                $definicion = in_array($operacion, GestionarDefinicionPermisoAction::OPERACIONES, true);
                if (! $definicion) {
                    app(RevisarGestionRolesService::class)->bloquearUsuarios($actor, $operacion, $objetivo);
                }
                $actual = app(AccesoCreacionRoles::class)->autorizar($actor, true);
                $huella = hash('sha256', json_encode($datos, JSON_THROW_ON_ERROR));
                $previo = DB::table('role_operation_receipts')->where('id', $datos['comprobante'])->lockForUpdate()->first();
                if ($previo) {
                    if ($operacion === 'asignar') {
                        app(AccesoConsultaRoles::class)->limitarUsuarios(User::query()->useWritePdo(), $actual)->findOrFail($objetivo);
                    }
                    abort_unless((int) $previo->actor_user_id === (int) $actual->id && $previo->operation === $operacion
                        && hash_equals($previo->request_fingerprint, $huella), 409, 'El comprobante pertenece a otra operación.');

                    return json_decode($previo->result, true, 16, JSON_THROW_ON_ERROR);
                }
                abort_if($datos['vence'] <= now()->getTimestamp() || $datos['revision'] !== (int) $estado->revision,
                    409, 'La propuesta venció o cambió el estado. Volvé a revisar.');
                if ($definicion) {
                    $revision = app(GestionarDefinicionPermisoAction::class)->preparar($actual, $operacion, $objetivo, $datos['propuesta'], true);
                } else {
                    app(EstadoGestionRoles::class)->verificarReservas();
                    $revision = app(RevisarGestionRolesService::class)->preparar($actual, $operacion, $objetivo, $datos['propuesta'], true);
                }
                abort_unless(hash_equals($datos['snapshot'], hash('sha256', json_encode($revision['snapshot'], JSON_THROW_ON_ERROR))),
                    409, $definicion ? 'El permiso o sus asociaciones cambiaron. Volvé a revisar.' : 'El rol, sus permisos o sus usuarios cambiaron. Volvé a revisar.');
                $auditoria = null;
                if ($revision['cambia']) {
                    $cambio = $modificar($revision);
                    if ($definicion) {
                        $revision['resultado']['permiso_id'] = (int) $cambio->getKey();
                    }
                    $auditoria = app(AuditoriaService::class)->registrar(
                        match ($operacion) {
                            'renombrar' => 'rol_renombrado', 'baja' => 'rol_dado_baja', 'permisos' => 'permisos_rol_modificados', 'asignar' => 'rol_cambiado',
                            'permiso_crear' => 'permiso_creado', 'permiso_editar' => 'permiso_editado', 'permiso_baja' => 'permiso_dado_baja',
                        },
                        'Roles y permisos', $definicion ? $cambio : ($revision['usuario'] ?? $revision['rol']), $revision['antes'],
                        [...$revision['despues'], 'operacion_id' => $datos['comprobante']], $actual);
                    DB::table('role_module_state')->where('id', 1)->update(['revision' => (int) $estado->revision + 1]);
                }
                $resultado = [...$revision['resultado'], 'modificado' => $revision['cambia']];
                DB::table('role_operation_receipts')->insert(['id' => $datos['comprobante'], 'actor_user_id' => $actual->id,
                    'operation' => $operacion, 'request_fingerprint' => $huella, 'result' => json_encode($resultado, JSON_THROW_ON_ERROR),
                    'auditoria_id' => $auditoria?->id, 'created_at' => now()]);
                DB::afterCommit(function (): void {
                    try {
                        app(PermissionRegistrar::class)->forgetCachedPermissions();
                    } catch (Throwable) {
                        Log::warning('No se pudo invalidar la caché de roles. La operación está confirmada; no repetir la modificación.');
                    }
                });

                return $resultado;
            }, 1);
        } catch (UniqueConstraintViolationException) {
            abort(409, 'La denominación o el comprobante ya fueron utilizados. Consultá el resultado vigente.');
        } catch (AuthorizationException|ValidationException|HttpException $error) {
            app(RegistrarRechazoGestionRoles::class)->registrar($actor, $operacion, $objetivo,
                $error instanceof HttpException ? $error->getStatusCode() : ($error instanceof ValidationException ? 422 : 403), $datos['propuesta'] ?? null);
            throw $error;
        }
    }
}
