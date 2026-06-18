<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateChauffeurRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'nom'                    => 'sometimes|required|string|max:100',
            'prenom'                 => 'sometimes|required|string|max:100',
            'numero_permis'          => 'sometimes|required|string|max:50|unique:chauffeurs,numero_permis,' . $id,
            'date_expiration_permis' => 'sometimes|nullable|date|after:today',
            'transporteur_id'        => 'sometimes|required|uuid|exists:transporteurs,id',
            'telephone'              => 'sometimes|nullable|string|max:30',
        ];
    }
}
