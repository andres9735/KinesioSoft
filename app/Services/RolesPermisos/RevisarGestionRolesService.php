<?php

namespace App\Services\RolesPermisos;

use App\Enums\RoleEnum;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RevisarGestionRolesService
{
    public const BAJA_CON_ASIGNACIONES = 'El rol está asignado. También cuentan usuarios inactivos; no se desasignan automáticamente.';

    public function bloquearUsuarios(User $actor, string $operacion, int $objetivo): void
    {
        $ids = [(int) $actor->id];
        if ($operacion === 'asignar') {
            $ids[] = $objetivo;
        } elseif ($operacion === 'permisos') {
            $ids = [...$ids, ...DB::table('model_has_roles')->where('role_id', $objetivo)
                ->where('model_type', (new User)->getMorphClass())->pluck('model_id')->all()];
        }
        User::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
    }

    public function preparar(User $actor, string $operacion, int $objetivo, array $propuesta, bool $bloquear = false): array
    {
        $idsUsuarios = [(int) $actor->id];
        if ($operacion === 'asignar') {
            $idsUsuarios[] = $objetivo;
        } elseif ($operacion === 'permisos') {
            $idsUsuarios = [...$idsUsuarios, ...DB::table('model_has_roles')->useWritePdo()->where('role_id', $objetivo)
                ->where('model_type', (new User)->getMorphClass())->pluck('model_id')->all()];
        }
        if ($bloquear) {
            User::query()->whereIn('id', $idsUsuarios)->orderBy('id')->lockForUpdate()->get();
        }
        $actual = app(AccesoCreacionRoles::class)->autorizar($actor, $bloquear);
        $resolver = app(ResolverPermisosEfectivos::class);
        $catalogo = app(CatalogoPermisosFuncionales::class);
        $usuario = null;
        if ($operacion === 'asignar') {
            $usuario = app(AccesoConsultaRoles::class)->limitarUsuarios(User::query()->useWritePdo(), $actual)->findOrFail($objetivo);
            abort_if($actual->id === $usuario->id, 403, 'No podés modificar tu propio rol.');
            $anterior = $resolver->rol($usuario, $bloquear);
            abort_unless($anterior, 409, 'La cuenta debe tener exactamente un rol vigente. No se regulariza automáticamente.');
            $rolId = $propuesta['rol_id'] ?? null;
        } else {
            $rolId = $objetivo;
        }
        $query = Role::query()->useWritePdo()->where('guard_name', 'web')->whereKey($rolId);
        $rol = ($bloquear ? $query->lockForUpdate() : $query)->firstOrFail();
        $permisos = $resolver->permisos($rol, $bloquear);
        $miembrosQuery = DB::table('model_has_roles')->useWritePdo()->where('role_id', $rol->id)->orderBy('model_type')->orderBy('model_id');
        $miembros = ($bloquear ? $miembrosQuery->lockForUpdate() : $miembrosQuery)->get()->map(fn ($m) => (array) $m)->all();
        $snapshot = ['rol' => $rol->only(['id', 'name', 'guard_name', 'canonical_code', 'deleted_at']), 'permisos' => $permisos, 'miembros' => $miembros];
        $cambia = false;
        $resultado = ['role_id' => (int) $rol->id];
        $antes = ['role_id' => (int) $rol->id, 'denominacion' => $rol->name];
        $despues = $antes;
        if (in_array($operacion, ['renombrar', 'baja'], true)) {
            abort_if(RoleEnum::tryFrom($rol->name) !== null || $rol->canonical_code !== null, 403, 'El rol canónico está protegido.');
            if ($operacion === 'baja') {
                abort_if($miembros !== [], 409, self::BAJA_CON_ASIGNACIONES);
                $despues['retirado'] = true;
                $cambia = true;
            } else {
                $nombre = app(NormalizarDenominacionRol::class)->normalizar($propuesta['denominacion'] ?? '');
                $reserva = DB::table('role_name_reservations')->useWritePdo()->where('normalized_key', $nombre['clave'])->first();
                if (! $reserva || (int) $reserva->role_id !== (int) $rol->id) {
                    app(DisponibilidadDenominacionRol::class)->exigir($nombre);
                }
                $propuesta = ['denominacion' => $nombre['nombre']];
                $despues['denominacion'] = $nombre['nombre'];
                $cambia = $rol->name !== $nombre['nombre'];
            }
        } elseif ($operacion === 'permisos') {
            abort_if(in_array($rol->name, ['superadmin', 'administrador', 'paciente'], true), 403, 'La composición de este rol está protegida.');
            abort_if((int) $resolver->rol($actual, $bloquear)?->id === (int) $rol->id, 403, 'No podés configurar un rol que tenés asignado.');
            $ids = array_values(array_unique(array_map('intval', $propuesta['permisos'] ?? [])));
            sort($ids);
            $seleccion = DB::table('permissions')->useWritePdo()->whereIn('id', $ids)->where('guard_name', 'web')->orderBy('name')->get();
            $nombres = $seleccion->pluck('name')->all();
            if ($seleccion->count() !== count($ids) || collect([...$permisos, ...$nombres])->contains(fn ($p) => ! $catalogo->compatible($p, $rol))) {
                throw ValidationException::withMessages(['permisos' => 'Hay permisos inexistentes, no clasificados o incompatibles con el rol.']);
            }
            if (! $catalogo->dependenciasSatisfechas($nombres)) {
                throw ValidationException::withMessages(['permisos' => 'Gestionar catálogos requiere también Consultar catálogos en el mismo ámbito o en uno más amplio.']);
            }
            if ($rol->name === 'kinesiologo') {
                abort_if(array_diff($catalogo->nombresObligatorios(), $permisos) !== [], 409, 'Los obligatorios todavía requieren la transición supervisada AT-10.');
                if (array_diff($catalogo->nombresObligatorios(), $nombres) !== []) {
                    throw ValidationException::withMessages(['permisos' => 'Los tres permisos clínicos son obligatorios y no pueden retirarse.']);
                }
            }
            foreach ($miembros as $miembro) {
                abort_unless($miembro['model_type'] === (new User)->getMorphClass(), 409, 'Hay beneficiarios no verificables.');
                $beneficiario = User::query()->useWritePdo()->find($miembro['model_id']);
                abort_unless($beneficiario && (int) $resolver->rol($beneficiario, $bloquear)?->id === (int) $rol->id, 409, 'Hay beneficiarios con asignaciones inconsistentes.');
            }
            $propuesta = ['permisos' => $ids];
            $antes['permisos'] = $permisos;
            $despues['permisos'] = $nombres;
            $despues['beneficiarios'] = array_map('intval', array_column($miembros, 'model_id'));
            $cambia = $permisos !== $nombres;
        } elseif ($operacion === 'asignar') {
            abort_if($anterior->name === 'superadmin' && $rol->id !== $anterior->id, 403, 'No se permite sustituir el rol de una cuenta superadmin.');
            abort_if($rol->name === 'superadmin' && $rol->id !== $anterior->id, 403, 'La promoción a superadmin requiere una operación específica.');
            abort_if($rol->name === 'administrador' && ! $actual->esSuperadmin(), 403);
            abort_unless($catalogo->composicionCompatible($permisos, $rol), 409, 'El destino contiene permisos no verificables o incompatibles.');
            $permisosAnteriores = $resolver->permisos($anterior, $bloquear);
            $snapshot['usuario'] = $usuario->only(['id', 'activo', 'email_verified_at']);
            $snapshot['anterior'] = [$anterior->only(['id', 'name']), $permisosAnteriores];
            $antes = ['role_id' => (int) $anterior->id, 'denominacion' => $anterior->name, 'permisos' => $permisosAnteriores];
            $despues['permisos'] = $permisos;
            $propuesta = ['rol_id' => (int) $rol->id];
            $resultado['user_id'] = (int) $usuario->id;
            $cambia = $anterior->id !== $rol->id;
        } else {
            abort(404);
        }

        $beneficiariosVisibles = $operacion === 'permisos'
            ? app(AccesoConsultaRoles::class)->limitarUsuarios($rol->users()->getQuery()->useWritePdo(), $actual)
                ->orderBy('users.id')->get(['users.id', 'users.name', 'users.apellido'])
            : collect();

        $previos = $antes['permisos'] ?? [];
        $propuestos = $despues['permisos'] ?? [];
        $diferencias = [
            'altas' => array_values(array_diff($propuestos, $previos)),
            'bajas' => array_values(array_diff($previos, $propuestos)),
            'permanencias' => array_values(array_intersect($previos, $propuestos)),
        ];

        return compact('rol', 'usuario', 'propuesta', 'snapshot', 'antes', 'despues', 'cambia', 'resultado', 'beneficiariosVisibles', 'diferencias');
    }
}
