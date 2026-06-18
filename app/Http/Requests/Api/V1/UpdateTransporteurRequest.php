<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTransporteurRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'raison_sociale' => 'sometimes|required|string',
            'numero_agrement' => [
                'sometimes',
                'required',
                'string',
                Rule::unique('transporteurs')->ignore($id),
            ],
            'contact_email' => 'sometimes|required|email',
            'contact_telephone' => 'sometimes|required|string',
        ];
    }
}
