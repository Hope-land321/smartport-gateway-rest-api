<?php

namespace App\Models;

use App\Traits\LogsAudit;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transporteur extends Model
{
    use HasUuids, SoftDeletes, LogsAudit;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'raison_sociale',
        'numero_agrement',
        'contact_email',
        'contact_telephone',
        'statut',
        'niveau_verification',
    ];

    public function chauffeurs(): HasMany
    {
        return $this->hasMany(Chauffeur::class);
    }

    public function vehicules(): HasMany
    {
        return $this->hasMany(Vehicule::class);
    }

    public function dossiers(): HasMany
    {
        return $this->hasMany(DossierFret::class);
    }
}
