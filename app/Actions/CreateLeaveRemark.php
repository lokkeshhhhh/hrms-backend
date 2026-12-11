<?php

namespace App\Actions;

use App\Models\LeaveRemark;

class CreateLeaveRemark
{
    /**
     * Creates a LeaveRemark model instance & inserts in database.
     */
    public function handle(int $leaveId, string $remarks, bool $isSystem = false)
    {
        LeaveRemark::create([
            'leave_id' => $leaveId,
            'remarks' => $remarks,
            'given_by' => $isSystem ? null : auth()->user()->id,
        ]);
    }
}
