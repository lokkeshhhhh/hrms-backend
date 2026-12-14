<?php

namespace App\Services\Leaves;

use App\Actions\CreateLeaveLog;
use App\Actions\CreateLeaveRemark;
use App\Actions\ReconcileAbsentEmployees;
use App\Events\ActivityLog;
use App\Http\Requests\LeaveRequest;
use App\Mail\TimelogApprovalRequest;
use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\CMS;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Leave;
use App\Models\LeaveQuota;
use App\Models\LeaveRemark;
use App\Models\LeaveType;
use App\Models\ProjectManager;
use App\Models\Timelog;
use App\Models\User;
use App\Support\ApiPayload;
use App\Support\LegacyImage as Image;
use App\Support\PrivateMedia;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class LeaveService
{
    private $leaveRemark;

    private $managersArr = [];

    public function __construct(CreateLeaveRemark $leaveRemark)
    {
        $this->leaveRemark = $leaveRemark;
    }

    /**
     * Loads the time log information used for the leave application.
     *
     * @return Response
     */
    private function applyTimeLogs($leaves, $timeLogs)
    {
        foreach ($leaves as $leave) {
            $leave->total_hour_duration = 0;
            $leave->total_minute_duration = 0;
            if (in_array($leave->leave_type_id, [config('variable.working_leave_type_id'), config('variable.work_from_home_type_id')])) {
                $key = $leave->employee->user_id.'_'.$leave->date;
                $logs = $timeLogs->get($key, collect());
                $totalMinutes = $logs->sum(fn ($log) => Carbon::parse($log->start_time)->diffInMinutes(Carbon::parse($log->end_time), true));
                $leave->total_hour_duration = intdiv($totalMinutes, 60);
                $leave->total_minute_duration = $totalMinutes % 60;
            }
        }
    }

    /**
     * Returns leave applications grouped by status alongside current balances and form filters.
     */
    public function index()
    {
        $startYear = date('m') >= 4 ? date('Y') : date('Y') - 1;
        $endYear = $startYear + 1;
        $startFy = Carbon::parse($startYear.'-04-01')->format('Y-m-d');
        $endFy = Carbon::parse($endYear.'-03-31')->format('Y-m-d');
        $role = auth()->user()->roles->first()->name;
        $currentDate = Carbon::now();
        $pastThreeMonths = Carbon::now()->subMonth(3);
        $startDate = Carbon::today();
        $endDate = Carbon::today()->addDays(7);
        $hasHrRole = false;
        $employees = [];
        if (auth()->user()->hasPermissionTo('leave.update_status')) {
            $hasHrRole = true;
        }
        $leaveTypes = LeaveType::where('status', 1)->get();
        if (auth()->user()->hasPermissionTo('leave.read_all')) {
            $leaves = Leave::with('LeaveApproval', 'LatestRemark', 'employee', 'LeaveApproval.manager', 'leaveType');
            $approvedLeaves = (clone $leaves)->where('status', 1)->whereBetween('date', [$startFy, $endFy])->orderBy('date', 'desc')->get();
            $pendingLeaves = (clone $leaves)->where('status', 2)->orderBy('date', 'desc')->get();
            $rejectedLeaves = (clone $leaves)->where('status', 0)->whereBetween('date', [$pastThreeMonths, $currentDate])->orderBy('date', 'desc')->get();
            $cancelledLeaves = (clone $leaves)->where('status', 3)->whereBetween('date', [$pastThreeMonths, $currentDate])->orderBy('date', 'desc')->get();
            $upcomingLeaves = (clone $leaves)->where('date', '>=', now()->format('Y-m-d'))->orderBy('date', 'desc')->get();
            $employees = Employee::working()->orderBy('fname')->get();
            $leaveQuotas = 0;
            $paidQuota = 0;
            $paidDesQuota = 0;
            $wfhQuota = 0;
            $casualQuota = 0;
            $startDate = (clone $leaves)->orderBy('date', 'asc')->first();
            $endDate = (clone $leaves)->orderBy('date', 'desc')->first();
            $userIds = $approvedLeaves->pluck('employee.user_id')->unique();
            $dates = $approvedLeaves->pluck('date')->unique();
            $userIds = collect()->merge($approvedLeaves->pluck('employee.user_id'))->merge($pendingLeaves->pluck('employee.user_id'))->merge($rejectedLeaves->pluck('employee.user_id'))->unique();
            $dates = collect()->merge($approvedLeaves->pluck('date'))->merge($pendingLeaves->pluck('date'))->merge($rejectedLeaves->pluck('date'))->unique();
            $timeLogs = Timelog::whereIn('user_id', $userIds)->whereIn('date', $dates)->get()->groupBy(fn ($log) => $log->user_id.'_'.$log->date);
            $this->applyTimeLogs($approvedLeaves, $timeLogs);
            $this->applyTimeLogs($pendingLeaves, $timeLogs);
            $this->applyTimeLogs($rejectedLeaves, $timeLogs);
        } elseif (auth()->user()->hasPermissionTo('leave.read')) {
            $employee = Employee::where('user_id', auth()->user()->id)->first();
            $leaveQuotasQuery = LeaveQuota::where('employee_id', $employee->id)->whereHas('leave', function ($query) {
                $query->where('status', 1);
            })->with('leave');
            $paidQuota = (clone $leaveQuotasQuery)->where('leave_type_id', config('variable.paid_leave_type_id'))->first();
            $paidDesQuota = (clone $leaveQuotasQuery)->where('leave_type_id', config('variable.discretionary_holiday_leave_type_id'))->first();
            $wfhQuota = (clone $leaveQuotasQuery)->where('leave_type_id', config('variable.work_from_home_type_id'))->first();
            $casualQuota = (clone $leaveQuotasQuery)->where('leave_type_id', config('variable.casual_leave_type_id'))->first();
            $leaveQuotas = (clone $leaveQuotasQuery)->whereNotIn('leave_type_id', [config('variable.paid_leave_type_id'), config('variable.discretionary_holiday_leave_type_id'), config('variable.work_from_home_type_id'), config('variable.casual_leave_type_id')])->get();
            $leaves = Leave::with('LeaveApproval', 'LatestRemark')->where('employee_id', $employee->id);
            $approvedLeaves = (clone $leaves)->where('status', 1)->whereBetween('date', [$startFy, $endFy])->orderBy('date', 'desc')->get();
            $pendingLeaves = (clone $leaves)->where('status', 2)->orderBy('date', 'desc')->get();
            $rejectedLeaves = (clone $leaves)->where('status', 0)->whereBetween('date', [$startFy, $endFy])->orderBy('date', 'desc')->get();
            $cancelledLeaves = (clone $leaves)->where('status', 3)->whereBetween('date', [$startFy, $endFy])->orderBy('date', 'desc')->get();
            $upcomingLeaves = (clone $leaves)->where('date', '>=', now()->format('Y-m-d'))->orderBy('date', 'desc')->get();
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }

        return compact('pendingLeaves', 'approvedLeaves', 'rejectedLeaves', 'cancelledLeaves', 'upcomingLeaves', 'role', 'currentDate', 'leaveTypes', 'leaveQuotas', 'hasHrRole', 'employees', 'paidQuota', 'paidDesQuota', 'wfhQuota', 'casualQuota');
    }

    /**
     * Loads eligible leave types, employees, and discretionary holidays for a new leave application.
     *
     * @return Response
     */
    public function create()
    {
        if (auth()->user()->hasPermissionTo('leave.create')) {
            $discretionaryHolidays = Holiday::discretionary()->future()->select(['date', 'occasion'])->get();
            if (auth()->user()->hasPermissionTo('leave.update_status')) {
                $leaveTypes = [];
            } else {
                $employee = Employee::where('user_id', auth()->user()->id)->first();
                $leaveTypes = $this->fetchLeaveTypes($employee->id);
                $birthday = $this->getBirthday($employee);
                if (count($birthday)) {
                    $discretionaryHolidays->push($birthday);
                }
                if (! $leaveTypes) {
                    return ApiPayload::result('error', 'You have exhausted your leave quota. Please wait till it fills again to apply more.');
                }
            }
            $employees = Employee::working()->orderBy('fname', 'asc')->get();

            return compact('leaveTypes', 'employees', 'discretionaryHolidays');
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    // TODO: Testing.
    // TODO: Emergency leave status update.
    /**
     * Checks dates and available quota before creating the leave application.
     *
     * @param  Request  $request
     * @return Response
     */
    public function store(LeaveRequest $request)
    {
        if (! auth()->user()->hasPermissionTo('leave.create')) {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
        // Get the employee based on the request
        $employee = Employee::query();
        if ($request->employee) {
            $employee = $employee->where('id', $request->employee);
        } else {
            $employee = $employee->where('user_id', auth()->user()->id);
        }
        /** @var bool $adminOrHr */
        $adminOrHr = auth()->user()->hasAnyRole(['admin', 'hr']);
        $employee = $employee->first();
        if (is_null($employee)) {
            return ApiPayload::result('error', 'Could not verify employee record, please retry.');
        }
        $requestedType = $request->type;
        $unsanctionedLeaveTypeId = config('variable.unsanctioned_leave_type_id');
        $discretionaryHolidayTypeId = config('variable.discretionary_holiday_leave_type_id');
        $paidLeaveTypeId = config('variable.paid_leave_type_id');
        $allowedEmergencyLeaveCount = config('variable.allowed_emergency_leaves');
        // Determine debit based on duration and leave type.
        $debit = in_array($requestedType, [$discretionaryHolidayTypeId, $paidLeaveTypeId]) ? 1 : ($request->duration == 'half' ? 0.5 : 1);
        $currentDate = Carbon::today();
        $isEmergency = false;
        // Determine the list of dates based on the input parameters
        if ($request->start) {
            $requestedStart = Carbon::createFromFormat('d/m/Y', $request->start);
            $requestedEnd = Carbon::createFromFormat('d/m/Y', $request->end);
            if ($requestedStart->gt($requestedEnd)) {
                return ApiPayload::result('error', 'Invalid date range selected, please check & retry.');
            }
            // if start date and current date diff is less than 2 then leave should be marked as emergency.
            if ($requestedStart->diffInDays($currentDate, true) < 2 && $request->is_emergency == 0) {
                return ApiPayload::result('error', 'Leaves starting within 2 days must be marked as emergency, please check & retry.');
            }
            // Set isEmergency to true only if emergency is requested and leave start date is at least 2 days after current date.
            if ($requestedStart->diffInDays($currentDate, true) < 2 && $request->is_emergency == 1) {
                $isEmergency = true;
            }
            $listOfDates = CarbonPeriod::create($requestedStart, $requestedEnd)->toArray();
        } else {
            $requestedDate = Carbon::createFromFormat('d/m/Y', $request->date);
            // if leave date and current date diff is less than 2 then leave should be marked as emergency.
            if ($requestedDate->diffInDays($currentDate, true) < 2 && $request->is_emergency == 0) {
                return ApiPayload::result('error', 'Leaves starting within 2 days must be marked as emergency, please check & retry.');
            }
            // Set isEmergency to true only if emergency is requested and leave date is at least 2 days after current date.
            if ($requestedDate->diffInDays($currentDate, true) < 2 && $request->is_emergency == 1) {
                $isEmergency = true;
            }
            $listOfDates = [$requestedDate];
        }
        // * $applicableLeaveDates excludes all weekends & holidays at this stage. We also need to exclude all Holidays & existing Approved/Pending leaves.
        $applicableLeaveDates = array_filter($listOfDates, function (Carbon $date) use ($employee) {
            return ! $this->performDateCheck($date, $employee->id);
        });
        if ($requestedType != $unsanctionedLeaveTypeId) {
            $totalLeaveRecordsToBeCreated = count($listOfDates);
            // * Pending leaves check
            $pendingLeaveCountExceeds = $this->checkTotalPendingLeaves($employee->id, $totalLeaveRecordsToBeCreated);
            if ($pendingLeaveCountExceeds) {
                return ApiPayload::result('error', 'Cannot have more than 15 pending leaves at a time.');
            }
            // * Quota check
            /** @var LeaveQuota|null */
            $leaveQuota = LeaveQuota::where('employee_id', $employee->id)->where('leave_type_id', $requestedType)->first();
            if (is_null($leaveQuota)) {
                return ApiPayload::result('error', 'No leave quota available for the selected type, please check.');
            }
            if (! $adminOrHr) {
                $requestedDebit = $totalLeaveRecordsToBeCreated * $debit;
                if ($requestedType == config('variable.casual_leave_type_id')) {
                    $quotaCheckFulfilled = true;
                } else {
                    $quotaCheckFulfilled = $this->checkForQuota($requestedType, $leaveQuota, $requestedDebit);
                }
                if (! $quotaCheckFulfilled) {
                    return ApiPayload::result('error', 'Oops! You are exceeding the available leave quota, please check & retry.');
                }
            }
        }
        // Initialize a variable to store the attachment URL
        $imageUrl = null;
        if ($request->hasFile('attachment')) {
            $filename = 'leave-attachment';
            $imageUrl = storeMedia($request->file('attachment'), $filename, 'storage/files/leaves/');
        }
        $leavesToBeSavedCount = 0;
        $exlcudedDates = array_diff($listOfDates, $applicableLeaveDates);
        [$message, $isSuccess] = ['Leave application submitted successfully.', true];
        /** @var Carbon $leaveDate */
        foreach ($applicableLeaveDates as $leaveDate) {
            if ($requestedType == $discretionaryHolidayTypeId && ! $adminOrHr) {
                $existingHoliday = Holiday::whereDate('date', $leaveDate)->forEmployee()->discretionary()->exists();
                $birthday = Carbon::parse($this->getBirthday($employee->id)['date']);
                if (! $existingHoliday && ! $birthday->isSameDay($leaveDate)) {
                    $appliedLeaveDate = $leaveDate->format('d-m-Y');

                    return ApiPayload::result('error', "You don't have leave quota for the selected date: {$appliedLeaveDate}. Please check and try again.");
                }
            }
            $leavesToBeSavedCount += 1;
            // Set common attributes for the leave entry
            $leave = new Leave;
            $leave->employee_id = $employee->id;
            $leave->leave_type_id = $requestedType;
            $leave->duration = $requestedType == $discretionaryHolidayTypeId ? 'single' : $request->duration;
            $leave->date = $leaveDate;
            $leave->memo = $request->memo;
            // Set specific attributes based on leave type
            if ($requestedType == config('variable.unsanctioned_leave_type_id')) {
                $leave->remarks = 'Unsanctioned Leave';
                $leave->status = 1;
                $saved = $leave->save();
                if (! $saved) {
                    return ApiPayload::result('error', 'An error occurred while saving the leave record(s). Please try again.');
                }
                $this->leaveRemark->handle($leave->id, $leave->remarks);
                // decrement the count as leave got saved
                $leavesToBeSavedCount -= 1;
            } else {
                // TODO: Update month & year as per salary cycle, not as per calendar month. Also, confirm status.
                // Check for existing emergency leaves
                // $leaveDate already an instance of Carbon.
                $existingEmergencyLeaves = Leave::where('employee_id', $employee->id)->where('is_emergency', true)->whereMonth('date', $leaveDate)->whereYear('date', $leaveDate)->count();
                // Check if the leave request exceeds emergency leaves limit (ONLY IF isEmergency is set to true based on above conditions).
                if (! $adminOrHr && $existingEmergencyLeaves >= $allowedEmergencyLeaveCount && $isEmergency) {
                    return ApiPayload::result('error', 'Oops! You have exceeded emergency leaves limit.');
                }
                // Save the leave entry, with additional data.
                $leave->is_sanctioned = $requestedType == config('variable.work_from_home_type_id') ? false : null;
                $leave->is_emergency = $isEmergency;
                $leave->remarks = null;
                if (isset($imageUrl)) {
                    $leave->attachment = $imageUrl;
                }
                $leaveQuota->debit += $debit;
                $saved = $leave->save() && $leaveQuota->save();
                if (! $saved) {
                    return ApiPayload::result('error', 'An error occurred while saving the leave record(s). Please retry.');
                }
                $leavesToBeSavedCount -= 1;
                (new CreateLeaveLog)->execute($leave->employee_id, $leave->leave_type_id, $leaveQuota, $debit, false, 'Leave applied for '.date('d/m/Y', strtotime($leave->date)).'.');
            }
        }
        if ($isSuccess) {
            if (count($exlcudedDates) > 0) {
                $leaveDateStr = implode(', ', array_map(function (Carbon $date) {
                    return $date->format('d/m/Y');
                }, $exlcudedDates));
                $message .= ' Could not create leave for following date(s): '.$leaveDateStr;
            }

            return ApiPayload::result('message', $message);
        } else {
            return ApiPayload::result('error', $message);
        }
    }

    /**
     * Validates that the employee has sufficient applicable leave quota.
     */
    private function checkForQuota($requestedType, LeaveQuota $leaveQuota, int|float $requestedDebit)
    {
        $totalAllowedCredit = (float) $leaveQuota->credit;
        $totalPossibleDebit = (float) $leaveQuota->debit + $requestedDebit;
        $isDiscretionary = false;
        $isDiscretionaryAvailable = true;
        if ($requestedType == config('variable.casual_leave_type_id')) {
            $totalAllowedCredit += 5;
        } elseif ($requestedType == config('variable.discretionary_holiday_leave_type_id')) {
            $isDiscretionary = true;
            $isDiscretionaryAvailable = $this->checkDiscretionaryAvailability($leaveQuota->employee_id, $requestedDebit);
        }

        return $isDiscretionary ? $isDiscretionaryAvailable : $totalAllowedCredit >= $totalPossibleDebit;
    }

    /**
     * Returns details for the selected leave application.
     *
     * @return Response
     */
    public function show(Leave $leave)
    {
        $this->authorizeLeave($leave, allowAssignedManager: true);

        return ['leave' => $leave->load('LatestRemark', 'LeaveApproval')];
    }

    /**
     * Loads the leave application, its dates, and the discretionary holiday choices for editing.
     *
     * @param  Leave  $leave
     * @return Response
     */
    public function edit($id)
    {
        if (auth()->user()->hasPermissionTo('leave.update')) {
            $leave = Leave::findOrFail($id);
            $this->authorizeLeave($leave);
            $date = DateTime::createFromFormat('Y-m-d', $leave->date)->format('d/m/Y');
            $discretionaryHolidays = Holiday::discretionary()->future()->select(['date', 'occasion'])->get();
            $birthday = $this->getBirthday($leave->employee_id);
            if (count($birthday)) {
                $discretionaryHolidays->push($birthday);
            }

            return compact('leave', 'date', 'discretionaryHolidays');
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Updates the leave application using the selected employee and date range.
     *
     * @param  Leave  $leave
     * @return Response
     */
    public function update(Request $request, $id)
    {
        if (auth()->user()->hasPermissionTo('leave.update')) {
            $leave = Leave::find($id);
            if (! $leave) {
                return ApiPayload::result('error', 'Leave Application not found.');
            }
            $this->authorizeLeave($leave);
            $authRoles = auth()->user()->roles->pluck('name')->toArray();
            if (! (in_array('hr', $authRoles) || in_array('admin', $authRoles))) {
                if ($leave->status == 1 || $leave->status == 0) {
                    return ApiPayload::result('error', 'Leave cannot be updated'.($leave->status == 1 ? ' after being approved' : ($leave->status == 0 ? ' after being rejected' : '')).'.');
                }
                $currentDate = Carbon::now();
                if ($leave->date <= $currentDate) {
                    return ApiPayload::result('error', 'Leave cannot be updated as leave date is after or equal to current date.');
                }
            }
            $leaveDate = Carbon::createFromFormat('d/m/Y', $request->date);
            if (! $leaveDate->isSameDay(Carbon::parse($leave->date))) {
                $dateCheckFailed = $this->performDateCheck($leaveDate, $leave->employee_id);
                if ($dateCheckFailed) {
                    return ApiPayload::result('error', 'Could not update leave for given date.');
                }
            }
            $requestedInfoStatus = boolval($request->is_info_requested);
            $oldAttachment = $leave->attachment;
            if ($request->employee) {
                $employee = Employee::where('id', $leave->employee_id)->first();
            } else {
                $employee = Employee::where('user_id', auth()->user()->id)->first();
            }
            $leave->date = $leaveDate;
            $leave->memo = $request->memo;
            if ($request->hasFile('attachment')) {
                $filename = 'leave-attachment';
                $imageUrl = storeMedia($request->file('attachment'), $filename, 'storage/files/leaves/');
                $leave->attachment = $imageUrl;
            }
            // Reset is_info_requested if leave updated by employee, or as per request if auth. user is Admin/HR.
            $leave->is_info_requested = auth()->user()->hasPermissionTo('leave.update_status') ? $requestedInfoStatus : false;
            if ($leave->update()) {
                // Delete old attachment if replaced
                if (! empty($request->hasFile('attachment')) && ! empty($oldAttachment)) {
                    $filePath = public_path('storage/files/leaves/'.$oldAttachment);
                    if (file_exists($filePath)) {
                        unlink($filePath);
                    }
                }
                if (auth()->user()->hasPermissionTo('leave.update_status') && $request->remarks) {
                    $this->leaveRemark->handle($leave->id, $request->remarks);
                }

                return ApiPayload::result('message', 'Leave Application Updated Successfully');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Deletes the selected leave application and processes its quota adjustment where applicable.
     *
     * @param  Leave  $leave
     * @return Response
     */
    public function destroy($id)
    {
        if (auth()->user()->hasPermissionTo('leave.delete')) {
            $leave = Leave::findOrFail($id);
            $this->authorizeLeave($leave);
            $authRoles = auth()->user()->roles->pluck('name')->toArray();
            if (! (in_array('hr', $authRoles) || in_array('admin', $authRoles))) {
                if ($leave->status == 1 || $leave->status == 0) {
                    return ApiPayload::result('error', 'Leave cannot be deleted'.($leave->status == 1 ? ' after being approved' : ($leave->status == 0 ? ' after being rejected' : '')).'.');
                }
                $currentDate = Carbon::now();
                if ($leave->date <= $currentDate) {
                    return ApiPayload::result('error', 'Leave cannot be deleted as leave date is after or equal to current date.');
                }
            }
            $attachment = $leave->attachment;
            if ($leave->delete()) {
                if ($attachment) {
                    // Construct the full file path
                    $filePath = public_path('storage/files/leaves/'.$attachment);
                    // Delete the file if it exists
                    if (file_exists($filePath)) {
                        unlink($filePath);
                    }
                }
                // Update leave quota if the leave was previously approved
                if ($leave->status != 0) {
                    $leaveQuota = LeaveQuota::where('employee_id', $leave->employee_id)->where('leave_type_id', $leave->leave_type_id)->first();
                    if ($leaveQuota) {
                        $debit = $leave->duration == 'half' ? 0.5 : 1;
                        // TODO:: Need a check for leave type also as paid leaves are being carried on after quota reset.
                        if ($leaveQuota->debit >= $debit) {
                            $leaveQuota->debit -= $debit;
                            $leaveQuota->save();
                        }
                        (new CreateLeaveLog)->execute($leave->employee_id, $leave->leave_type_id, $leaveQuota, $debit, 'credit', 'Leave application for '.date('d/m/Y', strtotime($leave->date)).' deleted.');
                    }
                }

                return ApiPayload::result('message', 'Leave deleted successfully');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Checks permission, duplicate approvals, and work-from-home dates before updating leave, quota, and attendance as applicable.
     */
    public function changeStatus(Request $request)
    {
        if (auth()->user()->hasPermissionTo('leave.update_status')) {
            $leave = Leave::findOrFail($request->id);
            $existingStatus = (int) $leave->status;
            // Disallow any status change if leave's status
            // is already as per requested status.
            if ($request->status == $existingStatus) {
                return response()->json(['error' => 'Leave status has already been updated; please review it.'], 400);
            }
            if ($request->status == 1) {
                if (Carbon::parse($leave->date)->gte(Carbon::today()) && ($leave->leave_type_id == config('variable.work_from_home_type_id') || $leave->leave_type_id == config('variable.working_leave_type_id'))) {
                    return response()->json(['error' => 'Cannot approve WFH/EWD leave before/on leave date.'], 400);
                }
                $existingApprovedLeave = Leave::where('employee_id', $leave->employee_id)->where('date', $leave->date)->where('status', 1)->exists();
                if ($existingApprovedLeave) {
                    return response()->json(['error' => 'Another leave of this employee for the same date is already approved. Please check.'], 400);
                }
            }
            // Update leave remarks and status
            if (strlen(trim($request->remarks)) < 1 && $request->status == 1) {
                $leave->remarks = 'Approved.';
            } else {
                $leave->remarks = $request->remarks;
            }
            $leave->status = $request->status;
            // Reset is_info_requested in case leave is being rejected.
            if ($request->status == 0 && $leave->is_info_requested) {
                $leave->is_info_requested = false;
            }
            if ($leave->update()) {
                if ($leave->status == 0) {
                    $leaveQuota = LeaveQuota::where('employee_id', $leave->employee_id)->where('leave_type_id', $leave->leave_type_id)->first();
                    if ($leaveQuota) {
                        $debit = $leave->duration == 'half' ? 0.5 : 1;
                        // TODO:: Paid leave checks pending
                        if ($leaveQuota->debit >= $debit) {
                            $leaveQuota->debit -= $debit;
                            $leaveQuota->update();
                        }
                        (new CreateLeaveLog)->execute($leave->employee_id, $leave->leave_type_id, $leaveQuota, $debit, true, 'Leave application for '.date('d/m/Y', strtotime($leave->date)).' rejected. Reason: '.$leave->remarks);
                    }
                    $this->dispatchActivityLog('reject', $leave);
                    if (($leave->leave_type_id == config('variable.work_from_home_type_id') || $leave->leave_type_id == config('variable.working_leave_type_id')) && Carbon::parse($leave->date)->isPast()) {
                        $leaveTypeToBeUpdated = 0;
                        // * If leave being rejected is WFH, create a new approved LWP for the same date.
                        if ($leave->leave_type_id == config('variable.work_from_home_type_id')) {
                            $memo = 'Leave (without pay) created against a rejected W.F.H. of the same date ('.date('d/m/Y', strtotime($leave->date)).').';
                            $lwpLeave = new Leave(['employee_id' => $leave->employee_id, 'leave_type_id' => config('variable.casual_leave_type_id'), 'duration' => $leave->duration, 'date' => $leave->date, 'memo' => $memo, 'remarks' => $memo, 'status' => 1]);
                            $lwpLeave->save();
                            $this->leaveRemark->handle($lwpLeave->id, $memo, true);
                            // * Debit from LWP LeaveQuota.
                            $lwpLeaveQuota = LeaveQuota::where('employee_id', $lwpLeave->employee_id)->where('leave_type_id', $lwpLeave->leave_type_id)->first();
                            if ($lwpLeaveQuota) {
                                $lwpLeaveQuota->debit += 1;
                                $lwpLeaveQuota->save();
                                // * Create a LeaveLog record explaining the debit.
                                (new CreateLeaveLog)->execute($lwpLeave->employee_id, $lwpLeave->leave_type_id, $lwpLeaveQuota, 1, false, $memo);
                            }
                            $leaveTypeToBeUpdated = $lwpLeave->leave_type_id;
                        }
                        // * Check attendance and update is_half and leave_type properties.
                        /** @var Employee|null */
                        $employee = Employee::where('id', $leave->employee_id)->first();
                        if ($employee) {
                            /** @var AttendanceLog|null */
                            $latestAttendanceLog = AttendanceLog::where('user_id', $employee->user_id)->whereDate('date', $leave->date)->latest('id')->first();
                            if ($latestAttendanceLog) {
                                $latestAttendanceLog->leave_type = $leaveTypeToBeUpdated;
                                // 0 or config('variable.casual_leave_type_id)
                                $latestAttendanceLog->is_half = 0;
                                // represting absent (works for holidays as well as LWPs)
                                $latestAttendanceLog->save();
                            } else {
                                // This will create an AttendanceLog record of Absent with LWP in case of W.F.H. rejection;
                                // and will not cause an affect in case of a E.W.D. rejection (as they are stored initially as
                                // Absent records).
                                (new ReconcileAbsentEmployees)->execute([$employee], Carbon::parse($leave->date));
                            }
                        }
                    }
                } elseif ($leave->status == 1) {
                    // Since the leave was already rejected and leave quota
                    // was credited back, we need to re-debit the leave quota.
                    if ($existingStatus == 0) {
                        /** @var LeaveQuota|null */
                        $leaveQuota = LeaveQuota::where('employee_id', $leave->employee_id)->where('leave_type_id', $leave->leave_type_id)->first();
                        if ($leaveQuota) {
                            $debit = $leave->duration == 'half' ? 0.5 : 1;
                            $leaveQuota->debit += $debit;
                            $leaveQuota->save();
                            (new CreateLeaveLog)->execute($leave->employee_id, $leave->leave_type_id, $leaveQuota, $debit, false, 'Leave quota debited following the approval of a previously rejected leave request for leave on '.date('d/m/Y', strtotime($leave->date)).'.');
                        }
                    }
                    // Run attendance reconcillation if leave approval date is after or equal to leave date.
                    $leaveDate = Carbon::parse($leave->date);
                    if (Carbon::today()->gte($leaveDate)) {
                        $employee = Employee::where('id', $leave->employee_id)->first();
                        if ($employee) {
                            (new ReconcileAbsentEmployees)->execute([$employee], $leaveDate);
                        }
                    }
                    $this->dispatchActivityLog('approve', $leave);
                }
                $approvalRemarks = 'Leave approved by '.auth()->user()->name.'. Remarks: '.$leave->remarks;
                $this->leaveRemark->handle($leave->id, $leave->status == 1 ? $approvalRemarks : $leave->remarks);

                return response()->json(['success' => 'Status changed successfully.']);
            } else {
                return response()->json(['error' => 'An error occurred. Please try again.']);
            }
        } else {
            return response()->json(['error' => 'Unauthorized Access'], 403);
        }
    }

    // Dispatch leave status mail
    /**
     * Records a change to leave in the employee activity history.
     */
    private function dispatchActivityLog($type, $leave)
    {
        $activityMessage = $type == 'reject' ? 'rejected' : 'approved';
        $activity = ['message' => 'Leave: Your leave for '.date('d F Y', strtotime($leave->date)).' has been '.$activityMessage.'.', 'type' => $type, 'sender_id' => auth()->user()->id, 'receiver_id' => $leave->employee->user_id];
        ActivityLog::dispatch($activity);
    }

    /**
     * Records that the selected leave is unsanctioned.
     */
    public function markUnsanctioned(Request $request)
    {
        if (auth()->user()->hasPermissionTo('leave.update_status')) {
            $leave = Leave::findOrFail($request->id);
            $leave->status = 0;
            $leave->remarks = $request->remarks;
            if ($leave->update()) {
                // Create remark for the leave being marked as unsanctioned.
                $this->leaveRemark->handle($leave->id, $leave->remarks);
                // Updated Leave Quota
                $leaveQuota = LeaveQuota::where('employee_id', $leave->employee_id)->where('leave_type_id', $leave->leave_type_id)->first();
                if ($leaveQuota) {
                    $debit = $leave->duration == 'half' ? 0.5 : 1;
                    // TODO:: Paid leave checks pending
                    if ($leaveQuota->debit >= $debit) {
                        $leaveQuota->debit -= $debit;
                        $leaveQuota->update();
                    }
                    (new CreateLeaveLog)->execute($leave->employee_id, $leave->leave_type_id, $leaveQuota, $debit, true, 'Leave application for '.date('d/m/Y', strtotime($leave->date)).' rejected. Reason: '.$leave->remarks);
                }
                // Applied Unsanctioned Leave
                $unsanctionedLeave = Leave::where('employee_id', $leave->employee_id)->where('leave_type_id', config('variable.unsanctioned_leave_type_id'))->whereDate('date', $leave->date)->first();
                if (! $unsanctionedLeave) {
                    $unsanctionedLeave = new Leave;
                    $unsanctionedLeave->employee_id = $leave->employee_id;
                    $unsanctionedLeave->leave_type_id = config('variable.unsanctioned_leave_type_id');
                    $unsanctionedLeave->duration = 'single';
                    $unsanctionedLeave->date = $leave->date;
                    $unsanctionedLeave->memo = '';
                    $unsanctionedLeave->remarks = 'Unsanctioned Leave';
                    $unsanctionedLeave->status = 1;
                    if ($unsanctionedLeave->save()) {
                        $this->dispatchActivityLog('reject', $leave);
                        // Create a remark for the "approved" unsanctioned leave.
                        $this->leaveRemark->handle($unsanctionedLeave->id, $unsanctionedLeave->remarks);

                        return response()->json(['success' => 'Leave marked as unsanctioned successfully.']);
                    } else {
                        return response()->json(['error' => 'An error occurred. Please try again.']);
                    }
                } else {
                    return response()->json(['error' => 'Unsanctioned Leave for same day already exists. Please check.']);
                }
            }
        } else {
            return response()->json(['error' => 'Unauthorized Access']);
        }
    }

    // public function storeMedia($file, $filename)
    // {
    // 	if (!empty($file)) {
    // 		$savelocation = 'storage/files/leaves/';
    // 		if (!file_exists($savelocation)) {
    // 			mkdir($savelocation, 0755, true);
    // 		}
    // 		$imagename = $filename . '.' . $file->getClientOriginalExtension();
    // 		Image::make($file->getRealPath())->save($savelocation . $imagename);
    // 		return $imagename;
    // 	}
    // }
    /**
     * Returns leave types available for application.
     */
    public function fetchLeaveTypes($id)
    {
        $casualLeaveTypeId = config('variable.casual_leave_type_id');
        $unsanctionedLeaveTypeId = config('variable.unsanctioned_leave_type_id');
        $wfhLeaveTypeId = config('variable.work_from_home_type_id');
        $leaveQuota = LeaveQuota::where('employee_id', $id)->get();
        $types = LeaveType::where('status', 1)->get();
        $leaveTypes = [];
        $adminOrHr = auth()->user()->hasAnyRole(['admin', 'hr']);
        foreach ($leaveQuota as $key => $quota) {
            // * As discussed on 17/12/2024
            if ($adminOrHr) {
                if ($leaveType = $types->where('id', $quota->leave_type_id)->first()) {
                    $leaveTypes[] = $leaveType;
                }

                continue;
            }
            $allowedCredit = $quota->credit;
            $existingDebit = $quota->debit;
            if ($allowedCredit > $existingDebit || $quota->leave_type_id == $casualLeaveTypeId) {
                $type = $types->where('id', $quota->leave_type_id)->first();
                if ($type) {
                    $leaveTypes[] = $type;
                }
            }
        }
        if (auth()->user()->hasPermissionTo('leave.update_status')) {
            $leaveType = $types->where('id', $unsanctionedLeaveTypeId)->first();
            if ($leaveType) {
                $leaveTypes[] = $leaveType;
            }
        }
        $leaveTypes = array_unique($leaveTypes);

        return $leaveTypes;
    }

    /**
     * Returns leave types available to the selected employee.
     */
    public function fetchEmployeeLeaveTypes(Request $request)
    {
        $leaveTypes = $this->fetchLeaveTypes($request->id);
        $birthday = $this->getBirthday(intval($request->id));
        $data['leaveTypes'] = $leaveTypes;
        if (count($birthday)) {
            $data['birthday'] = $birthday;
        }

        return response()->json($data, 200);
    }

    /**
     * Loads the policy displayed for the selected leave type.
     */
    public function leavePolicy()
    {
        $cms = CMS::where('slug', 'leave-policy')->first();

        return compact('cms');
    }

    /**
     * Cancels the selected leave application.
     */
    public function cancel(Request $request)
    {
        $authUser = auth()->user();
        if (! $authUser->hasPermissionTo('leave.cancel')) {
            return ApiPayload::result('error', 'Unauthorized access.');
        }
        $authID = $authUser->id;
        $leaveid = (int) $request->leave_id;
        $authRoles = $authUser->roles->pluck('name')->toArray();
        $authHasAdminRoles = (bool) array_intersect(['hr', 'admin'], $authRoles);
        if (! $authUser->hasRole('admin')) {
            /** @var Employee|null */
            $employee = Employee::where('user_id', $authID)->first();
            if (! $employee) {
                return ApiPayload::result('error', 'Employee does not exist.');
            }
        }
        $leave = Leave::where('id', $leaveid);
        if (! $authHasAdminRoles) {
            $leave = $leave->where('employee_id', $employee->id);
        }
        /** @var Leave|null */
        $leave = $leave->first();
        if (! $leave) {
            return ApiPayload::result('error', 'Leave application does not exist. Please check & retry.');
        }
        // Check if leave has already been rejected
        if ($leave->status == 0) {
            return ApiPayload::result('error', 'Leave has already been rejected.');
        }
        if (! $authHasAdminRoles) {
            // Check the date (leave date must be less than current date)
            $currentDate = Carbon::now();
            $leaveDate = Carbon::parse($leave->date);
            if ($currentDate->gte($leaveDate)) {
                return ApiPayload::result('error', 'Leave cannot be cancelled as leave date is equal to or before current date.');
            }
        }
        // Update status to cancel & reset is_info_requested value.
        $leave->status = 3;
        if ($leave->is_info_requested) {
            $leave->is_info_requested = false;
        }
        // recredit quota
        /** @var LeaveQuota */
        $leaveQuota = LeaveQuota::where('leave_type_id', $leave->leave_type_id)->where('employee_id', $leave->employee_id)->first();
        $debit = $leave->duration == 'half' ? 0.5 : 1;
        // TODO:: Paid leave checks pending
        if ($leaveQuota->debit >= $debit) {
            $leaveQuota->debit -= $debit;
        }
        $saved = $leave->save() && $leaveQuota->save();
        if (! $saved) {
            return ApiPayload::result('error', 'Leave application could not be cancelled. Please retry.');
        }
        $remarks = 'Leave application for '.date('d/m/Y', strtotime($leave->date)).' cancelled by :username.';
        $remarks = $authHasAdminRoles ? str_replace(':username', $authUser->name, $remarks) : str_replace(':username', 'employee', $remarks);
        (new CreateLeaveLog)->execute($leave->employee_id, $leave->leave_type_id, $leaveQuota, $debit, true, $remarks);

        return ApiPayload::result('message', 'Leave application cancelled successfully.');
    }

    /**
     * Sets is_sanctioned to true. Only applicable for WFH/EWD leaves.
     */
    public function sanctionWfh(Request $request)
    {
        if (! auth()->user()->hasPermissionTo('leave.update_status')) {
            return response()->json(['error', 'Unauthorized action.']);
        }
        /** @var Leave|null */
        $leave = Leave::where('id', $request->id)->first();
        if (! $leave) {
            return response()->json(['error', 'Leave record does not exist. Please check & retry.']);
        }
        if ($leave->leave_type_id != config('variable.work_from_home_type_id') && $leave->leave_type_id != config('variable.working_leave_type_id')) {
            return response()->json(['error' => 'Cannot perform this action.']);
        }
        $leave->is_sanctioned = true;
        $leave->remarks = $request->remarks ?: 'Sanctioned WFH.';
        $leave->save();
        $this->leaveRemark->handle($leave->id, $leave->remarks);

        return response()->json(['success' => 'Leave sanctioned successfully.']);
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
            return [false, 'No valid approved timelogs for the day, please check & retry.', 2];
        }

        return [true, 'Timelogs are valid.', null];
    }

    /**
     * Fetch all project managers of the employee. Pre-step to assigning leave to a manager.
     */
    public function getManagers(Request $request)
    {
        if (! auth()->user()->hasPermissionTo('leave.update')) {
            return ApiPayload::result('error', 'Unauthorized access.');
        }
        $leave = Leave::where('id', $request->id)->with('employee.Projects')->first();
        if (! $leave) {
            return sendResponse('', "Leave record doesn't exist, please check & retry.", 404);
        }
        $projectIDs = $leave->employee->Projects->map(function ($project) {
            return $project->id;
        })->values()->all();
        $projectManagers = ProjectManager::whereRelation('project', 'status', true)->whereIn('project_id', $projectIDs)->whereHas('User', function ($query) {
            $query->permission('leave.manager_approve');
            // Get users having permission to provide manager approvals.
        })->with('User')->get();
        $users = $projectManagers->map(function ($projectManager) {
            return $projectManager->User;
        })->unique()->all();

        return sendResponse($users, 'Project managers fetched successfully.', 200);
    }

    /**
     * Assign leave to a project manager.
     */
    public function assignManager(Request $request)
    {
        /** @var Leave|null */
        $leave = Leave::where('id', $request->id)->where('assigned_to', null)->doesntHave('LeaveApproval')->first();
        // Ensure that no related LeaveApproval has already been created (due to some manager action).
        if (! $leave) {
            return sendResponse('', 'Leave record not found, please check & retry.', 404);
        }
        /** @var User|null */
        $user = User::where('id', $request->user_id)->permission('leave.manager_approve')->first();
        // Re-confirm manager permission.
        if (! $user) {
            return sendResponse('', 'Manager not found, please check & retry.', 404);
        }
        $leave->assigned_to = $user->id;
        $leave->save();
        $this->leaveRemark->handle($leave->id, "Leave assigned to {$user->name} successfully.");

        return sendResponse(['leave_id' => $leave->id], "Leave assigned to {$user->name} successfully.", 200);
    }

    /**
     * Returns remarks recorded against a leave application.
     */
    public function leaveRemarks(Request $request)
    {
        $leaveRemarks = LeaveRemark::where('leave_id', $request->id)->with('User:id,name')->get();

        return response()->json(['data' => $leaveRemarks], 200);
    }

    /**
     * Records a request for more information on the application.
     */
    public function requestInfo(Request $request)
    {
        /** @var Leave|null */
        $leave = Leave::whereId($request->id)->pending()->noInfoRequested()->first();
        if (! $leave) {
            return response()->json(['error' => 'Leave record not found, please check & retry.'], 404);
        }
        $leave->remarks = $request->remarks;
        $leave->is_info_requested = true;
        $leave->save();
        $this->leaveRemark->handle($leave->id, $leave->remarks);

        return response()->json(['leave_id' => $leave->id, 'remarks' => $leave->remarks, 'success' => 'Information requested successfully.'], 200);
    }

    /**
     * Get collection of employee's birthday if birthday is after today.
     */
    private function getBirthday(Employee|int $employee)
    {
        if (is_int($employee)) {
            $employee = Employee::where('id', $employee)->select(['dob'])->firstOrFail();
        }
        $today = Carbon::today();
        $fyStart = $today->month >= 4 ? Carbon::create($today->year, 4, 1) : Carbon::create($today->year - 1, 4, 1);
        $fyEnd = $fyStart->copy()->addYear()->subDay();
        $birthday = Carbon::parse($employee->dob)->year($fyStart->year);
        if ($birthday->lt($fyStart)) {
            $birthday->addYear();
        }
        if ($birthday->between($fyStart, $fyEnd)) {
            return collect(['date' => $birthday->toDateString(), 'occasion' => 'Birthday']);
        }

        return collect();
    }

    /**
     * Checks eligibility for the selected discretionary holiday date.
     */
    private function checkDiscretionaryAvailability($empID, $requestedDebit)
    {
        $currentYear = date('Y');
        $yearStart = Carbon::parse($currentYear.'-04-01');
        $today = Carbon::today();
        $existingDiscretionaryLeaveCount = Leave::where('employee_id', $empID)->where('leave_type_id', config('variable.discretionary_holiday_leave_type_id'))->whereBetween('date', [$yearStart, $today])->count();

        return $existingDiscretionaryLeaveCount + $requestedDebit <= 3;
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
     * Notify project managers regarding timelog invalidity (limited to W.F.H. leaves).
     */
    public function notifyManagers(Request $request)
    {
        /** @var Leave|null */
        $leave = Leave::where('id', $request->id)->with('employee.Projects')->first();
        if (! $leave) {
            return response()->json(['error' => 'Leave record does not exist, please check & retry.']);
        }
        $employeeName = $leave->employee->fullName;
        $leaveDate = Carbon::parse($leave->date)->format('d M Y');
        $issueType = (int) $request->issue_type;
        $mBody = '';
        if ($issueType == 1) {
            $mBody = "While approving W.F.H. for {$employeeName}, it was found that no timelogs have been recorded for {$leaveDate}. Please check & take necessary actions.";
        } elseif ($issueType == 2) {
            $mBody = "While approving W.F.H. for {$employeeName}, it was found that the approved timelogs duration recorded on {$leaveDate} is not valid. Please check & take necessary actions.";
        }
        if ($mBody == '') {
            return response()->json(['error' => 'Invalid notification, please check & retry.']);
        }
        $projectIDs = $leave->employee->Projects->map(function ($project) {
            return $project->id;
        })->values()->all();
        $projectManagers = ProjectManager::whereRelation('project', 'status', true)->whereIn('project_id', $projectIDs)->where('is_sub_manager', false)->with('User')->get();
        $projectManagers->each(function (ProjectManager $projectManager) use ($mBody) {
            /** @var User */
            $user = $projectManager->User;
            if (in_array($user->id, $this->managersArr)) {
                return;
            }
            if ($user->email) {
                Mail::to($user->email)->queue(new TimelogApprovalRequest($mBody));
                array_push($this->managersArr, $user->id);
            }
        });

        return response()->json(['success' => 'Managers notified.']);
    }

    /**
     * Returns leave applications matching the submitted filters.
     */
    public function filter(Request $request)
    {
        /** @var User */
        $authUser = auth()->user();
        if (! $authUser->hasPermissionTo('leave.read_all')) {
            return ApiPayload::result('error', 'Unauthorized action');
        }
        $role = $authUser->roles->first()->name;
        $currentDate = Carbon::now();
        $startDate = Carbon::today();
        $endDate = Carbon::today()->addDays(7);
        $hasHrRole = false;
        $employees = [];
        if ($authUser->hasPermissionTo('leave.update_status')) {
            $hasHrRole = true;
        }
        $leaveTypes = LeaveType::where('status', 1)->get();
        // DB::enableQueryLog();
        $leaves = Leave::query();
        if ($request->employee) {
            $leaves = $leaves->whereRelation('employee', 'user_id', $request->employee);
        }
        if ($request->start_date) {
            $leaves = $leaves->whereDate('date', '>=', Carbon::parse($request->start_date));
        }
        if ($request->end_date) {
            $leaves = $leaves->whereDate('date', '<=', Carbon::parse($request->end_date));
        }
        $approvedLeaves = (clone $leaves)->where('status', 1)->orderBy('date', 'desc')->get();
        $pendingLeaves = (clone $leaves)->where('status', 2)->orderBy('date', 'desc')->get();
        $rejectedLeaves = (clone $leaves)->where('status', 0)->orderBy('date', 'desc')->get();
        $cancelledLeaves = (clone $leaves)->where('status', 3)->orderBy('date', 'desc')->get();
        $upcomingLeaves = (clone $leaves)->where('date', '>=', now()->format('Y-m-d'))->orderBy('date', 'desc')->get();
        $timeLogDetails = Timelog::whereDate('date', '>=', $request->start_date)->whereDate('date', '<=', $request->end_date)->get()->groupBy('date', 'asc')->groupBy('user_id', 'asc');
        $leaves = $leaves->with('LeaveApproval', 'LatestRemark')->orderBy('date', 'desc')->get();
        // dd(DB::getQueryLog());
        $employees = Employee::working()->orderBy('fname')->get();
        $leaveQuotas = 0;
        $start = $request->start_date;
        $end = $request->end_date;
        $employeeId = $request->employee;

        return compact('leaves', 'role', 'currentDate', 'leaveTypes', 'leaveQuotas', 'hasHrRole', 'employees', 'employeeId', 'start', 'end', 'approvedLeaves', 'pendingLeaves', 'rejectedLeaves', 'cancelledLeaves', 'upcomingLeaves', 'timeLogDetails');
    }

    /**
     * Check and return true if total pending leaves for the given Employee ID are 15.
     */
    private function checkTotalPendingLeaves(int $employeeId, int $requestedCount)
    {
        return Leave::where('employee_id', $employeeId)->pending()->count() + $requestedCount > 15;
    }

    /**
     * Checks for existing approved/pending leave for the employee, and if it is a weekend/holiday on the given date.
     */
    private function performDateCheck(Carbon $requestedDate, int $employeeId)
    {
        return $this->checkExistingLeave($requestedDate, $employeeId) || $this->checkForExistingHolidayOrWeekend($requestedDate);
    }

    /**
     * Check and return true if there exists an approved/pending leave for the given Employee ID and date.
     */
    private function checkExistingLeave(Carbon $date, int $employeeId): bool
    {
        return Leave::where('employee_id', $employeeId)->whereDate('date', $date)->where(function ($query) {
            $query->whereNotIn('status', [0, 3]);
        })->exists();
    }

    /**
     * Check and return true if there is a non-discretionary holiday on the given date or if it's a weekend.
     */
    private function checkForExistingHolidayOrWeekend(Carbon $date)
    {
        $existingHoliday = Holiday::whereDate('date', $date)->forEmployee()->nonDiscretionary()->exists();

        return $date->isSaturday() || $date->isSunday() || $existingHoliday;
    }

    /**
     * Returns the file attached to the leave application.
     */
    public function attachment(Leave $leave)
    {
        $this->authorizeLeave($leave, allowAssignedManager: true);

        return PrivateMedia::download('files/leaves', $leave->attachment);
    }

    /**
     * Checks whether the current caller may access or act on the leave.
     */
    private function authorizeLeave(Leave $leave, bool $allowAssignedManager = false): void
    {
        $user = auth()->user();
        $authorized = $user->hasAnyRole(['admin', 'hr'])
            || $leave->employee_id == $user->employee?->id
            || $allowAssignedManager && $leave->assigned_to == $user->id && $user->can('leave.manager_approve');
        abort_unless($authorized, 404);
    }
}
