<?php

namespace App\Http\Requests;

use App\Models\ScheduledInterview;
use App\Models\SkillResponse;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SkillResponseRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected ?bool $interviewerToFillAdditionalInputs;

    public function prepareForValidation(): void
    {
        $this->interviewerToFillAdditionalInputs = ScheduledInterview::where('id', $this->interview_id)->value('can_fill_additional_input');

        if ($this->status === 'rejected') {
            $this->merge([
                'must_have_skills' => null,
                'good_to_have_skills' => null,
                'interpersonal_skills' => null,
                'salary_justification' => null,
                'justified_salary' => null,
                'demanded_salary' => null,
                'skill_level' => null,
                'attitude' => null,
                'communication_level' => null,
                'eligible_designation' => null,
            ]);
        }

        if (! $this->interviewerToFillAdditionalInputs) {
            $this->merge([
                'salary_justification' => null,
                'justified_salary' => null,
                'demanded_salary' => null,
                'eligible_designation' => null,
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'interview_id' => 'required|exists:scheduled_interviews,id',
            'status' => 'required|in:on hold,rejected,shortlisted',
            'eligible_designation' => [
                'nullable',
                Rule::requiredIf($this->interviewerToFillAdditionalInputs && $this->status === 'shortlisted'),
                Rule::exists('designations', 'id')->withoutTrashed(),
            ],
            'reason_id' => 'nullable|required_if:status,rejected|exists:dropdowns,id',
            'salary_justification' => [
                'nullable',
                'in:justified,unjustified',
                Rule::requiredIf($this->interviewerToFillAdditionalInputs && in_array($this->status, ['on hold', 'shortlisted'])),
            ],
            'justified_salary' => [
                'nullable',
                'min:0',
                Rule::requiredIf($this->interviewerToFillAdditionalInputs && ($this->status !== 'rejected') && ($this->salary_justification === 'unjustified')),
            ],
            'demanded_salary' => [
                'nullable',
                'min:0',
                Rule::requiredIf($this->interviewerToFillAdditionalInputs && ($this->status !== 'rejected') && ($this->salary_justification === 'justified')),
            ],
            'skill_level' => [
                'nullable',
                Rule::requiredIf($this->status !== 'rejected'),
                Rule::in(array_keys(SkillResponse::$skillLevels)),
            ],
            'attitude' => ['nullable', Rule::requiredIf($this->status !== 'rejected'), 'string', 'max:191'],
            'communication_level' => ['nullable', Rule::requiredIf($this->status !== 'rejected'), 'in:1,2,3'],
            'must_have_skills' => ['nullable', Rule::requiredIf($this->status !== 'rejected'), 'array'],
            'must_have_skills.*' => [
                Rule::exists('skills', 'id')->where('type', 1)->where('status', 1),
            ],
            'good_to_have_skills' => 'nullable|array',
            'good_to_have_skills.*' => [
                Rule::exists('skills', 'id')->where('type', 2)->where('status', 1),
            ],
            'interpersonal_skills' => ['nullable', Rule::requiredIf($this->status !== 'rejected'), 'array'],
            'interpersonal_skills.*' => [
                Rule::exists('interpersonal_skills', 'id')->where('status', 1),
            ],
            'experience' => 'required|string',
            'remarks' => 'nullable|string',
            'beginner_count' => 'nullable|integer|min:0',
            'intermediate_count' => 'nullable|integer|min:0',
            'advanced_count' => 'nullable|integer|min:0',
            'project_links' => 'nullable|string',
        ];
    }
}
