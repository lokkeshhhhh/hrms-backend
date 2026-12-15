<?php

namespace App\Services\Hr;

use App\Enums\Leaves\PolicyLeaveType;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\Employee;
use App\Models\Flag;
use App\Models\Holiday;
use App\Models\Job;
use App\Models\Leave;
use App\Models\Mission;
use App\Models\Notice;
use App\Models\POAItem;
use App\Models\Project;
use App\Models\ProjectManager;
use App\Models\Responses;
use App\Models\Ticket;
use App\Models\Timelog;
use App\Models\User;
use App\Support\WorkDuration;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;

final class DashboardService
{
    /**
     * Builds dashboard data for the current payroll cycle and adds metrics based on the user's roles.
     */
    public function forUser(User $user, ?string $ipAddress): array
    {
        $today = CarbonImmutable::today();
        $cycleEnd = ($today->day <= 15 ? $today : $today->addMonthNoOverflow())->day(15)->endOfDay();
        $cycleStart = $cycleEnd->subMonthNoOverflow()->addDay()->startOfDay();
        $employee = $user->employee;
        $isHr = $user->hasAnyRole(['admin', 'hr']);
        $cycle = [$cycleStart, $cycleEnd];

        $data = [
            'ipAddress' => $ipAddress,
            'dataStartDate' => $cycleStart->toDateString(),
            'dataEndDate' => $cycleEnd->toDateString(),
            'attendance' => Attendance::where('user_id', $user->id)->latest()->first(),
            'activities' => ActivityLog::where('receiver_id', $user->id)->where('created_at', '>', $today->subDays(30))->latest()->take(5)->get(),
            'projectForReview' => ProjectManager::where('manager_id', $user->id)->where('is_sub_manager', 0)->with('projectWithReview')->get()->pluck('projectWithReview')->filter()->values(),
            'latestFlag' => Flag::where('user_id', $user->id)->latest()->first(),
        ];

        $notices = Notice::where('status', 1);
        if (! $isHr) {
            $notices->where(function (Builder $query) use ($user) {
                $query->whereNull('role_id');
                foreach ($user->roles->modelKeys() as $roleId) {
                    $query->orWhereRaw("? = ANY(string_to_array(role_id, ','))", [(string) $roleId]);
                }
            })->where(function (Builder $query) use ($employee) {
                $query->whereNull('department_id');
                if ($employee?->department_id !== null) {
                    $query->orWhereRaw("? = ANY(string_to_array(department_id, ','))", [(string) $employee->department_id]);
                }
            });
        }
        $data['notices'] = (clone $notices)->where('is_pinned', 0)->where(fn ($query) => $query->where('is_consent_required', 1)->orWhereDate('publish_expiry_date', '>', $today))->latest('publish_expiry_date')->take(10)->get();
        $data['pinnedNotices'] = $notices->where('is_pinned', 1)->latest('updated_at')->take(10)->get();

        if ($employee) {
            $worked = AttendanceLog::where('user_id', $user->id)->whereBetween('date', $cycle);
            $attendanceSeconds = (clone $worked)->pluck('total_duration')->sum(fn ($seconds) => (int) $seconds);
            $worked->where(fn ($query) => $query->whereNull('leave_type')->orWhereIn('leave_type', [
                PolicyLeaveType::WorkFromHome->id(),
                PolicyLeaveType::ExtraWorkingDay->id(),
            ]));
            $holidays = Holiday::whereBetween('date', $cycle)->where('is_discretionary', 0)->pluck('date')->map(fn ($date) => CarbonImmutable::parse($date)->toDateString())->all();
            $workingDays = collect(CarbonPeriod::create($cycleStart, $cycleEnd))->filter(fn ($day) => $day->isWeekday() && ! in_array($day->toDateString(), $holidays, true))->count();
            $projects = Project::where('status', 1)->where('is_completed', 0)
                ->where(fn ($query) => $query->whereRelation('projectEmployee', 'employee_id', $employee->id)->orWhereRelation('projectManagers', 'manager_id', $user->id));
            $data += [
                'projectCount' => $projects->count(),
                'missionCount' => Mission::whereRelation('missionEmployees', 'user_id', $user->id)->where('status', 2)->count(),
                'totalPOACount' => POAItem::where('status', 0)->whereDate('created_at', $today)->whereRelation('subTask', 'user_id', $user->id)->count(),
                'totalWorkedDays' => (clone $worked)->count(),
                'totalLateCount' => $worked->where('is_late', 1)->count(),
                'totalWorkingDays' => $workingDays,
                'totalWorkingSeconds' => $attendanceSeconds,
                'timelogSeconds' => WorkDuration::byStatus(Timelog::where('user_id', $user->id)->whereBetween('date', $cycle)->get()),
            ];
        }

        if ($isHr) {
            $data['employees'] = $this->counts(Employee::query(), $today);
            $data['positions'] = $this->counts(Job::query(), $today);
            $data['applications'] = $this->counts(Responses::query(), $today);
            $data['pendingLeaves'] = Leave::where('status', 2)->count();
            $data['pendingActionLeaves'] = Leave::where('status', 2)->whereDate('date', '<=', $today)->count();
            $data['pendingTicketCount'] = Ticket::pending()->count();
            $data['inProgressTicketCount'] = Ticket::inProgress()->count();
        }

        return $data;
    }

    /**
     * Counts all matching records and those created within the last 30 and seven days.
     */
    private function counts(Builder $query, CarbonImmutable $today): array
    {
        return [
            'total' => (clone $query)->count(),
            'month' => (clone $query)->where('created_at', '>=', $today->subDays(30))->count(),
            'week' => $query->where('created_at', '>=', $today->subDays(7))->count(),
        ];
    }
}
