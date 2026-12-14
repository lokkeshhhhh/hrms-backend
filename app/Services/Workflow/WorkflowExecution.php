<?php

namespace App\Services\Workflow;

use App\Enums\Employee\EmployeeStatus;
use App\Enums\Permission;
use App\Jobs\RunEmployeeWorkflow;
use App\Models\Employee;
use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowInstance;
use App\Models\WorkflowStepInstance;
use App\Services\Employee\OnboardingReadinessService;
use App\Services\Employee\ProbationService;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final class WorkflowExecution
{
    private const TERMINAL = ['completed', 'skipped', 'rejected'];

    public function __construct(
        private readonly WorkflowActions $actions,
        private readonly OnboardingReadinessService $readiness,
        private readonly ProbationService $probation,
    ) {}

    /**
     * Delivers pending lifecycle events to enabled published workflows and prevents duplicate executions.
     */
    public function deliver(): void
    {
        DB::table('workflow_events')->whereNull('delivered_at')->orderBy('id')->limit(100)->pluck('id')->each(function (int $id) {
            DB::transaction(function () use ($id) {
                $event = DB::table('workflow_events')->whereNull('delivered_at')->where('id', $id)->lockForUpdate()->first();
                if ($event === null) {
                    return;
                }
                $employee = Employee::find($event->employee_id);
                if ($employee !== null) {
                    DB::selectOne("SELECT set_config('hrms.workflow_root', ?, true)", [$event->root]);
                    if ($employee->status === EmployeeStatus::Onboarding && $event->trigger !== 'onboarding_requirements_completed'
                        && $this->readiness->evaluate($employee)['eligible']['provision']) {
                        $this->event($employee->id, 'onboarding_requirements_completed', 'ready-provision:'.$employee->id);
                    }
                    $workflows = Workflow::where('enabled', true)->whereHas('publishedVersion',
                        fn ($query) => $query->where('trigger', $event->trigger)->where('created_at', '<=', $event->created_at))
                        ->with('publishedVersion')->get();
                    foreach ($workflows as $workflow) {
                        $version = $workflow->publishedVersion;
                        if (! $this->actions->conditionsMatch($employee, $version->definition['conditions'] ?? [])) {
                            continue;
                        }
                        $instance = WorkflowInstance::query()->where('workflow_id', $workflow->id)
                            ->where('employee_id', $employee->id)->where('root', $event->root)->first();
                        if ($instance === null) {
                            $instance = new WorkflowInstance;
                            $instance->forceFill([
                                'workflow_id' => $workflow->id, 'workflow_version_id' => $version->id,
                                'employee_id' => $employee->id, 'workflow_event_id' => $event->id,
                                'root' => $event->root, 'status' => 'queued', 'next_run_at' => now(),
                            ])->save();
                            foreach ($version->definition['steps'] as $step) {
                                $item = new WorkflowStepInstance;
                                $item->forceFill(['workflow_instance_id' => $instance->id, 'step_key' => $step['key'], 'status' => 'pending'])->save();
                            }
                        }
                    }
                    WorkflowInstance::where('employee_id', $employee->id)->where('status', 'waiting')
                        ->where('workflow_event_id', '<', $event->id)->update(['next_run_at' => now()]);
                }
                DB::table('workflow_events')->where('id', $id)->update(['delivered_at' => now()]);
            });
        });
    }

    /**
     * Queues workflow executions that reached their next run time.
     */
    public function scheduleDue(): void
    {
        WorkflowInstance::whereIn('status', ['queued', 'waiting'])->where('next_run_at', '<=', now())
            ->orderBy('next_run_at')->limit(100)->pluck('id')
            ->each(fn (int $id) => RunEmployeeWorkflow::dispatch($id));
    }

    /**
     * Records an employee lifecycle event in the durable workflow event table.
     */
    public function event(int $employee, string $event, ?string $key = null): void
    {
        DB::selectOne('SELECT hrms_workflow_event(?, ?, ?)', [$employee, $event, $key]);
    }

    /**
     * Emits joining, probation reminder, and last-working-date events from current employee records.
     */
    public function dateEvents(): void
    {
        $date = today()->toDateString();
        Employee::where('status', EmployeeStatus::Onboarding)->where('joining_date', '<=', $date)
            ->select(['id', 'joining_date'])->lazyById()->each(fn (Employee $employee) => $this->event(
                $employee->id, 'joining_date_reached', 'joining:'.$employee->id.':'.$employee->joining_date,
            ));
        Employee::whereIn('status', [EmployeeStatus::Resigned, EmployeeStatus::Terminated])->where('last_working_date', '<=', $date)
            ->select(['id', 'last_working_date'])->lazyById()->each(fn (Employee $employee) => $this->event(
                $employee->id, 'last_working_date_reached', 'last_working:'.$employee->id.':'.$employee->last_working_date,
            ));
        foreach ($this->probation->policy()['reminder_days'] as $offset) {
            $end = today()->addDays((int) $offset)->toDateString();
            Employee::where('status', EmployeeStatus::Probation)->where('probation_end_date', $end)
                ->select(['id', 'probation_end_date'])->lazyById()->each(fn (Employee $employee) => $this->event(
                    $employee->id, 'probation_approaching_completion', 'probation:'.$employee->id.':'.$end.':'.$offset,
                ));
        }
    }

    /**
     * Locks one execution, advances eligible steps, and pauses when a dependency, timer, or human decision is pending.
     */
    public function run(int $id): void
    {
        DB::transaction(function () use ($id) {
            $instance = WorkflowInstance::whereIn('status', ['queued', 'waiting'])->lockForUpdate()->find($id);
            if ($instance === null || $instance->next_run_at?->isFuture()) {
                return;
            }
            $employee = Employee::query()->lockForUpdate()->find($instance->employee_id);
            $actor = $instance->version->publisher;
            if ($employee === null || $actor === null || ! $actor->canAccessHrms() || ! $actor->can(Permission::WorkflowPublish->value)) {
                $this->finish($instance, 'failed');

                return;
            }

            $definitions = $instance->version->definition['steps'];
            $items = $instance->steps()->get()->keyBy('step_key');
            DB::selectOne("SELECT set_config('hrms.workflow_root', ?, true)", [$instance->root]);
            $wake = now()->addDays(7);
            foreach ($definitions as $definition) {
                $step = $items[$definition['key']];
                if (in_array($step->status, self::TERMINAL, true)) {
                    continue;
                }
                $dependency = $this->dependencies($definition, $items);
                if ($dependency === 'blocked') {
                    continue;
                }
                if ($dependency === 'skip' || ($step->status === 'pending'
                    && ! $this->actions->conditionsMatch($employee, $definition['when'] ?? []))) {
                    $this->completeStep($step, 'skipped');

                    continue;
                }

                $started = $step->started_at ?? now();
                $deadline = $started->copy()->addMinutes((int) ($definition['timeout_minutes'] ?? 10080));
                if ($deadline->isPast()) {
                    $step->forceFill(['reason' => 'Step timed out.'])->save();
                    $this->completeStep($step, 'failed');
                    $this->finish($instance, 'failed');

                    return;
                }
                $type = $definition['type'];
                if (array_key_exists($type, WorkflowDefinition::HUMAN)) {
                    $step->forceFill(['status' => 'waiting', 'started_at' => $started])->save();
                    $wake = min($wake, $deadline);

                    continue;
                }
                if (in_array($type, WorkflowDefinition::CONTROL, true)) {
                    $step->forceFill(['status' => 'waiting', 'started_at' => $started])->save();
                    if ($this->waitSatisfied($instance, $step, $employee, $definition)) {
                        $this->completeStep($step, 'completed');
                    } else {
                        $wake = min($wake, now()->addMinutes(5), $deadline);
                    }

                    continue;
                }
                if (! $this->runAction($instance, $step, $definition, $employee, $actor)) {
                    return;
                }
                $employee->refresh();
            }
            if ($items->every(fn (WorkflowStepInstance $step) => in_array($step->status, self::TERMINAL, true))) {
                $branchSources = array_column($definitions, 'on_rejection_of');
                $unhandled = $items->contains(fn (WorkflowStepInstance $step) => $step->status === 'rejected' && ! in_array($step->step_key, $branchSources, true));
                $this->finish($instance, $unhandled ? 'rejected' : 'completed');
            } else {
                $instance->forceFill(['status' => 'waiting', 'next_run_at' => $wake])->save();
            }
        });
    }

    /**
     * Records a permitted human decision and queues the execution to continue or follow its rejection branch.
     */
    public function resolve(WorkflowInstance $instance, WorkflowStepInstance $step, User $actor, bool $approve, string $reason): void
    {
        DB::transaction(function () use ($instance, $step, $actor, $approve, $reason) {
            $instance = WorkflowInstance::query()->lockForUpdate()->findOrFail($instance->id);
            abort_unless($instance->status === 'waiting', 409, 'This execution is not waiting.');
            $step = $instance->steps()->lockForUpdate()->findOrFail($step->id);
            $definition = collect($instance->version->definition['steps'])->firstWhere('key', $step->step_key);
            $type = $definition['type'];
            abort_unless($step->status === 'waiting' && array_key_exists($type, WorkflowDefinition::HUMAN), 409, 'This is not a pending human task.');
            $employee = Employee::query()->lockForUpdate()->findOrFail($instance->employee_id);
            abort_if($employee->user_id === $actor->id, 403);
            $permission = WorkflowDefinition::HUMAN[$type];
            abort_unless($permission === null ? $employee->reporting_manager_id === $actor->id : $actor->can($permission->value), 403);
            abort_if($step->started_at->copy()->addMinutes((int) ($definition['timeout_minutes'] ?? 10080))->isPast(), 409, 'The task expired.');
            DB::selectOne("SELECT set_config('hrms.workflow_root', ?, true)", [$instance->root]);
            if ($approve) {
                $this->actions->approve($type, $employee, $actor, $reason);
            }
            $step->forceFill(['resolved_by' => $actor->id, 'reason' => $reason]);
            $this->completeStep($step, $approve ? 'completed' : 'rejected');
            $instance->forceFill(['status' => 'queued', 'next_run_at' => now()])->save();
            activity('workflow')->performedOn($instance)->causedBy($actor)->event($approve ? 'task_completed' : 'task_rejected')
                ->withProperties(['step' => $step->uuid, 'reason' => $reason])->log('Workflow task resolved');
        });
    }

    /**
     * Applies an operator's retry, resume, or cancellation command to a workflow execution.
     */
    public function control(WorkflowInstance $instance, User $actor, string $operation): void
    {
        DB::transaction(function () use ($instance, $actor, $operation) {
            $instance = WorkflowInstance::query()->lockForUpdate()->findOrFail($instance->id);
            if ($operation === 'cancel') {
                abort_unless(in_array($instance->status, ['queued', 'waiting', 'failed'], true), 409);
                $instance->steps()->whereIn('status', ['pending', 'waiting'])->update(['status' => 'cancelled', 'finished_at' => now()]);
                $this->finish($instance, 'cancelled');
            } else {
                abort_unless(in_array($instance->status, ['failed', 'waiting'], true), 409);
                if ($instance->status === 'failed') {
                    $instance->steps()->where('status', 'failed')->update([
                        'status' => 'pending', 'attempts' => 0, 'started_at' => null, 'finished_at' => null, 'reason' => null,
                    ]);
                }
                $instance->forceFill(['status' => 'queued', 'finished_at' => null, 'next_run_at' => now()])->save();
            }
            activity('workflow')->performedOn($instance)->causedBy($actor)->event($operation)->log('Workflow execution '.$operation);
        });
    }

    /**
     * Determines whether prior steps let the current step run, require it to wait, or cause it to be skipped.
     */
    private function dependencies(array $definition, $items): string
    {
        foreach ($definition['depends_on'] ?? [] as $key) {
            $status = $items[$key]->status;
            if (! in_array($status, self::TERMINAL, true)) {
                return 'blocked';
            }
            if ($status !== 'completed') {
                return 'skip';
            }
        }
        if (isset($definition['on_rejection_of'])) {
            $source = $items[$definition['on_rejection_of']]->status;

            return match ($source) {
                'rejected' => 'ready',
                'completed', 'skipped' => 'skip',
                default => 'blocked',
            };
        }

        return 'ready';
    }

    /**
     * Checks the configured date, event, or onboarding readiness condition for a waiting step.
     */
    private function waitSatisfied(WorkflowInstance $instance, WorkflowStepInstance $step, Employee $employee, array $definition): bool
    {
        $config = $definition['config'];

        return match ($definition['type']) {
            'wait_for_event' => DB::table('workflow_events')->where('employee_id', $employee->id)
                ->where('id', '>', $instance->workflow_event_id)->where('trigger', $config['event'])->exists(),
            'wait_for_readiness' => $this->actions->ready($employee, $config['stage']),
            'wait_until' => $config['date'] === 'delay'
                ? $step->started_at->copy()->addMinutes((int) $config['delay_minutes'])->lte(now())
                : $employee->{$config['date']} !== null && $employee->{$config['date']} <= today()->toDateString(),
        };
    }

    /**
     * Runs one automated step with attempt tracking and clears uncommitted files if the action fails.
     */
    private function runAction(WorkflowInstance $instance, WorkflowStepInstance $step, array $definition, Employee $employee, User $actor): bool
    {
        $files = [];
        $step->forceFill(['started_at' => $step->started_at ?? now(), 'attempts' => $step->attempts + 1])->save();
        try {
            DB::transaction(function () use ($definition, $employee, $actor, &$files) {
                $this->actions->execute($definition, $employee, $actor, $files);
            });
            $this->completeStep($step, 'completed');

            return true;
        } catch (Throwable $error) {
            $this->actions->discardUploads($files);
            $status = $error instanceof HttpExceptionInterface ? $error->getStatusCode() : null;
            logger()->warning('Workflow action failed.', ['instance' => $instance->uuid, 'step' => $step->step_key, 'type' => $error::class, 'status' => $status]);
            $step->forceFill(['reason' => 'Action failed. Review the employee prerequisites and application logs.'])->save();
            if ($step->attempts <= ($definition['retries'] ?? 0) && $status !== 403) {
                $instance->forceFill(['status' => 'waiting', 'next_run_at' => now()->addMinutes(min(30, 2 ** $step->attempts))])->save();
            } else {
                $this->completeStep($step, 'failed');
                $this->finish($instance, 'failed');
            }

            return false;
        }
    }

    /**
     * Records the final outcome and completion time for one workflow step.
     */
    private function completeStep(WorkflowStepInstance $step, string $status): void
    {
        $step->forceFill(['status' => $status, 'finished_at' => now()])->save();
    }

    /**
     * Records the terminal execution status and clears its next scheduled run.
     */
    private function finish(WorkflowInstance $instance, string $status): void
    {
        $instance->forceFill(['status' => $status, 'finished_at' => now(), 'next_run_at' => null])->save();
    }
}
