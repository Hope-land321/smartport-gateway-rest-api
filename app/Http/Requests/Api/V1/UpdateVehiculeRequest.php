<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateVehiculeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'immatriculation'  => 'sometimes|required|string|max:20|unique:vehicules,immatriculation,' . $id,
            'type_vehicule'    => 'sometimes|required|string|max:50',
            'transporteur_id'  => 'sometimes|required|uuid|exists:transporteurs,id',
            'annee_fabrication'=> 'sometimes|nullable|integer|min:1980|max:' . (date('Y') + 1),
            'poids_max_tonnes' => 'sometimes|nullable|numeric|min:0',
        ];
    }
}
