<?php

namespace App\Models;

use App\Traits\LogsAudit;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListeSurveillance extends Model
{
    use HasUuids, LogsAudit;

    protected $table = 'listes_surveillance';

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'entite_type',
        'entite_id',
        'motif',
        'niveau_alerte',
        'actif',
        'created_by',
    ];

    protected $casts = [
        'actif' => 'boolean',
    ];

    public function entite(): MorphTo
    {
        return $this->morphTo();
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
