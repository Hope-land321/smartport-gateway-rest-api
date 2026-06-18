<?php

namespace App\Models;

use App\Traits\LogsAudit;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AffectationHistorique extends Model
{
    use HasUuids, LogsAudit;

    protected $table = 'affectations_historique';

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'dossier_fret_id',
        'chauffeur_id',
        'vehicule_id',
        'affecte_at',
        'created_by',
    ];

    protected $casts = [
        'affecte_at' => 'datetime',
    ];

    public function dossier(): BelongsTo
    {
        return $this->belongsTo(DossierFret::class, 'dossier_fret_id');
    }

    public function chauffeur(): BelongsTo
    {
        return $this->belongsTo(Chauffeur::class);
    }

    public function vehicule(): BelongsTo
    {
        return $this->belongsTo(Vehicule::class);
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
