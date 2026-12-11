<?php

namespace App\Http\Requests\Employee;

use Illuminate\Foundation\Http\FormRequest;

final class JoiningConfirmationRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        foreach (['document_fields', 'other_document_fields'] as $field) {
            $value = $this->input($field);
            if (is_string($value) && is_array($decoded = json_decode($value, true))) {
                $this->merge([$field => $decoded]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'id' => ['required', 'integer', 'exists:employees,id'],
            'email' => ['required', 'email', 'max:191'],
            'mail_subject' => ['required', 'string', 'max:191'],
            'body' => ['required', 'string', 'max:20000'],
            'document_fields' => ['sometimes', 'array', 'max:50'],
            'document_fields.*' => ['required', 'integer', 'distinct', 'exists:employee_document_types,id'],
            'other_document_fields' => ['sometimes', 'array', 'max:20'],
            'other_document_fields.*' => ['required', 'string', 'max:191', 'distinct'],
        ];
    }
}
