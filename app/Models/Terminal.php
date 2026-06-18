<?php

namespace App\Models;

use App\Traits\LogsAudit;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Terminal extends Model
{
    use HasUuids, LogsAudit;

    protected $table = 'terminaux';

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'nom',
        'identifiant_materiel',
        'ip_autorisee',
        'statut',
        'revoque_at',
        'created_by',
    ];

    protected $casts = [
        'revoque_at' => 'datetime',
    ];

    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scans(): HasMany
    {
        return $this->hasMany(Scan::class);
    }
}
