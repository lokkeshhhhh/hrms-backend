<?php

namespace App\Http\Requests\Employee;

use Illuminate\Foundation\Http\FormRequest;

final class EmployeePincodeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'pincode' => 'required|digits:6',
        ];
    }
}
