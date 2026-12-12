<?php

namespace App\Http\Requests\Employee\Offboarding;

use Illuminate\Foundation\Http\FormRequest;

final class RevokeResignationRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'employee_id' => 'required|integer|min:1',
        ];
    }
}
