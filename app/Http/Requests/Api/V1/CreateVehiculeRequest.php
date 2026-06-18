<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class CreateVehiculeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'transporteur_id' => 'required|uuid|exists:transporteurs,id',
            'immatriculation' => 'required|string|unique:vehicules,immatriculation',
            'type_vehicule' => 'required|string',
            'numero_carte_grise' => 'required|string',
        ];
    }
}
