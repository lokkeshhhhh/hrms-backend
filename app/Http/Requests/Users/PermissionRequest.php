<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class PermissionRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->name)) {
            $this->merge(['name' => strtolower(trim($this->name))]);
        }
    }

    public function rules(): array
    {
        $name = Rule::unique('permissions', 'name')->where('guard_name', 'web');
        if ($this->route('id') !== null) {
            $name->ignore((int) $this->route('id'));
        }

        return [
            'name' => ['required', 'string', 'max:191', 'regex:/^[a-z0-9][a-z0-9_.-]*$/D', $name],
            'guard_name' => ['sometimes', Rule::in(['web'])],
            'module' => ['required', Rule::in(array_diff(array_keys(config('hrms-permissions')), ['roles']))],
            'label' => ['required', 'string', 'max:191'],
            'description' => ['required', 'string', 'max:1000'],
            'role' => ['sometimes', 'array'],
            'role.*' => ['string', 'distinct', Rule::exists('roles', 'name')->where('guard_name', 'web')],
        ];
    }
}
