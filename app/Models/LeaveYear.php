<?php

namespace App\Models;

use App\Enums\Leaves\LeaveCalendar;
use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeaveYear extends Model
{
    use HasPublicUuid;

    protected $guarded = ['id', 'uuid'];

    protected $casts = ['calendar' => LeaveCalendar::class, 'closed_at' => 'immutable_datetime'];

    public function quotas(): HasMany
    {
        return $this->hasMany(LeaveQuota::class);
    }
}
