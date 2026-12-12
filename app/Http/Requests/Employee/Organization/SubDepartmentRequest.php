<?php

namespace App\Http\Requests\Employee\Organization;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SubDepartmentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:191', Rule::unique('sub_departments')->ignore($this->route('subDepartment')?->getKey())],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
        ];
    }
}
