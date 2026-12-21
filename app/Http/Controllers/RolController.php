<?php

namespace App\Http\Controllers;

use App\Actions\RolesPermisos\CrearRolPersonalizadoAction;
use App\Http\Requests\ConfirmarCreacionRolRequest;
use App\Http\Requests\FiltrarRolesRequest;
use App\Http\Requests\RevisarCreacionRolRequest;
use App\Services\RolesPermisos\AccesoCreacionRoles;
use App\Services\RolesPermisos\CatalogoPermisosFuncionales;
use App\Services\RolesPermisos\ConsultarRolesService;
use App\Services\RolesPermisos\ContextoCreacionRol;
use App\Services\RolesPermisos\DisponibilidadDenominacionRol;
use App\Services\RolesPermisos\EstadoGestionRoles;
use App\Services\RolesPermisos\NormalizarDenominacionRol;
use App\Services\RolesPermisos\RegistrarRechazoGestionRoles;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class RolController extends Controller
{
    public function __construct(private readonly ConsultarRolesService $consultas) {}

    public function create(Request $request)
    {
        return $this->creacion(function () use ($request) {
            Gate::authorize('crearRolPersonalizado', Role::class);
            app(AccesoCreacionRoles::class)->autorizar($request->user());
            app(EstadoGestionRoles::class)->exigir();

            return response()->view('roles.create', ['delegables' => app(CatalogoPermisosFuncionales::class)->delegablesRegistrados()]);
        });
    }

    public function review(RevisarCreacionRolRequest $request)
    {
        return $this->creacion(function () use ($request) {
            Gate::authorize('crearRolPersonalizado', Role::class);
            $actor = app(AccesoCreacionRoles::class)->autorizar($request->user());
            $estado = app(EstadoGestionRoles::class)->exigir();
            $nombre = app(NormalizarDenominacionRol::class)->normalizar($request->validated('denominacion'));
            app(DisponibilidadDenominacionRol::class)->exigir($nombre, $actor);
            $contexto = app(ContextoCreacionRol::class)->emitir($actor, $nombre, (int) $estado->revision, $request->session()->getId());

            return response()->view('roles.review', [...compact('nombre', 'contexto'), 'delegables' => app(CatalogoPermisosFuncionales::class)->delegablesRegistrados()]);
        });
    }

    public function store(ConfirmarCreacionRolRequest $request)
    {
        return $this->creacion(function () use ($request) {
            Gate::authorize('crearRolPersonalizado', Role::class);
            $rol = app(CrearRolPersonalizadoAction::class)->ejecutar($request->user(), $request->validated('contexto'), $request->session()->getId());

            return redirect()->route('roles.show', $rol->id)->with('success', 'El rol personalizado se creó correctamente, sin permisos ni usuarios.');
        });
    }

    private function creacion(callable $accion)
    {
        try {
            return $accion()->header('Cache-Control', 'private, no-store');
        } catch (ValidationException $error) {
            if (request()->expectsJson()) {
                throw $error;
            }

            app(RegistrarRechazoGestionRoles::class)->registrarHttp(request(), $error);

            return redirect()->route('roles.create')->withErrors($error->errors())
                ->withInput(request()->only('denominacion'))->header('Cache-Control', 'private, no-store');
        } catch (QueryException) {
            return response()->view('roles.error', ['mensaje' => 'No se pudo confirmar la creación. Consultá el estado antes de volver a intentarlo.'], 503)
                ->header('Cache-Control', 'private, no-store');
        } catch (HttpException $error) {
            if (! in_array($error->getStatusCode(), [409, 503], true)) {
                throw $error;
            }

            return response()->view('roles.error', ['mensaje' => $error->getMessage()], $error->getStatusCode())
                ->header('Cache-Control', 'private, no-store');
        }
    }

    public function index(FiltrarRolesRequest $request): Response
    {
        try {
            Gate::authorize('consultarListadoRoles', Role::class);
            $filtros = $request->safe()->only(['buscar', 'tipo']);
            $roles = $this->consultas->listar($request->user(), $filtros);

            return response()->view('roles.index', compact('roles', 'filtros'))
                ->header('Cache-Control', 'private, no-store');
        } catch (QueryException) {
            return response()->view('roles.error', ['mensaje' => 'No se pudo recuperar el listado.'], 503)
                ->header('Cache-Control', 'private, no-store');
        }
    }

    public function show(FiltrarRolesRequest $request, string $rol): Response
    {
        try {
            Gate::authorize('consultarDetalleRol', Role::class);
            $datos = $this->consultas->detalle($request->user(), (int) $rol);
            $volver = $request->safe()->only(['buscar', 'tipo', 'page']);

            return response()->view('roles.show', [...$datos, 'volver' => $volver])
                ->header('Cache-Control', 'private, no-store');
        } catch (QueryException) {
            return response()->view('roles.error', ['mensaje' => 'No se pudo recuperar el detalle del rol.'], 503)
                ->header('Cache-Control', 'private, no-store');
        }
    }
}
