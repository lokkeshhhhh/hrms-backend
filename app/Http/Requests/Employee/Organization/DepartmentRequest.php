<?php

namespace App\Http\Requests\Employee\Organization;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class DepartmentRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($code = $this->input('code'))) {
            $this->merge(['code' => strtoupper(trim($code))]);
        }
    }

    public function rules(): array
    {
        $id = $this->route('department')?->getKey();

        return [
            'name' => ['required', 'string', 'max:191', Rule::unique('departments')->withoutTrashed()->ignore($id)],
            'code' => ['required', 'string', 'max:191', Rule::unique('departments')->withoutTrashed()->ignore($id)],
        ];
    }
}
