<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'libelle' => 'sometimes|required|string',
            'permissions' => 'sometimes|required|array',
            'permissions.*' => 'string|exists:permissions,name',
        ];
    }
}
