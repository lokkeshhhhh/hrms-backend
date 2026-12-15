<?php

// Use this function to send response

use App\Enums\Leaves\PolicyLeaveType;
use App\Models\Holiday;
use App\Models\Leave;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

if (! function_exists('getTotalWorkingDaysOfMonth')) {
    /**
     * Counts weekdays in the supplied salary period for payroll calculations.
     */
    function getTotalWorkingDaysOfMonth($month, $year, Carbon|false $salaryStartDate, Carbon|false $salaryEndDate)
    {
        // Function returns days count of month except Sat & Sun
        // Period of days between salary start & end.
        $salaryPeriod = CarbonPeriod::create($salaryStartDate, $salaryEndDate);

        $weekends = 0;
        foreach ($salaryPeriod as $key => $date) {
            if ($date->isSaturday() === true || $date->isSunday()) {
                $weekends += 1;
            }
        }

        $totalDays = $salaryPeriod->count();
        $totalWorkingDays = $totalDays - $weekends;

        return $totalWorkingDays;

        // $dateDay = Carbon::createFromFormat('Y-m-d', $year . '-' . $month . '-01');
        // $totalDays = $dateDay->daysInMonth;
        // $saturdays = [];
        // $sundays = [];
        // foreach (range(1, $totalDays) as $day) {
        //   $date = Carbon::createFromDate($year, $month, $day);
        //   if ($date->isSaturday() === true) {
        //     $saturdays[] = ($date->day);
        //   } elseif ($date->isSunday() === true) {
        //     $sundays[] = ($date->day);
        //   }
        //   $weekends = count($saturdays) + count($sundays);
        // }

        // return $totalWorkingDays = $totalDays - $weekends;
    }
}

if (! function_exists('getPaidHolidaysOfMonth')) {
    /**
     * Finds the paid, non-discretionary holidays in the selected salary period.
     */
    function getPaidHolidaysOfMonth($month, $year, Carbon|false $salaryStartDate, Carbon|false $salaryEndDate)
    {
        // $allHolidays = Holiday::whereMonth('date', $month)->whereYear('date', $year)->where('is_discretionary', 0)->get();
        $allHolidays = Holiday::whereBetween('date', [$salaryStartDate, $salaryEndDate])->where('is_discretionary', 0)->forEmployee()->get();
        $all = $allHolidays->count();
        $working = 0;
        foreach ($allHolidays as $holiday) {
            $day = Carbon::parse($holiday->date)->format('l');
            if ($day != 'Sunday' && $day != 'Saturday') {
                $working += 1;
            }
        }

        return ['all' => $all, 'working' => $working];
    }
}

if (! function_exists('getMonthlyRetentionAmount')) {
    /**
     * Calculates the employee's monthly retention amount from their salary under the payroll threshold rules.
     */
    function getMonthlyRetentionAmount($basicSalary, $retentionTillDate, $isPromoted)
    {
        $employeeMonthlySalary = ($basicSalary / 12);

        if ($employeeMonthlySalary > 10000) {
            $remainingRetention = $employeeMonthlySalary - $retentionTillDate;
            $expectedMonthlyDeduction = ($employeeMonthlySalary / 100) * 10;

            if ($remainingRetention >= $expectedMonthlyDeduction) {
                if (! $isPromoted) {
                    return $expectedMonthlyDeduction;
                } else {
                    return $remainingRetention <= 10000 ? $remainingRetention : $remainingRetention / 2;
                }
            } else {
                $monthlyDeduction = $remainingRetention;
            }
        }

        return 0;
    }
}

if (! function_exists('getExtraWorkingDay')) {
    /**
     * Finds extra working days eligible for the employee's salary calculation during the period.
     */
    function getExtraWorkingDay($employee, $month, $year, Carbon|false $salaryStartDate, Carbon|false $salaryEndDate)
    {
        // TODO:: EWD handling needs to be changed, equivalent paid leaves (if casual leaves present in the cycle then they will be adjusted) should be credited instead of payouts.
        if ($employee) {
            $employeeMonthlySalary = ($employee->basic_salary / 12);

            // $extraWorkingRequests = Leave::where('employee_id', $employee->id)->where('leave_type_id', PolicyLeaveType::ExtraWorkingDay->id())->whereMonth('date', $month)->whereYear('date', $year)->where('status', '1')->get();

            $extraWorkingRequests = Leave::where('employee_id', $employee->id)
                ->where('leave_type_id', PolicyLeaveType::ExtraWorkingDay->id())
                ->whereBetween('date', [$salaryStartDate, $salaryEndDate])
                ->where('status', '1')
                ->where(fn ($query) => $query->whereRelation('leavePolicyRule', 'extra_working_compensation', 'monetary')
                    ->orWhereRelation('leavePolicyRule', 'extra_working_compensation', null))
                ->get();

            $salaryPeriod = CarbonPeriod::create($salaryStartDate, $salaryEndDate);

            // $daysInMonth = Carbon::parse($month . '/01/' . $year)->daysInMonth;
            $daysInMonth = $salaryPeriod->count();

            $amount = 0;
            $days = 0;
            foreach ($extraWorkingRequests as $workingRequest) {
                $quantity = (float) $workingRequest->quantity;
                $amount += ($employeeMonthlySalary / $daysInMonth) * $quantity;
                $days += $quantity;
            }
            $amount = round($amount, 2);
            $remarks = $days.' Days Extra Working';

            return ['amount' => $amount, 'remarks' => $remarks];
        }

        return 0;
    }
}
