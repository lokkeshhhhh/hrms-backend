<?php

namespace App\Console\Commands;

use App\Events\ActivityLog;
use App\Models\LeaveApproval;
use App\Models\User;
use App\Services\Leaves\LeaveDecisionService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class EscalateLeaveApprovals extends Command
{
    protected $signature = 'leaves:escalate';

    protected $description = 'Escalate overdue leave approvals and notify HR reviewers';

    public function handle(LeaveDecisionService $decisions): int
    {
        LeaveApproval::where('status', 2)->whereNull('escalated_at')->whereNotNull('activated_at')
            ->whereHas('leave', fn ($q) => $q->where('status', 2)->whereColumn('leaves.revision', 'leave_approvals.revision')
                ->whereRelation('leavePolicyRule', 'escalation_days', '>', 0))
            ->with('leave')->eachById(function (LeaveApproval $stage) use ($decisions) {
                $decisions->locked($stage->leave, function ($leave) use ($stage, $decisions) {
                    $current = $decisions->stage($leave);
                    if ($current?->id !== $stage->id || $current->escalated_at || $leave->status !== 2
                        || now()->lt(CarbonImmutable::parse($current->activated_at)->addDays($leave->leavePolicyRule->escalation_days))) {
                        return;
                    }
                    $current->update(['escalated_at' => now()]);
                    $decisions->remark($leave, null, 'escalation', 'Approval escalated after its review deadline.');
                    DB::afterCommit(function () use ($leave) {
                        User::permission('leave.update_status')->where('status', true)->eachById(fn (User $user) => ActivityLog::dispatch([
                            'message' => "Leave for {$leave->date} needs escalated review.", 'type' => 'leave',
                            'sender_id' => $user->id, 'receiver_id' => $user->id,
                        ]));
                    });
                });
            });

        return self::SUCCESS;
    }
}
