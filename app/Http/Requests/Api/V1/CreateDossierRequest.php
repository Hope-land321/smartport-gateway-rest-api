<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class CreateDossierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reference_metier' => 'required|string|unique:dossiers_fret,reference_metier',
            'type_operation' => 'required|in:import,export,transit',
        ];
    }
}
