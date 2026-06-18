<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChauffeurResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'transporteur_id' => $this->transporteur_id,
            'transporteur' => new TransporteurResource($this->whenLoaded('transporteur')),
            'nom' => $this->nom,
            'prenom' => $this->prenom,
            'numero_piece_identite' => $this->numero_piece_identite,
            'numero_permis' => $this->numero_permis,
            'date_expiration_permis' => $this->date_expiration_permis?->format('Y-m-d'),
            'statut' => $this->statut,
            'niveau_verification' => $this->niveau_verification,
            'score_conformite' => $this->score_conformite,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
