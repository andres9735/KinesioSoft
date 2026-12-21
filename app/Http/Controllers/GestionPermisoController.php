<?php

namespace App\Http\Controllers;

use App\Actions\RolesPermisos\GestionarDefinicionPermisoAction;
use App\Http\Requests\GestionPermisoRequest;
use App\Policies\PermisoPolicy;
use App\Services\RolesPermisos\AccesoConsultaRoles;
use App\Services\RolesPermisos\CatalogoPermisosFuncionales;
use App\Services\RolesPermisos\ContextoGestionRoles;
use App\Services\RolesPermisos\EstadoGestionRoles;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class GestionPermisoController extends Controller
{
    public function __construct(private readonly CatalogoPermisosFuncionales $catalogo) {}

    public function detalle(Request $request, int $permiso)
    {
        app(AccesoConsultaRoles::class)->autorizar($request->user());
        $modelo = $this->buscar($permiso);
        $datos = $this->catalogo->describir($modelo);
        abort_unless($datos['reconocido'], 404);
        $asociaciones = $modelo->roles()->withoutGlobalScope('vigente')->useWritePdo()->where('roles.guard_name', 'web')
            ->orderBy('roles.name')->get();

        return response()->view('roles.permiso-detalle', [
            'permiso' => $datos, 'roles' => $asociaciones->whereNull('deleted_at'),
            'historicos' => $asociaciones->whereNotNull('deleted_at'),
            'administrable' => $this->catalogo->administracionDisponible() && app(PermisoPolicy::class)->administrar($request->user(), $modelo),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function formulario(GestionPermisoRequest $request, int $permiso = 0)
    {
        app(EstadoGestionRoles::class)->exigir();
        abort_unless($this->catalogo->administracionDisponible(), 503);

        return $this->mostrarFormulario($request, $permiso);
    }

    public function revisar(GestionPermisoRequest $request, GestionarDefinicionPermisoAction $accion, int $permiso = 0)
    {
        $estado = app(EstadoGestionRoles::class)->exigir();
        $operacion = $request->operacion();
        try {
            $revision = $accion->preparar($request->user(), $operacion, $permiso, $request->validated());
        } catch (HttpExceptionInterface $error) {
            if ($error->getStatusCode() !== 409) {
                throw $error;
            }

            return $this->error($error->getMessage(), 409);
        }
        $contexto = app(ContextoGestionRoles::class)->emitir($request->user(), $request->session()->getId(), $operacion,
            $permiso, $revision['propuesta'], $revision['snapshot'], (int) $estado->revision);

        return $this->mostrarFormulario($request, $permiso, $revision, $contexto);
    }

    public function confirmar(GestionPermisoRequest $request, GestionarDefinicionPermisoAction $accion, int $permiso = 0)
    {
        try {
            $resultado = $accion->ejecutar($request->user(), $request->session()->getId(), $request->validated('contexto'), $request->operacion(), $permiso);
        } catch (QueryException) {
            return $this->error('No se pudo confirmar la operación. Consultá el estado antes de repetirla.', 503);
        } catch (ValidationException $error) {
            if ($request->expectsJson()) {
                throw $error;
            }

            return $this->error($error->getMessage(), 422);
        } catch (HttpExceptionInterface $error) {
            if (! in_array($error->getStatusCode(), [409, 503], true)) {
                throw $error;
            }

            return $this->error($error->getMessage(), $error->getStatusCode());
        }

        $mensaje = match ($request->operacion()) {
            'permiso_crear' => 'Permiso creado.',
            'permiso_editar' => 'Permiso actualizado.',
            default => 'Permiso dado de baja.',
        };

        return redirect()->route('permisos.detalle', $resultado['permiso_id'])
            ->with($resultado['modificado'] ? 'success' : 'info', $resultado['modificado'] ? $mensaje : 'No hay cambios efectivos.')
            ->header('Cache-Control', 'private, no-store');
    }

    private function mostrarFormulario(GestionPermisoRequest $request, int $id, ?array $revision = null, ?string $contexto = null)
    {
        $policy = app(PermisoPolicy::class);
        $modelo = $id ? $this->buscar($id) : null;
        abort_unless($modelo ? $policy->administrar($request->user(), $modelo) : $policy->crear($request->user()), 403);
        $permiso = $modelo ? $this->catalogo->describir($modelo) : null;
        $rolesVigentes = $revision
            ? collect($revision['roles'])->whereNull('deleted_at')->count()
            : ($modelo?->roles()->useWritePdo()->count() ?? 0);
        $operacion = str_replace('permiso_', '', $request->operacion());
        $opciones = $this->catalogo->opcionesAlta();

        return response()->view('roles.permiso-formulario', compact('id', 'permiso', 'rolesVigentes', 'operacion', 'opciones', 'revision', 'contexto'))
            ->header('Cache-Control', 'private, no-store');
    }

    private function buscar(int $id): Permission
    {
        return Permission::query()->useWritePdo()->where('guard_name', 'web')->findOrFail($id);
    }

    private function error(string $mensaje, int $estado)
    {
        return response()->view('roles.permiso-error', compact('mensaje'), $estado)->header('Cache-Control', 'private, no-store');
    }
}
