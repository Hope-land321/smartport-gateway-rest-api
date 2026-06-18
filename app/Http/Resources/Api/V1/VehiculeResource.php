<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VehiculeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'transporteur_id' => $this->transporteur_id,
            'transporteur' => new TransporteurResource($this->whenLoaded('transporteur')),
            'immatriculation' => $this->immatriculation,
            'type_vehicule' => $this->type_vehicule,
            'numero_carte_grise' => $this->numero_carte_grise,
            'statut' => $this->statut,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
