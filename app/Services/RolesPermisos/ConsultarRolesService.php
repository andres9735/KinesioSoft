<?php

namespace App\Services\RolesPermisos;

use App\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

final class ConsultarRolesService
{
    public function __construct(
        private readonly AccesoConsultaRoles $acceso,
        private readonly CatalogoPermisosFuncionales $catalogo,
    ) {}

    public function listar(User $actor, array $filtros): LengthAwarePaginator
    {
        $actual = $this->acceso->autorizar($actor);
        $query = $this->roles()->withCount([
            'permissions' => fn (Builder $query) => $query->useWritePdo()->where('guard_name', 'web'),
            'users as usuarios_visibles_count' => fn (Builder $query) => $this->acceso->limitarUsuarios($query->useWritePdo(), $actual),
        ]);

        if (($filtros['buscar'] ?? '') !== '') {
            $query->where('name', 'like', '%'.$filtros['buscar'].'%');
        }
        if (($filtros['tipo'] ?? '') === 'canonico') {
            $query->whereIn('name', $this->nombresCanonicos());
        } elseif (($filtros['tipo'] ?? '') === 'personalizado') {
            $query->whereNotIn('name', $this->nombresCanonicos());
        }

        return $query->orderBy('name')->orderBy('id')->paginate(12)
            ->withQueryString()->through(fn (Role $rol) => [
                ...$this->identificar($rol),
                'permisos' => $rol->permissions_count,
                'usuarios_visibles' => $rol->usuarios_visibles_count,
            ]);
    }

    public function detalle(User $actor, int $id): array
    {
        $actual = $this->acceso->autorizar($actor);
        $rol = $this->roles()->with([
            'permissions' => fn ($query) => $query->useWritePdo()->where('guard_name', 'web')->orderBy('name'),
        ])->findOrFail($id);
        $permisos = $rol->permissions->map(fn (Permission $permiso) => $this->catalogo->describir($permiso));
        $miembros = $this->acceso->limitarUsuarios($rol->users()->getQuery()->useWritePdo(), $actual)
            ->orderBy('users.id')->paginate(10, ['users.id', 'users.name', 'users.apellido'], 'miembros_pagina')
            ->withQueryString();
        $obligatorios = [];
        $directosClinicos = false;
        if ($rol->name === RoleEnum::KINESIOLOGO->value) {
            $registrados = Permission::query()->useWritePdo()->where('guard_name', 'web')
                ->whereIn('name', $this->catalogo->nombresObligatorios())->get()->keyBy('name');
            foreach ($this->catalogo->nombresObligatorios() as $nombre) {
                $obligatorios[] = [
                    ...$this->catalogo->definicion($nombre),
                    'registrado' => $registrados->has($nombre),
                    'asociado' => $rol->permissions->contains('name', $nombre),
                ];
            }
            // Solo informa la situación provisional; nunca suma concesiones directas al rol.
            $directosClinicos = DB::table(config('permission.table_names.model_has_permissions'))
                ->useWritePdo()->whereIn('permission_id', $registrados->pluck('id'))->exists();
        }

        return [
            'rol' => $this->identificar($rol),
            'reservas' => Schema::hasTable('role_name_reservations')
                ? DB::table('role_name_reservations')->useWritePdo()->where('role_id', $rol->id)->orderBy('id')->pluck('denomination')
                : collect(),
            'permisos' => $permisos,
            'miembros' => $miembros,
            'obligatorios' => $obligatorios,
            'directosClinicos' => $directosClinicos,
        ];
    }

    public function catalogo(User $actor): array
    {
        $this->acceso->autorizar($actor);
        $permisos = Permission::query()->useWritePdo()->where('guard_name', 'web')->with([
            'roles' => fn ($query) => $query->useWritePdo()->where('guard_name', 'web')->orderBy('name'),
        ])->orderBy('name')->get()->map(fn (Permission $permiso) => [
            ...$this->catalogo->describir($permiso),
            'roles' => $permiso->roles->map(fn (Role $rol) => $this->identificar($rol)),
        ]);

        return [
            'permisos' => $permisos->where('reconocido', true),
            'incidencias' => $permisos->where('reconocido', false),
        ];
    }

    private function roles(): Builder
    {
        $modelo = config('permission.models.role');

        return $modelo::query()->useWritePdo()->where('guard_name', 'web');
    }

    private function identificar(Role $rol): array
    {
        // GRP-01 lee el esquema existente. La identidad persistente de AT-02 se incorporará con la gestión.
        $canonico = RoleEnum::tryFrom($rol->name) !== null;

        return ['id' => $rol->getKey(), 'nombre' => $rol->name, 'canonico' => $canonico,
            'tipo' => $canonico ? 'Canónico' : 'Personalizado',
            'proteccion' => $canonico ? 'Protegido: no admite renombrado ni baja' : 'Ordinario'];
    }

    private function nombresCanonicos(): array
    {
        return array_map(fn (RoleEnum $rol) => $rol->value, RoleEnum::cases());
    }
}
