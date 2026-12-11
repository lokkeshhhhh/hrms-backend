<?php

namespace App\Actions;

use App\Models\AttendanceLog;
use App\Models\Holiday;
use App\Models\Leave;

class ReconcileAbsentEmployees
{
    public function execute($employees, $date)
    {
        $isWeekEnd = false;
        $day = $date->format('l');
        if ($day == 'Sunday' || $day == 'Saturday') {
            $isWeekEnd = true;
        }

        foreach ($employees as $employee) {
            $latestAttendanceLog = AttendanceLog::where('user_id', $employee->user_id)->whereDate('date', $date)->latest('id')->first();
            if (! $latestAttendanceLog) {
                $holiday = Holiday::whereDate('date', $date)->forEmployee()->where('is_discretionary', false)->first(); // discretionary holidays cannot be taken into account while marking a day as holiday.
                $leave = Leave::where('employee_id', $employee->id)->whereDate('date', $date)->where('status', '1')->first();

                $isHalf = 0;
                if ($leave) {
                    $leaveType = $leave->leave_type_id;
                    if ($leaveType == config('variable.working_leave_type_id')) {
                        $isHalf = $leave->duration == 'half' ? 1 : 2;
                    } else {
                        $isHalf = $leave->duration == 'half' ? 1 : 0; // if any other leave is for half day then store as such, otherwise as absent.
                    }
                } elseif ($holiday || $isWeekEnd) {
                    $leaveType = 0;
                } else {
                    $leaveType = config('variable.unsanctioned_leave_type_id');
                }

                $attendanceLog = new AttendanceLog;
                $attendanceLog->user_id = $employee->user_id;
                $attendanceLog->date = $date;
                $attendanceLog->total_duration = null;
                $attendanceLog->is_late = 0;
                $attendanceLog->is_half = $isHalf;
                $attendanceLog->leave_type = $leaveType;
                $attendanceLog->save();
            } else {

                $leave = Leave::where('employee_id', $employee->id)
                    ->whereDate('date', $date)
                    ->whereIn('leave_type_id', [
                        config('variable.work_from_home_type_id'),
                        config('variable.working_leave_type_id'),
                    ])
                    ->approved()
                    ->first();

                if ($leave) {
                    if ($leave->leave_type_id == config('variable.working_leave_type_id')) {
                        // In case of EWD, update to half day|full day as
                        // per leave's duration.
                        $latestAttendanceLog->is_half = $leave->duration == 'half' ? 1 : 2;
                    }
                    $latestAttendanceLog->leave_type = $leave->leave_type_id;

                    $latestAttendanceLog->update();
                }
            }

            $holiday = null;
            $leave = null;
        }
    }
}
