<?php

namespace App\Models;

use App\Traits\LogsAudit;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicule extends Model
{
    use HasUuids, SoftDeletes, LogsAudit;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'transporteur_id',
        'immatriculation',
        'type_vehicule',
        'numero_carte_grise',
        'statut',
    ];

    public function transporteur(): BelongsTo
    {
        return $this->belongsTo(Transporteur::class);
    }

    public function dossiers(): HasMany
    {
        return $this->hasMany(DossierFret::class);
    }
}
