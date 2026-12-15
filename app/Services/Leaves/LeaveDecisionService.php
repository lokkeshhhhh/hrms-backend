<?php

namespace App\Services\Leaves;

use App\Enums\Leaves\LeaveDuration;
use App\Enums\Leaves\LeaveLedgerType as Ledger;
use App\Enums\Leaves\LeaveStatus as Status;
use App\Events\ActivityLog;
use App\Events\LeaveCompensation;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\LeaveApproval;
use App\Models\LeaveLog;
use App\Models\LeavePolicyRule;
use App\Models\LeaveType;
use App\Models\LeaveYear;
use App\Models\User;
use App\Policies\LeavePolicy;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

final class LeaveDecisionService
{
    public function __construct(
        private readonly LeaveReviewService $review,
        private readonly LeaveLedger $ledger,
        private readonly LeavePolicy $access,
        private readonly LeaveAttendance $attendance,
        private readonly LeaveSandwichService $sandwich,
        private readonly LeaveApplicationRules $rules,
    ) {}

    public function open(Leave $leave, Employee $employee, ?int $actor, ?int $submissionUnits = null): void
    {
        $rule = $leave->leavePolicyRule;
        $levels = $rule->approval_levels ?? match ($rule->approval_mode) {
            'manager' => ['manager'],
            'manager_hr' => ['manager', 'hr'],
            'hr' => ['hr'],
            default => [],
        };
        if ($rule->additional_approval_after !== null
            && ($submissionUnits ?? LeaveLedger::units($leave->quantity)) > LeaveLedger::units($rule->additional_approval_after)) {
            $levels[] = 'hr';
        }
        if ($levels === []) {
            $this->approve($leave, $employee, $actor);

            return;
        }
        if (in_array('manager', $levels, true)) {
            abort_unless($this->review->hasProjectDirectory(), 503, 'Project membership is required for manager approval.');
            abort_unless($this->review->approvers($leave)->contains(fn (User $user) => $rule->allow_self_approval || $user->id !== $employee->user_id),
                422, 'No eligible project manager is assigned to this employee.');
        }
        foreach ($levels as $index => $stage) {
            $leave->approvals()->create(['revision' => $leave->revision, 'sequence' => $index + 1, 'stage' => $stage,
                'activated_at' => $index === 0 ? now() : null]);
        }
    }

    public function execute(Leave $leave, User $actor, string $action, array $data): Leave
    {
        return $this->locked($leave, function (Leave $leave, Employee $employee) use ($actor, $action, $data) {
            $rule = $leave->leavePolicyRule;
            abort_if($leave->is_sandwich, 422, 'Sandwich leave follows its surrounding applications.');
            $reason = $data['reason'] ?? null;
            $override = filled($data['override_reason'] ?? null);
            if ($override) {
                abort_unless($rule->allow_override && $actor->can('leave.override'), 403, 'Policy override is not authorized.');
                $this->remark($leave, $actor->id, 'policy_override', $data['override_reason']);
            }
            if ($action === 'cancel') {
                abort_unless($this->access->cancel($actor, $leave), 403);
                abort_unless($leave->statusValue()->reservesQuota() && ! $leave->cancellation_requested, 409);
                $historical = $leave->date < today()->toDateString();
                abort_if($historical && ($actor->employee?->id === $leave->employee_id || ! $override), 422, 'Historical cancellation requires an authorized correction.');
                abort_unless($override || ($rule->allow_cancel && $leave->date >= today()->addDays($rule->cancellation_notice_days)->toDateString()),
                    422, 'This application cannot be cancelled under the current policy.');
                if ($rule->cancellation_requires_approval) {
                    $leave->update(['cancellation_requested' => true]);
                } else {
                    $this->cancel($leave, $employee, $actor->id);
                }
            } elseif (in_array($action, ['approve-cancellation', 'reject-cancellation'], true)) {
                abort_unless($leave->cancellation_requested, 409);
                $stage = $leave->approvals()->where('revision', $leave->revision)->latest('sequence')->first() ?? new LeaveApproval(['stage' => 'hr']);
                abort_unless($this->access->decide($actor, $leave, $stage), 403);
                $leave->update(['cancellation_requested' => false]);
                if ($action === 'approve-cancellation') {
                    $this->cancel($leave, $employee, $actor->id);
                }
            } elseif ($action === 'provide-information') {
                abort_unless($actor->employee?->id === $leave->employee_id && $actor->can('leave.update'), 403);
                abort_unless($leave->statusValue() === Status::Pending && $leave->is_info_requested && filled($reason), 422);
                $leave->update(['is_info_requested' => false]);
            } else {
                abort_unless($leave->statusValue() === Status::Pending && ! $leave->cancellation_requested, 409, 'This application has no pending decision.');
                $stage = $this->stage($leave);
                abort_unless($stage, 409, 'This application has no active review stage.');
                if ($action === 'assign-approver') {
                    abort_unless($actor->can('leave.assign') && $stage->stage === 'manager', 403);
                    $manager = $this->review->approvers($leave)->firstWhere('id', $data['manager_id'] ?? null);
                    abort_unless($manager, 422, 'Select an eligible project manager.');
                    $leave->update(['assigned_to' => $manager->id]);
                } else {
                    abort_unless($this->access->decide($actor, $leave, $stage), 403);
                    $this->review($leave, $employee, $stage, $actor, $action, $reason, $override);
                }
            }
            $this->remark($leave, $actor->id, $action, $reason ?: str_replace('-', ' ', ucfirst($action)).'.');
            $this->sandwich->sync($employee, $this->active($employee), $actor->id);
            $this->notify($employee, $actor->id, $leave, $action);

            return $leave->refresh();
        });
    }

    public function locked(Leave $leave, Closure $operation): mixed
    {
        return DB::transaction(function () use ($leave, $operation) {
            $employee = Employee::lockForUpdate()->findOrFail($leave->employee_id);
            $leave = Leave::lockForUpdate()->findOrFail($leave->id);

            return $operation($leave, $employee);
        }, 3);
    }

    public function active(Employee $employee): Collection
    {
        return Leave::of($employee->id)->whereIn('status', [Status::Approved->value, Status::Pending->value])
            ->with(['leavePolicyRule', 'leaveYear'])->orderBy('date')->get();
    }

    public function remark(Leave $leave, ?int $actor, string $action, string $reason): void
    {
        $leave->remarks()->create(['given_by' => $actor, 'action' => $action, 'remarks' => $reason]);
    }

    public function notify(Employee $employee, ?int $actor, Leave $leave, string $action): void
    {
        $recipient = $employee->user_id;
        if (! $recipient) {
            return;
        }
        DB::afterCommit(fn () => ActivityLog::dispatch([
            'message' => "Leave for {$leave->date}: ".str_replace('-', ' ', $action).'.',
            'type' => 'leave', 'sender_id' => $actor ?? $recipient, 'receiver_id' => $recipient,
        ]));
    }

    public function stage(Leave $leave): ?LeaveApproval
    {
        return $leave->approvals()->where('revision', $leave->revision)->where('status', Status::Pending->value)
            ->whereNotNull('activated_at')->orderBy('sequence')->first();
    }

    private function review(Leave $leave, Employee $employee, LeaveApproval $stage, User $actor, string $action, ?string $reason, bool $override): void
    {
        $rule = $leave->leavePolicyRule;
        switch ($action) {
            case 'approve':
                abort_if($leave->is_info_requested, 422, 'The requested information is still outstanding.');
                abort_if($leave->approvals()->where('revision', $leave->revision)->where('status', Status::Approved->value)
                    ->where('manager_id', $actor->id)->exists(), 403, 'Each approval stage needs a separate reviewer.');
                abort_if($employee->last_working_date && $leave->date > $employee->last_working_date, 422, 'The leave falls after the employee’s last working date.');
                $this->checkApproval($leave, $actor, $override);
                $stage->update(['status' => Status::Approved->value, 'manager_id' => $actor->id, 'decided_at' => now()]);
                $next = $leave->approvals()->where('revision', $leave->revision)->where('status', Status::Pending->value)->orderBy('sequence')->first();
                if ($next) {
                    $next->update(['activated_at' => now()]);
                    $leave->update(['assigned_to' => null]);
                } else {
                    $this->approve($leave, $employee, $actor->id);
                }
                break;
            case 'reject':
            case 'mark-unsanctioned':
                abort_if(($rule->rejection_reason_required || $action === 'mark-unsanctioned') && blank($reason), 422, 'Provide a rejection reason.');
                abort_if($action === 'mark-unsanctioned' && ! $actor->can('leave.update_status'), 403);
                $stage->update(['status' => Status::Rejected->value, 'manager_id' => $actor->id, 'decided_at' => now()]);
                $leave->update(['status' => Status::Rejected->value, 'decided_at' => now(), 'is_info_requested' => false]);
                $this->ledger->leave($leave, Ledger::ReservationRelease, $actor->id);
                $code = $action === 'mark-unsanctioned' ? 'unsanctioned' : null;
                $replacement = $code ? LeaveType::where('code', $code)->where('status', true)->firstOrFail()
                    : ($leave->date <= today()->toDateString() ? LeaveType::find($rule->rejection_leave_type_id) : null);
                if ($replacement) {
                    $this->convert($leave, $employee, $actor, $replacement, $reason);
                }
                $this->attendance->sync($employee, $leave->date);
                break;
            case 'sanction':
                abort_unless($rule->requires_sanction && ! $leave->is_sanctioned, 422, 'This leave is not awaiting sanction.');
                $leave->update(['is_sanctioned' => true]);
                break;
            case 'request-information':
                abort_if($leave->is_info_requested || blank($reason), 422, 'Provide a request for information. Only one request may be outstanding.');
                $leave->update(['is_info_requested' => true]);
                break;
            default:
                abort(404);
        }
    }

    private function checkApproval(Leave $leave, User $actor, bool $override): void
    {
        $rule = $leave->leavePolicyRule;
        abort_if($rule->requires_sanction && ! $leave->is_sanctioned, 422, 'Sanction is required before approval.');
        $today = today()->toDateString();
        $timingAllowed = match ($rule->approval_timing) {
            'before_date' => $today < $leave->date,
            'on_or_after_date' => $today >= $leave->date,
            'after_date' => $today > $leave->date,
            default => true,
        };
        abort_unless($timingAllowed || $override, 422, 'Approval is unavailable on this date.');
        if ($issue = $this->review->timelogIssue($leave)) {
            abort_unless($rule->timelog_action === 'warn' || ($rule->timelog_action === 'override' && $override), 422, $issue->description());
            $this->remark($leave, $actor->id, 'timelog_warning', $issue->description());
        }
    }

    private function convert(Leave $leave, Employee $employee, User $actor, LeaveType $replacement, ?string $reason): void
    {
        $duration = LeaveDuration::from($leave->duration);
        $memo = $reason ?? 'Converted after rejection.';
        [$entries] = $this->rules->plan($employee, $actor, $replacement, [$leave->date], $duration,
            ['memo' => $memo, 'has_attachment' => $leave->attachments()->exists()], $this->active($employee));
        $entry = $entries[0];
        $converted = Leave::create([
            'employee_id' => $leave->employee_id, 'leave_type_id' => $entry['rule']->leave_type_id,
            'leave_year_id' => $leave->leave_year_id, 'leave_policy_rule_id' => $entry['rule']->id,
            'leave_policy_assignment_id' => $entry['assignment']?->id, 'applicant_id' => $actor->id,
            'converted_from_id' => $leave->id, 'date' => $leave->date, 'duration' => $duration->value,
            'quantity' => $leave->quantity, 'memo' => $memo,
        ])->refresh();
        foreach ($leave->attachments as $attachment) {
            $converted->attachments()->create($attachment->only(['path', 'filename', 'mime_type', 'size']));
        }
        $this->ledger->leave($converted, Ledger::Reservation, $actor->id);
        $this->open($converted, $employee, $actor->id);
    }

    public function reverseCompensation(Leave $leave, Employee $employee, ?int $actor): void
    {
        $compensation = $leave->leavePolicyRule->extra_working_compensation;
        if (! $compensation) {
            return;
        }
        if ($compensation === 'compensatory_off') {
            abort_unless(Event::hasListeners(LeaveCompensation::class), 503, 'A compensatory-off consumer is required.');
        }
        $key = 'ewd:'.$leave->uuid.':'.$leave->revision;
        $quantity = LeaveLedger::units($leave->quantity);
        if ($compensation === 'paid_leave_credit') {
            $entry = LeaveLog::where('idempotency_key', $key)->with('leaveQuota')->firstOrFail();
            $quota = $entry->leaveQuota;
            $year = LeaveYear::sharedLock()->findOrFail($quota->leave_year_id);
            abort_if($year->closed_at || $quota->settled_at, 409, 'An authorized settlement correction is required for this paid leave credit.');
            $rule = $this->paidCreditRule($leave);
            $this->ledger->assertBalance($rule, $this->ledger->available($quota), $quantity);
            $this->ledger->post($quota, Ledger::Adjustment, -$quantity, $key.':reverse', $leave->date, $actor, $leave,
                reason: 'Reversed extra working day credit.', reversalOf: $entry->id);
        }
        LeaveCompensation::dispatch($key.':reverse', $employee->id, 'reverse:'.$compensation, LeaveLedger::decimal(-$quantity), $leave->date);
    }

    private function paidCreditRule(Leave $leave): LeavePolicyRule
    {
        return $leave->leavePolicyRule->leavePolicy->rules()->whereRelation('leaveType', 'code', 'paid')->where('requires_quota', true)->first()
            ?? abort(422, 'Extra working day credit requires a paid leave entitlement rule.');
    }

    private function cancel(Leave $leave, Employee $employee, ?int $actor): void
    {
        $approved = $leave->statusValue() === Status::Approved;
        if ($approved) {
            $this->attendance->assertMutable($employee, $leave->date);
            $this->reverseCompensation($leave, $employee, $actor);
        }
        $this->ledger->leave($leave, $approved ? Ledger::Refund : Ledger::ReservationRelease, $actor);
        $leave->update(['status' => Status::Cancelled->value, 'decided_at' => now(), 'cancellation_requested' => false, 'is_info_requested' => false]);
        if ($approved) {
            $this->attendance->sync($employee, $leave->date);
        }
    }

    private function approve(Leave $leave, Employee $employee, ?int $actor): void
    {
        $this->attendance->assertMutable($employee, $leave->date);
        $this->ledger->leave($leave, Ledger::Consumption, $actor);
        $leave->update(['status' => Status::Approved->value, 'decided_at' => now()]);
        $this->attendance->sync($employee, $leave->date);
        if ($compensation = $leave->leavePolicyRule->extra_working_compensation) {
            if ($compensation === 'compensatory_off') {
                abort_unless(Event::hasListeners(LeaveCompensation::class), 503, 'A compensatory-off consumer is required.');
            }
            $key = 'ewd:'.$leave->uuid.':'.$leave->revision;
            if ($compensation === 'paid_leave_credit') {
                $rule = $this->paidCreditRule($leave);
                $year = LeaveYear::sharedLock()->findOrFail($leave->leave_year_id);
                abort_if($year->closed_at, 409, 'The paid leave credit cycle is closed.');
                $quota = $this->ledger->quota($employee->id, $rule->leave_type_id, $year);
                $quantity = LeaveLedger::units($leave->quantity);
                abort_if($quota->settled_at || ($rule->max_accumulated_balance !== null
                    && $this->ledger->available($quota) + $quantity > LeaveLedger::units($rule->max_accumulated_balance)),
                    422, 'The paid leave balance cannot accept this credit.');
                $this->ledger->post($quota, Ledger::Adjustment, $quantity, $key, $leave->date, $actor, $leave);
            }
            LeaveCompensation::dispatch($key, $employee->id, $compensation, $leave->quantity, $leave->date);
        }
    }
}
