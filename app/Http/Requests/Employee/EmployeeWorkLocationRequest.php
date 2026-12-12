<?php

namespace App\Http\Requests\Employee;

use Illuminate\Foundation\Http\FormRequest;

final class EmployeeWorkLocationRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'id' => 'required|integer|min:1',
            'status' => 'required|boolean',
        ];
    }
}
