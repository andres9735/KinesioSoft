<?php

use App\Exceptions\Turnos\ClaveIdempotenciaIncompatibleException;
use App\Http\Middleware\EnsureAdminOrSuperadmin;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\EnsureUserIsKinesiologist;
use App\Http\Middleware\EnsureUserIsPatient;
use App\Http\Middleware\EnsureUserProfileIsComplete;
use App\Services\RolesPermisos\RegistrarRechazoGestionRoles;
use App\Services\RolesPermisos\RevisarGestionRolesService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->appendToGroup('web', [
            EnsureUserIsActive::class,
        ]);

        $middleware->alias([
            'perfil.completo' => EnsureUserProfileIsComplete::class,
            'perfil.paciente' => EnsureUserIsPatient::class,
            'perfil.kinesiologo' => EnsureUserIsKinesiologist::class,
            'admin.or.superadmin' => EnsureAdminOrSuperadmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $error, Request $request) {
            app(RegistrarRechazoGestionRoles::class)->registrarHttp($request, $error);
            if (! $request->expectsJson() && $error instanceof ValidationException && isset($error->errors()['contexto'])) {
                $volver = match ($request->route()?->getName()) {
                    'roles.store' => route('roles.create'),
                    'roles.renombrar.confirmar' => route('roles.renombrar.formulario', $request->route('rol')),
                    'roles.baja.confirmar' => route('roles.baja.formulario', $request->route('rol')),
                    'roles.permisos.confirmar' => route('roles.permisos.formulario', $request->route('rol')),
                    'usuarios.roles.confirmar' => route('usuarios.roles.edit', $request->route('user')),
                    default => null,
                };
                if ($volver !== null) {
                    return redirect()->to($volver)->withErrors($error->errors())
                        ->with('error', $error->errors()['contexto'][0])->header('Cache-Control', 'private, no-store');
                }
            }
            if (! $request->expectsJson() && $error instanceof HttpExceptionInterface
                && in_array($error->getStatusCode(), [409, 503], true)
                && $request->routeIs('roles.renombrar.*', 'roles.baja.*', 'roles.permisos.*', 'roles.review', 'roles.store', 'usuarios.roles.*')) {
                $bajaBloqueada = $request->routeIs('roles.baja.*')
                    && $error->getMessage() === RevisarGestionRolesService::BAJA_CON_ASIGNACIONES;

                return response()->view('roles.error', [
                    'mensaje' => $error->getMessage() ?: 'No se pudo completar la operación.',
                    'bajaBloqueada' => $bajaBloqueada,
                ], $error->getStatusCode(), $error->getHeaders())->header('Cache-Control', 'private, no-store');
            }
            if ($request->routeIs('roles.*', 'permisos.*', 'usuarios.roles.*', 'usuarios.permisos-efectivos')
                && ! $error instanceof HttpExceptionInterface
                && ! $error instanceof ValidationException
                && ! $error instanceof AuthorizationException
                && ! $error instanceof AuthenticationException
                && ! $error instanceof ModelNotFoundException) {
                return response()->view($request->routeIs('permisos.*') ? 'roles.permiso-error' : 'roles.error', [
                    'mensaje' => 'No se pudo completar la operación. Consultá el estado antes de volver a intentarlo.',
                ], 503)
                    ->header('Cache-Control', 'private, no-store');
            }
        });
        $exceptions->render(function (ClaveIdempotenciaIncompatibleException $error, Request $request) {
            if ($request->routeIs('turnos.solicitar.store')) {
                return response()->json(['message' => 'No se puede procesar esta solicitud con la clave indicada.'], 409);
            }
        });
    })
    ->create();
