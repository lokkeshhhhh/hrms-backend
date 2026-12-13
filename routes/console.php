<?php

use App\Enums\Employee\EmployeeStatus;
use App\Models\Employee;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Schedule::command('recurring:task')->daily()->withoutOverlapping();
Schedule::command('send:anniversaryMail')->dailyAt('08:00')->withoutOverlapping();
Schedule::command('employee:suspend-deboarded')->daily()->withoutOverlapping();

Schedule::call(function (): void {
    $date = today()->toDateString();
    Employee::where('status', EmployeeStatus::Probation)
        ->whereRaw('coalesce(probation_end_date, appointment_date) <= ?', [$date])
        ->update([
            'status' => EmployeeStatus::Active->value,
            'confirmation_date' => DB::raw("coalesce(confirmation_date, date '$date')"),
        ]);
})->name('employee:complete-probation')->daily()->withoutOverlapping();
