<?php

namespace App\Services\RolesPermisos;

use App\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;

final class AccesoConsultaRoles
{
    public function actorVigente(User $actor): ?User
    {
        $actual = User::query()->useWritePdo()->with([
            'roles' => fn ($query) => $query->useWritePdo(),
        ])->find($actor->getAuthIdentifier());

        $administrativos = [RoleEnum::ADMINISTRADOR->value, RoleEnum::SUPERADMIN->value];

        if (! $actual || ! $actual->activo || ! $actual->hasVerifiedEmail()
            || $actual->roles->count() !== 1
            || app(ResolverPermisosEfectivos::class)->rol($actual) === null
            || $actual->roles->contains(fn ($rol) => $rol->guard_name !== 'web'
                || ! in_array($rol->name, $administrativos, true))) {
            return null;
        }

        return $actual;
    }

    public function autorizar(User $actor): User
    {
        return $this->actorVigente($actor) ?? throw new AuthorizationException;
    }

    /** DT-01: no contar ni identificar cuentas privilegiadas ajenas al ámbito. */
    public function limitarUsuarios(Builder $query, User $actor): Builder
    {
        if ($actor->esSuperadmin()) {
            return $query;
        }

        return $query->where(function (Builder $scope) use ($actor): void {
            $scope->whereKey($actor->getKey())
                ->orWhere(function (Builder $ordinarios): void {
                    // No ocultar una pertenencia privilegiada por el alcance de baja del modelo.
                    $ordinarios->whereNotExists(function ($roles): void {
                        $roles->selectRaw('1')->from('model_has_roles as pertenencias')
                            ->join('roles as identidades', 'identidades.id', '=', 'pertenencias.role_id')
                            ->whereColumn('pertenencias.model_id', 'users.id')->where('pertenencias.model_type', (new User)->getMorphClass())
                            ->whereIn('identidades.name', [RoleEnum::ADMINISTRADOR->value, RoleEnum::SUPERADMIN->value]);
                    });
                });
        });
    }
}
