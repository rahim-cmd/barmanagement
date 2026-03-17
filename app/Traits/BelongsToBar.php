<?php

namespace App\Traits;

trait BelongsToBar
{
    public static function bootBelongsToBar()
    {
        static::creating(function ($model) {
            $user = auth()->user();
            if (!$model->bar_id && $user && $user->bar_id) {
                $model->bar_id = $user->bar_id;
            }
        });

        static::addGlobalScope('bar_id', function ($query) {
            $user = auth()->user();

            // Super admin sees all bars
            if ($user && $user->isSuperAdmin()) {
                return;
            }

            // Other users see only their bar's data
            if ($user && $user->bar_id) {
                $query->where('bar_id', $user->bar_id);
            }
        });
    }

    public function scopeForBar($query, $barId)
    {
        return $query->where('bar_id', $barId);
    }

    public function scopeAllBars($query)
    {
        return $query->withoutGlobalScope('bar_id');
    }
}
