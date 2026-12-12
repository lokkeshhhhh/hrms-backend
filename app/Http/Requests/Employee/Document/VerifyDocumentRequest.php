<?php

namespace App\Http\Requests\Employee\Document;

use App\Enums\Employee\DocumentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class VerifyDocumentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'id' => 'required|integer|min:1',
            'submission_id' => 'sometimes|integer|min:1',
            'status' => ['required', Rule::enum(DocumentStatus::class)->only([DocumentStatus::Rejected, DocumentStatus::Verified])],
            'remarks' => 'required_if:status,0|nullable|string|max:2000',
        ];
    }
}
