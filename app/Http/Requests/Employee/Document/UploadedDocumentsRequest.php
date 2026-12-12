<?php

namespace App\Http\Requests\Employee\Document;

use Illuminate\Foundation\Http\FormRequest;

final class UploadedDocumentsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'employee_id' => 'nullable|integer|min:1',
        ];
    }
}
