<?php

namespace App\Actions\RolesPermisos;

use App\Models\User;
use App\Services\RolesPermisos\ConfirmarGestionRolesService;
use App\Services\RolesPermisos\NormalizarDenominacionRol;
use Illuminate\Support\Facades\DB;

final class RenombrarRolAction
{
    public function ejecutar(User $actor, int $rol, string $contexto, string $sesion): array
    {
        return app(ConfirmarGestionRolesService::class)->ejecutar($actor, $sesion, $contexto, 'renombrar', $rol, function (array $revision): void {
            $nombre = app(NormalizarDenominacionRol::class)->normalizar($revision['propuesta']['denominacion']);
            if (! DB::table('role_name_reservations')->where('normalized_key', $nombre['clave'])->exists()) {
                DB::table('role_name_reservations')->insert(['role_id' => $revision['rol']->id, 'denomination' => $nombre['nombre'],
                    'normalized_key' => $nombre['clave'], 'normalizer_version' => $nombre['version'], 'registered_at' => now()]);
            }
            $revision['rol']->update(['name' => $nombre['nombre']]);
        });
    }
}
