<?php

declare(strict_types=1);

use App\Enums\RoleEnum;
use App\Models\Role;
use App\Models\User;
use App\Services\RolesPermisos\CatalogoPermisosFuncionales;
use App\Services\RolesPermisos\ConciliarIdentidadRolesService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;

return static function (string $phase): array {
    $password = bin2hex(random_bytes(16));

    return DB::transaction(static function () use ($password, $phase): array {
        $roles = [];
        foreach (RoleEnum::cases() as $role) {
            $roles[$role->value] = Role::create(['name' => $role->value, 'guard_name' => 'web']);
        }
        foreach ([
            'bajaBloqueada' => 'Baja con cuenta inactiva E2E',
            'configuracion' => 'Configuración Catálogos E2E',
            'origen' => 'Asignación anterior E2E',
            'destino' => 'Asignación propuesta E2E',
            'vacio' => 'Rol sin permisos E2E',
            'crud' => 'Rol consumidor CRUD E2E',
            'conflicto' => 'Rol para conflicto E2E',
        ] as $key => $name) {
            $roles[$key] = Role::create(['name' => $name, 'guard_name' => 'web']);
        }
        // El listado pagina de a 12. El rol 14 queda en la segunda página del filtro.
        for ($index = 1; $index <= 14; $index++) {
            $roles['listado'] = Role::create(['name' => sprintf('Muestra paginada E2E %02d', $index), 'guard_name' => 'web']);
        }
        $historicalName = 'Denominación histórica E2E';
        app(ConciliarIdentidadRolesService::class)->ejecutar([$roles['listado']->id => [$historicalName]], true);

        $permissions = [];
        foreach ([
            'consultarColegios' => ['colegios.consultar', 'Consulta de colegios E2E'],
            'gestionarColegios' => ['colegios.gestionar', 'Gestión de colegios E2E'],
            'consultarEspecialidades' => ['especialidades.consultar', 'Consulta de especialidades E2E'],
        ] as $key => [$capability, $label]) {
            $permissions[$key] = Permission::create([
                'name' => 'permiso.catalogos.'.$capability, 'guard_name' => 'web',
                'display_name' => $label, 'description' => 'Definición sintética para la campaña GRP.', 'capability_key' => $capability,
            ]);
        }
        $permissions['consultaGeneral'] = Permission::findByName('catalogos.consultar', 'web');
        $clinical = app(CatalogoPermisosFuncionales::class)->nombresObligatorios();
        foreach ($clinical as $code) {
            Permission::findOrCreate($code, 'web');
        }
        $directCode = 'historias-clinicas.abrir';
        $clinicalInherited = $phase === 'herencia_activa' ? $clinical : array_diff($clinical, [$directCode]);
        $roles['kinesiologo']->syncPermissions(array_values($clinicalInherited));
        $roles['listado']->givePermissionTo($permissions['consultaGeneral']);
        $roles['configuracion']->givePermissionTo($permissions['consultarEspecialidades']);
        $roles['origen']->givePermissionTo($permissions['consultaGeneral']);
        $roles['destino']->givePermissionTo($permissions['consultarColegios']);

        $accounts = [];
        foreach ([
            'administrador' => 'administrador', 'superadmin' => 'superadmin', 'ordinario' => 'vacio',
            'visible' => 'listado', 'inactivo' => 'bajaBloqueada', 'beneficiario' => 'configuracion',
            'beneficiarioDos' => 'configuracion', 'sustituir' => 'origen', 'inconsistente' => 'origen',
            'clinico' => 'kinesiologo', 'consumidorCrud' => 'crud',
        ] as $label => $role) {
            $user = User::factory()->create([
                'name' => 'Cuenta E2E', 'apellido' => $label, 'email' => strtolower($label).'@grp-e2e.invalid',
                'email_verified_at' => now(), 'activo' => $label !== 'inactivo', 'password' => Hash::make($password),
            ]);
            $user->assignRole($roles[$role]);
            if ($label === 'inconsistente') {
                $user->assignRole($roles['vacio']);
            }
            if ($label === 'clinico') {
                $user->givePermissionTo($directCode);
            }
            $accounts[$label] = $user->only(['email', 'id', 'name', 'apellido']);
        }
        DB::table('role_module_state')->where('id', 1)->update(['phase' => $phase]);

        return [
            'accounts' => $accounts, 'phase' => $phase, 'historicalName' => $historicalName,
            'roles' => array_map(static fn (Role $role) => $role->only(['id', 'name']), $roles),
            'permissions' => array_map(static fn (Permission $permission) => $permission->only(['id', 'name', 'display_name']), $permissions),
        ];
    });
};
