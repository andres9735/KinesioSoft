<?php

namespace App\Http\Requests;

use App\Services\RolesPermisos\AccesoCreacionRoles;
use App\Services\RolesPermisos\NormalizarDenominacionRol;
use Illuminate\Foundation\Http\FormRequest;

class GestionRolesRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->routeIs('roles.renombrar.revisar') && is_string($this->input('denominacion'))) {
            $this->merge(['denominacion' => app(NormalizarDenominacionRol::class)->normalizar($this->input('denominacion'))['nombre']]);
        }
    }

    public function authorize(): bool
    {
        return $this->user() && app(AccesoCreacionRoles::class)->actorVigente($this->user()) !== null;
    }

    public function rules(): array
    {
        if ($this->routeIs('*.confirmar')) {
            return ['contexto' => ['required', 'string', 'max:20000']];
        }
        if ($this->isMethod('GET') || $this->isMethod('HEAD')) {
            return [];
        }
        if ($this->routeIs('roles.renombrar.revisar')) {
            return ['denominacion' => ['required', 'string', 'max:'.NormalizarDenominacionRol::MAXIMO]];
        }
        if ($this->routeIs('roles.permisos.revisar')) {
            return ['permisos_presentes' => ['required', 'accepted'], 'permisos' => ['sometimes', 'array', 'max:100'],
                'permisos.*' => ['required', 'integer', 'min:1', 'distinct']];
        }
        if ($this->routeIs('usuarios.roles.revisar')) {
            return ['rol_id' => ['required', 'integer', 'min:1']];
        }

        return [];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $permitidos = ['_token', '_method', ...array_filter(array_keys($this->rules()), fn ($k) => ! str_contains($k, '.'))];
            if (! $this->isMethod('GET') && ! $this->isMethod('HEAD') && array_diff(array_keys($this->all()), $permitidos) !== []) {
                $validator->errors()->add('contexto', 'La propuesta contiene campos no permitidos. Volvé a revisarla.');
            }
        });
    }
}
