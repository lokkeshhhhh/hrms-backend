<?php

namespace App\Http\Requests\Employee\Offboarding;

use App\Models\EmployeeDocumentType;
use App\Services\Employee\DocumentUploadPolicy;
use Illuminate\Foundation\Http\FormRequest;

final class FinishOffboardingRequest extends FormRequest
{
    public function rules(): array
    {
        $rules = ['id' => 'required|integer|min:1'];
        $fields = array_filter(array_keys($this->allFiles()), fn ($key) => $key !== 'document_metadata' && str_contains($key, '_'));
        if ($fields === []) {
            return $rules + ['document_metadata' => 'prohibited'];
        }

        $type = EmployeeDocumentType::active()->find((int) config('variable.other_employee_document_type_id'));
        $rules['document_metadata'] = 'sometimes|array:'.implode(',', $fields);
        foreach ($fields as $field) {
            $key = str_replace('.', '\\.', $field);
            $metadata = 'document_metadata.'.$key;
            $rules += $type
                ? DocumentUploadPolicy::rules($type, $key, $metadata, hasIssueDate: $this->filled($metadata.'.issue_date'))
                : [$key => 'required|file'];
        }

        return $rules;
    }
}
