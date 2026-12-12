<?php

namespace App\Http\Requests\Employee;

use Illuminate\Foundation\Http\FormRequest;

final class EmployeeEmailAddressRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'dob' => 'required|date|before:today',
            'fname' => 'required|string|max:191',
            'lname' => 'required|string|max:191',
        ];
    }
}
