<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuditLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'user' => new UserResource($this->whenLoaded('user')),
            'action' => $this->action,
            'entite_type' => $this->entite_type,
            'entite_id' => $this->entite_id,
            'avant' => $this->avant,
            'apres' => $this->apres,
            'ip_address' => $this->ip_address,
            'user_agent' => $this->user_agent,
            'hash_precedent' => $this->hash_precedent,
            'hash_courant' => $this->hash_courant,
            'created_at' => $this->created_at,
        ];
    }
}
