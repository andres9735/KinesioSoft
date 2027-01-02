<?php

namespace App\Services\RolesPermisos;

use App\Enums\RoleEnum;
use Illuminate\Support\Facades\DB;
use LogicException;

final class ConciliarIdentidadRolesService
{
    /** Historial conocido por ID estable. Nunca infiere nombres anteriores desconocidos. */
    public function ejecutar(array $historial = [], bool $historialConciliado = false): void
    {
        if (! $historialConciliado || ! app(EstadoGestionRoles::class)->estructuraDisponible()) {
            throw new LogicException('Requiere esquema preparado e inventario histórico conciliado explícitamente.');
        }
        DB::transaction(function () use ($historial): void {
            $estado = DB::table('role_module_state')->where('id', 1)->lockForUpdate()->first();
            if (! $estado) {
                DB::table('role_module_state')->insert(['id' => 1, 'phase' => 'preparacion', 'revision' => 0]);
                $estado = (object) ['phase' => 'preparacion', 'revision' => 0];
            }
            if (! in_array($estado->phase, ['preparacion', 'identidades_preparadas'], true)) {
                throw new LogicException('Fase administrativa incompatible; no se ejecuta AT-10.');
            }
            $roles = DB::table('roles')->orderBy('id')->lockForUpdate()->get();
            $normalizador = app(NormalizarDenominacionRol::class);
            $reservas = DB::table('role_name_reservations')->orderBy('id')->lockForUpdate()->get()->keyBy('normalized_key');
            $propuestas = [];
            $canonicos = [];
            foreach ($historial as $id => $nombres) {
                if (! $roles->contains('id', $id) || ! is_array($nombres)) {
                    throw new LogicException('El historial refiere una identidad desconocida.');
                }
            }
            foreach ($roles as $rol) {
                $codigo = RoleEnum::tryFrom($rol->name)?->value;
                if ($rol->guard_name !== 'web' || ($rol->canonical_code !== null && $rol->canonical_code !== $codigo)
                    || ($codigo !== null && $rol->deleted_at !== null)) {
                    throw new LogicException('Identidad o guard ambiguo; no se regulariza automáticamente.');
                }
                if ($codigo !== null) {
                    $canonicos[] = $codigo;
                }
                $oficiales = $codigo === null ? [] : array_keys($normalizador->canonicos(), $codigo, true);
                foreach ([$rol->name, ...$oficiales, ...($historial[$rol->id] ?? [])] as $nombre) {
                    $n = $normalizador->normalizar($nombre);
                    foreach ($normalizador->canonicos() as $denominacion => $canonico) {
                        if ($n['clave'] === $normalizador->normalizar($denominacion)['clave'] && $codigo !== $canonico) {
                            throw new LogicException('Colisión con identidad canónica.');
                        }
                    }
                    $dueño = $propuestas[$n['clave']]['role_id'] ?? $reservas->get($n['clave'])?->role_id;
                    if ($dueño !== null && (int) $dueño !== (int) $rol->id) {
                        throw new LogicException('Colisión de denominaciones; no se fusionan identidades.');
                    }
                    if ($reservas->has($n['clave']) && (int) $reservas[$n['clave']]->normalizer_version !== $n['version']) {
                        throw new LogicException('Versión de normalización incompatible.');
                    }
                    $propuestas[$n['clave']] = ['role_id' => $rol->id, 'denomination' => $n['nombre'], 'normalized_key' => $n['clave'],
                        'normalizer_version' => $n['version'], 'registered_at' => now()];
                }
            }
            if (count($canonicos) !== 4) {
                throw new LogicException('Deben identificarse los cuatro roles canónicos, sin cambiar sus IDs.');
            }
            $cambio = $estado->phase !== 'identidades_preparadas';
            foreach ($roles as $rol) {
                $codigo = RoleEnum::tryFrom($rol->name)?->value;
                if ($rol->canonical_code !== $codigo) {
                    DB::table('roles')->where('id', $rol->id)->update(['canonical_code' => $codigo]);
                    $cambio = true;
                }
            }
            foreach ($propuestas as $clave => $reserva) {
                if (! $reservas->has($clave)) {
                    DB::table('role_name_reservations')->insert($reserva);
                    $cambio = true;
                }
            }
            if ($cambio) {
                DB::table('role_module_state')->where('id', 1)->update(['phase' => 'identidades_preparadas', 'revision' => $estado->revision + 1]);
            }
        }, 1);
    }
}
