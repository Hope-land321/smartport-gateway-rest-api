<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class CreateChauffeurRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'transporteur_id' => 'required|uuid|exists:transporteurs,id',
            'nom' => 'required|string',
            'prenom' => 'required|string',
            'numero_piece_identite' => 'required|string',
            'numero_permis' => 'required|string',
            'date_expiration_permis' => 'required|date|after:today',
        ];
    }
}
