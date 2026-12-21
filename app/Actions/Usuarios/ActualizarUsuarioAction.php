<?php

namespace App\Actions\Usuarios;

use App\Enums\RoleEnum;
use App\Models\User;
use App\Services\AuditoriaService;
use App\Services\RolesPermisos\ResolverPermisosEfectivos;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ActualizarUsuarioAction
{
    public function __construct(
        private readonly AuditoriaService $auditoriaService
    ) {}

    /**
     * @param  array{
     *     name: string,
     *     apellido: string,
     *     email: string
     * }  $data
     */
    public function ejecutar(
        User $user,
        array $data,
        ?RoleEnum $rol = null
    ): User {
        return DB::transaction(function () use ($user, $data, $rol): User {
            $user = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $rolAnterior = app(ResolverPermisosEfectivos::class)->rol($user)?->name;
            if ($rol !== null && $rol->value !== $rolAnterior) {
                throw ValidationException::withMessages(['rol' => 'El cambio de rol requiere revisión y confirmación específicas.']);
            }

            $valoresAnteriores = [];
            $valoresNuevos = [];

            foreach (['name', 'apellido', 'email'] as $campo) {
                $valorAnterior = $user->getAttribute($campo);
                $valorNuevo = $data[$campo];

                if ($valorAnterior !== $valorNuevo) {
                    $valoresAnteriores[$campo] = $valorAnterior;
                    $valoresNuevos[$campo] = $valorNuevo;
                }
            }

            $user->update([
                'name' => $data['name'],
                'apellido' => $data['apellido'],
                'email' => $data['email'],
            ]);

            if ($valoresAnteriores !== []) {
                $this->auditoriaService->registrar(
                    evento: 'usuario_actualizado',
                    modulo: 'Usuarios',
                    auditable: $user,
                    valoresAnteriores: $valoresAnteriores,
                    valoresNuevos: $valoresNuevos
                );
            }

            return $user;
        });
    }
}
