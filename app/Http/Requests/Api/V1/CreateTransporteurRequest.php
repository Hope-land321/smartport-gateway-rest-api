<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class CreateTransporteurRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'raison_sociale' => 'required|string',
            'numero_agrement' => 'required|string|unique:transporteurs,numero_agrement',
            'contact_email' => 'required|email',
            'contact_telephone' => 'required|string',
        ];
    }
}
