<?php

namespace App\Models;

use App\Traits\LogsAudit;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Acces extends Model
{
    use HasUuids, LogsAudit;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'dossier_fret_id',
        'type_acces',
        'jeton_signe',
        'qr_code_path',
        'usages_autorises',
        'usages_consommes',
        'fenetre_horaire_debut',
        'fenetre_horaire_fin',
        'statut',
        'revoque_motif',
        'revoque_at',
    ];

    protected $casts = [
        'usages_autorises' => 'integer',
        'usages_consommes' => 'integer',
        'fenetre_horaire_debut' => 'datetime',
        'fenetre_horaire_fin' => 'datetime',
        'revoque_at' => 'datetime',
    ];

    public function dossier(): BelongsTo
    {
        return $this->belongsTo(DossierFret::class, 'dossier_fret_id');
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }

    public function scans(): HasMany
    {
        return $this->hasMany(Scan::class);
    }
}
