<?php

namespace App\Http\Requests\Employee\Organization;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SubDepartmentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'code' => 'sometimes|nullable|string|regex:/^[A-Z0-9]{1,24}$/iD',
            'name' => ['required', 'string', 'max:191', Rule::unique('sub_departments')->withoutTrashed()->ignore($this->route('subDepartment')?->getKey())],
            'department_id' => ['required', 'integer', Rule::exists('departments', 'id')->withoutTrashed()],
        ];
    }
}
