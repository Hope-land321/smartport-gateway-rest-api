<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TerminalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'identifiant_materiel' => $this->identifiant_materiel,
            'ip_autorisee' => $this->ip_autorisee,
            'statut' => $this->statut,
            'revoque_at' => $this->revoque_at,
            'created_by' => $this->created_by,
            'createur' => new UserResource($this->whenLoaded('createur')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
