<?php

namespace App\Http\Requests\Employee;

final class SalaryDetailRequest extends EmployeeDetailsRequest
{
    public function rules(): array
    {
        return ['ctc' => 'present|nullable|numeric|decimal:0,2|min:0|max:9999999999.99'];
    }
}
