<?php

namespace App\Console\Commands;

use App\Enums\Employee\EmployeeStatus;
use App\Models\Employee;
use App\Services\Leaves\LeaveAccrualService;
use Illuminate\Console\Command;

final class AssignMonthlyLeaves extends Command
{
    protected $signature = 'leaves:accrue {--date= : Effective date in YYYY-MM-DD format}';

    protected $aliases = ['leaves:assign-monthly-leaves'];

    protected $description = 'Initialize and accrue leave entitlements and apply joining and exit proration';

    public function handle(LeaveAccrualService $accrual): int
    {
        $date = $this->option('date') ?? today()->toDateString();
        if (validator(['date' => $date], ['date' => 'date_format:Y-m-d|before_or_equal:today'])->fails()) {
            $this->error('Specify an effective date on or before today.');

            return self::INVALID;
        }
        Employee::whereNotNull('joining_date')->where('joining_date', '<=', $date)
            ->whereIn('status', [...EmployeeStatus::working(), ...EmployeeStatus::separating()])
            ->eachById(fn (Employee $employee) => $accrual->initialize($employee, $date));
        $this->info('Leave entitlement processing finished.');

        return self::SUCCESS;
    }
}
