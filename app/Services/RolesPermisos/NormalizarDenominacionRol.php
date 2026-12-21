<?php

namespace App\Services\RolesPermisos;

use Illuminate\Validation\ValidationException;
use Normalizer;

final class NormalizarDenominacionRol
{
    public const VERSION = 1;

    public const MAXIMO = 100;

    public const BYTES_CLAVE = 1600;

    public function canonicos(): array
    {
        return ['superadmin' => 'superadmin', 'superadministrador' => 'superadmin',
            'administrador' => 'administrador', 'kinesiologo' => 'kinesiologo', 'paciente' => 'paciente'];
    }

    public function normalizar(string $entrada): array
    {
        if (! mb_check_encoding($entrada, 'UTF-8')) {
            $this->invalida();
        }
        $nombre = preg_replace('/\A[\p{Z}\s]+|[\p{Z}\s]+\z/u', '', $entrada);
        $nombre = Normalizer::normalize($nombre, Normalizer::FORM_C);
        if ($nombre === false || $nombre === '' || mb_strlen($nombre, 'UTF-8') > self::MAXIMO
            || preg_match('/\p{C}/u', $nombre)) {
            $this->invalida();
        }
        $clave = mb_convert_case($nombre, MB_CASE_FOLD, 'UTF-8');
        $clave = Normalizer::normalize($clave, Normalizer::FORM_D);
        $clave = Normalizer::normalize(preg_replace('/\p{M}/u', '', $clave), Normalizer::FORM_C);
        if ($clave === false || $clave === '' || strlen($clave) > self::BYTES_CLAVE) {
            $this->invalida();
        }

        return ['nombre' => $nombre, 'clave' => $clave, 'version' => self::VERSION];
    }

    private function invalida(): never
    {
        throw ValidationException::withMessages(['denominacion' => 'Ingresá una denominación de hasta 100 caracteres visibles, sin caracteres de control.']);
    }
}
