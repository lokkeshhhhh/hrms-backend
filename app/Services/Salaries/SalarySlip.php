<?php

namespace App\Services\Salaries;

use App\Models\Employee;
use App\Models\Salary;

final class SalarySlip
{
    /**
     * Builds salary slip data with earnings, deductions, totals, and loss-of-pay days.
     */
    public static function data(Employee $employee, Salary $salary): array
    {
        $earnings = [
            ['label' => 'Basic', 'amount' => $salary->basic_salary],
            ['label' => 'HRA', 'amount' => $salary->hra],
            ['label' => 'Communication & Conveyance Allowances', 'amount' => $salary->cc_allowance],
            ['label' => 'Special Allowance', 'amount' => $salary->special_allowance],
            ['label' => 'Gratuity', 'amount' => $salary->gratuity],
            ['label' => 'Variable', 'amount' => $salary->bonus],
            ['label' => 'Others', 'amount' => max(0, (float) $salary->other_amount) + (float) $salary->expense_amount],
        ];
        $amounts = [
            'Retention' => $salary->monthly_deduction,
            'Leaves' => $salary->leave_deduction,
            'PF' => $salary->pf_one,
            'ESI' => $salary->esi_employee,
            'TDS' => $salary->tds,
            'CNPS' => $salary->cnps,
            'Others' => max(0, -(float) $salary->other_amount),
        ];
        $deductions = [];
        foreach ($amounts as $label => $amount) {
            if ($amount > 0) {
                $deductions[] = ['label' => $label, 'amount' => $amount];
            }
        }

        $lopDays = $salary->unsanction_leave * 0.5 + ($salary->late_count ?? 0) + ($salary->casual_leave ?? 0);
        $grossEarnings = $salary->basic_salary + $salary->hra + $salary->cc_allowance + $salary->special_allowance
            + $salary->gratuity + $salary->other_amount + $salary->expense_amount + $salary->bonus;
        $grossDeductions = $salary->monthly_deduction + $salary->leave_deduction + $salary->tds + $salary->cnps
            + $salary->pf_one + $salary->esi_employee;

        return compact('employee', 'salary', 'earnings', 'deductions', 'lopDays', 'grossEarnings', 'grossDeductions');
    }
}
