<?php

namespace App\Policies;

use App\Enums\RoleEnum;
use App\Models\User;
use App\Services\RolesPermisos\AccesoConsultaRoles;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return app(AccesoConsultaRoles::class)->actorVigente($actor) !== null;
    }

    public function create(User $actor): bool
    {
        return $this->viewAny($actor);
    }

    public function update(User $actor, User $target): bool
    {
        if (! $this->viewAny($actor)) {
            return false;
        }
        if ($actor->esSuperadmin()) {
            return true;
        }

        if (! $actor->esAdministrador()) {
            return false;
        }

        return app(AccesoConsultaRoles::class)
            ->limitarUsuarios(User::query()->useWritePdo(), $actor)->whereKey($target->id)->exists();
    }

    public function changeRole(
        User $actor,
        User $target,
        string $newRole
    ): bool {
        if (! $this->update($actor, $target)) {
            return false;
        }

        if ($actor->id === $target->id || ($newRole === 'superadmin' && ! $target->esSuperadmin())) {
            return false;
        }

        if ($target->esSuperadmin()) {
            return $newRole === RoleEnum::SUPERADMIN->value;
        }

        return true;
    }

    public function toggleActivo(User $actor, User $target): bool
    {
        return $this->update($actor, $target);
    }
}
