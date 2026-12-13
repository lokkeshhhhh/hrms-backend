<?php

namespace App\Console\Commands;

use App\Models\Employee;
use App\Services\Employee\EmployeeAccountService;
use Illuminate\Console\Command;

class SuspendDeboarded extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'employee:suspend-deboarded';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Suspends employee records after their last working day';

    /**
     * Execute the console command.
     */
    public function handle(EmployeeAccountService $accounts)
    {
        $employees = Employee::pastDeboardingDate()->selectEmployeeFields(['id', 'is_suspended', 'last_working_date', 'email_address'])->get();

        $employees->when($employees->count() > 0, function ($employees) use ($accounts) {

            $this->withProgressBar($employees, function (Employee $employee) use ($accounts) {
                $accounts->suspendAfterDeboarding($employee);
            });

            $this->newLine(2);
            $this->info('Employee record(s) updated successfully.');
            $this->newLine();
        }, function () {
            $this->warn('No employee records found to be suspended.');
            $this->newLine();
        });
    }
}
