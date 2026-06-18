<?php

namespace App\Models;

use App\Traits\LogsAudit;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Incident extends Model
{
    use HasUuids, LogsAudit;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'type_incident',
        'dossier_fret_id',
        'acces_id',
        'scan_id',
        'statut',
        'assigne_a_user_id',
        'resolution_commentaire',
        'resolved_at',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
    ];

    public function dossier(): BelongsTo
    {
        return $this->belongsTo(DossierFret::class, 'dossier_fret_id');
    }

    public function acces(): BelongsTo
    {
        return $this->belongsTo(Acces::class);
    }

    public function assigneA(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigne_a_user_id');
    }

    public function scan(): BelongsTo
    {
        return $this->belongsTo(Scan::class);
    }
}
