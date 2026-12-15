<?php

namespace App\Services\Leaves;

use App\Enums\Leaves\PolicyLeaveType;
use App\Models\AttendanceLog;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\Salary;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Schema;

final class LeaveAttendance
{
    public function __construct(private readonly LeaveCalendarService $calendar) {}

    public function assertMutable(Employee $employee, string $date): void
    {
        if (! Schema::hasTable((new Salary)->getTable())) {
            return;
        }
        $day = CarbonImmutable::parse($date);
        // Payroll is computed from the 16th through the 15th.
        $start = $day->day >= 16 ? $day->setDay(16) : $day->subMonthNoOverflow()->setDay(16);
        abort_if(Salary::where('employee_id', $employee->id)->whereBetween('salary_date', [$start->toDateString(), $start->addMonth()->subDay()->toDateString()])
            ->where(fn ($query) => $query->whereIn('status', [1, 3])->orWhere('is_fully_paid', 1))->lockForUpdate()->get()->isNotEmpty(),
            409, 'Payroll for this date is processed.');
    }

    public function sync(Employee $employee, string $date, bool $includeAbsence = false): void
    {
        $this->assertMutable($employee, $date);
        if ($date > today()->toDateString() || ! $employee->user_id || ! Schema::hasTable((new AttendanceLog)->getTable())) {
            return;
        }
        $approved = Leave::of($employee->id)->where('date', $date)->approved()->with('leaveType')->orderBy('duration')->get();
        $log = AttendanceLog::where('user_id', $employee->user_id)->where('date', $date)->latest('id')->lockForUpdate()->first();
        if (! $log && $approved->isEmpty() && ! $includeAbsence) {
            return;
        }
        $log ??= new AttendanceLog(['user_id' => $employee->user_id, 'date' => $date]);
        if (! $log->exists) {
            $log->is_late = 0;
        }
        $leave = $approved->sortBy(fn (Leave $item) => match ($item->leaveType->category) {
            'unpaid' => 0, 'paid', 'special' => 1, default => 2,
        })->first();
        if ($leave) {
            $quantity = $approved->sum('quantity');
            $half = $quantity < 1;
            $log->leave_type = $leave->leave_type_id;
            $log->is_half = match ($leave->leaveType->code) {
                PolicyLeaveType::ExtraWorkingDay->value => $half ? 1 : 2,
                PolicyLeaveType::WorkFromHome->value => $log->is_half ?? ($half ? 1 : 0),
                default => $half ? 1 : 0,
            };
        } else {
            [$off, $holiday] = $this->calendar->day($employee, CarbonImmutable::parse($date));
            $seconds = $log->total_duration ?: 0;
            $log->leave_type = $off || ($holiday && ! $holiday->is_discretionary) ? 0
                : ($seconds > 0 ? null : PolicyLeaveType::Unsanctioned->id());
            $log->is_half = $seconds >= 28800 ? 2 : ($seconds >= 14400 ? 1 : 0);
        }
        $log->save();
    }
}
