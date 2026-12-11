<?php

namespace App\Exports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class SalaryExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithTitle
{
    public function __construct($salaries)
    {
        $this->salaries = $salaries;
    }

    /**
     * @return Collection
     */
    public function collection()
    {
        $salaries = $this->salaries;

        return $salaries;
    }

    public function headings(): array
    {
        return [
            'ID',
            'Name',
            'Type',
            'Designation',
            'Salary Date',
            'Monthly CTC',
            'Gross Salary',
            'Basic Salary',
            'HRA',
            'Special Allowance',
            'CC Allowance',
            'PF-S',
            'PF-E',
            'ESI-S',
            'ESI-E',
            'CNPS',
            'SF',
            'Statutory Bonus',
            'Gratuity',
            'Incentives',
            'Expenses',
            'Other Amount',
            'Leave Deduction',
            'Retention',
            'TDS',
            'Total Amount (Net Salary)',
            'Remarks',
            'Paid Date',
        ];
    }

    public function title(): string
    {
        return 'Salary Report';
    }

    public function map($salaries): array
    {
        $employeeID = 'N/A';
        $employeeName = 'N/A';
        $paidDate = 'N/A';
        $salaryDate = 'N/A';
        $type = 'N/A';
        $designation = 'N/A';
        $totalAmount = '0';
        $retentionAmount = '0';

        if ($salaries->paid_date) {
            $paidDate = Carbon::parse($salaries->paid_date)->format('d-m-Y');
        }
        if ($salaries->salary_date) {
            $salaryDate = Carbon::parse($salaries->salary_date)->format('d-m-Y');
        }
        if ($salaries->employee && $salaries->employee->role_id == config('variable.intern_role_id')) {
            $type = 'Intern';
        } else {
            $type = 'Employee';
        }
        if ($salaries->employee && $salaries->employee->designation_id) {
            $designation = $salaries->employee->designation->name;
        }
        if ($salaries->employee) {
            $employeeName = $salaries->employee->fullName;
            $employeeID = $salaries->employee->employee_id;
        }
        if ($salaries->monthly_deduction) {
            $retentionAmount = $salaries->monthly_deduction;
        }
        if ($salaries->total_salary) {
            $totalAmount = $salaries->total_salary;
        }

        $grossSalary = ($salaries->basic_salary ?? 0)
                     + ($salaries->hra ?? 0)
                     + ($salaries->special_allowance ?? 0)
                     + ($salaries->cc_allowance ?? 0);

        return [
            $employeeID,
            $employeeName,
            $type,
            $designation,
            $salaryDate,
            $salaries->fixed_salary ?? '0',
            $grossSalary,
            $salaries->basic_salary ?? '0',
            $salaries->hra ?? '0',
            $salaries->special_allowance ?? '0',
            $salaries->cc_allowance ?? '0',
            $salaries->pf_one ?? '0',
            $salaries->pf_two ?? '0',
            $salaries->esi_employee ?? '0',
            $salaries->esi_employer ?? '0',
            $salaries->cnps ?? '0',
            $salaries->statutory_fees ?? '0',
            $salaries->bonus ?? '0',
            $salaries->gratuity ?? '0',
            $salaries->incentives ?? '0',
            $salaries->expense_amount ?? '0',
            $salaries->other_amount ?? '0',
            $salaries->leave_deduction ?? '0',
            $retentionAmount,
            $salaries->tds ?? '0',
            $totalAmount,
            $salaries->remarks ?? '',
            $paidDate,
        ];
    }
}
