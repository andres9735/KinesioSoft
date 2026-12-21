<?php

namespace App\Services\RolesPermisos;

use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use JsonException;

final class ContextoCreacionRol
{
    public function emitir(User $actor, array $nombre, int $revision, string $sesion): string
    {
        return Crypt::encryptString(json_encode(['proposito' => 'grp02-crear-rol-v1', 'actor' => (int) $actor->id,
            'sesion' => hash('sha256', $sesion), 'nombre' => $nombre, 'revision' => $revision,
            'comprobante' => (string) Str::uuid(), 'vence' => now()->addMinutes(15)->getTimestamp()], JSON_THROW_ON_ERROR));
    }

    public function leer(string $contexto, User $actor, string $sesion): array
    {
        try {
            $datos = json_decode(Crypt::decryptString($contexto), true, 16, JSON_THROW_ON_ERROR);
        } catch (DecryptException|JsonException) {
            $datos = null;
        }
        if (! is_array($datos) || ($datos['proposito'] ?? null) !== 'grp02-crear-rol-v1'
            || ($datos['actor'] ?? null) !== (int) $actor->id || ($datos['sesion'] ?? null) !== hash('sha256', $sesion)
            || ! is_int($datos['revision'] ?? null) || ! is_int($datos['vence'] ?? null)
            || ! is_string($datos['comprobante'] ?? null) || ! Str::isUuid($datos['comprobante'])
            || ! is_array($datos['nombre'] ?? null) || ! is_string($datos['nombre']['nombre'] ?? null)
            || app(NormalizarDenominacionRol::class)->normalizar($datos['nombre']['nombre']) !== $datos['nombre']) {
            throw ValidationException::withMessages(['contexto' => 'La revisión no es válida. Volvé a revisar la creación.']);
        }

        return $datos;
    }
}
