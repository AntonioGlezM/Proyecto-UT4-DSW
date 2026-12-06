<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIncidenciaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // ruta_id no lleva "exists": las rutas viven en otra base de datos.
            // Quien comprueba que la ruta existe es la integradora.
            'ruta_id'     => ['required', 'integer', 'min:1'],
            'descripcion' => ['required', 'string', 'min:5', 'max:255'],
            'estado'      => ['required', Rule::in(['activa', 'resuelta'])],
            'fecha'       => ['required', 'date'],
        ];
    }
}
