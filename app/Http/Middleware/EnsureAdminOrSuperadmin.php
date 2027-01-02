<?php

namespace App\Http\Middleware;

use App\Services\RolesPermisos\AccesoConsultaRoles;
use App\Services\RolesPermisos\ResolverPermisosEfectivos;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminOrSuperadmin
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(403);
        }

        try {
            $accion = function () use ($request, $next, $user) {
                if ($request->routeIs('catalogos.*')) {
                    $resolver = app(ResolverPermisosEfectivos::class);
                    $escritura = ! $request->routeIs('*.index', '*.show');
                    $ambito = explode('.', $request->route()->getName())[1];
                    abort_unless($request->routeIs('catalogos.index')
                        ? $resolver->puedeEntrarCatalogos($user)
                        : $resolver->catalogos($user, $escritura, $ambito), 403);
                } else {
                    abort_unless(app(AccesoConsultaRoles::class)->actorVigente($user) !== null, 403);
                }

                return $next($request);
            };
            // Coordina también los recorridos históricos de Usuarios y Catálogos.
            if (! in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)
                && $request->routeIs('catalogos.*', 'usuarios.*', 'roles.*')
                && Schema::hasTable('role_module_state')) {
                return DB::transaction(function () use ($accion) {
                    $estadoRoles = DB::table('role_module_state')->where('id', 1)->lockForUpdate()->first();
                    abort_if($estadoRoles?->phase === 'herencia_pendiente_verificacion', 503, 'La administración de accesos está temporalmente en verificación.');

                    return $accion();
                }, 1);
            }

            return $accion();
        } catch (QueryException) {
            return response()->view('roles.error', ['mensaje' => 'No se pudo recuperar el listado.'], 503)->header('Cache-Control', 'private, no-store');
        }
    }
}
