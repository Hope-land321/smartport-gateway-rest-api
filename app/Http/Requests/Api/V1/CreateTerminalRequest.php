<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class CreateTerminalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nom' => 'required|string',
            'identifiant_materiel' => 'required|string|unique:terminaux,identifiant_materiel',
            'ip_autorisee' => 'nullable|ip',
        ];
    }
}
