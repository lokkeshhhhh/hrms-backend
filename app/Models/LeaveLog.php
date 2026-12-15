<?php

namespace App\Models;

use App\Enums\Leaves\LeaveLedgerType;
use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveLog extends Model
{
    use HasPublicUuid;

    protected $guarded = ['id', 'uuid'];

    protected $hidden = ['idempotency_key'];

    protected $casts = ['transaction_type' => LeaveLedgerType::class];

    public function leaveQuota(): BelongsTo
    {
        return $this->belongsTo(LeaveQuota::class);
    }

    public function leave(): BelongsTo
    {
        return $this->belongsTo(Leave::class);
    }
}
