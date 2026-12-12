<?php

namespace App\Http\Requests\Employee;

use App\Enums\Employee\EmployeeDocumentCategory;
use App\Models\EmployeeDocumentType;
use App\Services\Employee\DocumentUploadPolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeDocumentTypeRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => ucwords($this->input('name'))]);
        }
    }

    public function rules(): array
    {
        $name = Rule::unique('employee_document_types', 'name');
        $code = Rule::unique('employee_document_types', 'code');
        if ($this->route('employeeDocumentType') instanceof EmployeeDocumentType) {
            $name->ignore($this->route('employeeDocumentType'));
            $code->ignore($this->route('employeeDocumentType'));
        }

        return [
            'name' => ['required', 'string', 'max:191', $name],
            'code' => ['sometimes', 'required', 'string', 'max:100', 'regex:/^[a-z0-9]+(?:[-_][a-z0-9]+)*$/D', $code],
            'description' => 'nullable|string|max:5000',
            'category' => ['sometimes', 'required', Rule::enum(EmployeeDocumentCategory::class)],
            'instructions' => 'sometimes|nullable|string|max:5000',
            'is_physically_receivable' => 'sometimes|boolean',
            'is_mandatory' => 'sometimes|boolean',
            'is_physically_required' => 'sometimes|boolean',
            'requires_verification' => 'sometimes|boolean',
            'requires_document_number' => 'sometimes|boolean',
            'requires_issue_date' => 'sometimes|boolean',
            'requires_expiry_date' => 'sometimes|boolean',
            'requires_issuing_authority' => 'sometimes|boolean',
            'allowed_file_types' => 'sometimes|required|array|list|min:1|max:12',
            'allowed_file_types.*' => ['required', 'string', 'distinct', Rule::in(DocumentUploadPolicy::FILE_TYPES)],
            'max_file_size_kb' => 'sometimes|required|integer|min:1|max:2147483647',
            'is_sensitive' => 'sometimes|boolean',
            'sort_order' => 'sometimes|required|integer|min:0|max:2147483647',
        ];
    }
}
