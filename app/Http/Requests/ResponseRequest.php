<?php

namespace App\Http\Requests;

use App\Models\Responses;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ResponseRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'name' => 'required|string|max:191',
            'email' => [
                'required',
                'string',
                'email',
                'max:191',
                Rule::unique('responses', 'email')->where(function ($query) {
                    $query->whereDate('created_at', '>=', now()->subMonthsNoOverflow(3));
                })->ignore($this->route('id')),
            ],
            'phone' => [
                'required',
                'digits:10',
                Rule::unique('responses', 'phone')->where(function ($query) {
                    $query->whereDate('created_at', '>=', now()->subMonthsNoOverflow(3));
                })->ignore($this->route('id')),
            ],
            'linked_in_url' => 'nullable|url',
            'department_id' => [
                'required',
                Rule::exists('departments', 'id')->withoutTrashed()->where(function ($query) {
                    $query->where('status', 1);
                }),
            ],
            'sub_department_id' => [
                'nullable',
                Rule::exists('sub_departments', 'id')->withoutTrashed()->where(function ($query) {
                    $query->where('status', 1)->where('department_id', $this->department_id);
                }),
            ],
            'designation_id' => [
                'nullable',
                Rule::exists('designations', 'id')->withoutTrashed()->where(function ($query) {
                    $query->where('status', 1)->where('department_id', $this->department_id);
                }),
            ],
            'job_vacancy_id' => 'nullable|exists:job_vacancies,id',
            'employment_type' => ['required', Rule::in(array_keys(Responses::$employmentTypes))],
            'skills' => 'required|array',
            'skills.*' => [
                Rule::exists('skills', 'id')->where(function ($query) {
                    $query->where('status', 1)->where('department', $this->department_id);
                }),
            ],
            'jd_match' => 'nullable|in:1,2,3,4,5,6,7,8,9',
            'status_id' => [
                'required',
                Rule::exists('dropdowns', 'id')->where(function ($query) {
                    $query->where('key', 'response_status')->where('status', 1);
                }),
            ],
            'source_id' => [
                'required',
                Rule::exists('dropdowns', 'id')->where(function ($query) {
                    $query->where('key', 'response_source')->where('status', 1);
                }),
            ],
            'portal_name_id' => [
                'nullable',
                'required_if:source_id,'.config('variable.job_portal_response_source_id'),
                Rule::exists('dropdowns', 'id')->where(function ($query) {
                    $query->where('key', 'portal_name')->where('status', 1);
                }),
            ],
            'special_remarks_id' => [
                'nullable',
                Rule::exists('dropdowns', 'id')->where(function ($query) {
                    $query->where('key', 'special_remarks')->where('status', 1);
                }),
            ],
            'other_remarks' => 'nullable|string|max:191',
            'additional_comment' => 'nullable|string|max:1000',
            'highest_qualification' => 'nullable|string|max:191',
            'graduation_year' => 'nullable|digits:4',
            'portfolio_links' => 'nullable|array',
            'portfolio_links.*' => 'url|max:191',
        ];
    }

    public function messages()
    {
        return [
            'name.required' => 'Please enter name',
            'email.required' => 'Please enter email',
            'email.email' => 'Please enter correct email',
            'phone.required' => 'Please enter phone number',
            // 'current_in_hand.required' => 'Please enter current in hand salary',
            // 'expected_in_hand.required' => 'Please enter expected in hand salary',
            'type.required' => 'Please select type',
            'skills.required' => 'Please select skills',
            'applied_for.required' => 'Please select applied for',
            'source.required' => 'Please select source',
            'status.required' => 'Please select status',
            'portfolio_links.*.url' => 'Please enter a valid URL for the portfolio link.',
            'email.unique' => 'A response with this email already exists within the last 3 months.',
            'phone.unique' => 'A response with this phone number already exists within the last 3 months.',
            'linked_in_url.url' => 'Please enter a valid LinkedIn URL.',
            'graduation_year.digits' => 'Please enter a valid 4 digit graduation year.',
        ];
    }
}
