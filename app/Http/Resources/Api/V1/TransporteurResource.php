<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransporteurResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'raison_sociale' => $this->raison_sociale,
            'numero_agrement' => $this->numero_agrement,
            'contact_email' => $this->contact_email,
            'contact_telephone' => $this->contact_telephone,
            'statut' => $this->statut,
            'niveau_verification' => $this->niveau_verification,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
