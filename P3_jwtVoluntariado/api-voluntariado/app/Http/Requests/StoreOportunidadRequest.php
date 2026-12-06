<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOportunidadRequest extends FormRequest
{
    /** El rol ya lo exige el middleware, con el usuario de la base de datos. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'titulo'             => ['required', 'string', 'min:5', 'max:120'],
            'descripcion'        => ['required', 'string', 'min:10', 'max:1000'],
            'fecha'              => ['required', 'date'],
            'lugar'              => ['required', 'string', 'max:120'],
            'plazas_disponibles' => ['required', 'integer', 'min:0', 'max:1000'],
            'estado'             => ['required', Rule::in(['abierta', 'cerrada'])],
        ];
    }
}
