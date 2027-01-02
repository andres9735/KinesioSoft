<?php

namespace App\Actions\RolesPermisos;

use App\Models\User;
use App\Services\RolesPermisos\ConfirmarGestionRolesService;

final class ConfigurarPermisosRolAction
{
    public function ejecutar(User $actor, int $rol, string $contexto, string $sesion): array
    {
        return app(ConfirmarGestionRolesService::class)->ejecutar($actor, $sesion, $contexto, 'permisos', $rol,
            fn (array $revision) => $revision['rol']->syncPermissions($revision['propuesta']['permisos']));
    }
}
