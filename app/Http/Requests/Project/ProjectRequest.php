<?php

namespace App\Http\Requests\Project;

use Illuminate\Foundation\Http\FormRequest;

final class ProjectRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:191'],
            'description' => ['nullable', 'string'],
            'company_id' => ['nullable', 'integer', 'exists:companies,id'],
            'start_date' => ['nullable', 'date'],
            'deadline' => ['nullable', 'date', 'after_or_equal:start_date'],
            'domain' => ['nullable', 'integer'],
            'lead' => ['nullable', 'integer', 'exists:users,id'],
            'estimated_cost' => ['nullable', 'numeric', 'min:0'],
            'buffer_time_duration' => ['nullable', 'numeric', 'min:0'],
            'buffer_time_type' => ['nullable', 'string', 'max:100'],
            'review_day' => ['nullable', 'in:monday,tuesday,wednesday,thursday,friday,saturday,sunday'],
            'mf_1' => ['nullable', 'numeric'],
            'mf_2' => ['nullable', 'numeric'],
            'employees' => ['sometimes', 'array'],
            'employees.*' => ['required', 'integer', 'distinct', 'exists:employees,id'],
            'managers' => ['sometimes', 'array'],
            'managers.*' => ['required', 'integer', 'distinct', 'exists:users,id'],
            'sub_managers' => ['sometimes', 'array'],
            'sub_managers.*' => ['required', 'integer', 'distinct', 'exists:users,id'],
        ];
    }
}
