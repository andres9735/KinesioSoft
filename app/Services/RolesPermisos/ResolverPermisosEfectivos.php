<?php

namespace App\Services\RolesPermisos;

use App\Enums\RoleEnum;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;

final class ResolverPermisosEfectivos
{
    public function rol(User $usuario, bool $bloquear = false): ?Role
    {
        $query = DB::table('model_has_roles')->useWritePdo()
            ->where('model_type', $usuario->getMorphClass())->where('model_id', $usuario->id)->orderBy('role_id');
        $ids = ($bloquear ? $query->lockForUpdate() : $query)->pluck('role_id');
        if ($ids->count() !== 1) {
            return null;
        }
        $query = Role::query()->useWritePdo()->whereKey($ids->first())->where('guard_name', 'web');
        $rol = ($bloquear ? $query->lockForUpdate() : $query)->first();
        if ($rol && array_key_exists('canonical_code', $rol->getAttributes())
            && $rol->canonical_code !== RoleEnum::tryFrom($rol->name)?->value) {
            // Compatibilidad de consulta antes de conciliar el esquema ampliado.
            $preparado = Schema::hasTable('role_module_state') && DB::table('role_module_state')->useWritePdo()
                ->where('id', 1)->whereIn('phase', ['identidades_preparadas', 'herencia_activa'])->exists();
            if ($rol->canonical_code !== null || $preparado) {
                return null;
            }
        }

        return $rol;
    }

    public function permisos(Role $rol, bool $bloquear = false): array
    {
        return $this->definicionesHeredadas($rol, $bloquear)->pluck('name')->all();
    }

    private function definicionesHeredadas(Role $rol, bool $bloquear = false): Collection
    {
        $query = DB::table('role_has_permissions')->useWritePdo()->where('role_id', $rol->id)->orderBy('permission_id');
        $ids = ($bloquear ? $query->lockForUpdate() : $query)->pluck('permission_id');
        $query = Permission::query()->useWritePdo()->whereIn('id', $ids)->where('guard_name', 'web')->orderBy('name');

        return ($bloquear ? $query->lockForUpdate() : $query)->get()->whereNull('retired_at');
    }

    public function permite(User $usuario, string $permiso, bool $bloquear = false): bool
    {
        $query = User::query()->useWritePdo()->whereKey($usuario->id);
        $actual = ($bloquear ? $query->lockForUpdate() : $query)->first();
        if (! $actual || ! $actual->activo || ! $actual->hasVerifiedEmail() || ! ($rol = $this->rol($actual, $bloquear))) {
            return false;
        }
        $catalogo = app(CatalogoPermisosFuncionales::class);
        if (! $catalogo->compatible($permiso, $rol)) {
            return false;
        }
        if (in_array($permiso, $this->permisos($rol, $bloquear), true)) {
            return true;
        }
        // Compatibilidad temporal explícita de AT-10. Nunca se extiende a los permisos nuevos.
        if (! in_array($permiso, $catalogo->nombresObligatorios(), true) || $this->herenciaActivada()) {
            return false;
        }
        $query = DB::table('model_has_permissions')->useWritePdo()
            ->where('model_type', $actual->getMorphClass())->where('model_id', $actual->id)->orderBy('permission_id');
        $ids = ($bloquear ? $query->lockForUpdate() : $query)->pluck('permission_id');

        return DB::table('permissions')->useWritePdo()->whereIn('id', $ids)->where('guard_name', 'web')->where('name', $permiso)->exists();
    }

    public function catalogos(User $usuario, bool $escritura = false, ?string $ambito = null): bool
    {
        $permisos = $this->accesosCatalogos($usuario);
        $consulta = isset($permisos['general.consultar']) || isset($permisos[$ambito.'.consultar']);
        $gestion = isset($permisos['general.consultar'], $permisos['general.gestionar']) || isset($permisos[$ambito.'.gestionar']);

        return $consulta && (! $escritura || $gestion);
    }

    public function accesosCatalogos(User $usuario): array
    {
        if (app(AccesoConsultaRoles::class)->actorVigente($usuario) !== null) {
            return ['general.consultar' => true, 'general.gestionar' => true];
        }
        $actual = User::query()->useWritePdo()->find($usuario->id);
        if (! $actual || ! $actual->activo || ! $actual->hasVerifiedEmail() || ! ($rol = $this->rol($actual))) {
            return [];
        }
        $catalogo = app(CatalogoPermisosFuncionales::class);
        $permisos = [];
        foreach ($this->definicionesHeredadas($rol) as $permiso) {
            if (! $catalogo->compatible($permiso->name, $rol, $permiso)) {
                continue;
            }
            $clave = match ($permiso->name) {
                'catalogos.consultar' => 'general.consultar',
                'catalogos.gestionar' => 'general.gestionar',
                default => $permiso->capability_key,
            };
            if ($clave !== null && ! in_array($permiso->name, $catalogo->nombresObligatorios(), true)) {
                $permisos[$clave] = true;
            }
        }

        return $permisos;
    }

    public function puedeEntrarCatalogos(User $usuario): bool
    {
        return collect(array_keys($this->accesosCatalogos($usuario)))->contains(fn (string $clave) => str_ends_with($clave, '.consultar'));
    }

    public function herenciaActivada(): bool
    {
        return Schema::hasTable('role_module_state')
            && in_array(DB::table('role_module_state')->useWritePdo()->where('id', 1)->value('phase'), ['herencia_pendiente_verificacion', 'herencia_activa'], true);
    }
}
