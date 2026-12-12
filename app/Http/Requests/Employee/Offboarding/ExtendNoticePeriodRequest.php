<?php

namespace App\Http\Requests\Employee\Offboarding;

use Illuminate\Foundation\Http\FormRequest;

final class ExtendNoticePeriodRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'deboarding_date' => 'required|date',
            'fnf_date' => 'nullable|date',
        ];
    }
}
