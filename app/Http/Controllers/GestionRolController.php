<?php

namespace App\Http\Controllers;

use App\Actions\RolesPermisos\ConfigurarPermisosRolAction;
use App\Actions\RolesPermisos\DarBajaRolAction;
use App\Actions\RolesPermisos\RenombrarRolAction;
use App\Http\Requests\GestionRolesRequest;
use App\Models\Role;
use App\Policies\RolPolicy;
use App\Services\RolesPermisos\CatalogoPermisosFuncionales;
use App\Services\RolesPermisos\ContextoGestionRoles;
use App\Services\RolesPermisos\EstadoGestionRoles;
use App\Services\RolesPermisos\ResolverPermisosEfectivos;
use App\Services\RolesPermisos\RevisarGestionRolesService;
use Illuminate\Database\QueryException;
use Spatie\Permission\Models\Permission;

final class GestionRolController extends Controller
{
    public function renombrar(GestionRolesRequest $request, int $rol)
    {
        return $this->formulario($request, $rol, 'renombrar');
    }

    public function baja(GestionRolesRequest $request, int $rol)
    {
        return $this->formulario($request, $rol, 'baja');
    }

    public function permisos(GestionRolesRequest $request, int $rol)
    {
        return $this->formulario($request, $rol, 'permisos');
    }

    public function revisarRenombrado(GestionRolesRequest $request, int $rol)
    {
        return $this->revisar($request, $rol, 'renombrar');
    }

    public function revisarBaja(GestionRolesRequest $request, int $rol)
    {
        return $this->revisar($request, $rol, 'baja');
    }

    public function revisarPermisos(GestionRolesRequest $request, int $rol)
    {
        return $this->revisar($request, $rol, 'permisos');
    }

    public function confirmarRenombrado(GestionRolesRequest $request, int $rol)
    {
        return $this->confirmar($request, $rol, RenombrarRolAction::class);
    }

    public function confirmarBaja(GestionRolesRequest $request, int $rol)
    {
        return $this->confirmar($request, $rol, DarBajaRolAction::class);
    }

    public function confirmarPermisos(GestionRolesRequest $request, int $rol)
    {
        return $this->confirmar($request, $rol, ConfigurarPermisosRolAction::class);
    }

    private function formulario(GestionRolesRequest $request, int $id, string $operacion)
    {
        app(EstadoGestionRoles::class)->exigir();
        $rol = Role::query()->where('guard_name', 'web')->findOrFail($id);
        $facultad = match ($operacion) {
            'renombrar' => 'renombrarRol', 'baja' => 'darBajaRol', default => 'configurarPermisosRol'
        };
        abort_unless(app(RolPolicy::class)->{$facultad}($request->user(), $rol), 403);
        $permisosActuales = app(ResolverPermisosEfectivos::class)->permisos($rol);
        $propuesta = match ($operacion) {
            'renombrar' => ['denominacion' => $rol->name],
            'permisos' => ['permisos' => $rol->permissions()->pluck('permissions.id')->all()],
            default => [],
        };
        // Configurar un kinesiologo provisional informa el requisito AT-10 sin mutarlo.
        if ($operacion !== 'permisos' || $rol->name !== 'kinesiologo'
            || array_diff(app(CatalogoPermisosFuncionales::class)->nombresObligatorios(), $permisosActuales) === []) {
            app(RevisarGestionRolesService::class)->preparar($request->user(), $operacion, $id, $propuesta);
        }
        abort_if($operacion === 'permisos' && in_array($rol->name, ['superadmin', 'administrador', 'paciente'], true), 403);

        return response()->view('roles.operacion', $this->datosFormulario($rol, $operacion, $permisosActuales))->header('Cache-Control', 'private, no-store');
    }

    private function datosFormulario(Role $rol, string $operacion, array $permisosActuales): array
    {
        $titulo = match ($operacion) {
            'renombrar' => 'Renombrar rol', 'baja' => 'Dar de baja rol', default => 'Configurar permisos'
        };

        if ($operacion !== 'permisos') {
            return compact('rol', 'operacion', 'titulo');
        }

        $catalogo = app(CatalogoPermisosFuncionales::class);
        $opciones = Permission::query()->where('guard_name', 'web')->orderBy('name')->get()
            ->filter(fn ($permiso) => $catalogo->compatible($permiso->name, $rol, $permiso))
            ->map($catalogo->describir(...));
        $transicionPendiente = $rol->name === 'kinesiologo' && array_diff($catalogo->nombresObligatorios(), $permisosActuales) !== [];

        return compact('rol', 'operacion', 'titulo', 'opciones', 'permisosActuales', 'transicionPendiente');
    }

    private function revisar(GestionRolesRequest $request, int $rol, string $operacion)
    {
        $estado = app(EstadoGestionRoles::class)->exigir();
        $revision = app(RevisarGestionRolesService::class)->preparar($request->user(), $operacion, $rol, $request->validated());
        $contexto = app(ContextoGestionRoles::class)->emitir($request->user(), $request->session()->getId(), $operacion,
            $rol, $revision['propuesta'], $revision['snapshot'], (int) $estado->revision);
        $destino = route('roles.'.$operacion.'.confirmar', $rol);
        $metodo = match ($operacion) {
            'baja' => 'DELETE', default => 'PUT'
        };
        $formulario = $this->datosFormulario($revision['rol'], $operacion, $revision['antes']['permisos'] ?? []);
        $totalAsignados = count($revision['snapshot']['miembros']);
        $definiciones = $operacion === 'permisos'
            ? app(CatalogoPermisosFuncionales::class)->definicionesPara(array_merge(...array_values($revision['diferencias'])))
            : [];
        unset($revision['snapshot'], $revision['despues']['beneficiarios']);

        return response()->view('roles.operacion', $formulario + compact('revision', 'contexto', 'destino', 'metodo', 'totalAsignados', 'definiciones'))->header('Cache-Control', 'private, no-store');
    }

    private function confirmar(GestionRolesRequest $request, int $rol, string $action)
    {
        try {
            $resultado = app($action)->ejecutar($request->user(), $rol, $request->validated('contexto'), $request->session()->getId());

            return redirect()->route('roles.index')
                ->with($resultado['modificado'] ? 'success' : 'info', $resultado['modificado'] ? 'La operación se confirmó correctamente.' : 'No hay cambios efectivos.')
                ->header('Cache-Control', 'private, no-store');
        } catch (QueryException) {
            return response()->view('roles.error', ['mensaje' => 'No se pudo confirmar la operación. Consultá el estado antes de repetirla.'], 503)->header('Cache-Control', 'private, no-store');
        }
    }
}
