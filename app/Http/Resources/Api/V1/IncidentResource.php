<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IncidentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type_incident' => $this->type_incident,
            'dossier_fret_id' => $this->dossier_fret_id,
            'dossier' => new DossierFretResource($this->whenLoaded('dossier')),
            'acces_id' => $this->acces_id,
            'scan_id' => $this->scan_id,
            'statut' => $this->statut,
            'assigne_a_user_id' => $this->assigne_a_user_id,
            'assigne_a' => new UserResource($this->whenLoaded('assigneA')),
            'resolution_commentaire' => $this->resolution_commentaire,
            'resolved_at' => $this->resolved_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
