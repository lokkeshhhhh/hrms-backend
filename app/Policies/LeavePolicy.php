<?php

namespace App\Policies;

use App\Models\Leave;
use App\Models\LeaveApproval;
use App\Models\User;
use App\Services\Leaves\LeaveReviewService;
use Illuminate\Database\Eloquent\Builder;

final class LeavePolicy
{
    public function __construct(private readonly LeaveReviewService $review) {}

    public function visible(User $user, bool $personal = false, bool $managerOnly = false): Builder
    {
        if ($managerOnly) {
            return $this->review->forManager($user);
        }
        if (! $personal && $user->can('leave.read_all')) {
            return Leave::query();
        }
        $query = Leave::query()->where(function (Builder $query) use ($user, $personal) {
            $query->whereRaw('false');
            if ($user->can('leave.read') && $user->employee) {
                $query->orWhere('employee_id', $user->employee->id);
            }
            if (! $personal && $user->can('leave.manager_approve')) {
                $query->orWhereIn('id', $this->review->forManager($user)->select('leaves.id'));
            }
        });

        return $query;
    }

    public function view(User $user, Leave $leave): bool
    {
        return $this->visible($user)->whereKey($leave->id)->exists();
    }

    public function update(User $user, Leave $leave): bool
    {
        return $user->can('leave.update') && $this->ownsOrAdministers($user, $leave);
    }

    public function cancel(User $user, Leave $leave): bool
    {
        return $user->can('leave.cancel') && $this->ownsOrAdministers($user, $leave);
    }

    public function ownsOrAdministers(User $user, Leave $leave): bool
    {
        return $user->employee?->id === $leave->employee_id || $user->can('leave.read_all');
    }

    public function decide(User $user, Leave $leave, LeaveApproval $stage): bool
    {
        if ($user->employee?->id === $leave->employee_id && ! $leave->leavePolicyRule->allow_self_approval) {
            return false;
        }
        if ($stage->stage === 'hr' || $stage->escalated_at) {
            return $user->can('leave.update_status');
        }

        return $user->can('leave.manager_approve')
            && $this->review->forManager($user)->whereKey($leave->id)->exists()
            && (! $leave->assigned_to || $leave->assigned_to === $user->id);
    }
}
