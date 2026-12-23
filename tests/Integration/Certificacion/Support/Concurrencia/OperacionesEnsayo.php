<?php

namespace Tests\Integration\Certificacion\Support\Concurrencia;

use App\Actions\RolesPermisos\CambiarRolUsuarioAction;
use App\Actions\RolesPermisos\ConfigurarPermisosRolAction;
use App\Actions\RolesPermisos\CrearRolPersonalizadoAction;
use App\Actions\RolesPermisos\DarBajaRolAction;
use App\Actions\RolesPermisos\RenombrarRolAction;
use App\Actions\Usuarios\CambiarEstadoUsuarioAction;
use App\Http\Middleware\EnsureAdminOrSuperadmin;
use App\Models\Role;
use App\Models\User;
use App\Policies\UserPolicy;
use App\Services\RolesPermisos\ContextoCreacionRol;
use App\Services\RolesPermisos\ContextoGestionRoles;
use App\Services\RolesPermisos\EstadoGestionRoles;
use App\Services\RolesPermisos\NormalizarDenominacionRol;
use App\Services\RolesPermisos\RevisarGestionRolesService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

final class OperacionesEnsayo
{
    public const SESION = 'bm3c-sesion-sintetica';

    public static function preparar(string $id, string $ns): array
    {
        return DB::transaction(function () use ($id, $ns) {
            app(EstadoGestionRoles::class)->exigir(true);
            app(EstadoGestionRoles::class)->verificarReservas();
            $perms = DB::table('permissions')->whereIn('id', [34, 35])->orderBy('id')->pluck('name')->all();
            if ($perms !== ['catalogos.consultar', 'catalogos.gestionar']) {
                throw new RuntimeException('Catálogos no coincidente.');
            }
            $last = str_starts_with($id, 'MDB-08/');
            if ($last && self::censo() !== 0) {
                throw new RuntimeException('MDB-08: no inactivar superadmins ajenos.');
            }
            $a = self::usuario($ns, 'actorA', $last ? 34 : 35);
            $b = ($id === 'MDB-03/creacion' || $id === 'MDB-03/revocacion' || $last)
                ? self::usuario($ns, 'actorB', $id === 'MDB-03/revocacion' || $last ? 34 : 35) : $a;
            $f = ['actorA' => (int) $a->id, 'actorB' => (int) $b->id];
            if (str_starts_with($id, 'MDB-04/')) {
                $f['rol'] = (int) self::rol($ns.'-rol')->id;
            }
            if (str_starts_with($id, 'MDB-05/') || $id === 'MDB-07/simultanea') {
                $base = self::rol($ns.'-base');
                $target = self::usuario($ns, 'cuenta', null);
                $target->assignRole($base);
                $f['usuario'] = (int) $target->id;
                $f['base'] = (int) $base->id;
                $f['destinoA'] = (int) self::rol($ns.'-destinoA')->id;
                if ($id === 'MDB-07/simultanea') {
                    $f['destinoB'] = (int) self::rol($ns.'-destinoB')->id;
                    Role::findOrFail($f['destinoA'])->givePermissionTo('catalogos.consultar');
                    Role::findOrFail($f['destinoB'])->givePermissionTo(['catalogos.consultar', 'catalogos.gestionar']);
                }
            }
            DB::table('role_module_state')->where('id', 1)->increment('revision');

            return $f;
        });
    }

    private static function usuario(string $ns, string $suffix, ?int $rol): User
    {
        // Nunca el password conocido de UserFactory: valor aleatorio no conservado.
        $u = new User;
        $u->forceFill(['name' => $ns.'-'.$suffix, 'apellido' => 'Certificacion', 'email' => strtolower($ns.'-'.$suffix).'@example.invalid',
            'password' => password_hash(bin2hex(random_bytes(48)), PASSWORD_BCRYPT, ['cost' => 4]),
            'email_verified_at' => now(), 'activo' => true, 'remember_token' => null])->save();
        if ($rol !== null) {
            $u->assignRole(Role::findOrFail($rol));
        }

        return $u;
    }

    private static function rol(string $nombre): Role
    {
        $r = Role::create(['name' => $nombre, 'guard_name' => 'web']);
        $n = app(NormalizarDenominacionRol::class)->normalizar($nombre);
        DB::table('role_name_reservations')->insert(['role_id' => $r->id, 'denomination' => $n['nombre'], 'normalized_key' => $n['clave'], 'normalizer_version' => 1, 'registered_at' => now()]);

        return $r;
    }

    public static function propuestas(string $id, string $ns, array $f): array
    {
        $a = User::findOrFail($f['actorA']);
        $b = User::findOrFail($f['actorB']);
        $r = (int) app(EstadoGestionRoles::class)->exigir()->revision;
        if (str_starts_with($id, 'MDB-03/')) {
            $n = app(NormalizarDenominacionRol::class)->normalizar($ns.'-Coordinación');
            $ctx = app(ContextoCreacionRol::class)->emitir($a, $n, $r, self::SESION);

            return ['A' => ['op' => 'crear', 'actor' => $a->id, 'contexto' => $ctx],
                'B' => $id === 'MDB-03/revocacion' ? ['op' => 'inactivar', 'actor' => $b->id, 'objetivo' => $a->id]
                    : ['op' => 'crear', 'actor' => $b->id, 'contexto' => $id === 'MDB-03/replay' ? $ctx : app(ContextoCreacionRol::class)->emitir($b, $n, $r, self::SESION)]];
        }
        if (str_starts_with($id, 'MDB-08/')) {
            return ['A' => ['op' => 'inactivar', 'actor' => $a->id, 'objetivo' => $a->id], 'B' => ['op' => 'inactivar', 'actor' => $b->id, 'objetivo' => $b->id]];
        }
        $specs = match ($id) {
            'MDB-04/renombrar' => [['renombrar', $f['rol'], ['denominacion' => $ns.'-NombreA']], ['renombrar', $f['rol'], ['denominacion' => $ns.'-NombreB']]],
            'MDB-04/permisos' => [['permisos', $f['rol'], ['permisos' => [34]]], ['permisos', $f['rol'], ['permisos' => [34, 35]]]],
            'MDB-05/asignacion-primero', 'MDB-05/baja-primero' => [['asignar', $f['usuario'], ['rol_id' => $f['destinoA']]], ['baja', $f['destinoA'], []]],
            'MDB-07/simultanea' => [['asignar', $f['usuario'], ['rol_id' => $f['destinoA']]], ['asignar', $f['usuario'], ['rol_id' => $f['destinoB']]]],
            default => throw new RuntimeException('Operación no seleccionada.'),
        };
        $out = [];
        foreach (['A', 'B'] as $i => $p) {
            [$op, $target, $proposal] = $specs[$i];
            $actor = $p === 'A' ? $a : $b;
            $rev = app(RevisarGestionRolesService::class)->preparar($actor, $op, $target, $proposal);
            $out[$p] = ['op' => $op, 'actor' => $actor->id, 'objetivo' => $target,
                'contexto' => app(ContextoGestionRoles::class)->emitir($actor, self::SESION, $op, $target, $rev['propuesta'], $rev['snapshot'], $r)];
        }

        return $out;
    }

    public static function ejecutar(User $actor, array $op): array
    {
        if ($op['op'] === 'crear') {
            $r = app(CrearRolPersonalizadoAction::class)->ejecutar($actor, $op['contexto'], self::SESION);

            return ['role_id' => (int) $r->id];
        }
        if ($op['op'] === 'inactivar') {
            return self::inactivar($actor, $op['objetivo']);
        }
        $class = match ($op['op']) {
            'renombrar' => RenombrarRolAction::class, 'permisos' => ConfigurarPermisosRolAction::class,
            'baja' => DarBajaRolAction::class, 'asignar' => CambiarRolUsuarioAction::class, default => throw new RuntimeException
        };

        return app($class)->ejecutar($actor, $op['objetivo'], $op['contexto'], self::SESION);
    }

    private static function inactivar(User $actor, int $objetivo): array
    {
        $conexion = DB::connection();
        if ($conexion->transactionLevel() !== 0 || $conexion->getPdo()->inTransaction() || Auth::user() !== $actor) {
            throw new RuntimeException('La inactivación requiere su actor autenticado y un PDO sin transacción exterior.');
        }
        $request = Request::create(route('usuarios.toggle-activo', ['user' => $objetivo]), 'PATCH');
        $ruta = app('router')->getRoutes()->match($request);
        if (! $ruta->named('usuarios.toggle-activo')) {
            throw new RuntimeException('Ruta de inactivación distinta del contrato del ensayo.');
        }
        $request->setRouteResolver(fn () => $ruta);
        $request->setUserResolver(Auth::userResolver());

        $anterior = app('request');
        $resultado = null;
        app()->instance('request', $request);
        try {
            $respuesta = app(EnsureAdminOrSuperadmin::class)->handle($request, function (Request $request) use (&$resultado): Response {
                $usuario = User::findOrFail($request->route('user'));
                abort_unless(app(UserPolicy::class)->toggleActivo($request->user(), $usuario), 403);
                Gate::authorize('toggleActivo', $usuario);
                $actualizado = app(CambiarEstadoUsuarioAction::class)->ejecutar($usuario);
                $resultado = ['user_id' => (int) $actualizado->id, 'activo' => (bool) $actualizado->activo];

                return new Response(status: 204);
            });
        } finally {
            app()->instance('request', $anterior);
        }
        if ($respuesta->getStatusCode() === 503) {
            abort(503, 'Error técnico del middleware durante la inactivación.');
        }
        if ($respuesta->getStatusCode() !== 204 || $resultado === null) {
            throw new RuntimeException('Respuesta inesperada del middleware de inactivación.');
        }

        return $resultado;
    }

    public static function censo(): int
    {
        return User::query()->where('activo', true)->whereHas('roles', fn ($q) => $q->where('name', 'superadmin')->where('guard_name', 'web'))->count();
    }

    public static function retirar(array $ids): void
    {
        DB::transaction(function () use ($ids): void {
            app(EstadoGestionRoles::class)->exigir(true);
            foreach ($ids['users'] ?? [] as $id) {
                DB::table('model_has_roles')->where('model_id', $id)->where('model_type', User::class)->delete();
                DB::table('model_has_permissions')->where('model_id', $id)->where('model_type', User::class)->delete();
                DB::table('users')->where('id', $id)->update(['activo' => false, 'remember_token' => null, 'updated_at' => now()]);
            }
            foreach ($ids['roles'] ?? [] as $id) {
                DB::table('role_has_permissions')->where('role_id', $id)->delete();
                if (DB::table('roles')->where('id', $id)->whereNull('deleted_at')->exists()) {
                    DB::table('roles')->where('id', $id)->update(['deleted_at' => now(), 'updated_at' => now()]);
                }
            }
            DB::table('role_module_state')->where('id', 1)->increment('revision');
        });
    }
}
