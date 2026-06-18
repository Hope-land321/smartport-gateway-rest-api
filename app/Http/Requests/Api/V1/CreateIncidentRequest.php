<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class CreateIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type_incident' => 'required|in:piece_manquante,qr_suspect,fraude_suspectee,substitution_identite,autre',
            'dossier_fret_id' => 'nullable|uuid|exists:dossiers_fret,id',
            'acces_id' => 'nullable|uuid|exists:acces,id',
            'scan_id' => 'nullable|uuid|exists:scans,id',
        ];
    }
}
