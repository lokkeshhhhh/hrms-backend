<?php

namespace App\Models;

use App\Enums\Leaves\LeaveCalendar;
use App\Enums\Leaves\LeavePolicyState;
use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeavePolicy extends Model
{
    use HasPublicUuid;

    protected $guarded = ['id', 'uuid'];

    protected $casts = ['state' => LeavePolicyState::class, 'calendar' => LeaveCalendar::class, 'is_default' => 'boolean'];

    public function rules(): HasMany
    {
        return $this->hasMany(LeavePolicyRule::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(LeavePolicyAssignment::class);
    }
}
