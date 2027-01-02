<?php

namespace App\Services\RolesPermisos;

use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use JsonException;

final class ContextoGestionRoles
{
    public function emitir(User $actor, string $sesion, string $operacion, int $objetivo, array $propuesta, array $snapshot, int $revision): string
    {
        return Crypt::encryptString(json_encode(['proposito' => 'gestion-roles-v1', 'actor' => (int) $actor->id,
            'sesion' => hash('sha256', $sesion), 'operacion' => $operacion, 'objetivo' => $objetivo,
            'propuesta' => $propuesta, 'snapshot' => hash('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR)),
            'revision' => $revision, 'comprobante' => (string) Str::uuid(),
            'vence' => now()->addMinutes(15)->getTimestamp()], JSON_THROW_ON_ERROR));
    }

    public function leer(User $actor, string $sesion, string $contexto, string $operacion, int $objetivo): array
    {
        try {
            $datos = json_decode(Crypt::decryptString($contexto), true, 16, JSON_THROW_ON_ERROR);
        } catch (DecryptException|JsonException) {
            $datos = null;
        }
        if (! is_array($datos) || ($datos['proposito'] ?? null) !== 'gestion-roles-v1'
            || ($datos['actor'] ?? null) !== (int) $actor->id || ($datos['sesion'] ?? null) !== hash('sha256', $sesion)
            || ($datos['operacion'] ?? null) !== $operacion || ($datos['objetivo'] ?? null) !== $objetivo
            || ! is_array($datos['propuesta'] ?? null) || ! is_string($datos['snapshot'] ?? null)
            || ! is_int($datos['revision'] ?? null) || ! is_int($datos['vence'] ?? null)
            || ! is_string($datos['comprobante'] ?? null) || ! Str::isUuid($datos['comprobante'])) {
            throw ValidationException::withMessages(['contexto' => 'La revisión no es válida. Volvé a revisar la operación.']);
        }

        return $datos;
    }
}
