<?php

namespace App\Services\Attendance;

use App\Actions\ReconcileAbsentEmployees;
use App\Enums\Employee\EmployeeStatus;
use App\Enums\Leaves\PolicyLeaveType;
use App\Models\AssignedBadge;
use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\AttendanceLogRemark;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\Timelog;
use App\Support\ApiPayload;
use Carbon\Carbon;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AttendanceService
{
    /**
     * Builds the attendance listing and supplies the date, employee, and employment filters.
     */
    public function index()
    {
        $startDate = Carbon::now()->subMonthNoOverflow(3)->format('Y-m-d');
        $endDate = Carbon::now()->endOfMonth()->format('Y-m-d');
        $role = auth()->user()->roles->first()->name;
        $mode = request()->routeIs('attendance.archivedEmployees') ? 'archived' : 'active';
        $employees = collect();
        if ($role == 'admin' || $role == 'hr') {
            $attendances = Attendance::orderBy('created_at', 'desc')->whereDate('created_at', '>=', Carbon::now()->startOfMonth()->format('Y-m-d'))->whereDate('created_at', '<=', $endDate)->whereHas('user.employee', function ($query) use ($mode) {
                $this->scopeEmployeeStatus($query, $mode === 'archived');
            })->get();
            $employees = $this->scopeEmployeeStatus(Employee::query(), $mode === 'archived')->orderBy('fname', 'asc')->get();
        } else {
            $attendances = Attendance::orderBy('created_at', 'desc')->where('user_id', auth()->user()->id)->whereDate('created_at', '>=', $startDate)->whereDate('created_at', '<=', $endDate)->get();
        }

        return compact('attendances', 'role', 'startDate', 'endDate', 'employees', 'mode');
    }

    /**
     * Applies the requested employment scope to attendance employee queries.
     */
    private function scopeEmployeeStatus($query, $archived)
    {
        if ($archived) {
            $query->where(function ($q) {
                $q->whereIn('status', EmployeeStatus::archived());
            });
        } else {
            $query->whereIn('status', [...EmployeeStatus::working(), EmployeeStatus::Onboarding]);
        }

        return $query;
    }

    /**
     * Records attendance and updates related attendance logs and leave data.
     */
    public function store(Request $request)
    {
        if (auth()->user()->hasPermissionTo('attendance_create')) {
            $userId = auth()->user()->id;
            /** @var Employee $employee */
            $employee = Employee::where('user_id', $userId)->select(['id', 'user_id', 'is_wfh'])->first();
            $clockInLocation = null;
            $latestAttendance = Attendance::where('user_id', $userId)->latest()->first();
            $carbonNow = Carbon::now();
            $todaysDate = $carbonNow->format('Y-m-d');
            $approvedAbsences = Leave::of($employee->id)->where('date', $carbonNow->toDateString())
                ->whereNotIn('leave_type_id', array_filter([PolicyLeaveType::WorkFromHome->id(), PolicyLeaveType::ExtraWorkingDay->id()]))
                ->approved()->get(['duration', 'quantity']);
            $existingApprovedLeave = $approvedAbsences->first();
            // Disallow clock-in if approved leave exists and is not a half day leave.
            if ($approvedAbsences->sum('quantity') >= 1) {
                return response()->json(['error' => 'You have an approved leave for today. In order to clock-in, the leave must be cancelled first.']);
            }
            /** @var Leave|null */
            $todaysWfhOrEwd = Leave::where('employee_id', $employee->id)->where(function (Builder $query) {
                $query->whereNotIn('status', [0, 3]);
            })->whereDate('date', $carbonNow)->whereIn('leave_type_id', [PolicyLeaveType::WorkFromHome->id(), PolicyLeaveType::ExtraWorkingDay->id()])->first();
            if ($todaysWfhOrEwd && ! $todaysWfhOrEwd->leavePolicyRule->clock_in_allowed) {
                return response()->json(['error' => 'Clock-in is disabled for this leave type.'], 422);
            }
            if (($todaysWfhOrEwd && $todaysWfhOrEwd->is_sanctioned && $todaysWfhOrEwd->leavePolicyRule->geofencing_exempt) || $employee->is_wfh == 1) {
                $lat = $request->latitude;
                $long = $request->longitude;
                $response = Http::post('https://maps.googleapis.com/maps/api/geocode/json?latlng='.$lat.','.$long.'&sensor=true/false&key='.config('variable.geocode_key'));
                if ($response) {
                    $data = json_decode($response->body());
                    if (isset($data->results[0])) {
                        $clockInLocation = $data->results[0]->formatted_address;
                    }
                }
            } elseif ($request->ip() == config('variable.head_office_1_ip_address')) {
                $clockInLocation = config('variable.head_office_1_address');
            } elseif ($request->ip() == config('variable.head_office_2_ip_address')) {
                $clockInLocation = config('variable.head_office_2_address');
            } elseif ($todaysWfhOrEwd && ! $todaysWfhOrEwd->is_sanctioned) {
                return response()->json(['error' => "Sorry! Your W.F.H./E.W.D. has not been sanctioned & you're not in Office or connected with Office WiFi."]);
            } else {
                return response()->json(['error' => "Sorry! You're not in the office or connected with office WiFi."]);
            }
            if ($latestAttendance) {
                if ($latestAttendance->clock_out_time != null) {
                    $todaysDate = Carbon::now()->format('Y-m-d');
                    $freeBird = AssignedBadge::where('employee_id', $employee->id)->where('badge_id', config('variable.free_bird_id'))->where('end_date', '>=', $todaysDate)->where('start_date', '<=', $todaysDate)->where('is_revoked', '0')->latest()->first();
                    $attendance = new Attendance;
                    $attendance->user_id = $userId;
                    if ($request->ip() == config('variable.head_office_1_ip_address') || $request->ip() == config('variable.head_office_2_ip_address')) {
                        $attendance->working_from = 'Office';
                        $attendance->clock_in_location = $clockInLocation;
                    } else {
                        $attendance->working_from = 'Home';
                        $attendance->clock_in_location = $clockInLocation;
                    }
                    $attendance->clock_in_ip_address = $request->ip();
                    $attendance->clock_in_time = Carbon::now();
                    $attendance->clock_out_time = null;
                    if ($attendance->save()) {
                        if ($freeBird) {
                            if (Carbon::now()->format('Y-m-d 11:30:00') < Carbon::now()) {
                                $late = 1;
                            } else {
                                $late = 0;
                            }
                        } elseif (Carbon::now()->format('Y-m-d 10:30:00') < Carbon::now()) {
                            $late = 1;
                        } else {
                            $late = 0;
                        }
                        if ($existingApprovedLeave && $existingApprovedLeave->duration !== 'single') {
                            // DO NOT consider late in case of half day leaves (as per current system).
                            $late = 0;
                        }
                        $attendanceLogs = AttendanceLog::where('user_id', $userId)->latest('date')->first();
                        if ($attendanceLogs) {
                            $attendanceLogDate = Carbon::parse($attendanceLogs->date)->format('Y-m-d');
                            if ($todaysDate != $attendanceLogDate) {
                                if ($attendanceLogs->is_half == 1) {
                                    $attendanceLogs->is_late = 0;
                                }
                            }
                            $attendanceLogs->update();
                            $attendanceLogDate = Carbon::parse($attendanceLogs->date)->format('Y-m-d');
                        } else {
                            $attendanceLogDate = Carbon::now();
                        }
                        if (! $attendanceLogs) {
                            $attendanceLog = new AttendanceLog;
                            $attendanceLog->user_id = $userId;
                            $attendanceLog->date = Carbon::now();
                            $attendanceLog->total_duration = null;
                            $attendanceLog->is_late = $late;
                            if ($attendanceLog->save()) {
                                return response()->json(['success' => 'Clocked In Successfully.']);
                            } else {
                                return response()->json(['error' => 'An error occurred. Please try again.']);
                            }
                        } elseif ($attendanceLogDate != $todaysDate) {
                            $attendanceLog = new AttendanceLog;
                            $attendanceLog->user_id = $userId;
                            $attendanceLog->date = Carbon::now();
                            $attendanceLog->total_duration = null;
                            $attendanceLog->is_late = $late;
                            if ($attendanceLog->save()) {
                                return response()->json(['success' => 'Clocked In Successfully.']);
                            } else {
                                return response()->json(['error' => 'An error occurred. Please try again.']);
                            }
                        } else {
                            return response()->json(['success' => 'Clocked In Successfully.']);
                        }
                    } else {
                        return response()->json(['error' => 'An error occurred. Please try again.']);
                    }
                } else {
                    return response()->json(['error' => 'An error occurred. Please try again.']);
                }
            } else {
                $freeBird = AssignedBadge::where('employee_id', $employee->id)->where('badge_id', config('variable.free_bird_id'))->where('end_date', '>=', $todaysDate)->where('start_date', '<=', $todaysDate)->where('is_revoked', '0')->latest()->first();
                if ($freeBird) {
                    if (Carbon::now()->format('Y-m-d 11:30:00') < Carbon::now()) {
                        $late = 1;
                    } else {
                        $late = 0;
                    }
                } elseif (Carbon::now()->format('Y-m-d 10:30:00') < Carbon::now()) {
                    $late = 1;
                } else {
                    $late = 0;
                }
                if ($existingApprovedLeave && $existingApprovedLeave->duration !== 'single') {
                    // DO NOT consider late in case of half day leaves (as per current system).
                    $late = 0;
                }
                $attendance = new Attendance;
                $attendance->user_id = $userId;
                if ($request->ip() == config('variable.head_office_1_ip_address') || $request->ip() == config('variable.head_office_2_ip_address')) {
                    $attendance->working_from = 'Office';
                } else {
                    $attendance->working_from = 'Home';
                    $attendance->clock_in_location = $clockInLocation;
                }
                $attendance->clock_in_ip_address = $request->ip();
                $attendance->clock_in_time = Carbon::now();
                $attendance->clock_out_time = null;
                if ($attendance->save()) {
                    $attendanceLog = new AttendanceLog;
                    $attendanceLog->user_id = $userId;
                    $attendanceLog->date = Carbon::now();
                    $attendanceLog->total_duration = null;
                    $attendanceLog->is_late = $late;
                    if ($attendanceLog->save()) {
                        return response()->json(['success' => 'Clocked In Successfully.']);
                    } else {
                        return response()->json(['error' => 'An error occurred. Please try again.']);
                    }
                } else {
                    return response()->json(['error' => 'An error occurred. Please try again.']);
                }
            }
        } else {
            return response()->json(['error' => 'Unauthorized Access.']);
        }
    }

    /**
     * Corrects an attendance entry and updates the associated daily records.
     */
    public function update(Request $request)
    {
        if (auth()->user()->hasPermissionTo('attendance_update')) {
            $role = auth()->user()->roles->first()->name;
            if ($role == 'admin' || $role == 'hr') {
                $attendance = Attendance::where('id', $request->id)->first();
                $userId = $attendance->user_id;
            } else {
                $userId = auth()->user()->id;
                $attendance = Attendance::where('user_id', $userId)->latest()->first();
            }
            $clockOutLocation = '';
            $carbonNow = Carbon::now();
            /** @var Employee */
            $employee = Employee::where('user_id', $userId)->select(['id', 'user_id', 'is_wfh'])->first();
            $approvedAbsences = Leave::of($employee->id)->where('date', $carbonNow->toDateString())
                ->whereNotIn('leave_type_id', array_filter([PolicyLeaveType::WorkFromHome->id(), PolicyLeaveType::ExtraWorkingDay->id()]))
                ->approved()->get(['duration', 'quantity']);
            $existingApprovedLeave = $approvedAbsences->first();
            // Disallow clockout if approved leave exists and is not a half day leave
            // (if an employee forgot to clockout yesterday and is trying to clockout
            // today in office location despite a full day leave, they can do the same
            // the next day with no difference in outcome).
            if ($approvedAbsences->sum('quantity') >= 1) {
                return response()->json(['error' => 'You have an approved leave for today. In order to clock-out, the leave must be cancelled first.']);
            }
            if (is_null($attendance)) {
                return response()->json(['error' => 'An error occurred. Please try again.']);
            }
            // Delete Attendance if time duration is less then 15 minutes.
            if ((new Carbon($attendance->clock_in_time))->diffInMinutes($carbonNow, true) <= 15) {
                if ($attendance->delete()) {
                    $attendanceLog = AttendanceLog::where('user_id', $attendance->user_id)->whereDate('date', $attendance->created_at)->first();
                    if ($attendanceLog) {
                        if ($attendanceLog->total_duration == 0) {
                            $attendanceLog->delete();
                        }
                    }

                    return response()->json(['success' => $attendance]);
                }
            }
            $clockInDate = date('Y-m-d', strtotime($attendance->clock_in_time));
            $clockOutDate = $carbonNow->format('Y-m-d');
            if ($clockOutDate == $clockInDate) {
                $attendance->clock_out_time = Carbon::now();
                $old = 0;
            } elseif ($clockOutDate > $clockInDate) {
                $attendanceLog = AttendanceLog::where('user_id', $attendance->user_id)->whereDate('date', $attendance->created_at)->first();
                if ($attendance->clock_in_time > Carbon::parse($attendance->clock_in_time)->format('Y-m-d 23:29:59') && $attendance->clock_in_time <= Carbon::parse($attendance->clock_in_time)->format('Y-m-d 23:59:59')) {
                    $attendance->clock_out_time = Carbon::parse($attendance->clock_in_time)->format('Y-m-d 23:59:59');
                    $old = 1;
                    $attendanceLog->is_auto_clockout = 1;
                } elseif ($attendance->clock_in_time > Carbon::parse($attendance->clock_in_time)->format('Y-m-d 18:00:00') && $attendance->clock_in_time < Carbon::parse($attendance->clock_in_time)->format('Y-m-d 23:29:59')) {
                    $attendance->clock_out_time = Carbon::parse($attendance->clock_in_time)->addMinutes(30);
                    $old = 1;
                    $attendanceLog->is_auto_clockout = 1;
                } else {
                    $attendance->clock_out_time = Carbon::parse($attendance->clock_in_time)->format('Y-m-d 18:00:00');
                    $old = 1;
                    $attendanceLog->is_auto_clockout = 1;
                }
                $attendanceLog->update();
            } else {
                return response()->json(['error' => 'An error occurred. Please try again.']);
            }
            $attendance->clock_out_ip_address = $request->ip();
            // Store Clockout location
            $todaysDate = $carbonNow->format('Y-m-d');
            /** @var Leave|null */
            $todaysWfhOrEwd = Leave::where('employee_id', $employee->id)->where(function (Builder $query) {
                $query->whereNotIn('status', [0, 3]);
            })->whereDate('date', $carbonNow)->whereIn('leave_type_id', [PolicyLeaveType::WorkFromHome->id(), PolicyLeaveType::ExtraWorkingDay->id()])->first();
            if (($todaysWfhOrEwd && $todaysWfhOrEwd->is_sanctioned && $todaysWfhOrEwd->leavePolicyRule->geofencing_exempt) || $employee->is_wfh == 1) {
                $lat = $request->latitude;
                $long = $request->longitude;
                $response = Http::post('https://maps.googleapis.com/maps/api/geocode/json?latlng='.$lat.','.$long.'&sensor=true/false&key='.config('variable.geocode_key'));
                if ($response) {
                    $data = json_decode($response->body());
                    if (isset($data->results[0])) {
                        $clockOutLocation = $data->results[0]->formatted_address;
                    }
                }
            } elseif ($request->ip() == config('variable.head_office_1_ip_address')) {
                $clockOutLocation = config('variable.head_office_1_address');
            } elseif ($request->ip() == config('variable.head_office_2_ip_address')) {
                $clockOutLocation = config('variable.head_office_2_address');
            } elseif ($todaysWfhOrEwd && ! $todaysWfhOrEwd->is_sanctioned) {
                return response()->json(['error' => "Sorry! Your W.F.H./E.W.D. has not been sanctioned & you're not in Office or connected with Office WiFi."]);
            } else {
                return response()->json(['error' => "Sorry! You're not in the office or connected with office WiFi."]);
            }
            $attendance->clock_out_location = $clockOutLocation;
            if ($attendance->update()) {
                $attendanceLog = AttendanceLog::where('user_id', $userId)->latest('date')->first();
                $logDate = $attendanceLog->date;
                $attendanceLogDate = Carbon::parse($logDate)->format('Y-m-d');
                $todaysDate = Carbon::now()->format('Y-m-d');
                if ($attendanceLogDate == $todaysDate || $old == 1) {
                    $halfDayLeaveOfPreviousDay = Leave::where('employee_id', $employee->id)->where('date', $attendanceLogDate)->halfDay()->approved()->exists();
                    $attendances = Attendance::where('user_id', $userId)->whereDate('clock_in_time', $attendanceLogDate)->get();
                    $diff = 0;
                    foreach ($attendances as $item) {
                        $clockInTime = $item->clock_in_time;
                        $clockOutTime = $item->clock_out_time;
                        $startTime = strtotime($clockInTime);
                        // convert to timestring
                        $endTime = strtotime($clockOutTime);
                        // convert to timestring
                        $diff += $endTime - $startTime;
                    }
                    $attendanceLog->total_duration = $diff;
                    /** @var Leave|null */
                    $attendanceDateWfhOrEwd = Leave::where('employee_id', $employee->id)->where(function (Builder $query) {
                        $query->whereNotIn('status', [2, 3]);
                    })->whereDate('date', $attendanceLog->date)->whereIn('leave_type_id', [PolicyLeaveType::WorkFromHome->id(), PolicyLeaveType::ExtraWorkingDay->id()])->first();
                    if ($attendanceDateWfhOrEwd) {
                        $attendanceLog->is_half = 0;
                        // Set as absent for WFH/EWD leaves (to be updated later on leave approval/log reconciliation).
                    } elseif ($attendanceLog->total_duration >= 28800) {
                        $attendanceLog->is_half = 2;
                    } elseif ($attendanceLog->total_duration >= 14400 || $existingApprovedLeave && $existingApprovedLeave->duration !== 'single' || $halfDayLeaveOfPreviousDay && $old === 1) {
                        $attendanceLog->is_half = 1;
                    } else {
                        $attendanceLog->is_half = 0;
                    }
                    if ($attendanceLog->update()) {
                        return response()->json(['success' => $attendance]);
                    } else {
                        return response()->json(['error' => 'An error occurred. Please try again.']);
                    }
                } else {
                    return response()->json(['error' => 'An error occurred. Please try again.']);
                }
            } else {
                return response()->json(['error' => 'An error occurred. Please try again.']);
            }
        } else {
            return response()->json(['error' => 'Unauthorized Access.']);
        }
    }

    /**
     * Loads the employee's underlying attendance log for the selected date.
     */
    public function viewAttendanceLog()
    {
        if (auth()->user()->hasPermissionTo('attendance_log_read')) {
            $is_attendanceDiscrepancy = false;
            $threeMonthsBackDate = Carbon::now()->subMonthsNoOverflow(3);
            $mode = request()->routeIs('attendance.logsArchivedEmployees') ? 'archived' : 'active';
            $employees = $this->scopeEmployeeStatus(Employee::query(), $mode === 'archived')->orderBy('fname', 'asc')->get();
            $userId = auth()->user()->id;
            $working = null;
            $role = auth()->user()->roles->first()->name;
            $start = Carbon::now()->startOfMonth()->format('Y-m-d');
            $end = Carbon::now()->format('Y-m-d');
            if ($role == 'admin' || $role == 'hr') {
                $attendanceLogs = AttendanceLog::orderBy('date', 'desc')->whereDate('date', '>=', $start)->whereDate('date', '<=', $end)->whereHas('user.employee', function ($query) use ($mode) {
                    $this->scopeEmployeeStatus($query, $mode === 'archived');
                })->get();
                $timeLogDetails = Timelog::whereDate('date', '>=', $start)->whereDate('date', '<=', $end)->get()->groupBy('date', 'asc')->groupBy('user_id', 'asc');
            } else {
                $attendanceLogs = AttendanceLog::where('user_id', $userId)->where('date', '>', $threeMonthsBackDate)->orderBy('date', 'desc')->get();
                $timeLogDetails = '';
            }

            return compact('attendanceLogs', 'role', 'employees', 'working', 'timeLogDetails', 'is_attendanceDiscrepancy', 'mode');
        } else {
            return response()->json(['error' => 'Unauthorized Access.']);
        }
    }

    // filter flagged attendance discrepancy records
    /**
     * Finds attendance records that require review for a discrepancy.
     */
    public function attendanceDiscrepancy(Request $request)
    {
        $is_attendanceDiscrepancy = true;
        $role = auth()->user()->roles->first()->name;
        $mode = $request->mode === 'archived' ? 'archived' : 'active';
        $employees = $this->scopeEmployeeStatus(Employee::query(), $mode === 'archived')->orderBy('fname', 'desc')->get();
        if ($request->start_date != null) {
            $start = Carbon::parse($request->start_date);
        } else {
            $start = null;
        }
        if ($request->end_date != null) {
            $end = Carbon::parse($request->end_date);
        } else {
            $end = null;
        }
        $employeeId = $request->employee;
        if ($request->working != 'null') {
            $working = $request->working;
        } else {
            $working = null;
        }
        if ($start != null && $end != null && $employeeId != null && $working != null) {
            $attendanceLogs = AttendanceLog::where('user_id', $employeeId)->whereDate('date', '>=', $start)->whereDate('date', '<=', $end)->where('is_half', $working)->orderBy('date', 'desc')->get();
        } elseif ($start != null && $end != null && $working != null) {
            $attendanceLogs = AttendanceLog::whereDate('date', '>=', $start)->whereDate('date', '<=', $end)->where('is_half', $working)->orderBy('date', 'desc')->get();
        } elseif ($employeeId != null && $working != null) {
            $attendanceLogs = AttendanceLog::where('user_id', $employeeId)->where('is_half', $working)->orderBy('date', 'desc')->get();
        } elseif ($start != null && $end != null && $employeeId != null) {
            $attendanceLogs = AttendanceLog::where('user_id', $employeeId)->whereDate('date', '>=', $start)->whereDate('date', '<=', $end)->orderBy('date', 'desc')->get();
        } elseif ($start != null && $end != null) {
            $attendanceLogs = AttendanceLog::whereDate('date', '>=', $start)->whereDate('date', '<=', $end)->orderBy('date', 'desc')->get();
        } elseif ($employeeId != null) {
            $attendanceLogs = AttendanceLog::where('user_id', $employeeId)->orderBy('user_id', 'desc')->get();
        } else {
            $start = Carbon::now()->startOfMonth();
            $end = Carbon::now();
            $attendanceLogs = AttendanceLog::whereDate('date', '>=', $start)->whereDate('date', '<=', $end)->orderBy('date', 'desc')->get();
        }
        $attendanceLogs = $attendanceLogs->whereIn('user_id', $employees->pluck('user_id'));
        $start = Carbon::parse($start)->format('Y-m-d');
        $end = Carbon::parse($end)->format('Y-m-d');
        $timeLogDetails = Timelog::whereDate('date', '>=', $start)->whereDate('date', '<=', $end)->get()->groupBy('date', 'asc')->groupBy('user_id', 'asc');
        $flaggedRecords = [];
        foreach ($attendanceLogs as $attendanceLog) {
            $isFlag = false;
            $attendanceLogDate = date('Y-m-d', strtotime($attendanceLog->date));
            $timelogs = Timelog::where('user_id', $attendanceLog->user_id)->where('date', $attendanceLogDate)->get();
            if (count($timelogs) < 1 && $attendanceLog->is_half != '0') {
                // * Clockin but no timelogs.
                $attendanceLog->flag_type_three = true;
                $isFlag = true;
            } else {
                // Using 'total_duration' accessor from Timelog model.
                /** @var float */
                $totalTlDuration = $timelogs->sum->total_duration;
                if ($totalTlDuration < 21600 && $attendanceLog->is_half == '2') {
                    // * Full day, timelog duration below 6 hours.
                    $attendanceLog->flag_type_four = true;
                    $isFlag = true;
                } elseif ($totalTlDuration < 10800 && $attendanceLog->is_half == '1') {
                    // * Half day, timelog duration below 3 hours.
                    $attendanceLog->flag_type_five = true;
                    $isFlag = true;
                }
            }
            $userAttendanceRecords = $attendanceLog->attendances()->oldest('clock_in_time')->get()->groupBy('user_id');
            foreach ($userAttendanceRecords as $userId => $attendanceRecords) {
                $totalAttendanceRecordsForTheDay = count($attendanceRecords);
                $totalDifferenceOfDay = Carbon::parse($attendanceRecords[$totalAttendanceRecordsForTheDay - 1]->clock_out_time)->diffInSeconds(Carbon::parse($attendanceRecords[0]->clock_in_time), true);
                $totalBreakTime = $totalDifferenceOfDay - $attendanceLog->total_duration;
                if ($totalAttendanceRecordsForTheDay == 1 && $attendanceLog->total_duration < 30600) {
                    // * Single clock in of less than 8.5 hours.
                    $attendanceLog->flag_type_one = true;
                    $isFlag = true;
                }
                if ($totalAttendanceRecordsForTheDay != 1 && $totalBreakTime < 900) {
                    // * Total break time across multiple clock-ins not exceeding more than 15 minutes.
                    $attendanceLog->flag_type_two = true;
                    $isFlag = true;
                }
            }
            // Push only if flag has been set in any of the above conditions.
            // Ensures uniqueness of items & maintains all flags for a given
            // attendance log.
            if ($isFlag) {
                array_push($flaggedRecords, $attendanceLog);
            }
        }
        $attendanceLogs = $flaggedRecords;

        return compact('attendanceLogs', 'employees', 'start', 'end', 'employeeId', 'working', 'role', 'timeLogDetails', 'is_attendanceDiscrepancy', 'mode');
    }

    // change status Mark Absent, Half Day, Full Day, Late and not Late
    /**
     * Updates the review status of a flagged attendance record.
     */
    public function changeStatus(Request $request)
    {
        if (auth()->user()->hasPermissionTo('attendance_log_update')) {
            $attendanceLog = AttendanceLog::where('id', $request->id)->first();
            if (! $attendanceLog) {
                return sendResponse('', 'No record found, please check and retry.', 404);
            }
            $attendanceLog->is_half = $request->action_type == 1 ? $request->status : $attendanceLog->is_half;
            $attendanceLog->is_late = $request->action_type == 2 ? $request->status : ($request->status == 0 ? 0 : $attendanceLog->is_late);
            if ($attendanceLog->save()) {
                $attendanceLogRemaks = new AttendanceLogRemark;
                $attendanceLogRemaks->attendance_log_id = $attendanceLog->id;
                $attendanceLogRemaks->given_by = auth()->user()->id;
                $attendanceLogRemaks->is_half = $attendanceLog->is_half;
                $attendanceLogRemaks->is_late = $attendanceLog->is_late;
                $attendanceLogRemaks->ticket_no = $request->ticket_no ?? null;
                $attendanceLogRemaks->remarks = $request->remarks;
                if ($attendanceLogRemaks->save()) {
                    $data = ['id' => $attendanceLog->id, 'is_late' => $attendanceLog->is_late, 'is_half' => $attendanceLog->is_half, 'latest_remarks' => $request->remarks];

                    return sendResponse($data, 'Status changed successfully.', 200);
                }
            }
        } else {
            return sendResponse('', 'Unauthorized Access.', 403);
        }
    }

    /**
     * Returns attendance matching the supplied employee and date filters.
     */
    public function filterAttendance(Request $request)
    {
        $role = auth()->user()->roles->first()->name;
        $is_attendanceDiscrepancy = false;
        $mode = $request->mode === 'archived' ? 'archived' : 'active';
        $employees = $this->scopeEmployeeStatus(Employee::query(), $mode === 'archived')->orderBy('fname', 'desc')->get();
        if ($request->start_date != null) {
            $start = Carbon::parse($request->start_date);
        } else {
            $start = null;
        }
        if ($request->end_date != null) {
            $end = Carbon::parse($request->end_date);
        } else {
            $end = null;
        }
        $employeeId = $request->employee;
        if ($request->working != 'null') {
            $working = $request->working;
        } else {
            $working = null;
        }
        if ($start != null && $end != null && $employeeId != null && $working != null) {
            $attendanceLogs = AttendanceLog::where('user_id', $employeeId)->whereDate('date', '>=', $start)->whereDate('date', '<=', $end)->where('is_half', $working)->orderBy('date', 'desc')->get();
        } elseif ($start != null && $end != null && $working != null) {
            $attendanceLogs = AttendanceLog::whereDate('date', '>=', $start)->whereDate('date', '<=', $end)->where('is_half', $working)->orderBy('date', 'desc')->get();
        } elseif ($employeeId != null && $working != null) {
            $attendanceLogs = AttendanceLog::where('user_id', $employeeId)->where('is_half', $working)->orderBy('date', 'desc')->get();
        } elseif ($start != null && $end != null && $employeeId != null) {
            $attendanceLogs = AttendanceLog::where('user_id', $employeeId)->whereDate('date', '>=', $start)->whereDate('date', '<=', $end)->orderBy('date', 'desc')->get();
        } elseif ($start != null && $end != null) {
            $attendanceLogs = AttendanceLog::whereDate('date', '>=', $start)->whereDate('date', '<=', $end)->orderBy('date', 'desc')->get();
        } elseif ($employeeId != null) {
            $attendanceLogs = AttendanceLog::where('user_id', $employeeId)->orderBy('user_id', 'desc')->get();
        } else {
            $start = Carbon::now()->startOfMonth();
            $end = Carbon::now();
            $attendanceLogs = AttendanceLog::whereDate('date', '>=', $start)->whereDate('date', '<=', $end)->orderBy('date', 'desc')->get();
        }
        $start = Carbon::parse($start)->format('Y-m-d');
        $end = Carbon::parse($end)->format('Y-m-d');
        $timeLogDetails = Timelog::whereDate('date', '>=', $start)->whereDate('date', '<=', $end)->get()->groupBy('date', 'asc')->groupBy('user_id', 'asc');
        $attendanceLogs = $attendanceLogs->whereIn('user_id', $employees->pluck('user_id'));

        return compact('attendanceLogs', 'employees', 'start', 'end', 'employeeId', 'working', 'role', 'timeLogDetails', 'is_attendanceDiscrepancy', 'mode');
    }

    /**
     * Builds the daily attendance detail report.
     */
    public function attendanceDetails(Request $request)
    {
        $date = Carbon::parse($request->date);
        $attendances = Attendance::where('user_id', $request->userId)->whereDate('created_at', '=', $date)->get();

        return response()->json(['data' => $attendances]);
    }

    /**
     * Builds the attendance report from employee records in the requested date range.
     */
    public function report(Request $request)
    {
        if (auth()->user()->hasPermissionTo('attendance_report')) {
            $monthNames = [];
            $months = [];
            $years = [];
            for ($m = 1; $m <= 12; $m++) {
                $monthNames[] = date('F', mktime(0, 0, 0, $m, 1, date('Y')));
            }
            for ($i = 0; $i < 5; $i++) {
                $years[] = Carbon::now()->subYear($i)->format('Y');
            }
            $month = Carbon::now()->format('m');
            $selectedYear = Carbon::now()->format('Y');
            $employees = Employee::working()->get();
            $allDatas = [];
            foreach ($employees as $key => $employee) {
                $wfhLeaveCount = 0;
                $paidLeaveCount = 0;
                $casualLeaveCount = 0;
                $unsanctionedLeaves = 0;
                $totalClockedInDuration = 0;
                $totalLoggedDuration = 0;
                $paidLeaveCount = Leave::where('employee_id', $employee->id)->where('leave_type_id', PolicyLeaveType::Paid->id())->whereMonth('date', $month)->whereYear('date', $selectedYear)->count();
                $wfhLeaveCount = Leave::where('employee_id', $employee->id)->where('leave_type_id', PolicyLeaveType::WorkFromHome->id())->whereMonth('date', $month)->whereYear('date', $selectedYear)->count();
                $unsanctionedLeaves = Leave::where('employee_id', $employee->id)->where('leave_type_id', PolicyLeaveType::Unsanctioned->id())->whereMonth('date', $request->month)->whereYear('date', $request->year)->count();
                $allCasualLeaves = Leave::where('employee_id', $employee->id)->whereNotIn('leave_type_id', array_filter([PolicyLeaveType::WorkFromHome->id(), PolicyLeaveType::Paid->id()]))->whereMonth('date', $request->month)->whereYear('date', $request->year)->get();
                foreach ($allCasualLeaves as $casualLeave) {
                    if ($casualLeave->duration !== 'single') {
                        $casualLeaveCount += 0.5;
                    } else {
                        $casualLeaveCount += 1;
                    }
                }
                // Fetch Attendance Logs Worked Time
                $fullAttendanceLogs = AttendanceLog::where('user_id', $employee->user_id)->whereMonth('date', Carbon::now()->format('m'))->whereYear('date', Carbon::now()->format('Y'))->where('is_half', '2')->count();
                $halfAttendanceLogs = AttendanceLog::where('user_id', $employee->user_id)->whereMonth('date', Carbon::now()->format('m'))->whereYear('date', Carbon::now()->format('Y'))->where('is_half', '1')->count();
                $attendanceLogs = $fullAttendanceLogs + $halfAttendanceLogs / 2;
                $lates = AttendanceLog::where('user_id', $employee->user_id)->whereMonth('date', Carbon::now()->format('m'))->whereYear('date', Carbon::now()->format('Y'))->where('is_late', '1')->count();
                $timelogs = Timelog::where('user_id', $employee->user_id)->whereMonth('date', Carbon::now()->format('m'))->whereYear('date', Carbon::now()->format('Y'))->get();
                $attendances = AttendanceLog::where('user_id', $employee->user_id)->whereMonth('date', Carbon::now()->format('m'))->whereYear('date', Carbon::now()->format('Y'))->get();
                foreach ($attendances as $attendance) {
                    $totalClockedInDuration = $totalClockedInDuration + (int) $attendance->total_duration;
                }
                foreach ($timelogs as $timelog) {
                    $difference = (new Carbon($timelog->end_time))->diffInSeconds(new Carbon($timelog->start_time), true);
                    $totalLoggedDuration = $totalLoggedDuration + (int) $difference;
                }
                $allDatas[$key] = ['employee' => $employee, 'paid_leaves' => $paidLeaveCount, 'wfh_leaves' => $wfhLeaveCount, 'unsanctioned_leaves' => $unsanctionedLeaves, 'casual_leaves' => $casualLeaveCount, 'lates' => $lates, 'total_attendance' => $attendanceLogs, 'total_clocked_in_duration' => $totalClockedInDuration, 'total_logged_in_duration' => $totalLoggedDuration];
            }

            return compact('allDatas', 'monthNames', 'years', 'selectedYear', 'month');
        } else {
            return ApiPayload::result('error', 'Unauthorized Access.');
        }
    }

    /**
     * Applies attendance report filters to the employee and date selection.
     */
    public function filter(Request $request)
    {
        if (auth()->user()->hasPermissionTo('attendance_report')) {
            $is_attendanceDiscrepancy = false;
            $monthNames = [];
            $months = [];
            $years = [];
            for ($m = 1; $m <= 12; $m++) {
                $monthNames[] = date('F', mktime(0, 0, 0, $m, 1, date('Y')));
            }
            for ($i = 0; $i < 5; $i++) {
                $years[] = Carbon::now()->subYear($i)->format('Y');
            }
            $month = $request->month;
            $selectedYear = $request->year;
            $employees = Employee::working()->get();
            $allDatas = [];
            foreach ($employees as $key => $employee) {
                $wfhLeaveCount = 0;
                $paidLeaveCount = 0;
                $casualLeaveCount = 0;
                $unsanctionedLeaves = 0;
                $totalClockedInDuration = 0;
                $totalLoggedDuration = 0;
                $paidLeaveCount = Leave::where('employee_id', $employee->id)->where('leave_type_id', PolicyLeaveType::Paid->id())->whereMonth('date', $request->month)->whereYear('date', $request->year)->count();
                $wfhLeaveCount = Leave::where('employee_id', $employee->id)->where('leave_type_id', PolicyLeaveType::WorkFromHome->id())->whereMonth('date', $request->month)->whereYear('date', $request->year)->count();
                $unsanctionedLeaves = Leave::where('employee_id', $employee->id)->where('leave_type_id', PolicyLeaveType::Unsanctioned->id())->whereMonth('date', $request->month)->whereYear('date', $request->year)->count();
                $allCasualLeaves = Leave::where('employee_id', $employee->id)->where('leave_type_id', PolicyLeaveType::LeaveWithoutPay->id())->whereMonth('date', $request->month)->whereYear('date', $request->year)->get();
                foreach ($allCasualLeaves as $casualLeave) {
                    if ($casualLeave->duration !== 'single') {
                        $casualLeaveCount += 0.5;
                    } else {
                        $casualLeaveCount += 1;
                    }
                }
                // Fetch Attendance Logs Worked Time
                $fullAttendanceLogs = AttendanceLog::where('user_id', $employee->user_id)->whereMonth('date', $request->month)->whereYear('date', $request->year)->where('is_half', '2')->count();
                $halfAttendanceLogs = AttendanceLog::where('user_id', $employee->user_id)->whereMonth('date', $request->month)->whereYear('date', $request->year)->where('is_half', '1')->count();
                $attendanceLogs = $fullAttendanceLogs + $halfAttendanceLogs / 2;
                $lates = AttendanceLog::where('user_id', $employee->user_id)->whereMonth('date', $request->month)->whereYear('date', $request->year)->where('is_late', '1')->count();
                $timelogs = Timelog::where('user_id', $employee->user_id)->whereMonth('date', $request->month)->whereYear('date', $request->year)->get();
                $attendances = AttendanceLog::where('user_id', $employee->user_id)->whereMonth('date', $request->month)->whereYear('date', $request->year)->get();
                foreach ($attendances as $attendance) {
                    $totalClockedInDuration = $totalClockedInDuration + (int) $attendance->total_duration;
                }
                foreach ($timelogs as $timelog) {
                    $difference = (new Carbon($timelog->end_time))->diffInSeconds(new Carbon($timelog->start_time), true);
                    $totalLoggedDuration = $totalLoggedDuration + (int) $difference;
                }
                $allDatas[$key] = ['employee' => $employee, 'paid_leaves' => $paidLeaveCount, 'wfh_leaves' => $wfhLeaveCount, 'unsanctioned_leaves' => $unsanctionedLeaves, 'casual_leaves' => $casualLeaveCount, 'lates' => $lates, 'total_attendance' => $attendanceLogs, 'total_clocked_in_duration' => $totalClockedInDuration, 'total_logged_in_duration' => $totalLoggedDuration];
            }

            return compact('allDatas', 'monthNames', 'years', 'selectedYear', 'month', 'is_attendanceDiscrepancy');
        } else {
            return ApiPayload::result('error', 'Unauthorized Access.');
        }
    }

    /**
     * Filters the daily attendance details for the supplied criteria.
     */
    public function filterAttendanceDetails(Request $request)
    {
        $mode = $request->mode === 'archived' ? 'archived' : 'active';
        $startDate = $request->start_date;
        $endDate = $request->end_date;
        $employeeId = $request->employee;
        $attendances = Attendance::whereDate('created_at', '>=', $startDate)->whereDate('created_at', '<=', $endDate)->whereHas('user.employee', function ($query) use ($mode) {
            $this->scopeEmployeeStatus($query, $mode === 'archived');
        })->when($employeeId, function ($query) use ($employeeId) {
            $query->where('user_id', $employeeId);
        })->orderBy('created_at', 'desc')->get();
        $employees = $this->scopeEmployeeStatus(Employee::query(), $mode === 'archived')->orderBy('fname', 'asc')->get();

        return compact('attendances', 'startDate', 'endDate', 'employees', 'employeeId', 'mode');
    }

    // Reconcile Absent employees attendance logs
    /**
     * Reconciles an attendance log when the employee is treated as absent.
     */
    public function reconcileAbsentAttendanceLog(Request $request, ReconcileAbsentEmployees $reconcileAbsentEmployees)
    {
        if (auth()->user()->hasPermissionTo('attendance_log_update')) {
            $request->validate(['start_date' => 'required', 'end_date' => 'required|after_or_equal:start_date'], ['start_date.required' => 'Start date field is required', 'end_date.required' => 'End date field is required']);
            if ($request->start_date != null && $request->end_date != null) {
                $currentDate = Carbon::now();
                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
                if ($currentDate <= $startDate || $currentDate <= $endDate) {
                    return ApiPayload::result('error', 'You can not reconcile for current or future dates');
                }
                while ($startDate <= $endDate) {
                    $employees = $request->employee == null ? Employee::working()->orderBy('fname', 'asc')->get() : [Employee::where('user_id', $request->employee)->working()->first()];
                    // Exceuting ReconcileAbsentEmployees Action
                    $reconcileAbsentEmployees->execute($employees, $startDate);
                    $startDate = $startDate->addDay();
                }
            }

            return ApiPayload::result('message', 'Reconcilation done successfully.');
        } else {
            return ApiPayload::result('error', 'Unauthorized Access.');
        }
    }

    // Reconcile single attendance log
    /**
     * Keeps the attendance log aligned with the corrected attendance record.
     */
    public function reconcileAttendanceLog(Request $request)
    {
        if (auth()->user()->hasPermissionTo('attendance_log_update')) {
            $attendanceLog = AttendanceLog::where('id', $request->id)->first();
            if ($attendanceLog) {
                $name = null;
                $class = null;
                $leave = Leave::where('employee_id', $attendanceLog->user->employee->id)->whereDate('date', $attendanceLog->date)->where('status', '1')->first();
                if ($leave) {
                    if ($leave->leave_type_id == PolicyLeaveType::ExtraWorkingDay->id()) {
                        $isHalf = $leave->duration !== 'single' ? 1 : 2;
                    } elseif ($leave->leave_type_id == PolicyLeaveType::WorkFromHome->id()) {
                        $isHalf = 2;
                        // WFH can only be taken for whole days
                    } elseif ($leave->leave_type_id == PolicyLeaveType::LeaveWithoutPay->id() || $leave->leave_type_id == PolicyLeaveType::Unsanctioned->id()) {
                        $isHalf = $leave->duration !== 'single' ? 1 : 0;
                    } else {
                        $isHalf = 0;
                        // Paid/Discretionary leave, can only be taken for full days so absent.
                    }
                    $attendanceLog->is_half = $isHalf;
                    $attendanceLog->leave_type = $leave->leave_type_id;
                    $attendanceLog->update();
                    [$name, $class] = $this->getLeaveName($attendanceLog->leave_type);
                }

                return sendResponse(['name' => $name, 'class' => $class, 'is_half' => $attendanceLog->is_half, 'is_late' => $attendanceLog->is_late], 'Attendance log reconciled successfully.', 200);
            } else {
                return sendResponse('', 'No attendance record found.', 404);
            }
        } else {
            return sendResponse('', 'Unauthorized Access.', 403);
        }
    }

    /**
     * Resolves the leave-type name used in the attendance view.
     */
    private function getLeaveName($leaveTypeId)
    {
        if ($leaveTypeId == PolicyLeaveType::Unsanctioned->id()) {
            [$name, $class] = ['Unsanctioned', 'danger'];
        } elseif ($leaveTypeId == PolicyLeaveType::Paid->id()) {
            [$name, $class] = ['Paid', 'warning'];
        } elseif ($leaveTypeId == PolicyLeaveType::DiscretionaryHoliday->id()) {
            [$name, $class] = ['Paid (D)', 'warning'];
        } elseif ($leaveTypeId == PolicyLeaveType::LeaveWithoutPay->id()) {
            [$name, $class] = ['LWP', 'warning'];
        } elseif ($leaveTypeId == PolicyLeaveType::WorkFromHome->id()) {
            [$name, $class] = ['WFH', 'info'];
        } elseif ($leaveTypeId == PolicyLeaveType::ExtraWorkingDay->id()) {
            [$name, $class] = ['EWD', 'warning'];
        } else {
            [$name, $class] = [null, null];
        }

        return [$name, $class];
    }

    // Helps to display attendance log remarks history
    /**
     * Returns the recorded remarks for the selected attendance log.
     */
    public function attendanceLogRemarksHistory(Request $request)
    {
        if (auth()->user()->hasPermissionTo('attendance_log_update')) {
            $attendanceLogRemarks = AttendanceLogRemark::with('User')->where('attendance_log_id', $request->id)->orderBy('created_at', 'DESC')->get();
            if ($attendanceLogRemarks) {
                return sendResponse($attendanceLogRemarks, 'Attendance log remarks history retrieve successfully.', 200);
            } else {
                return sendResponse('', 'No record found.', 404);
            }
        } else {
            return sendResponse('', 'Unauthorized Access.', 403);
        }
    }
}
