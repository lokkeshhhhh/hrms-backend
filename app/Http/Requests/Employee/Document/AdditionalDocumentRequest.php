<?php

namespace App\Http\Requests\Employee\Document;

use App\Models\EmployeeDocumentType;
use App\Services\Employee\DocumentUploadPolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class AdditionalDocumentRequest extends FormRequest
{
    public function rules(): array
    {
        $rules = [
            'id' => 'required|integer|min:1',
            'employee_document_type_id' => ['required', 'integer', Rule::exists('employee_document_types', 'id')->where('status', 1)->whereNull('deleted_at')],
            'document_field' => ['nullable', 'string', 'max:191', 'required_if:employee_document_type_id,'.config('variable.other_employee_document_type_id')],
            'remarks' => 'required|string|max:2000',
        ];

        $id = filter_var($this->input('employee_document_type_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $type = $id === false ? null : EmployeeDocumentType::active()->find($id);

        return $type ? $rules + DocumentUploadPolicy::rules($type, hasIssueDate: $this->filled('metadata.issue_date')) : $rules;
    }
}
