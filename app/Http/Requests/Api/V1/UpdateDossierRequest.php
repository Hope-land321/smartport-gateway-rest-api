<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDossierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $dossierId = $this->route('id');

        return [
            'reference_metier' => [
                'sometimes',
                'string',
                Rule::unique('dossiers_fret', 'reference_metier')->ignore($dossierId),
            ],
            'type_operation' => ['sometimes', Rule::in(['import', 'export', 'transit'])],
        ];
    }
}
