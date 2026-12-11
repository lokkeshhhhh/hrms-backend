<?php

namespace App\Http\Requests;

use App\Enums\InterviewType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ScheduledInterviewRequest extends FormRequest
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
            'employee_id' => 'required|exists:employees,id',
            'interview_type' => [
                'required',
                Rule::enum(InterviewType::class),
            ],
            'type' => 'required|in:online,offline',
            'date' => 'required|date',
            'time' => 'required',
            'round' => 'required|in:1,2,3,4,5',
            'link' => 'nullable|required_if:meeting_type,online|string|url|max:191',
        ];

        if ($this->routeIs('schedule.interview.store')) {
            $rules['id'] = 'required|exists:responses,id';
        }
        if ($this->routeIs('schedule.interview.update')) {
            $rules['id'] = 'required|exists:scheduled_interviews,id';
            $rules['job_response_id'] = 'required|exists:responses,id';
        }

        return $rules;
    }
}
