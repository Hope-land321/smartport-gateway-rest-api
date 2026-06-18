<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AccesResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'dossier_fret_id' => $this->dossier_fret_id,
            'dossier' => new DossierFretResource($this->whenLoaded('dossier')),
            'type_acces' => $this->type_acces,
            // NE JAMAIS EXPOSER jeton_signe
            'qr_code_path' => $this->qr_code_path,
            'usages_autorises' => $this->usages_autorises,
            'usages_consommes' => $this->usages_consommes,
            'fenetre_horaire_debut' => $this->fenetre_horaire_debut,
            'fenetre_horaire_fin' => $this->fenetre_horaire_fin,
            'statut' => $this->statut,
            'revoque_motif' => $this->revoque_motif,
            'revoque_at' => $this->revoque_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
