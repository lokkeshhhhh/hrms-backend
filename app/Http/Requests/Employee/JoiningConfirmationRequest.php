<?php

namespace App\Http\Requests\Employee;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'id' => ['required', 'integer', Rule::exists('employees', 'id')->whereNull('deleted_at')],
            'email' => ['required', 'email', 'max:191'],
            'mail_subject' => ['required', 'string', 'max:191'],
            'body' => ['required', 'string', 'max:20000'],
            'document_fields' => ['sometimes', 'array', 'list', 'max:50'],
            'document_fields.*' => ['required', 'integer', 'distinct', Rule::exists('employee_document_types', 'id')->where('status', 1)->whereNot('id', (int) config('variable.other_employee_document_type_id'))],
            'other_document_fields' => ['sometimes', 'array', 'list', 'max:20'],
            'other_document_fields.*' => ['required', 'string', 'max:191', 'distinct'],
        ];
    }
}
