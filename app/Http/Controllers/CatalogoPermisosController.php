<?php

namespace App\Http\Controllers;

use App\Services\RolesPermisos\CatalogoPermisosFuncionales;
use App\Services\RolesPermisos\ConsultarRolesService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;

final class CatalogoPermisosController extends Controller
{
    public function __invoke(Request $request): Response
    {
        try {
            Gate::authorize('consultarCatalogoPermisos', Role::class);

            $catalogo = $this->consultas->catalogo($request->user());
            $buscar = $request->query('buscar');
            $buscar = is_string($buscar) ? mb_substr(trim($buscar), 0, 100) : '';
            $estado = $request->query('estado', 'activos');
            $tipo = $request->query('tipo', 'todos');
            $filtros = [
                'buscar' => $buscar,
                'estado' => in_array($estado, ['activos', 'retirados', 'todos'], true) ? $estado : 'activos',
                'tipo' => in_array($tipo, ['todos', 'sistema', 'administrables'], true) ? $tipo : 'todos',
            ];
            $catalogo['permisos'] = $catalogo['permisos']->filter(fn (array $permiso) => ($buscar === '' || mb_stripos($permiso['etiqueta'], $buscar) !== false || mb_stripos($permiso['nombre'], $buscar) !== false)
                && ($filtros['estado'] === 'todos' || $permiso['activo'] === ($filtros['estado'] === 'activos'))
                && ($filtros['tipo'] === 'todos' || $permiso['sistema'] === ($filtros['tipo'] === 'sistema')));

            return response()->view('roles.permisos', [
                ...$catalogo, 'filtros' => $filtros, 'administracionDisponible' => app(CatalogoPermisosFuncionales::class)->administracionDisponible(),
            ])
                ->header('Cache-Control', 'private, no-store');
        } catch (QueryException) {
            return response()->view('roles.error', ['mensaje' => 'No se pudo recuperar el catálogo de permisos.'], 503)
                ->header('Cache-Control', 'private, no-store');
        }
    }

    public function __construct(private readonly ConsultarRolesService $consultas) {}
}
