<?php

namespace App\Http\Requests\Employee;

use Illuminate\Foundation\Http\FormRequest;

final class EmployeeProfilePhotoRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'id' => 'sometimes|required|integer|min:1',
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ];
    }
}
