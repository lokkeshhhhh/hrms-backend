<?php

namespace App\Http\Requests\Employee\Letter;

use App\Enums\Employee\ExitType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class RelievingLetterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'id' => 'required|integer|min:1',
            'type' => ['required', Rule::enum(ExitType::class)],
        ];
    }
}
