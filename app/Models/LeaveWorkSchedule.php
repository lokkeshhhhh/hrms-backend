<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveWorkSchedule extends Model
{
    use HasPublicUuid;

    protected $guarded = ['id', 'uuid'];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
