<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeavePolicyRule extends Model
{
    use HasPublicUuid;

    protected $guarded = ['id', 'uuid'];

    protected $casts = ['seniority' => 'array', 'eligibility' => 'array', 'blackouts' => 'array', 'approval_levels' => 'array'];

    public function leavePolicy(): BelongsTo
    {
        return $this->belongsTo(LeavePolicy::class);
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }
}
