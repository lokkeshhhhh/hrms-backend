<?php

// * Use "./vendor/bin/pint app/Services/SalaryReportingService.php" for formatting. Always format before committing.

namespace App\Services;

use App\Exports\AnnualRetentionExport;
use App\Exports\AnnualSalaryExport;
use App\Models\Salary;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Response;
use Maatwebsite\Excel\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SalaryReportingService
{
    private array $endOfMonthDates;

    private Carbon $finCycleStart;

    private Carbon $finCycleEnd;

    /**
     * Generates and downloads an annual retention report for the specified year.
     *
     * This method calculates salary deductions for employees over the given financial year,
     * aggregates the data by month and employee, and exports it as an Excel file.
     *
     * @param  int  $year  The financial year start for the report (e.g., 2024).
     * @return Response|BinaryFileResponse The generated Excel file download response.
     */
    public function generateRetentionReport(int $year)
    {
        $this->setDates($year);

        $salaries = $this->getCollectionForAnnualRetentionReport();

        $recordsData = $this->getSalaryRecordsForExport($salaries, 'monthly_deduction');

        $fileName = 'Annual_Retention_Report_'.$this->finCycleStart->format('Y').'-'.$this->finCycleEnd->format('y').'.xlsx';

        return (new AnnualRetentionExport($recordsData, $this->endOfMonthDates))->download($fileName, Excel::XLSX);
    }

    /**
     * Generates and downloads an annual salary report for the specified year.
     *
     * This method calculates salary (except pending) for employees over the given financial year,
     * aggregates the data by month and employee, and exports it as an Excel file.
     *
     * @param  int  $year  The financial year start for the report (e.g., 2024).
     * @return Response|BinaryFileResponse The generated Excel file download response.
     */
    public function generateSalaryReport(int $year)
    {
        $this->setDates($year);

        $salaries = $this->getCollectionForAnnualSalaryReport();

        $recordsData = $this->getSalaryRecordsForExport($salaries, 'total_salary');

        $fileName = 'Annual_Salary_Report_'.$this->finCycleStart->format('Y').'-'.$this->finCycleEnd->format('y').'.xlsx';

        return (new AnnualSalaryExport($recordsData, $this->endOfMonthDates))->download($fileName, Excel::XLSX);
    }

    /**
     * Compares two records by their first element for sorting.
     *
     * @param  array  $a  First record (array with a name at index 0).
     * @param  array  $b  Second record (array with a name at index 0).
     * @return int Comparison result: negative if $a[0] < $b[0],
     *             zero if they are equal, positive if $a[0] > $b[0].
     */
    private function compareNames(array $a, array $b)
    {
        return strcmp($a[0], $b[0]);
    }

    /**
     * Sets the $endOfMonthDates to an array of formatted end-of-month dates within a specified date range.
     *
     * This method generates a list of dates representing the end of each month between
     * the provided start and end dates. Each date is formatted as 'd/m/Y'.
     *
     * @param  Carbon  $startDate  The start date of the period. This is the beginning of the range from which end-of-month dates will be calculated.
     * @param  Carbon  $endDate  The end date of the period. This is the end of the range up to which end-of-month dates will be calculated.
     */
    private function setEndOfMonthsBetween(Carbon $startDate, Carbon $endDate)
    {
        $finCyclePeriod = CarbonPeriod::create($startDate, '1 month', $endDate);

        $this->endOfMonthDates = array_map(function (Carbon $carbon) {
            return $carbon->endOfMonth()->format('d/m/Y');
        }, iterator_to_array($finCyclePeriod));
    }

    /**
     * Builds the calendar dates used for the salary reporting year.
     */
    private function setDates(int $year)
    {
        $this->finCycleStart = Carbon::parse($year.'-04-01');
        $this->finCycleEnd = (clone $this->finCycleStart)->addYearNoOverflow()->subDay()->endOfDay();

        $this->setEndOfMonthsBetween($this->finCycleStart, $this->finCycleEnd);
    }

    /**
     * Extracts month indices from an array of formatted date strings.
     *
     * This method takes an array of date strings formatted as 'd/m/Y' and returns
     * an array of integers representing the month part of each date. The month part
     * is extracted from the string using a substring operation. The string is cast
     * to an integer to ensure that the result is a numeric month index.
     *
     * @param  string[]  $dates  An array of date strings formatted as 'd/m/Y'. Each string represents a specific date.
     * @return int[] An array of integers, where each integer represents the month part extracted from the corresponding date string.
     */
    private function extractMonthIndicesFromDates(array $dates)
    {
        return array_map(function (string $date) {
            return (int) substr($date, 3, 2);
        }, $dates);
    }

    /**
     * Assembles annual salary report rows by employee and month.
     *
     * @return Collection
     */
    private function getCollectionForAnnualSalaryReport()
    {
        return Salary::where('status', '!=', '0')
            ->where(function (Builder $query) {
                $query->whereBetween('salary_date', [$this->finCycleStart, $this->finCycleEnd]);
            })
            ->select(['id', 'status', 'employee_id', 'salary_date', 'total_salary', 'monthly_deduction'])
            ->with('employee:id,fname,mname,lname')
            ->oldest()
            ->get();
    }

    /**
     * Assembles annual retention report rows by employee and month.
     *
     * @return Collection
     */
    private function getCollectionForAnnualRetentionReport()
    {
        return Salary::where('status', '!=', '0')
            ->where('monthly_deduction', '!=', '0')
            ->whereBetween('salary_date', [$this->finCycleStart, $this->finCycleEnd])
            ->select(['id', 'status', 'employee_id', 'salary_date', 'monthly_deduction'])
            ->with('employee:id,fname,mname,lname')
            ->oldest()
            ->get();
    }

    /**
     * Loads salary and employee records for the export date range.
     */
    private function getSalaryRecordsForExport(Collection $salaries, string $columnToSum)
    {
        $monthIndices = $this->extractMonthIndicesFromDates($this->endOfMonthDates);

        $salariesGroupedByEmployees = $salaries
            ->groupBy(function (Salary $salary) {
                return $salary->employee ? $salary->employee->fullName : $salary->employee_id;
            })
            ->map(function ($salaries) {
                return $salaries->groupBy(function (Salary $salary) {
                    return Carbon::parse($salary->salary_date)->month;
                });
            })
            ->all();

        $recordsData = [];
        foreach ($salariesGroupedByEmployees as $employeeName => $salariesGroupedByMonth) {
            $employeeWiseGrandTotal = 0;
            $employeeData = [$employeeName];
            foreach ($monthIndices as $key => $month) {
                $salaryCollection = $salariesGroupedByMonth->get($month);
                if (! is_null($salaryCollection)) {
                    $totalMonthlyAmount = $salaryCollection->sum($columnToSum);
                    if ($columnToSum === 'total_salary') {
                        // * While calculating for Annual Salary Report, include the monthly deduction amount as well (as discussed on 04th Oct, 2024)
                        $totalMonthlyAmount += $salaryCollection->sum('monthly_deduction');
                    }
                    $employeeWiseGrandTotal += $totalMonthlyAmount;
                    array_push($employeeData, $totalMonthlyAmount);
                } else {
                    array_push($employeeData, 0);
                }
            }
            array_push($employeeData, $employeeWiseGrandTotal);
            array_push($recordsData, $employeeData);
        }
        usort($recordsData, [$this, 'compareNames']);

        $monthWiseGrandTotal = ['Grand Total'];
        for ($i = 1; $i <= 13; $i += 1) {
            $total = 0;
            foreach ($recordsData as $key => $dataArr) {
                $total += $dataArr[$i];
            }
            array_push($monthWiseGrandTotal, $total);
        }
        array_push($recordsData, $monthWiseGrandTotal);

        return $recordsData;
    }
}
