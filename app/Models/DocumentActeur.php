<?php

namespace App\Models;

use App\Traits\LogsAudit;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class DocumentActeur extends Model
{
    use HasUuids, LogsAudit;

    protected $table = 'documents_acteurs';

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'entite_type',
        'entite_id',
        'type_document',
        'chemin_fichier',
        'date_validite',
        'statut',
    ];

    protected $casts = [
        'date_validite' => 'date',
    ];

    public function entite(): MorphTo
    {
        return $this->morphTo();
    }
}
