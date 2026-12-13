<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JobRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function prepareForValidation(): void
    {
        $this->merge([
            'department_id' => $this->has('department_id') ? intval($this->department_id) : null,
            'sub_department_id' => $this->has('sub_department_id') ? intval($this->sub_department_id) : null,
            'designation_id' => $this->has('designation_id') ? intval($this->designation_id) : null,
            // 'must_have_skills' => $this->has('must_have_skills') ? array_map('intval', $this->must_have_skills) : null,
            // 'good_to_have_skills' => $this->has('good_to_have_skills') ? array_map('intval', $this->good_to_have_skills) : null,
            'interpersonal_skills' => $this->has('interpersonal_skills') ? array_map('intval', $this->interpersonal_skills) : null,
            'min_experience' => $this->has('min_experience') ? intval($this->min_experience) : null,
            'max_experience' => $this->has('max_experience') ? intval($this->max_experience) : null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'department_id' => [
                'required',
                Rule::exists('departments', 'id')->withoutTrashed()->where(function ($query) {
                    $query->where('status', 1);
                }),
            ],
            'sub_department_id' => [
                'nullable',
                Rule::exists('sub_departments', 'id')->withoutTrashed()->where(function ($query) {
                    $query->where('department_id', $this->department_id)->where('status', 1);
                }),
            ],
            'designation_id' => [
                'nullable',
                'required_without:title',
                Rule::exists('designations', 'id')->withoutTrashed()->where(function ($query) {
                    $query->where('department_id', $this->department_id)->where('status', 1);
                }),
            ],
            'title' => [
                'required_without:designation_id',
                'max:191',
            ],
            'must_have_skills' => 'required|array',
            'interpersonal_skills' => 'required|array',
            'min_experience' => 'required|numeric|min:0|lt:max_experience',
            'max_experience' => 'required|numeric|max:50|gt:min_experience',
        ];
    }

    public function messages(): array
    {
        return [
            'department_id.required' => 'Department field is required',
            'department_id.exists' => 'Invalid department selected',
            'sub_department_id.exists' => 'Invalid sub-department',
            'designation_id.required_without' => 'Designation is required when title is not present',
            'title.required_without' => 'Title is required when designation is not present',
            'title.max' => 'Title can be maximum of 191 characters',
            'min_experience.lt' => 'Minimum experience must be less than maximum experience',
            'max_experience.lt' => 'Maximum experience must be more than minimum experience',
        ];
    }
}
