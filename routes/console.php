<?php

use App\Enums\Employee\EmployeeStatus;
use App\Models\Employee;
use Illuminate\Support\Facades\Schedule;

Schedule::command('recurring:task')->daily()->withoutOverlapping();
Schedule::command('send:anniversaryMail')->dailyAt('08:00')->withoutOverlapping();
Schedule::command('employee:suspend-deboarded')->daily()->withoutOverlapping();

Schedule::call(fn () => Employee::where('status', EmployeeStatus::Probation)
    ->where('appointment_date', '<=', today()->toDateString())
    ->update(['status' => EmployeeStatus::Active->value]))
    ->name('employee:complete-probation')->daily()->withoutOverlapping();
