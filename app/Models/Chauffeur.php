<?php

namespace App\Models;

use App\Traits\LogsAudit;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Chauffeur extends Model
{
    use HasUuids, SoftDeletes, LogsAudit;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'transporteur_id',
        'nom',
        'prenom',
        'numero_piece_identite',
        'numero_permis',
        'date_expiration_permis',
        'statut',
        'niveau_verification',
        'score_conformite',
    ];

    protected $casts = [
        'date_expiration_permis' => 'date',
        'score_conformite' => 'integer',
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
