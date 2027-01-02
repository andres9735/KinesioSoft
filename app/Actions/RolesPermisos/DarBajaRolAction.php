<?php

namespace App\Actions\RolesPermisos;

use App\Models\User;
use App\Services\RolesPermisos\ConfirmarGestionRolesService;

final class DarBajaRolAction
{
    public function ejecutar(User $actor, int $rol, string $contexto, string $sesion): array
    {
        return app(ConfirmarGestionRolesService::class)->ejecutar($actor, $sesion, $contexto, 'baja', $rol,
            fn (array $revision) => $revision['rol']->update(['deleted_at' => now()]));
    }
}
