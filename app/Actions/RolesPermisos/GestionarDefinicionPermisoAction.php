<?php

namespace App\Actions\RolesPermisos;

use App\Models\User;
use App\Policies\PermisoPolicy;
use App\Services\Agenda\RelojAplicacion;
use App\Services\RolesPermisos\CatalogoPermisosFuncionales;
use App\Services\RolesPermisos\ConfirmarGestionRolesService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;

final class GestionarDefinicionPermisoAction
{
    public const OPERACIONES = ['permiso_crear', 'permiso_editar', 'permiso_baja'];

    public function __construct(private readonly CatalogoPermisosFuncionales $catalogo) {}

    public function ejecutar(User $actor, string $sesion, string $contexto, string $operacion, int $objetivo): array
    {
        return app(ConfirmarGestionRolesService::class)->ejecutar($actor, $sesion, $contexto, $operacion, $objetivo, $this->guardar(...));
    }

    public function preparar(User $actor, string $operacion, int $objetivo, array $propuesta, bool $bloquear = false): array
    {
        abort_unless($this->catalogo->administracionDisponible(), 503, 'La administración de permisos requiere actualizar el esquema.');
        $query = Permission::query()->useWritePdo()->where('guard_name', 'web');
        $permiso = null;
        $roles = [];
        $antes = [];

        if ($operacion === 'permiso_crear') {
            abort_unless(app(PermisoPolicy::class)->crear($actor), 403);
            $clave = $propuesta['funcion'];
            if (! array_key_exists($clave, $this->catalogo->opcionesAlta())) {
                throw ValidationException::withMessages(['funcion' => 'Seleccioná una función disponible.']);
            }
            if ((clone $query)->where('capability_key', $clave)->whereNull('retired_at')->exists()) {
                throw ValidationException::withMessages(['funcion' => 'Ya hay un permiso activo para la función seleccionada.']);
            }
            $base = 'permiso.catalogos.'.$clave;
            $codigo = $base;
            for ($sufijo = 2; (clone $query)->where('name', $codigo)->exists(); $sufijo++) {
                $codigo = $base.'.'.$sufijo;
            }
            $despues = [
                'name' => $codigo, 'guard_name' => 'web', 'capability_key' => $clave,
                'display_name' => $propuesta['nombre'], 'description' => $propuesta['descripcion'],
            ];
        } else {
            $permiso = ($bloquear ? $query->lockForUpdate() : $query)->findOrFail($objetivo);
            abort_unless(app(PermisoPolicy::class)->administrar($actor, $permiso, $bloquear), 403);
            $rolesQuery = DB::table('role_has_permissions')->useWritePdo()
                ->join('roles', 'roles.id', '=', 'role_has_permissions.role_id')
                ->where('permission_id', $objetivo)->orderBy('roles.id');
            $roles = ($bloquear ? $rolesQuery->lockForUpdate() : $rolesQuery)
                ->get(['roles.id', 'roles.deleted_at'])->map(fn ($rol) => (array) $rol)->all();
            $antes = $permiso->only(['name', 'guard_name', 'capability_key', 'display_name', 'description', 'retired_at']);
            $despues = $antes;
            if ($operacion === 'permiso_baja') {
                abort_if(collect($roles)->contains(fn (array $rol) => $rol['deleted_at'] === null), 409, 'Retirá primero este permiso de los roles vigentes que lo heredan.');
                $despues['retired_at'] = app(RelojAplicacion::class)->ahora()->toDateTimeString();
            } else {
                $despues['display_name'] = $propuesta['nombre'];
                $despues['description'] = $propuesta['descripcion'];
            }
        }

        return [
            'permiso' => $permiso, 'propuesta' => $propuesta, 'antes' => $antes, 'despues' => $despues,
            'snapshot' => $permiso ? ['permiso' => $antes, 'roles' => $roles] : ['name' => $despues['name'], 'funcion' => $this->catalogo->funcion($clave)],
            'cambia' => $antes !== $despues, 'resultado' => ['permiso_id' => $objetivo], 'roles' => $roles,
        ];
    }

    private function guardar(array $revision): Permission
    {
        $permiso = $revision['permiso'] ?? new Permission;
        // Spatie invalida en saved. La confirmación invalida una sola vez después del commit.
        $permiso->forceFill($revision['despues'])->saveQuietly();

        return $permiso;
    }
}
