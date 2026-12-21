<?php

namespace App\Http\Requests;

class ConfirmarCreacionRolRequest extends RevisarCreacionRolRequest
{
    public function rules(): array
    {
        return ['contexto' => ['required', 'string', 'max:8192']];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if (array_diff(array_keys($this->all()), ['_token', 'contexto']) !== []) {
                $validator->errors()->add('contexto', 'La propuesta cambió. Volvé a revisar la creación.');
            }
        });
    }
}
