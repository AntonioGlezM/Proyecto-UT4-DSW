<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIncidenciaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Solo se permite cambiar estado y descripcion. */
    public function rules(): array
    {
        return [
            'descripcion' => ['sometimes', 'string', 'min:5', 'max:255'],
            'estado'      => ['sometimes', Rule::in(['activa', 'resuelta'])],
        ];
    }

    public function after(): array
    {
        return [
            function ($validador) {
                if (! $this->hasAny(['descripcion', 'estado'])) {
                    $validador->errors()->add('estado', 'Hay que enviar descripcion o estado.');
                }
            },
        ];
    }
}
