<?php

namespace App\Http\Requests\Employee\Document;

use Illuminate\Foundation\Http\FormRequest;

final class DocumentRecordRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'id' => 'required|integer|min:1',
            'submission_id' => 'sometimes|integer|min:1',
        ];
    }
}
