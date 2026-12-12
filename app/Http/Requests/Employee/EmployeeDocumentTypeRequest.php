<?php

namespace App\Http\Requests\Employee;

use App\Models\EmployeeDocumentType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeDocumentTypeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $name = Rule::unique('employee_document_types', 'name');
        if ($this->route('employeeDocumentType') instanceof EmployeeDocumentType) {
            $name->ignore($this->route('employeeDocumentType'));
        }

        return [
            'name' => ['required', 'string', 'max:191', $name],
            'description' => 'nullable|string|max:5000',
            'is_physically_receivable' => 'sometimes|boolean',
        ];
    }

    public function messages()
    {
        return [
            'name.required' => 'Name field is required',
            'name.unique' => 'Name already taken',
        ];
    }
}
