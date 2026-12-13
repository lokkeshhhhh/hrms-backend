<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class WorkflowInstance extends Model
{
    use HasPublicUuid;

    protected $hidden = ['workflow_id', 'workflow_version_id', 'workflow_event_id', 'employee_id', 'root'];

    protected $casts = ['next_run_at' => 'datetime', 'finished_at' => 'datetime'];

    public function version(): BelongsTo
    {
        return $this->belongsTo(WorkflowVersion::class, 'workflow_version_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function steps(): HasMany
    {
        return $this->hasMany(WorkflowStepInstance::class);
    }
}
