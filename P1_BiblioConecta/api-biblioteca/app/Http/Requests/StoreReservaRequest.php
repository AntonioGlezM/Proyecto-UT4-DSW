<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReservaRequest extends FormRequest
{
    public function authorize(): bool
    {
        // El acceso ya lo controla auth:sanctum en la ruta.
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'libro_id' => ['required', 'integer', 'exists:libros,id'],
        ];
    }
}
