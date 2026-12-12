<?php

// ! NOT IN USE

/* TODO: As the LeaveQuotaService class also creates leave_logs table records, before using this command,
ensure that the assigner_id column of leave_logs is modified to accept null values. Reason: During the
console command, there would be no way of determining the authenticated user id and hence it would be null.
*/

namespace App\Console\Commands;

use App\Enums\Employee\EmployeeStatus;
use App\Models\Employee;
use App\Services\LeaveQuotaService;
use Illuminate\Console\Command;

class AssignMonthlyLeaves extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'leaves:assign-monthly-leaves';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Assigns monthly leaves to active employees basis their role.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // TODO: Take confirmation for employee types (active/roles/hidden/intern) and update where clauses.

        $employees = Employee::where('status', EmployeeStatus::Active->value)
            ->where('is_hidden', false)
            ->whereNotNull('role_id')
            ->with('user')
            ->get();

        $leaveQuotaService = new LeaveQuotaService($employees, 'credit');

        $leaveQuotaService->create();
    }
}
