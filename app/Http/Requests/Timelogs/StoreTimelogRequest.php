<?php

namespace App\Http\Requests\Timelogs;

use Illuminate\Foundation\Http\FormRequest;

final class StoreTimelogRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->input('type') === 'null') {
            $this->merge(['type' => null]);
        }
    }

    public function rules(): array
    {
        return [
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'date' => ['nullable', 'integer', 'in:0,1,2'],
            'memo' => ['required', 'string'],
            'task_id' => ['nullable', 'integer', 'exists:tasks,id'],
            'sub_task_id' => ['nullable', 'integer', 'exists:task_employees,id'],
            'meeting_type' => ['nullable', 'string', 'max:191'],
            'type' => ['nullable', 'integer', 'in:1,2'],
        ];
    }
}
