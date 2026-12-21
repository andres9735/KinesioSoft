<?php

namespace App\Http\Requests;

use App\Services\RolesPermisos\AccesoCreacionRoles;
use Illuminate\Foundation\Http\FormRequest;

class RevisarCreacionRolRequest extends FormRequest
{
    protected $redirectRoute = 'roles.create';

    public function authorize(): bool
    {
        return $this->user() && app(AccesoCreacionRoles::class)->actorVigente($this->user()) !== null;
    }

    public function rules(): array
    {
        return ['denominacion' => ['required', 'string', 'max:400']];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if (array_diff(array_keys($this->all()), ['_token', 'denominacion']) !== []) {
                $validator->errors()->add('denominacion', 'La solicitud contiene campos no admitidos.');
            }
        });
    }

    public function messages(): array
    {
        return ['denominacion.required' => 'Ingresá la denominación del rol.', 'denominacion.string' => 'La denominación debe ser un texto.'];
    }
}
