<?php

namespace App\Http\Requests\Employee;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class EmployeeDirectoryRequest extends FormRequest
{
    public function rules(): array
    {
        return ['group' => ['sometimes', 'required', Rule::in(['all', 'active', 'onboarding', 'exiting', 'archived'])]];
    }
}
