<?php

namespace App\Http\Controllers;

use App\Actions\RolesPermisos\CambiarRolUsuarioAction;
use App\Http\Requests\GestionRolesRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\RolesPermisos\AccesoConsultaRoles;
use App\Services\RolesPermisos\CatalogoPermisosFuncionales;
use App\Services\RolesPermisos\ContextoGestionRoles;
use App\Services\RolesPermisos\EstadoGestionRoles;
use App\Services\RolesPermisos\ResolverPermisosEfectivos;
use App\Services\RolesPermisos\RevisarGestionRolesService;
use App\Services\RolesPermisos\RolesAsignablesService;
use Illuminate\Database\QueryException;

final class RolesUsuarioController extends Controller
{
    public function edit(GestionRolesRequest $request, int $user)
    {
        app(EstadoGestionRoles::class)->exigir();
        $usuario = app(AccesoConsultaRoles::class)->limitarUsuarios(User::query(), $request->user())->findOrFail($user);
        abort_if($usuario->id === $request->user()->id, 403, 'No podés modificar tu propio rol.');
        $rolActual = app(ResolverPermisosEfectivos::class)->rol($usuario);
        abort_unless($rolActual, 409, 'La cuenta no tiene un único rol vigente.');
        $roles = app(RolesAsignablesService::class)->destinos($request->user(), $rolActual);

        return response()->view('usuarios.rol', compact('usuario', 'rolActual', 'roles'))->header('Cache-Control', 'private, no-store');
    }

    public function review(GestionRolesRequest $request, int $user)
    {
        $estado = app(EstadoGestionRoles::class)->exigir();
        $operacion = 'asignar';
        $revision = app(RevisarGestionRolesService::class)->preparar($request->user(), $operacion, $user, $request->validated());
        $contexto = app(ContextoGestionRoles::class)->emitir($request->user(), $request->session()->getId(), $operacion,
            $user, $revision['propuesta'], $revision['snapshot'], (int) $estado->revision);
        $destino = route('usuarios.roles.confirmar', $user);
        $metodo = 'PUT';
        $usuario = $revision['usuario'];
        $rolActual = Role::query()->useWritePdo()->findOrFail($revision['antes']['role_id']);
        $roles = app(RolesAsignablesService::class)->destinos($request->user(), $rolActual);
        $definiciones = app(CatalogoPermisosFuncionales::class)->definicionesPara(array_merge(...array_values($revision['diferencias'])));
        unset($revision['snapshot']);

        return response()->view('usuarios.rol', compact('usuario', 'rolActual', 'roles', 'revision', 'contexto', 'destino', 'metodo', 'operacion', 'definiciones'))->header('Cache-Control', 'private, no-store');
    }

    public function update(GestionRolesRequest $request, int $user)
    {
        try {
            $resultado = app(CambiarRolUsuarioAction::class)->ejecutar($request->user(), $user, $request->validated('contexto'), $request->session()->getId());

            return redirect()->route('usuarios.index')
                ->with($resultado['modificado'] ? 'success' : 'info', $resultado['modificado'] ? 'Se actualizó el único rol del usuario.' : 'No hay cambios efectivos.')
                ->header('Cache-Control', 'private, no-store');
        } catch (QueryException) {
            return response()->view('roles.error', ['mensaje' => 'No se pudo confirmar el cambio. Consultá el estado antes de repetirlo.'], 503)->header('Cache-Control', 'private, no-store');
        }
    }
}
