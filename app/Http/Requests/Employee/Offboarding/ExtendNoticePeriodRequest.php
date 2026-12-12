<?php

namespace App\Http\Requests\Employee\Offboarding;

final class ExtendNoticePeriodRequest extends EmployeeDetailsRequest
{
    public function rules(): array
    {
        return [
            'deboarding_date' => 'required|date',
            'fnf_date' => 'nullable|date',
        ];
    }
}
