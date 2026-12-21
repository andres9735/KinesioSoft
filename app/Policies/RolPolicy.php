<?php

namespace App\Policies;

use App\Enums\RoleEnum;
use App\Models\Role;
use App\Models\User;
use App\Services\RolesPermisos\AccesoConsultaRoles;
use App\Services\RolesPermisos\AccesoCreacionRoles;
use App\Services\RolesPermisos\ResolverPermisosEfectivos;

final class RolPolicy
{
    public function __construct(private readonly AccesoConsultaRoles $acceso) {}

    public function consultarListadoRoles(User $actor): bool
    {
        return $this->acceso->actorVigente($actor) !== null;
    }

    public function consultarDetalleRol(User $actor): bool
    {
        return $this->consultarListadoRoles($actor);
    }

    public function consultarCatalogoPermisos(User $actor): bool
    {
        return $this->consultarListadoRoles($actor);
    }

    public function crearRolPersonalizado(User $actor): bool
    {
        return app(AccesoCreacionRoles::class)->actorVigente($actor) !== null;
    }

    public function renombrarRol(User $actor, Role $rol): bool
    {
        return $this->crearRolPersonalizado($actor) && RoleEnum::tryFrom($rol->name) === null && $rol->canonical_code === null;
    }

    public function darBajaRol(User $actor, Role $rol): bool
    {
        return $this->renombrarRol($actor, $rol);
    }

    public function configurarPermisosRol(User $actor, Role $rol): bool
    {
        return $this->crearRolPersonalizado($actor) && ($rol->name === 'kinesiologo' || $this->renombrarRol($actor, $rol))
            && app(ResolverPermisosEfectivos::class)->rol($actor)?->id !== $rol->id;
    }
}
