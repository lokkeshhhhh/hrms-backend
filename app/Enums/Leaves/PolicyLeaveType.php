<?php

namespace App\Enums\Leaves;

use App\Models\LeaveType;
use Illuminate\Support\Facades\Schema;

enum PolicyLeaveType: string
{
    case Paid = 'paid';
    case LeaveWithoutPay = 'lwp';
    case WorkFromHome = 'wfh';
    case ExtraWorkingDay = 'ewd';
    case DiscretionaryHoliday = 'discretionary';
    case Unsanctioned = 'unsanctioned';

    public function id(): ?int
    {
        return Schema::hasTable('leave_types') ? LeaveType::where('code', $this->value)->value('id') : null;
    }
}
