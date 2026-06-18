<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DossierFretResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference_metier' => $this->reference_metier,
            'type_operation' => $this->type_operation,
            'statut' => $this->statut,
            'motif_rejet' => $this->motif_rejet,
            'chauffeur_id' => $this->chauffeur_id,
            'vehicule_id' => $this->vehicule_id,
            'transporteur_id' => $this->transporteur_id,
            'created_by' => $this->created_by,
            'chauffeur' => new ChauffeurResource($this->whenLoaded('chauffeur')),
            'vehicule' => new VehiculeResource($this->whenLoaded('vehicule')),
            'transporteur' => new TransporteurResource($this->whenLoaded('transporteur')),
            'documents' => DocumentResource::collection($this->whenLoaded('documents')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
