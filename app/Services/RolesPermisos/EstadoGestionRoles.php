<?php

namespace App\Services\RolesPermisos;

use App\Enums\RoleEnum;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class EstadoGestionRoles
{
    public function estructuraDisponible(): bool
    {
        $columnas = Schema::getColumnListing('roles');

        return in_array('canonical_code', $columnas, true) && in_array('deleted_at', $columnas, true);
    }

    public function exigir(bool $bloquear = false): object
    {
        abort_unless($this->estructuraDisponible(), 503, 'La creación de roles requiere actualizar y conciliar el esquema.');
        $query = DB::table('role_module_state')->useWritePdo()->where('id', 1);
        $estado = ($bloquear ? $query->lockForUpdate() : $query)->first();
        abort_unless($estado && in_array($estado->phase, ['identidades_preparadas', 'herencia_activa'], true), 503, 'Las identidades de roles todavía no están conciliadas.');

        return $estado;
    }

    public function verificarReservas(): void
    {
        $normalizador = app(NormalizarDenominacionRol::class);
        $roles = DB::table('roles')->useWritePdo()->orderBy('id')->lockForUpdate()->get();
        $reservas = DB::table('role_name_reservations')->useWritePdo()->orderBy('id')->lockForUpdate()->get()->keyBy('normalized_key');
        foreach ($roles as $rol) {
            $nombre = $normalizador->normalizar($rol->name);
            $reserva = $reservas->get($nombre['clave']);
            abort_unless($rol->guard_name === 'web' && $rol->canonical_code === RoleEnum::tryFrom($rol->name)?->value
                && $reserva && (int) $reserva->role_id === (int) $rol->id
                && (int) $reserva->normalizer_version === NormalizarDenominacionRol::VERSION, 503, 'Hay identidades de roles pendientes de conciliación.');
        }
    }
}
