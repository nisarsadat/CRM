<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Auth;

trait Auditable
{
    public static function bootAuditable(): void
    {
        static::creating(function ($model): void {
            $userId = Auth::id();

            if ($userId && $model->isFillable('created_by') && empty($model->created_by)) {
                $model->created_by = $userId;
            }
        });

        static::updating(function ($model): void {
            $userId = Auth::id();

            if ($userId && $model->isFillable('updated_by')) {
                $model->updated_by = $userId;
            }
        });
    }
}
