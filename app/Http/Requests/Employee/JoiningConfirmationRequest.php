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
        $activeType = Rule::exists('employee_document_types', 'id')->where('status', 1)->whereNull('deleted_at');

        return [
            'id' => ['required', 'integer', Rule::exists('employees', 'id')->whereNull('deleted_at')],
            'email' => ['required', 'email', 'max:191'],
            'mail_subject' => ['required', 'string', 'max:191'],
            'body' => ['required', 'string', 'max:20000'],
            'document_fields' => ['sometimes', 'array', 'list', 'max:50'],
            'document_fields.*' => ['required', 'integer', 'distinct', (clone $activeType)->whereNot('id', (int) config('variable.other_employee_document_type_id'))],
            'other_document_fields' => ['sometimes', 'array', 'list', 'max:20'],
            'other_document_fields.*' => ['required', 'string', 'max:191', 'distinct'],
            'document_requests' => 'sometimes|array|list|max:50',
            'document_requests.*' => 'required|array:employee_document_type_id,document_field,due_date,remarks',
            'document_requests.*.employee_document_type_id' => ['required', 'integer', $activeType],
            'document_requests.*.document_field' => [
                'nullable', 'string', 'max:191',
                'required_if:document_requests.*.employee_document_type_id,'.config('variable.other_employee_document_type_id'),
            ],
            'document_requests.*.due_date' => 'nullable|date_format:Y-m-d',
            'document_requests.*.remarks' => 'nullable|string|max:2000',
        ];
    }
}
