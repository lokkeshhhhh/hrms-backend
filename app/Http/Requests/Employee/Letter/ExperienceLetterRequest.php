<?php

namespace App\Http\Requests\Employee\Letter;

use Illuminate\Foundation\Http\FormRequest;

final class ExperienceLetterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'id' => 'required|integer|min:1',
            'type' => 'required|string|max:191',
        ];
    }
}
