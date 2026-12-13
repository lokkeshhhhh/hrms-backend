<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;

final class WorkflowStepInstance extends Model
{
    use HasPublicUuid;

    protected $hidden = ['workflow_instance_id', 'resolved_by'];

    protected $casts = ['started_at' => 'datetime', 'finished_at' => 'datetime'];
}
