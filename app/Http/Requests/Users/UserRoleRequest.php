<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UserRoleRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'id' => ['required', 'integer', Rule::exists('users', 'id')->whereNull('deleted_at')],
            'role' => ['required', 'string', Rule::exists('roles', 'name')->withoutTrashed()->where('guard_name', 'web')],
        ];
    }
}
