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
            'id' => 'required|uuid',
            'status' => ['required', Rule::enum(ReferenceStatus::class)],
        ];
    }
}
