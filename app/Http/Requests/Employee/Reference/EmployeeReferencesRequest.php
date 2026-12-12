<?php

namespace App\Http\Requests\Employee\Reference;

use Illuminate\Foundation\Http\FormRequest;

final class EmployeeReferencesRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'employee_id' => 'required|integer|min:1',
        ];
    }
}
