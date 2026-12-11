<?php

namespace App\Observers;

use App\Enums\ObserverModel;
use App\Models\ActivityLog;
use App\Models\ObserverLog;
use Illuminate\Database\Eloquent\Model;

class GlobalModelObserver
{
    public function created(Model $model)
    {
        $this->log($model, 1, $model->getAttributes());
    }

    public function updated(Model $model)
    {
        $changes = [];
        foreach ($model->getChanges() as $attr => $newValue) {
            $original = $model->getOriginal($attr);
            if ($original !== $newValue && $attr != 'updated_at') {
                $changes[$attr] = ['old' => $original, 'new' => $newValue];
            }
        }
        $this->log($model, 2, $changes);
    }

    public function deleted(Model $model)
    {
        $this->log($model, 0);
    }

    protected function log(Model $model, string $action, array $changes = [])
    {
        // IP detection for HTTP / console
        $ip = 'system';
        if (function_exists('request') && request()) {
            $requestIp = request()->ip();
            if ($requestIp) {
                $ip = $requestIp;
            }
        } elseif (! empty($_SERVER['REMOTE_ADDR'])) {
            $ip = $_SERVER['REMOTE_ADDR'];
        }

        // prevent recursion and cron logs
        // if ($model instanceof ActivityLog || $ip == "127.0.0.1") return;
        if ($model instanceof ActivityLog) {
            return;
        }

        $enum = ObserverModel::fromModel($model);

        // skip model if not added in enum
        if (! $enum) {
            return;
        }

        ObserverLog::create([
            'model_type' => $enum->value,
            'model_id' => $model->id ?? null,
            'action' => $action,
            'changes' => ! empty($changes) ? json_encode($changes) : null,
            'user_id' => auth()->id(),
            'ip_address' => $ip,
        ]);
    }
}
