<?php

// * USE "./vendor/bin/pint app/Http/Controllers/LeaveApprovalController.php" in the terminal for formatting. Always format before committing.
// * FUTURE DEVELOPMENTS: Modify methods to allow for multiple LeaveApproval creation by multiple/all managers of an employee. Also need to update LeaveApproval relation structure.

namespace App\Services\Leaves;

use App\Actions\CreateLeaveRemark;
use App\Mail\MissingTimelogNotification;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\LeaveApproval;
use App\Models\LeaveQuota;
use App\Models\LeaveType;
use App\Models\ProjectEmployee;
use App\Models\ProjectManager;
use App\Models\Timelog;
use App\Services\LeaveService;
use Carbon\Carbon;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class LeaveApprovalService
{
    private $authUser;

    private $leaveRemark;

    private $leaveService;

    /**
     * Captures the current user with the dependencies used to record approval decisions and remarks.
     */
    public function __construct(CreateLeaveRemark $leaveRemark, LeaveService $leaveService)
    {
        $this->leaveRemark = $leaveRemark;
        $this->leaveService = $leaveService;
        $this->authUser = auth()->user();
    }

    /**
     * Groups applications by approval status and supplies the approver's quota and time log details.
     */
    public function index()
    {
        $authUser = $this->authUser;
        $role = $authUser->roles->first()->name;
        $authID = $authUser->id;
        $hasHrRole = false;
        $leaveTypes = LeaveType::where('status', 1)->get();
        $currentDate = Carbon::now();
        $leaveQuotas = [];
        // manager index page should not contain leave_quotas of the authenticated user to avoid confusion.
        // Past 2 months to upcoming 7 days leave data.
        $startDate = Carbon::today()->subMonthsNoOverflow(2);
        $endDate = Carbon::today()->addDays(7);
        // Fetch all projects under user.
        /** @var array */
        $projectIds = ProjectManager::where('manager_id', $authUser->id)->pluck('project_id')->toArray();
        // Fetch project employees except self.
        /** @var array */
        $projectEmployeeIds = ProjectEmployee::whereNot('employee_id', $authUser->employeeDetail->id)->whereIn('project_id', $projectIds)->pluck('employee_id')->toArray();
        /** @var Collection */
        $leaves = Leave::where('status', 2)->whereBetween('date', [$startDate, $endDate])->whereIn('employee_id', $projectEmployeeIds)->assignedTo($authUser->id)->whereDoesntHave('employee.user.roles', function (Builder $query) {
            $query->where('name', 'senior_manager');
        })->whereDoesntHave('LeaveApproval', function (Builder $query) use ($authUser) {
            $query->whereNot('manager_id', $authUser->id);
        })->with(['LeaveApproval', 'LatestRemark'])->orderBy('date', 'desc')->get();
        $pendingLeaves = $leaves;
        $approvedLeaves = [];
        $rejectedLeaves = [];
        $cancelledLeaves = [];
        $upcomingLeaves = [];
        $timeLogDetails = [];

        return compact('role', 'currentDate', 'leaveTypes', 'leaveQuotas', 'hasHrRole', 'pendingLeaves', 'approvedLeaves', 'rejectedLeaves', 'cancelledLeaves', 'upcomingLeaves', 'timeLogDetails');
    }

    /**
     * Update the status property.
     */
    public function changeStatus(Request $request)
    {
        [$isSuccess, $message, $code] = $this->leaveService->updateLeaveStatus($request, $this->authUser, 'manager');

        return response()->json([$isSuccess ? 'success' : 'error' => $message], $code);
    }

    /**
     * Sanction WFH for the leave and create/update related record.
     */
    public function sanctionWfh(Request $request)
    {
        [$isSuccess, $message] = $this->leaveService->sanctionLeave($request, $this->authUser, 'manager');

        return response()->json([$isSuccess ? 'success' : 'error' => $message]);
    }

    /**
     * Sets the is_info_requested property to true.
     */
    public function requestInfo(Request $request)
    {
        $authUser = $this->authUser;
        /** @var Leave|ModelNotFoundException */
        $leave = Leave::where('id', $request->id)->assignedTo($authUser->id)->whereDoesntHave('employee.user.roles', function (Builder $query) {
            $query->where('name', 'senior_manager');
        })->whereDoesntHave('LeaveApproval', function (Builder $query) use ($authUser) {
            $query->whereNot('manager_id', $authUser->id);
        })->pending()->noInfoRequested()->firstOrFail();
        $leave->remarks = $request->remarks;
        $leave->is_info_requested = true;
        $leave->save();
        LeaveApproval::updateOrCreate(['leave_id' => $leave->id], ['manager_id' => $authUser->id, 'status' => $leave->status]);
        $this->leaveRemark->handle($leave->id, $leave->remarks);

        return response()->json(['leave_id' => $leave->id, 'remarks' => $leave->remarks, 'success' => 'Information requested successfully.'], 200);
    }

    /**
     * Returns current leave_quotas record data for the leave_type_id.
     */
    public function getCurrentQuota(Request $request)
    {
        $leave = Leave::where('id', $request->id)->first();
        if (! $leave) {
            return response()->json(['error' => 'Leave record does not exist. Please retry.']);
        }
        $validity = true;
        $message = 'Valid timelogs.';
        if ($leave->leave_type_id == config('variable.work_from_home_type_id') || $leave->leave_type_id == config('variable.working_leave_type_id')) {
            [$validity, $message, $issueType] = $this->checkTimeLogValidity($leave);
        }
        $leaveQuota = LeaveQuota::where('leave_type_id', $leave->leave_type_id)->where('employee_id', $leave->employee_id)->with('leave:id,name')->first();
        $data = [];
        if (! $validity) {
            $data['tl_message'] = $message;
            $data['issue_type'] = $issueType;
        }
        if ($leaveQuota && $leaveQuota->debit > $leaveQuota->credit) {
            $data['leave_quota'] = $leaveQuota;
        }

        return response()->json($data);
    }

    /**
     * Check approved timelogs' duration for the leave date. Only applicable for WFH leaves.
     */
    private function checkTimeLogValidity(Leave $leave): array
    {
        $leaveDate = Carbon::parse($leave->date);
        $userID = Employee::where('id', $leave->employee_id)->first()->user_id;
        $leaveDayTLs = Timelog::where('user_id', $userID)->whereDate('date', $leaveDate)->get();
        if ($leaveDayTLs->count() < 1) {
            return [false, 'Timelogs are not present for the day.', 1];
        }
        $totalTLDuration = $leaveDayTLs->where('status', 1)->reduce(function (?float $carry, Timelog $timelog) {
            return $carry + Carbon::parse($timelog->end_time)->diffInHours(Carbon::parse($timelog->start_time), true);
        });
        if (! ($totalTLDuration >= 8) && ! ($totalTLDuration >= 4 && $totalTLDuration < 8)) {
            return [false, 'Total approved timelog duration is not valid, recommeneded to check & take necessary actions before proceeding further.', 2];
        }

        return [true, 'Timelogs are valid.', null];
    }

    /**
     * Notify project managers regarding timelog invalidity (limited to W.F.H. leaves).
     */
    public function notifyEmployee(Request $request)
    {
        /** @var Leave|null */
        $leave = Leave::where('id', $request->id)->with('employee.user:id,email')->first();
        if (! $leave) {
            return response()->json(['error' => 'Leave record does not exist, please check & retry.']);
        }
        $employeeName = $leave->employee->fullName;
        $leaveDate = Carbon::parse($leave->date)->format('d M Y');
        $issueType = (int) $request->issue_type;
        $userEmail = $leave->employee->user->email;
        $mBody = '';
        if ($issueType == 1) {
            $mBody = "This is to inform you that your your W.F.H. for {$leaveDate} could not be approved as we could not find any timelogs for the day. Kindly upload the same.";
        }
        if ($mBody == '') {
            return response()->json(['error' => 'Invalid notification, please check & retry.']);
        }
        if ($userEmail) {
            Mail::to($userEmail)->queue(new MissingTimelogNotification($mBody, $employeeName));
        }

        return response()->json(['success' => 'Employee notified through email successfully.']);
    }
}
