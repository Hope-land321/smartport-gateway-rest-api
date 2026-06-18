<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class CreateAccesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type_acces' => 'required|in:import,export,transit,controle_renforce',
            'usages_autorises' => 'required|integer|min:1',
            'fenetre_horaire_debut' => 'required|date',
            'fenetre_horaire_fin' => 'required|date|after:fenetre_horaire_debut',
        ];
    }
}
