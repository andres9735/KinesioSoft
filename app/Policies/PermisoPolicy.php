<?php

namespace App\Policies;

use App\Models\User;
use App\Services\RolesPermisos\AccesoCreacionRoles;
use App\Services\RolesPermisos\CatalogoPermisosFuncionales;
use Spatie\Permission\Models\Permission;

final class PermisoPolicy
{
    public function crear(User $actor): bool
    {
        return app(AccesoCreacionRoles::class)->actorVigente($actor) !== null;
    }

    public function administrar(User $actor, Permission $permiso, bool $bloquear = false): bool
    {
        $datos = app(CatalogoPermisosFuncionales::class)->describir($permiso);

        return app(AccesoCreacionRoles::class)->actorVigente($actor, $bloquear) !== null
            && $permiso->guard_name === 'web' && $datos['reconocido'] && ! $datos['sistema'] && $datos['activo'];
    }
}
