<?php

namespace App\Services\Leaves;

use App\Enums\Leaves\LeaveDuration;
use App\Enums\Leaves\LeaveLedgerType as Ledger;
use App\Enums\Leaves\LeaveStatus as Status;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\LeaveAttachment;
use App\Models\LeaveQuota;
use App\Models\LeaveType;
use App\Models\User;
use App\Policies\LeavePolicy;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class LeaveService
{
    public function __construct(
        private readonly LeavePolicyService $policies,
        private readonly LeaveApplicationRules $rules,
        private readonly LeaveDecisionService $decisions,
        private readonly LeaveLedger $ledger,
        private readonly LeaveSandwichService $sandwich,
        private readonly LeaveAttendance $attendance,
        private readonly LeavePolicy $access,
    ) {}

    public function employee(User $actor, ?int $employee): Employee
    {
        if ($employee && $employee !== $actor->employee?->id) {
            abort_unless($actor->can('leave.read_all'), 403);
        }

        return $employee ? Employee::findOrFail($employee) : ($actor->employee ?? abort(422, 'The account has no employee record.'));
    }

    public function submit(User $actor, array $data, bool $preview = false): array
    {
        $employee = $this->employee($actor, $data['employee'] ?? null);
        $type = LeaveType::findOrFail($data['type']);
        $dates = $this->dates($data);
        $duration = LeaveDuration::from($data['duration'] ?? LeaveDuration::Single->value);
        $data['has_attachment'] = isset($data['attachment']);
        $submission = $data['submission_uuid'] ?? (string) Str::uuid();
        $attachmentHash = isset($data['attachment']) ? hash_file('sha256', $data['attachment']->getPathname()) : null;
        $hash = hash('sha256', json_encode([$actor->id, $type->id, $dates, $duration->value, $data['memo'] ?? null, $data['override_reason'] ?? null, $attachmentHash], JSON_THROW_ON_ERROR));

        return $this->withAttachment($preview ? null : ($data['attachment'] ?? null), function (?array $attachment) use ($actor, $data, $preview, $employee, $type, $dates, $duration, $submission, $hash) {
            return DB::transaction(function () use ($actor, $data, $preview, $employee, $type, $dates, $duration, $submission, $hash, $attachment) {
                if (! $preview) {
                    Employee::lockForUpdate()->findOrFail($employee->id);
                    DB::statement('LOCK TABLE holidays IN SHARE MODE');
                }
                $team = $this->decisions->active($employee);
                if (! $preview) {
                    $existing = Leave::of($employee->id)->where('submission_uuid', $submission)->orderBy('date')->get();
                    if ($existing->isNotEmpty()) {
                        abort_unless($existing->first()->submission_hash === $hash, 409, 'The idempotency key was used for another submission.');

                        return ['leaves' => $existing, 'replayed' => true];
                    }
                }
                [$entries, $excluded] = $this->rules->plan($employee, $actor, $type, $dates, $duration, $data, $team);
                $planned = $this->plannedSandwich($employee, $entries, $team);
                $this->checkQuota($employee, $entries, $planned, $team);
                if ($preview) {
                    return [
                        'dates' => array_map(fn ($entry) => ['date' => $entry['date'], 'type' => $entry['rule']->leaveType->uuid,
                            'quantity' => LeaveLedger::decimal($entry['duration']->units()), 'is_emergency' => $entry['emergency']],
                            $entries),
                        'sandwich_dates' => array_keys($planned), 'excluded_dates' => $excluded,
                    ];
                }
                $total = array_sum(array_map(fn ($entry) => $entry['duration']->units(), $entries));
                $leaves = [];
                foreach ($entries as $entry) {
                    $this->releaseDisplacedSandwich($employee, $team, $entry['date'], $actor->id);
                    $fields = $this->fields($entry, $actor, $data);
                    $leave = Leave::create($fields + ['employee_id' => $employee->id, 'submission_uuid' => $submission,
                        'submission_hash' => $hash])->refresh();
                    if ($attachment) {
                        $leave->attachments()->create($attachment);
                    }
                    $this->ledger->leave($leave, Ledger::Reservation, $actor->id);
                    $this->decisions->open($leave, $employee, $actor->id, $total);
                    $this->recordSubmission($leave, $actor, $data, $entry);
                    $this->decisions->notify($employee, $actor->id, $leave, 'submitted');
                    $leaves[] = $leave;
                }
                $this->sandwich->sync($employee, $this->decisions->active($employee), $actor->id);

                return ['leaves' => $leaves, 'excluded_dates' => $excluded, 'submission_uuid' => $submission];
            }, 3);
        });
    }

    public function edit(Leave $leave, User $actor, array $data): Leave
    {
        return $this->withAttachment($data['attachment'] ?? null, function (?array $attachment) use ($leave, $actor, $data) {
            return $this->decisions->locked($leave, function (Leave $leave, Employee $employee) use ($actor, $data, $attachment) {
                abort_unless($this->access->update($actor, $leave), 403);
                DB::statement('LOCK TABLE holidays IN SHARE MODE');
                $rule = $leave->leavePolicyRule;
                $approved = $leave->statusValue() === Status::Approved;
                abort_unless(! $leave->is_sandwich && ! $leave->cancellation_requested && $leave->statusValue()->reservesQuota()
                    && $rule->allow_edit && (! $approved || $rule->allow_approved_edit), 422,
                    'This application cannot be edited under the policy.');
                if ($leave->date < today()->toDateString()) {
                    abort_unless($actor->employee?->id !== $leave->employee_id && $rule->allow_override
                        && $actor->can('leave.override') && filled($data['override_reason'] ?? null), 422,
                        'A historical edit requires an authorized correction.');
                }

                $oldDate = $leave->date;
                $date = $data['date'] ?? $oldDate;
                $type = LeaveType::findOrFail($data['type'] ?? $leave->leave_type_id);
                $duration = LeaveDuration::from($data['duration'] ?? $leave->duration);
                $data += ['memo' => $leave->memo, 'submission_uuid' => $leave->submission_uuid];
                $data['has_attachment'] = $attachment !== null || $leave->attachments()->exists();
                $team = $this->decisions->active($employee)->reject(fn (Leave $record) => $record->id === $leave->id);
                if ($approved) {
                    $this->attendance->assertMutable($employee, $oldDate);
                    $this->decisions->reverseCompensation($leave, $employee, $actor->id);
                }
                $this->ledger->leave($leave, $approved ? Ledger::Refund : Ledger::ReservationRelease, $actor->id);
                [$entries] = $this->rules->plan($employee, $actor, $type, [$date], $duration, $data, $team);
                $entry = $entries[0];
                $this->checkQuota($employee, $entries, $this->plannedSandwich($employee, $entries, $team), $team);
                $this->releaseDisplacedSandwich($employee, $team, $date, $actor->id);
                $leave->approvals()->where('revision', $leave->revision)->where('status', Status::Pending->value)
                    ->update(['status' => Status::Cancelled->value, 'decided_at' => now()]);
                $leave->update($this->fields($entry, $actor, $data) + [
                    'revision' => $leave->revision + 1, 'is_info_requested' => false, 'is_sanctioned' => false,
                    'assigned_to' => null, 'status' => Status::Pending->value, 'decided_at' => null,
                ]);
                $leave->refresh();
                if ($attachment) {
                    $leave->attachments()->create($attachment);
                }
                $this->ledger->leave($leave, Ledger::Reservation, $actor->id);
                $this->decisions->open($leave, $employee, $actor->id);
                if ($approved) {
                    $this->attendance->sync($employee, $oldDate);
                }
                $this->sandwich->sync($employee, $this->decisions->active($employee), $actor->id);
                $this->recordSubmission($leave, $actor, $data, $entry);
                $this->decisions->notify($employee, $actor->id, $leave, 'edited');

                return $leave;
            });
        });
    }

    private function fields(array $entry, User $actor, array $data): array
    {
        $year = $this->policies->year($entry['policy'], $entry['date'], true);

        return [
            'leave_type_id' => $entry['rule']->leave_type_id, 'leave_policy_rule_id' => $entry['rule']->id,
            'leave_year_id' => $year->id, 'leave_policy_assignment_id' => $entry['assignment']?->id,
            'applicant_id' => $actor->id, 'date' => $entry['date'], 'duration' => $entry['duration']->value,
            'quantity' => LeaveLedger::decimal($entry['duration']->units()), 'is_emergency' => $entry['emergency'],
            'memo' => $data['memo'] ?? null,
        ];
    }

    private function plannedSandwich(Employee $employee, array $entries, Collection $active): array
    {
        $planned = array_map(function (array $entry) {
            $leave = new Leave(['date' => $entry['date'], 'leave_type_id' => $entry['rule']->leave_type_id,
                'duration' => $entry['duration']->value, 'quantity' => LeaveLedger::decimal($entry['duration']->units()),
                'status' => Status::Pending->value]);
            $leave->setRelation('leavePolicyRule', $entry['rule']);

            return $leave;
        }, $entries);

        return $this->sandwich->desired($employee, $active->concat($planned));
    }

    private function checkQuota(Employee $employee, array $entries, array $planned, Collection $active): void
    {
        $today = today()->toDateString();
        $totals = [];
        foreach ($planned as $date => $entry) {
            if (! $active->contains(fn ($leave) => $leave->is_sandwich && $leave->date === $date && $leave->leave_policy_rule_id === $entry['rule']->id)) {
                $entries[] = $entry + ['date' => $date, 'duration' => LeaveDuration::Single];
            }
        }

        foreach ($entries as $entry) {
            $rule = $entry['rule'];
            $year = $this->policies->year($entry['policy'], $entry['date']);
            $date = CarbonImmutable::parse($entry['date']);
            $start = $date->setDate($date->year, $entry['policy']->start_month, $entry['policy']->start_day);
            $start = $start->gt($date) ? $start->subYear() : $start;
            $future = $start->toDateString() > $today;
            abort_if($future && ! $rule->allow_next_year_booking, 422, 'Next-cycle booking is disabled for this rule.');
            abort_if($year?->closed_at, 422, 'This leave cycle is closed.');
            if (! $rule->requires_quota) {
                continue;
            }
            abort_unless($year, 422, 'Entitlement is unavailable for this leave cycle.');
            $key = $year->id.':'.$rule->leave_type_id;
            $totals[$key] = ($totals[$key] ?? 0) + $entry['duration']->units();
            $quota = LeaveQuota::where(['employee_id' => $employee->id, 'leave_year_id' => $year->id,
                'leave_type_id' => $rule->leave_type_id])->first();
            abort_if($quota?->settled_at, 422, 'This leave balance has been settled.');
            $available = $quota ? $this->ledger->available($quota) : 0;
            if ($future) {
                abort_if($available < $totals[$key], 422, 'Confirmed future entitlement is insufficient.');
            }
            $this->ledger->assertBalance($rule, $available, $totals[$key]);
        }
    }

    private function releaseDisplacedSandwich(Employee $employee, Collection $active, string $date, int $actor): void
    {
        $existing = $active->first(fn (Leave $leave) => $leave->is_sandwich && $leave->date === $date);
        if ($existing) {
            $approved = $existing->statusValue() === Status::Approved;
            $this->ledger->leave($existing, $approved ? Ledger::Refund : Ledger::ReservationRelease, $actor);
            $existing->update(['status' => Status::Cancelled->value, 'decided_at' => now()]);
            if ($approved) {
                $this->attendance->sync($employee, $date);
            }
        }
    }

    private function recordSubmission(Leave $leave, User $actor, array $data, array $entry): void
    {
        $action = $leave->revision === 1 ? 'submitted' : 'edited';
        activity('leave')->performedOn($leave)->causedBy($actor)->event($action)
            ->withProperties([
                'application' => $leave->uuid, 'date' => $leave->date, 'duration' => $leave->duration,
                'revision' => $leave->revision, 'policy_rule' => $entry['rule']->uuid,
            ])->log($action === 'submitted' ? 'Leave application submitted' : 'Leave application edited');
        if (filled($data['override_reason'] ?? null)) {
            abort_unless($entry['rule']->allow_override && $actor->can('leave.override'), 403);
            $this->decisions->remark($leave, $actor->id, 'policy_override', $data['override_reason']);
        }
        if ($entry['converted'] ?? false) {
            $this->decisions->remark($leave, $actor->id, 'emergency_conversion', 'Emergency allowance exceeded. The application was converted to unpaid leave.');
        }
    }

    private function dates(array $data): array
    {
        if (isset($data['dates'])) {
            $dates = $data['dates'];
        } elseif (isset($data['date'])) {
            $dates = [$data['date']];
        } else {
            $start = CarbonImmutable::parse($data['start']);
            $end = CarbonImmutable::parse($data['end']);
            abort_if($start->diffInDays($end) >= 366, 422, 'Choose at most 366 dates.');
            $dates = [];
            for ($day = $start; $day->lte($end); $day = $day->addDay()) {
                $dates[] = $day->toDateString();
            }
        }
        sort($dates);

        return $dates;
    }

    private function withAttachment($file, Closure $operation): mixed
    {
        $attachment = null;
        $disk = Storage::disk(config('leave.attachment_disk'));
        if ($file) {
            $path = $disk->putFile('leave-attachments', $file, 'private');
            abort_unless($path, 503, 'The attachment could not be stored.');
            $attachment = ['path' => $path, 'filename' => mb_substr(basename($file->getClientOriginalName()), 0, 255),
                'mime_type' => $file->getMimeType(), 'size' => $file->getSize()];
        }
        try {
            $result = $operation($attachment);
        } finally {
            if ($attachment && ! LeaveAttachment::where('path', $attachment['path'])->exists()) {
                $disk->delete($attachment['path']);
            }
        }

        return $result;
    }
}
