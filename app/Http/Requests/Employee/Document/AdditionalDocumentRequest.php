<?php

namespace App\Http\Requests\Employee\Document;

use Illuminate\Foundation\Http\FormRequest;

final class AdditionalDocumentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'id' => 'required|integer|min:1',
            'employee_document_type_id' => 'required|integer|exists:employee_document_types,id',
            'document' => 'required|file|mimes:pdf|max:2048',
            'document_field' => ['nullable', 'string', 'max:191', 'required_if:employee_document_type_id,'.config('variable.other_employee_document_type_id')],
            'remarks' => 'required|string|max:2000',
        ];
    }
}
