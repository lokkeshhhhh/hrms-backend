<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SkillRequest extends FormRequest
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
        $rules = [
            'department' => [
                'required',
                Rule::exists('departments', 'id')->withoutTrashed()->where(function ($query) {
                    $query->where('status', 1);
                }),
            ],
            'type' => 'required|in:1,2',
            'sub_department' => [
                'nullable',
                Rule::exists('sub_departments', 'id')->withoutTrashed()->where(function ($query) {
                    $query->where('status', 1)->where('department_id', $this->department);
                }),
            ],
            'image' => 'nullable|file|mimes:jpeg,jpg,png|max:2048',
        ];
        if ($this->routeIs('skill.store')) {
            $rules['name'] = 'required|array';
            $rules['name.*'] = [
                'max:191',
                Rule::unique('skills', 'name')->ignore($this->id)->where(function ($query) {
                    $query->where('department', $this->department);
                }),
            ];
        } else {
            $rules['name'] = [
                'required',
                'max:191',
                Rule::unique('skills', 'name')->ignore($this->id)->where(function ($query) {
                    $query->where('department', $this->department);
                }),
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Name is required.',
            'name.*' => 'Skill with the given name and department already exists.',
            'department.required' => 'Department is required.',
            'department.exists' => 'Invalid department.',
            'sub_department.exists' => 'Invalid sub-department.',
            'type.required' => 'Skill type is required.',
            'type.in' => 'Invalid type selection.',
        ];
    }
}
