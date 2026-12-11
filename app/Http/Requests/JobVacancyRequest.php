<?php

namespace App\Http\Requests;

use App\Models\JobVacancy;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JobVacancyRequest extends FormRequest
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
            'is_critical' => $this->has('is_critical') ? 1 : 0,
            'types' => $this->has('types') ? array_map('intval', $this->types) : [],
            'job_id' => $this->has('job_id') ? ((int) $this->job_id) : null,
            'engagement' => $this->has('engagement') ? ((int) $this->engagement) : null,
            'vacancy' => $this->has('vacancy') ? ((int) $this->vacancy) : null,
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
            'job_id' => 'required|exists:jobs,id',
            'types' => 'required|array',
            'types.*' => [
                Rule::in(array_keys(JobVacancy::$types)),
            ],
            'location' => 'nullable|string|max:191',
            'engagement' => [
                'required',
                Rule::exists('dropdowns', 'id')->where(function ($query) {
                    $query->where('key', 'job_engagement_type')->where('status', 1);
                }),
            ],
            'vacancy' => 'required|numeric|integer|min:0',
            'min_ctc' => 'required|numeric|min:0',
            'max_ctc' => 'required|numeric|min:0|gte:min_ctc',
            'deadline' => 'required|date_format:Y-m-d',
        ];
    }
}
