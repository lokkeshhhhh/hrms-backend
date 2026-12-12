<?php

namespace App\Http\Requests\Employee\Reference;

use App\Enums\Employee\ReferenceStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class VerifyReferenceRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'id' => 'required|integer|min:1',
            'status' => ['required', Rule::enum(ReferenceStatus::class)],
        ];
    }
}
