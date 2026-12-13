<?php

namespace App\Http\Requests\Employee\Offboarding;

final class ExtendNoticePeriodRequest extends EmployeeDetailsRequest
{
    protected function prepareForValidation(): void
    {
        $this->normalizeLastWorkingDate();
        parent::prepareForValidation();
    }

    public function rules(): array
    {
        return [
            'last_working_date' => 'required|date',
            'fnf_date' => 'nullable|date',
        ];
    }
}
