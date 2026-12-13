<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => strtolower(trim($this->email))]);
        }
    }

    public function rules(): array
    {
        $creating = $this->routeIs('user.store');
        $email = Rule::unique('users', 'email');
        if (! $creating) {
            $email->ignore((int) $this->route('user'));
        }

        return [
            'name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'email', 'max:191', $email],
            'password' => [$creating ? 'required' : 'nullable', 'string', 'max:72', 'confirmed', Password::defaults()],
            'role' => [$creating ? 'required' : 'sometimes', 'string', Rule::exists('roles', 'name')->withoutTrashed()->where('guard_name', 'web')],
        ];
    }
}
