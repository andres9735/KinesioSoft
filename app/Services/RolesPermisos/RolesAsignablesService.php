<?php

namespace App\Services\RolesPermisos;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class RolesAsignablesService
{
    public function destinos(User $actor, Role $anterior): Collection
    {
        $actual = app(AccesoConsultaRoles::class)->autorizar($actor);

        return Role::query()->useWritePdo()->where('guard_name', 'web')
            ->when($anterior->name === 'superadmin', fn ($q) => $q->whereKey($anterior->id))
            ->when($anterior->name !== 'superadmin', fn ($q) => $q->where('name', '<>', 'superadmin'))
            ->when(! $actual->esSuperadmin(), fn ($q) => $q->where('name', '<>', 'administrador'))
            ->orderBy('name')->get()->filter(fn (Role $rol) => app(CatalogoPermisosFuncionales::class)
            ->composicionCompatible(app(ResolverPermisosEfectivos::class)->permisos($rol), $rol))->values();
    }

    public function listar(User $actor): array
    {
        $actual = app(AccesoConsultaRoles::class)->autorizar($actor);
        $preparado = app(EstadoGestionRoles::class)->estructuraDisponible()
            && DB::table('role_module_state')->where('id', 1)->whereIn('phase', ['identidades_preparadas', 'herencia_activa'])->exists();

        return Role::query()->useWritePdo()->where('guard_name', 'web')->where('name', '<>', 'superadmin')
            ->when(! $actual->esSuperadmin(), fn ($q) => $q->where('name', '<>', 'administrador'))
            ->when(! $preparado, fn ($q) => $q->whereIn('name', ['paciente', 'kinesiologo', 'administrador']))
            ->orderBy('name')->pluck('name', 'name')->all();
    }
}
