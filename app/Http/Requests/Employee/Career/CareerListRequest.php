<?php

namespace App\Http\Requests\Employee\Career;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CareerListRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'scope' => ['sometimes', 'required', Rule::in(['all', 'mine'])],
            'employee_id' => ['sometimes', 'required', 'integer', 'min:1'],
        ];
    }
}
