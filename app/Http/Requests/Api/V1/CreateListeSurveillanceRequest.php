<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class CreateListeSurveillanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'entite_type' => 'required|in:chauffeur,transporteur,vehicule',
            'entite_id' => 'required|uuid',
            'motif' => 'required|string',
            'niveau_alerte' => 'required|in:faible,moyen,eleve',
        ];
    }
}
