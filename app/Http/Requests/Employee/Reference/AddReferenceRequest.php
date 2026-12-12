<?php

namespace App\Http\Requests\Employee\Reference;

use Illuminate\Foundation\Http\FormRequest;

final class AddReferenceRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:191',
            'email' => 'required|email|max:191',
            'organization' => 'required|string|max:191',
            'designation' => 'required|string|max:191',
            'phone' => 'nullable|regex:/^[0-9+() .-]{1,30}$/',
            'country_code' => 'nullable|regex:/^\+?[0-9]{1,5}$/',
        ];
    }
}
