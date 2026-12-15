<?php

namespace App\Console\Commands;

use App\Actions\ReconcileAbsentEmployees as ActionsReconcileAbsentEmployees;
use App\Enums\Leaves\PolicyLeaveType;
use App\Models\AttendanceLog;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Leave;
use Carbon\Carbon;
use Illuminate\Console\Command;

class ReconcileAbsentEmployees extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reconcile:absent-employees';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reconcile attendance logs for absent employees';

    /**
     * Execute the console command.
     */
    public function handle(ActionsReconcileAbsentEmployees $reconcileAbsentEmployees)
    {
        $currentDate = Carbon::now();
        $employees = Employee::working()->orderBy('fname', 'asc')->get()->toArray();

        $reconcileAbsentEmployees->execute($employees, $currentDate);

        // $day = $currentDate->format('l');
        // $isWeekEnd = false;
        // if ($day == 'Sunday' || $day == 'Saturday') {
        //     $isWeekEnd = true;
        // }
        // foreach ($employees as $employee) {
        //     $latestAttendanceLog = AttendanceLog::where('user_id', $employee->user_id)->whereDate('date', $currentDate)->latest('id')->first();
        //     if (!$latestAttendanceLog) {

        //         $holiday = Holiday::whereDate('date', $currentDate)->where('for_employee', '1')->first();
        //         $leave = Leave::where('employee_id', $employee->id)->whereDate('date', $currentDate)->where('status', '1')->first();

        //         if ($holiday || $isWeekEnd) {
        //             $leaveType = 0;
        //         } else {
        //             if ($leave) {
        //                 $leaveType = $leave->leave_type_id;
        //             } else {
        //                 $leaveType = PolicyLeaveType::Unsanctioned->id();
        //             }
        //         }

        //         $attendanceLog = new AttendanceLog();
        //         $attendanceLog->user_id = $employee->user_id;
        //         $attendanceLog->date = $currentDate;
        //         $attendanceLog->total_duration = null;
        //         $attendanceLog->is_late = 0;
        //         $attendanceLog->is_half = 0;
        //         $attendanceLog->leave_type = $leaveType;
        //         $attendanceLog->save();
        //     } else {

        //         $leave = Leave::where('employee_id', $employee->id)->whereDate('date', $currentDate)->where('leave_type_id', PolicyLeaveType::WorkFromHome->id())->where('status', '1')->first();
        //         if ($leave) {
        //             AttendanceLog::updateOrCreate([
        //                 'id'   => $latestAttendanceLog->id,
        //             ], [
        //                 'id' => $latestAttendanceLog->id,
        //                 'leave_type' => $leave->leaveType
        //             ]);
        //         }
        //     }

        //     $holiday = null;
        //     $leave = null;
        // }
    }
}
