<?php

namespace App\Http\Requests\Employee\Organization;

use Illuminate\Foundation\Http\FormRequest;

final class OrganizationStatusRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'id' => ['required', 'integer', 'min:1'],
            'status' => ['required', 'boolean'],
        ];
    }
}
