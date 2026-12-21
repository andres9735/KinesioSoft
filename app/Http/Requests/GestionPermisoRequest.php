<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class GestionPermisoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // La Policy y la confirmación transaccional comprueban la operación sobre la definición vigente.
    }

    public function operacion(): string
    {
        return match (true) {
            $this->routeIs('permisos.crear.*') => 'permiso_crear',
            $this->routeIs('permisos.editar.*') => 'permiso_editar',
            default => 'permiso_baja',
        };
    }

    public function rules(): array
    {
        if ($this->routeIs('*.confirmar')) {
            return ['contexto' => ['required', 'string', 'max:8192']];
        }
        if (! $this->routeIs('*.revisar') || $this->operacion() === 'permiso_baja') {
            return [];
        }

        $reglas = ['nombre' => ['required', 'string', 'max:100'], 'descripcion' => ['required', 'string', 'max:300']];
        if ($this->operacion() === 'permiso_crear') {
            $reglas['funcion'] = ['required', 'string', 'max:64'];
        }

        return $reglas;
    }

    protected function getRedirectUrl(): string
    {
        return route('permisos.'.str_replace('permiso_', '', $this->operacion()).'.formulario',
            $this->route('permiso') ? [$this->route('permiso')] : []);
    }
}
