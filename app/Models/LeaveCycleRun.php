<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveCycleRun extends Model
{
    use HasPublicUuid;

    protected $guarded = ['id', 'uuid'];

    protected $hidden = ['execution_key'];

    protected $casts = ['result' => 'array', 'completed_at' => 'immutable_datetime'];

    public function leaveYear(): BelongsTo
    {
        return $this->belongsTo(LeaveYear::class);
    }
}
