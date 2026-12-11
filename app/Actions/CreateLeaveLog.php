<?php

// * USE "./vendor/bin/pint app/Actions/CreateLeaveLog.php" in the terminal for formatting. Always format before committing.

namespace App\Actions;

use App\Models\LeaveLog;
use App\Models\LeaveQuota;

class CreateLeaveLog
{
    /**
     * Create a LeaveLog record.
     */
    public function execute(
        int $employeeId,
        int $leaveTypeId,
        LeaveQuota $leaveQuota,
        int|float $leaveCount,
        bool $isCredit,
        string $remarks,
    ): void {
        $leaveLog = new LeaveLog([
            'assigner_id' => auth()->user()->id,
            'employee_id' => $employeeId,
            'leave_type_id' => $leaveTypeId,
            'debit' => $leaveQuota->debit,
            'credit' => $leaveQuota->credit,
            'count' => $leaveCount,
            'is_credit' => $isCredit,
            'remarks' => $remarks,
        ]);

        $leaveLog->save();
    }
}
