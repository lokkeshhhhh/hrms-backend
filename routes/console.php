<?php

use App\Enums\Employee\EmployeeStatus;
use App\Jobs\ProcessStorageMigration;
use App\Models\Employee;
use App\Models\StorageMigration;
use App\Services\Employee\ProbationService;
use App\Services\Workflow\WorkflowExecution;
use Illuminate\Support\Facades\Schedule;

Schedule::command('recurring:task')->daily()->withoutOverlapping();
Schedule::command('send:anniversaryMail')->dailyAt('08:00')->withoutOverlapping();
Schedule::command('employee:suspend-deboarded')->daily()->withoutOverlapping();

Schedule::call(function (): void {
    $probation = app(ProbationService::class);
    if (! $probation->policy()['automatic_confirmation']) {
        return;
    }

    Employee::where('status', EmployeeStatus::Probation)
        ->where('probation_end_date', '<=', today()->toDateString())
        ->lazyById()->each(fn (Employee $employee) => $probation->confirm($employee, null));
})->name('employee:complete-probation')->daily()->withoutOverlapping();

Schedule::call(function (): void {
    StorageMigration::whereIn('status', ['queued', 'running'])
        ->where('updated_at', '<=', now()->subMinutes(15))
        ->lazyById()->each(fn ($migration) => ProcessStorageMigration::dispatch($migration->id));
})->name('storage:recover-interrupted')->everyFiveMinutes()->withoutOverlapping();

Schedule::call(function (): void {
    $execution = app(WorkflowExecution::class);
    $execution->deliver();
    $execution->scheduleDue();
})->name('employee:workflow-delivery')->everyMinute()->withoutOverlapping();

Schedule::call(fn () => app(WorkflowExecution::class)->dateEvents())
    ->name('employee:workflow-date-events')->daily()->withoutOverlapping();

Schedule::command('leaves:accrue')->dailyAt('00:15')->withoutOverlapping();
Schedule::command('leaves:close-cycles')->dailyAt('00:30')->withoutOverlapping();
Schedule::command('leaves:escalate')->hourly()->withoutOverlapping();
Schedule::command('leaves:reconcile')->dailyAt('01:00')->withoutOverlapping();
