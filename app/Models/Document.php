<?php

namespace App\Models;

use App\Traits\LogsAudit;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model
{
    use HasUuids, SoftDeletes, LogsAudit;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'dossier_fret_id',
        'type_document',
        'chemin_fichier',
        'date_validite',
        'statut_verification',
    ];

    protected $casts = [
        'date_validite' => 'date',
    ];

    public function dossier(): BelongsTo
    {
        return $this->belongsTo(DossierFret::class, 'dossier_fret_id');
    }
}
