<?php

namespace App\Actions\Usuarios;

use App\Enums\RoleEnum;
use App\Exceptions\Usuarios\NoSePuedeDesactivarUnicoSuperadminException;
use App\Models\User;
use App\Services\AuditoriaService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class CambiarEstadoUsuarioAction
{
    public function __construct(
        private readonly AuditoriaService $auditoriaService
    ) {}

    public function ejecutar(User $user): User
    {
        return DB::transaction(function () use ($user): User {
            if (Schema::hasTable('role_module_state')) {
                $estadoRoles = DB::table('role_module_state')->where('id', 1)->lockForUpdate()->first();
                abort_if($estadoRoles?->phase === 'herencia_pendiente_verificacion', 503, 'La administración de accesos está temporalmente en verificación.');
            }
            /*
             * Se bloquean los superadmins activos en un orden estable.
             * De esta forma, la comprobación del "último superadmin"
             * y el cambio de estado forman una única operación atómica.
             */
            $superadminsActivos = User::query()
                ->where('activo', true)
                ->whereHas('roles', function ($query) {
                    $query->where(
                        'name',
                        RoleEnum::SUPERADMIN->value
                    );
                })
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            /*
             * También se vuelve a obtener y bloquear el usuario objetivo
             * para trabajar con su estado más reciente dentro
             * de la transacción.
             */
            $usuario = User::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $usuario->load('roles');

            $estadoAnterior = (bool) $usuario->activo;

            if (
                $usuario->esSuperadmin()
                && $estadoAnterior
                && $superadminsActivos->count() <= 1
            ) {
                throw new NoSePuedeDesactivarUnicoSuperadminException;
            }

            $usuario->activo = ! $estadoAnterior;

            if (! $usuario->activo) {
                $usuario->remember_token = null;
            }

            $usuario->save();
            if (Schema::hasTable('role_module_state')) {
                DB::table('role_module_state')->where('id', 1)->increment('revision');
            }

            if (
                ! $usuario->activo
                && config('session.driver') === 'database'
            ) {
                $sessionTable = config('session.table') ?: 'sessions';

                DB::table($sessionTable)
                    ->where('user_id', $usuario->getKey())
                    ->delete();
            }

            $this->auditoriaService->registrar(
                evento: $usuario->activo
                    ? 'usuario_activado'
                    : 'usuario_inactivado',
                modulo: 'Usuarios',
                auditable: $usuario,
                valoresAnteriores: [
                    'activo' => $estadoAnterior,
                ],
                valoresNuevos: [
                    'activo' => (bool) $usuario->activo,
                ]
            );

            return $usuario;
        });
    }
}
