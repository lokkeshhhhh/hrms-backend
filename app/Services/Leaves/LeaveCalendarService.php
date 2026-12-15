<?php

namespace App\Services\Leaves;

use App\Enums\Employee\EmployeeStatus;
use App\Enums\Leaves\HolidayAudience;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveWorkSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final class LeaveCalendarService
{
    public function day(Employee $employee, CarbonImmutable $date): array
    {
        $schedule = $this->schedule($employee, $date->toDateString());
        $weeklyOff = $schedule
            ? ! ($schedule->working_days_mask & (1 << ($date->dayOfWeekIso - 1)))
            : ! in_array($date->dayOfWeekIso, config('leave.working_days'), true);
        $holiday = Holiday::where('date', $date->toDateString())
            ->where('applicable_to', $schedule?->holiday_audience ?? HolidayAudience::Employee->value)->first();

        return [$weeklyOff, $holiday];
    }

    public function audience(Employee $employee, string $date): int
    {
        return $this->schedule($employee, $date)?->holiday_audience ?? HolidayAudience::Employee->value;
    }

    private function schedule(Employee $employee, string $date): ?LeaveWorkSchedule
    {
        return LeaveWorkSchedule::where(fn (Builder $query) => $query->where('employee_id', $employee->id)->orWhereNull('employee_id'))
            ->where('effective_from', '<=', $date)
            ->where(fn (Builder $query) => $query->whereNull('effective_until')->orWhere('effective_until', '>=', $date))
            ->orderByRaw('employee_id NULLS LAST')->first();
    }

    public function probation(Employee $employee, string $date): bool
    {
        return $employee->confirmation_date
            ? $date < $employee->confirmation_date
            : $employee->status === EmployeeStatus::Probation;
    }

    public function notice(Employee $employee, string $date): bool
    {
        $start = $employee->resignation_date ?? $employee->termination_date;

        return $start && $employee->last_working_date && $date >= $start && $date <= $employee->last_working_date;
    }
}
