<?php

namespace App\Http\Requests\Employee\Offboarding;

use Illuminate\Foundation\Http\FormRequest;

final class FinishOffboardingRequest extends FormRequest
{
    public function rules(): array
    {
        $rules = ['id' => 'required|integer|min:1'];
        foreach ($this->allFiles() as $key => $file) {
            if (str_contains($key, '_')) {
                $rules[str_replace('.', '\\.', $key)] = 'required|file|mimes:pdf|max:2048';
            }
        }

        return $rules;
    }
}
