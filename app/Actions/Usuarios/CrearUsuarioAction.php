<?php

namespace App\Actions\Usuarios;

use App\Actions\Pacientes\CrearPerfilPacienteAction;
use App\Enums\RoleEnum;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditoriaService;
use App\Services\RolesPermisos\CatalogoPermisosFuncionales;
use App\Services\RolesPermisos\ResolverPermisosEfectivos;
use App\Services\RolesPermisos\RolesAsignablesService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

final class CrearUsuarioAction
{
    public function __construct(
        private readonly CrearPerfilPacienteAction $crearPerfilPacienteAction,
        private readonly AuditoriaService $auditoriaService
    ) {}

    /**
     * @param array{
     *     name: string,
     *     apellido: string,
     *     email: string,
     *     password: string
     * } $data
     */
    public function ejecutar(array $data, RoleEnum|Role $rol): User
    {
        return DB::transaction(function () use ($data, $rol): User {
            if (Schema::hasTable('role_module_state')) {
                $estadoRoles = DB::table('role_module_state')->where('id', 1)->lockForUpdate()->first();
                abort_if($estadoRoles?->phase === 'herencia_pendiente_verificacion', 503, 'La administración de accesos está temporalmente en verificación.');
            }
            if ($rol instanceof Role) {
                $actor = auth()->user();
                abort_unless($actor && array_key_exists($rol->name, app(RolesAsignablesService::class)->listar($actor)), 403);
                $rol = Role::query()->whereKey($rol->id)->lockForUpdate()->firstOrFail();
                foreach (app(ResolverPermisosEfectivos::class)->permisos($rol, true) as $permiso) {
                    abort_unless(app(CatalogoPermisosFuncionales::class)->compatible($permiso, $rol), 409, 'El rol contiene permisos incompatibles.');
                }
            }
            $nombreRol = $rol instanceof RoleEnum ? $rol->value : $rol->name;
            $user = User::create([
                'name' => $data['name'],
                'apellido' => $data['apellido'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'activo' => true,
            ]);

            $user->assignRole($nombreRol);

            if ($nombreRol === RoleEnum::PACIENTE->value) {
                $this->crearPerfilPacienteAction->ejecutar($user);
            }

            $this->auditoriaService->registrar(
                evento: 'usuario_creado',
                modulo: 'Usuarios',
                auditable: $user,
                valoresNuevos: [
                    'name' => $user->name,
                    'apellido' => $user->apellido,
                    'email' => $user->email,
                    'activo' => (bool) $user->activo,
                    'rol' => $nombreRol,
                ]
            );

            if (Schema::hasTable('role_module_state')) {
                DB::table('role_module_state')->where('id', 1)->increment('revision');
            }

            return $user;
        });
    }
}
