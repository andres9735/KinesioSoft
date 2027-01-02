<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class FiltrarRolesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'buscar' => ['nullable', 'string', 'max:100'],
            'tipo' => ['nullable', Rule::in(['canonico', 'personalizado'])],
            'page' => ['nullable', 'integer', 'min:1'],
            'miembros_pagina' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'buscar.string' => 'La búsqueda debe ser un texto.',
            'buscar.max' => 'La búsqueda no puede superar los 100 caracteres.',
            'tipo.in' => 'Seleccioná un tipo de rol válido.',
            'page.integer' => 'La página debe ser un número entero.',
            'page.min' => 'La página debe ser mayor que cero.',
            'miembros_pagina.integer' => 'La página de usuarios debe ser un número entero.',
            'miembros_pagina.min' => 'La página de usuarios debe ser mayor que cero.',
        ];
    }
}
