<?php

namespace App\Services\Leaves;

use App\Enums\Leaves\TimelogIssue;
use App\Models\Leave;
use App\Models\LeaveQuota;
use App\Models\Project;
use App\Models\ProjectEmployee;
use App\Models\ProjectManager;
use App\Models\Timelog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as ModelCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

final class LeaveReviewService
{
    /** Limit manager review to eligible project employees and respect existing assignments. */
    public function forManager(User $manager): Builder
    {
        $leaves = Leave::query();
        if (! $this->hasProjectDirectory()) {
            return $leaves->whereRaw('1 = 0');
        }

        $projectIds = ProjectManager::query()->where('manager_id', $manager->id)
            ->whereRelation('project', 'status', true)->select('project_id');
        $employeeIds = ProjectEmployee::query()->whereIn('project_id', $projectIds)->select('employee_id');

        return $leaves->whereIn('employee_id', $employeeIds)
            ->assignedTo($manager->id);
    }

    public function projectManagers(Leave $leave): Builder
    {
        $managers = ProjectManager::query()->with('User');
        if (! $this->hasProjectDirectory()) {
            return $managers->whereRaw('1 = 0');
        }

        return $managers->whereRelation('project', 'status', true)->whereIn(
            'project_id',
            ProjectEmployee::query()->where('employee_id', $leave->employee_id)->select('project_id'),
        );
    }

    public function approvers(Leave $leave): Collection
    {
        if (! $this->hasProjectDirectory()) {
            return new Collection;
        }

        return $this->projectManagers($leave)
            ->whereHas('User', fn (Builder $query) => $query->permission('leave.manager_approve'))
            ->get()->pluck('User')->unique('id')->values();
    }

    public function quotaWarnings(Leave $leave): array
    {
        $data = [];
        $issue = $this->timelogIssue($leave);
        if ($issue) {
            $data['tl_message'] = $issue->description();
            $data['issue_type'] = $issue->value;
        }
        $quota = LeaveQuota::query()->where('leave_type_id', $leave->leave_type_id)
            ->where('employee_id', $leave->employee_id)->where('leave_year_id', $leave->leave_year_id)
            ->with('leaveType:id,uuid,name')->first();
        if ($quota && app(LeaveLedger::class)->available($quota) < 0) {
            $data['leave_quota'] = $quota;
        }

        return $data;
    }

    public function timelogIssue(Leave $leave): ?TimelogIssue
    {
        if (! $leave->leavePolicyRule->timelogs_required) {
            return null;
        }
        if (! Schema::hasTable((new Timelog)->getTable())) {
            return TimelogIssue::Missing;
        }

        $logs = Timelog::query()->where('user_id', $leave->employee?->user_id)->whereDate('date', $leave->date)->get();
        if ($logs->isEmpty()) {
            return TimelogIssue::Missing;
        }

        return $logs->where('status', 1)->sum($this->durationInMinutes(...)) < (float) $leave->leavePolicyRule->min_approved_timelog_hours * 60
            ? TimelogIssue::InsufficientApprovedTime
            : null;
    }

    /** Attach the duration shown by the legacy leave table to WFH and EWD records. */
    public function addTimelogDurations(ModelCollection $leaves): void
    {
        $workLeaves = $leaves->filter(fn (Leave $leave) => $leave->requiresSanction());
        $logs = collect();
        if ($workLeaves->isNotEmpty() && Schema::hasTable((new Timelog)->getTable())) {
            $logs = Timelog::query()->whereIn('user_id', $workLeaves->pluck('employee.user_id')->unique()->filter())
                ->whereIn('date', $workLeaves->pluck('date')->unique())->get()
                ->groupBy(fn (Timelog $log) => $log->user_id.'_'.$log->date);
        }

        foreach ($leaves as $leave) {
            $minutes = $leave->requiresSanction()
                ? (int) $logs->get($leave->employee?->user_id.'_'.$leave->date, collect())->sum($this->durationInMinutes(...))
                : 0;
            $leave->total_hour_duration = intdiv($minutes, 60);
            $leave->total_minute_duration = $minutes % 60;
        }
    }

    public function hasProjectDirectory(): bool
    {
        return Schema::hasTable((new Project)->getTable())
            && Schema::hasTable((new ProjectEmployee)->getTable())
            && Schema::hasTable((new ProjectManager)->getTable());
    }

    private function durationInMinutes(Timelog $log): float
    {
        return Carbon::parse($log->start_time)->diffInMinutes(Carbon::parse($log->end_time), true);
    }
}
