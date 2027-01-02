<?php

namespace App\Actions\RolesPermisos;

use App\Actions\Pacientes\CrearPerfilPacienteAction;
use App\Models\User;
use App\Services\RolesPermisos\ConfirmarGestionRolesService;

final class CambiarRolUsuarioAction
{
    public function ejecutar(User $actor, int $usuario, string $contexto, string $sesion): array
    {
        return app(ConfirmarGestionRolesService::class)->ejecutar($actor, $sesion, $contexto, 'asignar', $usuario, function (array $revision): void {
            $cuenta = $revision['usuario'];
            $cuenta->syncRoles([$revision['rol']]);
            if ($revision['rol']->name === 'paciente' && ! $cuenta->paciente()->exists()) {
                app(CrearPerfilPacienteAction::class)->ejecutar($cuenta);
            }
            $cuenta->unsetRelation('roles');
        });
    }
}
