<?php

namespace App\Traits;

use App\Services\AuditService;
use Illuminate\Database\Eloquent\Model;

trait LogsAudit
{
    public static function bootLogsAudit()
    {
        static::created(function (Model $model) {
            AuditService::log('created', get_class($model), $model->id, null, $model->toArray(), request());
        });

        static::updated(function (Model $model) {
            $avant = array_intersect_key($model->getOriginal(), $model->getDirty());
            $apres = $model->getDirty();
            AuditService::log('updated', get_class($model), $model->id, $avant, $apres, request());
        });

        static::deleted(function (Model $model) {
            AuditService::log('deleted', get_class($model), $model->id, $model->toArray(), null, request());
        });
    }
}
