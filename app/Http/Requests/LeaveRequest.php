<?php

namespace App\Http\Requests;

use App\Enums\Leaves\LeaveDuration;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LeaveRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        foreach (['date', 'start', 'end'] as $name) {
            $value = $this->input($name);
            if (is_string($value) && preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/D', $value, $date)
                && checkdate((int) $date[2], (int) $date[1], (int) $date[3])) {
                $this->merge([$name => CarbonImmutable::createFromFormat('!d/m/Y', $value)->toDateString()]);
            }
        }
        if ($this->input('duration') === 'multiple') {
            $this->merge(['duration' => 'single']);
        }
        if ($this->input('duration') === 'half') {
            $this->merge(['duration' => 'first_half']);
        }
        if ($key = $this->header('Idempotency-Key')) {
            $this->merge(['submission_uuid' => $key]);
        }
    }

    public function rules(): array
    {
        $edit = in_array($this->method(), ['PATCH', 'PUT'], true);

        return [
            'employee' => [$edit ? 'prohibited' : 'sometimes', 'integer', 'exists:employees,id'],
            'type' => [$edit ? 'sometimes' : 'required', 'integer', 'exists:leave_types,id'],
            'date' => ['date_format:Y-m-d', 'prohibits:start,end,dates', $edit ? 'sometimes' : 'required_without_all:start,dates'],
            'start' => [$edit ? 'prohibited' : 'required_with:end', 'date_format:Y-m-d', 'prohibits:date,dates'],
            'end' => [$edit ? 'prohibited' : 'required_with:start', 'date_format:Y-m-d', 'after_or_equal:start'],
            'dates' => [$edit ? 'prohibited' : 'sometimes', 'array', 'list', 'between:1,366', 'prohibits:date,start,end'],
            'dates.*' => ['required', 'date_format:Y-m-d', 'distinct'],
            'duration' => ['sometimes', Rule::enum(LeaveDuration::class)],
            'memo' => ['nullable', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
            'submission_uuid' => [$edit ? 'prohibited' : 'sometimes', 'uuid'],
            'override_reason' => ['nullable', 'string', 'max:2000'],
            'is_emergency' => ['prohibited'],
        ];
    }
}
