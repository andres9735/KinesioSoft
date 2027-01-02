<?php

namespace App\Services\RolesPermisos;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

final class AccesoCreacionRoles
{
    public function actorVigente(User $actor, bool $bloquear = false): ?User
    {
        $query = User::query()->useWritePdo()->whereKey($actor->getAuthIdentifier());
        $actual = ($bloquear ? $query->lockForUpdate() : $query)->first();
        if (! $actual || ! $actual->activo || ! $actual->hasVerifiedEmail()) {
            return null;
        }
        $miembros = DB::table('model_has_roles')->useWritePdo()->where('model_type', $actual->getMorphClass())
            ->where('model_id', $actual->id)->orderBy('role_id');
        $ids = ($bloquear ? $miembros->lockForUpdate() : $miembros)->pluck('role_id');
        if ($ids->count() !== 1) {
            return null;
        }
        $roles = DB::table('roles')->useWritePdo()->whereIn('id', $ids)->orderBy('id');
        $rol = ($bloquear ? $roles->lockForUpdate() : $roles)->first();
        if (! $rol || $rol->guard_name !== 'web' || ($rol->deleted_at ?? null) !== null
            || ! in_array($rol->name, ['administrador', 'superadmin'], true)
            || (property_exists($rol, 'canonical_code') && $rol->canonical_code !== $rol->name)) {
            return null;
        }

        return $actual;
    }

    public function autorizar(User $actor, bool $bloquear = false): User
    {
        return $this->actorVigente($actor, $bloquear) ?? throw new AuthorizationException;
    }
}
