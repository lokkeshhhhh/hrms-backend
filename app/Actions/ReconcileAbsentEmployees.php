<?php

namespace App\Actions;

use App\Services\Leaves\LeaveAttendance;

class ReconcileAbsentEmployees
{
    public function execute($employees, $date): void
    {
        foreach ($employees as $employee) {
            app(LeaveAttendance::class)->sync($employee, $date->toDateString(), true);
        }
    }
}
