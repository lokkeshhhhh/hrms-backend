<?php

namespace App\Http\Requests\Employee;

use Illuminate\Foundation\Http\FormRequest;

final class SalaryDetailRequest extends FormRequest
{
    public function rules(): array
    {
        return ['ctc' => 'present|nullable|numeric|min:0|max:9999999999.99'];
    }
}
