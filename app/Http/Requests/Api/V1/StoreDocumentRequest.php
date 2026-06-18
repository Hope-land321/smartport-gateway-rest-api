<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type_document' => 'required|in:manifeste,besc,declaration_douaniere,bon_a_enlever,ordre_transit,piece_identite_chauffeur,permis_conduire,carte_grise,agrement_transporteur,autre',
            'fichier' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'date_validite' => 'nullable|date',
        ];
    }
}
