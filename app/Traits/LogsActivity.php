<?php

namespace App\Traits;

use App\Models\ActivityLog;
use Illuminate\Support\Arr;

trait LogsActivity
{
    public static function bootLogsActivity()
    {
        static::created(function ($model) {
            $model->logActivity('created', null, $model->getAttributes());
        });

        static::updated(function ($model) {
            $oldValues = $model->getOriginal();
            $newValues = $model->getChanges();

            // Only log if something actually changed
            $changes = [];
            foreach ($model->getChanges() as $key => $value) {
                $changes[$key] = [
                    'old' => $oldValues[$key] ?? null,
                    'new' => $value
                ];
            }

            if (!empty($changes)) {
                $model->logActivity('updated', $oldValues, $newValues);
            }
        });

        static::deleted(function ($model) {
            $model->logActivity('deleted', $model->getAttributes(), null);
        });
    }

    public function logActivity($action, $oldValues = null, $newValues = null)
    {
        $user = auth()->user();
        $barId = $this->bar_id ?? ($user->bar_id ?? null);

        if (!$barId && $this->bar) {
            $barId = $this->bar->id;
        }

        if (!$barId) {
            return;
        }

        ActivityLog::create([
            'bar_id' => $barId,
            'user_id' => $user?->id,
            'action' => class_basename($this) . ' ' . $action,
            'model_type' => class_basename($this),
            'model_id' => $this->id,
            'old_values' => $oldValues ? json_encode($oldValues) : null,
            'new_values' => $newValues ? json_encode($newValues) : null,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
