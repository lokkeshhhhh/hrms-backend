<?php

namespace App\Services;

use App\Actions\CreateLeaveLog;
use App\Actions\CreateLeaveRemark;
use App\Events\ActivityLog;
use App\Models\AttendanceLog;
use App\Models\Leave;
use App\Models\LeaveApproval;
use App\Models\LeaveQuota;
use Carbon\Carbon;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class LeaveService
{
    private $authUser;

    private ?Leave $leave = null;

    /**
     * Dispatches ActivityLog event for the current/provided leave. $type
     * can be 0 (represent rejection) or 1 (representing approval). Any other
     * value would return false without triggering any event.
     */
    private function dispatchLeaveActivityLog(int $type, ?Leave $leave = null)
    {
        $leave = $this->leave ?: $leave;
        if (is_null($leave) || (! in_array($type, [0, 1]))) {
            // If current instance of $leave is not set and
            // leave is also not provided, then return false.
            return false;
        }

        $activityMessage = $type == 0 ? 'rejected' : 'approved';

        $activity = [
            'message' => 'Leave: Your leave for '.date('d F Y', strtotime($leave->date)).' has been '.$activityMessage.'.',
            'type' => $type == 0 ? 'reject' : 'approve',
            'sender_id' => auth()->user()->id,
            'receiver_id' => $leave->employee->user_id,
        ];

        ActivityLog::dispatch($activity);
    }

    /**
     * Credit back the LeaveQuota for current leave instance's employee
     * & leave type id. $creditObject must include 'type' which can have
     * values 0 (if $creditObject['credit'] is to be subtracted from quota's
     * debit property) OR 1 (if $creditObject['credit'] s to be credited to
     * quota's credit property). $creditObject['type'] must be an integer or
     * float value.
     */
    public function creditLeaveQuota(array $creditObject, ?int $employeeId = null, ?int $leaveTypeId = null)
    {
        if ((! is_null($this->leave)) && is_null($employeeId) && is_null($leaveTypeId)) {
            [$employeeId, $leaveTypeId] = [$this->leave->employee_id, $this->leave->leave_type_id];
        }
        /** @var LeaveQuota|null */
        $leaveQuota = LeaveQuota::where('employee_id', $employeeId)->where('leave_type_id', $leaveTypeId)->first();

        if ($leaveQuota) {
            if ($creditObject['type'] == 0) {
                $leaveQuota->debit -= $creditObject['credit'];
            } elseif ($creditObject['type'] == 1) {
                $leaveQuota->credit += $creditObject['credit'];
            }

            $saved = $leaveQuota->save();

            return [$saved, $leaveQuota];
        }

        return [false, null];
    }

    /**
     * Deducts the requested quantity from the employee's applicable leave balance.
     */
    private function debitLeaveQuota(array $debitObject, ?int $employeeId = null, ?int $leaveTypeId = null)
    {
        if ((! is_null($this->leave)) && is_null($employeeId) && is_null($leaveTypeId)) {
            [$employeeId, $leaveTypeId] = [$this->leave->employee_id, $this->leave->leave_type_id];
        }
        /** @var LeaveQuota|null */
        $leaveQuota = LeaveQuota::where('employee_id', $employeeId)->where('leave_type_id', $leaveTypeId)->first();

        if ($leaveQuota) {
            if ($debitObject['type'] == 0) {
                $leaveQuota->debit += $debitObject['debit'];
            } elseif ($debitObject['type'] == 1) {
                $leaveQuota->credit -= $debitObject['debit'];
            }

            $saved = $leaveQuota->save();

            return [$saved, $leaveQuota];
        }

        return [false, null];
    }

    /**
     * Creates a LeaveLog record using the CreateLeaveLog action. Uses the current
     * instance of Leave record if set, and employee_id & leave_type_id is not
     * provided.
     */
    public function createLeaveLog(
        LeaveQuota $leaveQuota,
        int|float $leaveCount,
        bool $isCredit,
        string $remarks,
        ?int $employeeId = null,
        ?int $leaveTypeId = null
    ) {

        if ((! is_null($this->leave)) && is_null($employeeId) && is_null($leaveTypeId)) {
            [$employeeId, $leaveTypeId] = [$this->leave->employee_id, $this->leave->leave_type_id];
        }

        (new CreateLeaveLog)->execute(
            $employeeId,
            $leaveTypeId,
            $leaveQuota,
            $leaveCount,
            $isCredit,
            $remarks,
        );
    }

    /**
     * Finds the leave approval record associated with the manager.
     */
    private function fetchManagerLeave(int|string $requestedLeaveId, int|string $authUserId, ?array $additionalConditions = null): ?Leave
    {
        $leave = Leave::where('id', $requestedLeaveId)
            // Use the assignedTo local scope to fetch those leaves which are
            // either assigned to authUser, or where assigned_to property is
            // null as of now.
            ->assignedTo($authUserId)
            // Only fetch leave of employee not having the senior_manager role.
            // Disallows actions taken after role updates.
            ->whereDoesntHave('employee.user.roles', function (Builder $query) {
                $query->where('name', 'senior_manager');
            })
            // Only fetch leave where LeaveApproval with the auth user id does not exist.
            // Disallows any actions taken after another manager's action.
            ->whereDoesntHave('LeaveApproval', function (Builder $query) use ($authUserId) {
                $query->whereNot('manager_id', $authUserId);
            });

        if (is_null($additionalConditions) || count($additionalConditions) == 0) {
            /** @var Leave|null */
            $leave = $leave->first();

            $this->leave = $leave;

            return $leave;
        } else {
            // TODO: Handle other conditions here.
        }
    }

    /**
     * Updates leave status as per request by the authenticated user. Actor can take two possible values:
     * 'admin' (default, applicable for HRs as well) or 'manager'.
     */
    public function updateLeaveStatus(Request $request, ?Authenticatable $authUser, string $actor = 'admin')
    {
        $this->authUser = $authUser;

        [$isSuccess, $message, $code] = [false, 'An error occurred while updating leave status, please retry.', 400];

        if ($actor == 'manager') {
            [$isSuccess, $message, $code] = $this->performManagerStatusUpdate($request);
        } elseif ($actor == 'admin') {
        }

        return [$isSuccess, $message, $code];
    }

    /**
     * Applies a manager's decision to the corresponding leave approval.
     */
    private function performManagerStatusUpdate(Request $request)
    {
        $this->fetchManagerLeave($request->id, $this->authUser->id);

        if (is_null($this->leave)) {
            return [false, 'Leave record does not exist, please check & retry.', 400];
        }

        // If leave status was updated while the manager was on the leave index,
        // give an error informing the same.
        if ($request->status == $this->leave->status || $this->leave->status != 2) {
            return [false, 'Leave status has already been updated; please review it.', 400];
        }

        if ($request->status == 0) {
            $this->rejectLeave('manager', $request->remarks);

            return [true, 'Leave rejected successfully.', 200];
        } elseif ($request->status == 1) {
            [$isSuccess, $message, $code] = $this->sanctionLeaveByManager($request, 1, true);

            return [$isSuccess, $message, $code];
        }
    }

    /**
     * Returns leave count based on leave duration (0.5 in case of half days
     * and 1 in case of full/single days). No leave instance returns 0.
     */
    private function getLeaveCount(?Leave $leave = null): float|int
    {
        if ((! is_null($this->leave)) && is_null($leave)) {
            // If current instance of leave is set & $leave is not provided,
            // set $leave to current instance of leave.
            $leave = $this->leave;
        }

        if (is_null($leave)) {
            // If $leave is still null after previous operation,
            // return 0 so there is no impact on leave count related
            // leave's quota.
            return 0;
        }

        return $leave->duration == 'half' ? 0.5 : 1;
    }

    /**
     * Creates a new LeaveRemark record using the CreateLeaveRemark action. Uses
     * current instance of leave_id (if set and $leaveId is not provided).
     */
    private function createLeaveRemarks(string $remarks, ?int $leaveId = null): bool
    {
        if ((! is_null($this->leave)) && (is_null($leaveId))) {
            $leaveId = $this->leave->id;
        }

        if (is_null($leaveId)) {
            // Return false if $leaveId remains null after the
            // above operation.
            return false;
        }

        (new CreateLeaveRemark)->handle($leaveId, $remarks);

        return true;
    }

    /**
     * Approves leave and applies the related balance and attendance updates.
     */
    public function sanctionLeave(Request $request, ?Authenticatable $authUser = null, string $actor = 'admin'): array
    {
        $this->authUser = $authUser;

        [$isSuccess, $message] = [false, 'An error occurred while sanctioning the leave, please retry.'];

        if ($actor === 'admin') {
        } elseif ($actor === 'manager') {
            [$isSuccess, $message] = $this->sanctionLeaveByManager($request);
        }

        return [$isSuccess, $message];
    }

    /**
     * Processes leave approval from the assigned manager.
     */
    private function sanctionLeaveByManager(Request $request, int|string $status = 2, bool $skipModelRefetch = false)
    {
        if (! $skipModelRefetch) {
            $this->fetchManagerLeave($request->id, $this->authUser->id);

            if (is_null($this->leave)) {
                return [false, 'Leave not found, please retry.', 404];
            }
        }

        if ($status == 1) {
            [$isValid, $message] = $this->checkApprovalEligibility();
            if (! $isValid) {
                return [$isValid, $message, 400];
            }
            /** @var string $remarks */
            $remarks = $request->remarks ?: 'Sanctioned leave.';
        } else {
            /** @var string $remarks */
            $remarks = $request->remarks ?: 'Leave approved.';
        }

        $this->leave->is_sanctioned = true;
        $this->leave->save();

        $this->updateOrCreateLeaveApproval($status, $remarks);

        $this->createLeaveRemarks($remarks);

        return [true, 'Leave sanctioned successfully.', 200];
    }

    /**
     * Rejects leave and processes the associated status changes.
     */
    private function rejectLeave(string $actor = 'admin', string $remarks = 'Leave rejected.')
    {
        $this->leave->status = 0;
        $this->leave->remarks = $remarks;
        if ($this->leave->is_info_requested) {
            $this->leave->is_info_requested = false;
        }

        $this->leave->save();

        $this->updateAttendance(null, true);

        $leaveCount = $this->getLeaveCount();

        [$quotaFoundAndSaved, $leaveQuota] = $this->creditLeaveQuota(
            [
                'credit' => $leaveCount,
                'type' => 0,
            ],
        );

        if ($quotaFoundAndSaved) {
            $leaveQuotaLogRemarks = 'Leave application for '.date('d/m/Y', strtotime($this->leave->date)).' rejected. Reason: '.$this->leave->remarks;
            $this->createLeaveLog($leaveQuota, $leaveCount, true, $leaveQuotaLogRemarks);
        }

        $this->dispatchLeaveActivityLog(0);

        if ($actor === 'manager') {
            $this->updateOrCreateLeaveApproval(0, $remarks);
        }

        $this->createLeaveRemarks($remarks);
    }

    /**
     * Creates or updates the leave decision for the applicable approver.
     */
    private function updateOrCreateLeaveApproval(int|string $status, string $remarks)
    {
        LeaveApproval::updateOrCreate([
            'leave_id' => $this->leave->id,
        ], [
            'manager_id' => $this->authUser->id,
            'status' => $status,
            'remarks' => $remarks,
        ]);
    }

    /**
     * Checks whether the caller can act on the selected leave approval.
     */
    private function checkApprovalEligibility()
    {
        if (
            Carbon::parse($this->leave->date)->gte(Carbon::today()) &&
            (
                $this->leave->leave_type_id == config('variable.work_from_home_type_id') ||
                $this->leave->leave_type_id == config('variable.working_leave_type_id')
            )
        ) {
            return [false, 'Cannot approve WFH/EWD leave before/on leave date.'];
        }

        return [true, 'Valid approval.'];
    }

    /**
     * Synchronizes daily attendance with the processed leave application.
     */
    private function updateAttendance(?Leave $leave = null, bool $createLwp = false)
    {
        $leave = $this->leave ?: $leave;

        if (is_null($leave)) {
            return false;
        }

        $leaveDate = Carbon::parse($leave->date);

        if (
            $leaveDate->isFuture() &&
            $this->leave->leave_type_id != config('variable.work_from_home_type_id') &&
            $this->leave->leave_type_id != config('variable.working_leave_type_id')
        ) {
            return false;
        }

        if ($createLwp === true) {
            $leave = $this->createLeaves([$leaveDate], config('variable.casual_leave_type_id'));
        }

        /** @var AttendanceLog|null */
        $attendanceLog = AttendanceLog::whereDate('date', $leave->date)->where('user_id', $this->leave->employee->user_id)->latest('id')->first();
        if ($attendanceLog) {
            if (isset($leave)) {
                $attendanceLog->leave_type = $leave->leave_type_id;
                $attendanceLog->is_half = $leave->duration == 'half' ? 1 : 2; // TODO: Take confirmation
                $attendanceLog->save();
            }
        }
    }

    /**
     * Creates the leave records for the supplied dates and day portions.
     */
    private function createLeaves(array $listOfDates, int|string $leaveTypeId)
    {
        // TODO: Might require refactoring later on, based on incoming request and the various ways leaves can be created.
        $memo = 'Leave applied';
        $status = 2;
        $remarks = null;

        if (! is_null($this->leave)) {
            $memo = 'Leave created against ';
            if ($this->leave->leave_type_id == config('variable.working_leave_type_id')) {
                $memo .= 'a rejected E.W.D of the same date.';
            } elseif ($this->leave->leave_type_id == config('variable.work_from_home_type_id')) {
                $memo .= 'a rejected W.F.H. of the same date.';
            }

            if (
                $leaveTypeId == config('variable.working_leave_type_id') ||
                $leaveTypeId == config('variable.work_from_home_type_id')
            ) {
                $status = 1;
                $remarks = $memo;
                $quotaRemarks = $memo;
            }
        }

        if ($leaveTypeId == config('variable.unsanctioned_leave_type_id')) {
            $status = 1;
            $remarks = 'Unsanctioned leave.';
        }

        $leave = null;
        foreach ($listOfDates as $key => $leaveDate) {
            $leave = new Leave([
                'employee_id' => $this->leave->employee_id, // TODO: Update as per request, if any.
                'leave_type_id' => $leaveTypeId,
                'duration' => $this->leave->duration, // TODO: Update as per request, if any.
                'date' => $leaveDate,
                'memo' => $memo,
                'remarks' => $remarks,
                'status' => $status,
            ]);

            $leave->save();

            $leaveCount = $this->getLeaveCount($leave);

            [$quotaFoundAndSaved, $leaveQuota] = $this->debitLeaveQuota(
                [
                    'type' => 0,
                    'debit' => $leaveCount, // TODO: Update as per request, if any.
                ],
                $leave->employee_id,
                $leave->leave_type_id
            );

            if ($quotaFoundAndSaved) {
                $this->createLeaveLog(
                    $leaveQuota,
                    $leaveCount,
                    false,
                    (isset($quotaRemarks) ? $quotaRemarks : (isset($leave->remarks) ? $leave->remarks : 'Leave applied.')),
                );
            }
        }

        return $leave;
    }
}
