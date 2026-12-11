<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SalaryRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'employee_id' => 'required|numeric',
            'month' => 'required|numeric|min:1|max:12',
            'year' => 'required|numeric',
            'working_days' => 'required|numeric|min:0|max:31',
            'paid_holidays' => 'required|numeric|min:0',
            'paid_leaves' => 'required|numeric|min:0',
            'casual_leave' => 'required|numeric|min:0',
            'unsanctioned_leaves' => 'required|numeric|min:0',
            'monthly_deduction' => 'numeric',
            'late_count' => 'required|numeric|min:0',
            'cnps' => 'nullable|numeric|min:0',
            'incentives' => 'numeric|min:0',
            'expense_amount' => 'numeric',
            'other_amount' => 'numeric',
            // 'remarks' => '', // Assuming remarks can be nullable
            'is_old' => 'required|boolean',
        ];
    }
}
