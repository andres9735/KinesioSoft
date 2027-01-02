<?php

namespace App\Services\RolesPermisos;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class DisponibilidadDenominacionRol
{
    public function exigir(array $nombre, ?User $actor = null): void
    {
        $normalizador = app(NormalizarDenominacionRol::class);
        foreach ($normalizador->canonicos() as $denominacion => $codigo) {
            if ($nombre['clave'] === $normalizador->normalizar($denominacion)['clave']) {
                throw ValidationException::withMessages(['denominacion' => 'La denominación corresponde a una identidad canónica reservada.']);
            }
        }
        if (DB::table('role_name_reservations')->useWritePdo()->where('normalized_key', $nombre['clave'])->exists()) {
            throw ValidationException::withMessages(['denominacion' => 'La denominación ya está utilizada o reservada por una identidad vigente o histórica.']);
        }
    }
}
