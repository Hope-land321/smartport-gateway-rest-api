<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class AffectationDossierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'chauffeur_id' => 'required|uuid|exists:chauffeurs,id',
            'vehicule_id' => 'required|uuid|exists:vehicules,id',
        ];
    }
}
