<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class RoleRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->name)) {
            $this->merge(['name' => strtolower(trim($this->name))]);
        }
    }

    public function rules(): array
    {
        $roleName = Rule::unique('roles', 'name')->where('guard_name', 'web');
        if ($this->route('id') !== null) {
            $roleName->ignore((int) $this->route('id'));
        }

        return [
            'name' => ['required', 'string', 'max:191', 'regex:/^[a-z0-9][a-z0-9_-]*$/D', $roleName],
            'guard_name' => ['sometimes', Rule::in(['web'])],
            'permission' => ['sometimes', 'array'],
            'permission.*' => ['required', 'integer', 'distinct', Rule::exists('permissions', 'id')->withoutTrashed()->where('guard_name', 'web')],
        ];
    }
}
