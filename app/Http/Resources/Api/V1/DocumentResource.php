<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DocumentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'dossier_fret_id' => $this->dossier_fret_id,
            'type_document' => $this->type_document,
            'chemin_fichier' => $this->chemin_fichier,
            'date_validite' => $this->date_validite?->format('Y-m-d'),
            'statut_verification' => $this->statut_verification,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
