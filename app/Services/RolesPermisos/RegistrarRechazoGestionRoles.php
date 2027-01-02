<?php

namespace App\Services\RolesPermisos;

use App\Models\Role;
use App\Models\User;
use App\Services\AuditoriaService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final class RegistrarRechazoGestionRoles
{
    /** Evidencia del rechazo ya decidido; nunca concede ni sustituye autorización. */
    public function registrar(User $actor, string $operacion, int $objetivo, int $codigo, ?array $propuesta = null, bool $desdeHttp = false): void
    {
        // El middleware HTTP aún puede revertir su transacción exterior. Se registra
        // tras desenrollarla, desde el renderer; las Actions directas conservan su evidencia.
        if (! $desdeHttp && request()->route() !== null) {
            return;
        }
        try {
            $categoria = $codigo === 409 && ! $desdeHttp
                ? 'conflicto_revision'
                : $this->clasificar($actor, $operacion, $objetivo, $codigo, $propuesta);
            if ($categoria === null) {
                return;
            }
            $actual = User::query()->useWritePdo()->find($actor->id);
            if ($actual) {
                // La consulta de auditoría existente limita por cuenta objetivo: un
                // rechazo sobre una cuenta privilegiada no revela su existencia al actor.
                $auditable = $operacion === 'asignar' && $objetivo > 0
                    ? User::query()->useWritePdo()->find($objetivo) ?? $actual
                    : $actual;
                app(AuditoriaService::class)->registrar('gestion_roles_rechazada', 'Roles y permisos', $auditable,
                    valoresNuevos: ['operacion' => $operacion, 'objetivo_solicitado' => $objetivo > 0 ? $objetivo : null,
                        'codigo' => $codigo, 'categoria' => $categoria, 'resultado' => 'rechazado'], actor: $actual,
                    userAgent: 'KinesioSoft-GRP');
            }
        } catch (Throwable) {
            // El fallo de evidencia no modifica la denegación ni reintenta el cambio.
        }
    }

    public function registrarHttp(Request $request, Throwable $error): void
    {
        if ($request->isMethod('GET') || $request->isMethod('HEAD') || $request->attributes->get('grp.rechazo_intentado')) {
            return;
        }
        $operacion = match ($request->route()?->getName()) {
            'roles.review', 'roles.store' => 'crear',
            'roles.renombrar.revisar', 'roles.renombrar.confirmar' => 'renombrar',
            'roles.baja.revisar', 'roles.baja.confirmar' => 'baja',
            'roles.permisos.revisar', 'roles.permisos.confirmar' => 'permisos',
            'usuarios.roles.revisar', 'usuarios.roles.confirmar' => 'asignar',
            'permisos.crear.revisar', 'permisos.crear.confirmar' => 'permiso_crear',
            'permisos.editar.revisar', 'permisos.editar.confirmar' => 'permiso_editar',
            'permisos.baja.revisar', 'permisos.baja.confirmar' => 'permiso_baja',
            default => null,
        };
        $codigo = match (true) {
            $error instanceof ValidationException => 422,
            $error instanceof AuthorizationException => 403,
            $error instanceof ModelNotFoundException => 404,
            $error instanceof HttpExceptionInterface => $error->getStatusCode(),
            default => 0,
        };
        $actor = $request->user();
        if ($operacion === null || ! $actor || ! in_array($codigo, [403, 404, 422], true)) {
            return;
        }
        // No clasificar campos extra, formularios incompletos ni contextos inválidos.
        if ($error instanceof ValidationException
            && array_diff(array_keys($error->errors()), ['permisos', 'denominacion']) !== []) {
            return;
        }
        $objetivo = (int) ($request->route('rol') ?? $request->route('user') ?? $request->route('permiso') ?? 0);
        $propuesta = $request->only(['denominacion', 'permisos', 'rol_id']);
        if ($request->routeIs('*.confirmar', 'roles.store')) {
            try {
                $datos = $operacion === 'crear'
                    ? app(ContextoCreacionRol::class)->leer((string) $request->input('contexto'), $actor, $request->session()->getId())
                    : app(ContextoGestionRoles::class)->leer($actor, $request->session()->getId(), (string) $request->input('contexto'), $operacion, $objetivo);
                $propuesta = $operacion === 'crear' ? ['denominacion' => $datos['nombre']['nombre']] : $datos['propuesta'];
            } catch (Throwable) {
                return;
            }
        }
        $request->attributes->set('grp.rechazo_intentado', true);
        $this->registrar($actor, $operacion, $objetivo, $codigo, $propuesta, true);
    }

    private function clasificar(User $actor, string $operacion, int $objetivo, int $codigo, ?array $propuesta): ?string
    {
        if ($codigo === 403 && app(AccesoCreacionRoles::class)->actorVigente($actor) === null) {
            return 'fuera_ambito';
        }
        if ($propuesta === null) {
            return null;
        }
        if (in_array($operacion, ['permiso_editar', 'permiso_baja'], true)) {
            $permiso = Permission::query()->useWritePdo()->where('guard_name', 'web')->find($objetivo);

            return $codigo === 403 && $permiso && app(CatalogoPermisosFuncionales::class)->describir($permiso)['sistema']
                ? 'alteracion_protegida'
                : null;
        }
        if ($operacion === 'crear' && $codigo === 422 && is_string($propuesta['denominacion'] ?? null)) {
            $normalizador = app(NormalizarDenominacionRol::class);
            $nombre = $normalizador->normalizar($propuesta['denominacion']);

            return array_key_exists($nombre['clave'], $normalizador->canonicos()) ? 'alteracion_protegida' : null;
        }
        if ($operacion === 'asignar') {
            if ($objetivo === (int) $actor->id && $codigo === 403) {
                return 'autoescalamiento';
            }
            $usuario = User::query()->useWritePdo()->find($objetivo);
            if ($codigo === 404 && $usuario && ! app(AccesoConsultaRoles::class)->limitarUsuarios(User::query(), $actor)->whereKey($objetivo)->exists()) {
                return 'fuera_ambito';
            }
            $anterior = $usuario ? app(ResolverPermisosEfectivos::class)->rol($usuario) : null;
            $destino = is_numeric($propuesta['rol_id'] ?? null) ? Role::query()->useWritePdo()->find((int) $propuesta['rol_id']) : null;
            if ($codigo === 403 && $anterior?->name === 'superadmin') {
                return 'alteracion_protegida';
            }
            if ($codigo === 403 && in_array($destino?->name, ['superadmin', 'administrador'], true)) {
                return 'delegacion_reservada';
            }

            return null;
        }
        $rol = Role::query()->useWritePdo()->find($objetivo);
        if (! $rol) {
            return null;
        }
        if ($operacion === 'permisos' && $codigo === 403 && app(ResolverPermisosEfectivos::class)->rol($actor)?->id === $rol->id) {
            return 'autoescalamiento';
        }
        if ($codigo === 403 && (($rol->canonical_code !== null && in_array($operacion, ['renombrar', 'baja'], true))
            || ($operacion === 'permisos' && in_array($rol->name, ['administrador', 'superadmin', 'paciente'], true)))) {
            return 'alteracion_protegida';
        }
        if ($operacion === 'permisos' && $codigo === 422 && is_array($propuesta['permisos'] ?? null)) {
            $nombres = DB::table('permissions')->useWritePdo()->where('guard_name', 'web')->whereIn('id', $propuesta['permisos'])->pluck('name')->all();
            $obligatorios = app(CatalogoPermisosFuncionales::class)->nombresObligatorios();
            if ($rol->name !== 'kinesiologo' && array_intersect($nombres, $obligatorios) !== []) {
                return 'delegacion_reservada';
            }
            if ($rol->name === 'kinesiologo' && array_diff($obligatorios, $nombres) !== []) {
                return 'alteracion_protegida';
            }
        }

        return null;
    }
}
