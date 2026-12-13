<?php

namespace App\Http\Requests\Employee;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class OrganizationOptionsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'id' => ['required', 'integer', Rule::exists('departments', 'id')->withoutTrashed()],
            'resource' => ['sometimes', 'required', Rule::in(['sub-departments', 'designations'])],
            'include_inactive' => ['sometimes', 'boolean'],
        ];
    }
}
