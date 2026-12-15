<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeaveQuota extends Model
{
    use HasPublicUuid;

    protected $guarded = ['id', 'uuid'];

    protected $casts = ['settled_at' => 'immutable_datetime'];

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function leaveYear(): BelongsTo
    {
        return $this->belongsTo(LeaveYear::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(LeaveLog::class);
    }
}
