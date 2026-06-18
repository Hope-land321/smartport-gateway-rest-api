<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ListeSurveillanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'entite_type' => $this->entite_type,
            'entite_id' => $this->entite_id,
            'motif' => $this->motif,
            'niveau_alerte' => $this->niveau_alerte,
            'actif' => $this->actif,
            'created_by' => $this->created_by,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
