<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LeaveRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        foreach (['date', 'start', 'end'] as $name) {
            $value = $this->input($name);
            if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) {
                $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);
                if ($date && $date->format('Y-m-d') === $value) {
                    $this->merge([$name => $date->format('d/m/Y')]);
                }
            }
        }
    }

    public function rules(): array
    {
        $adminOrHr = $this->user()->hasAnyRole(['admin', 'hr']);
        $canUseAdminTypes = $this->user()->can('leave_type.admin_only');
        $type = Rule::exists('leave_types', 'id')->where('status', 1);
        if (! $canUseAdminTypes) {
            $type->where('is_admin_only', 0);
        }
        $discretionary = (int) $this->input('type') > 0 && (int) $this->input('type') === (int) config('variable.discretionary_holiday_leave_type_id');

        return [
            'employee' => [$adminOrHr ? 'required' : 'prohibited', 'integer', 'exists:employees,id'],
            'type' => ['required', 'integer', $type],
            'duration' => [$discretionary ? 'nullable' : 'required', 'string', 'max:191'],
            'memo' => ['required', 'string'],
            'attachment' => ['nullable', 'file', 'max:10240'],
            'start' => ['nullable', 'required_with:end', 'date_format:d/m/Y', 'prohibits:date'],
            'end' => ['nullable', 'required_with:start', 'date_format:d/m/Y', 'after_or_equal:start'],
            'date' => ['nullable', 'required_without:start', 'date_format:d/m/Y'],
            'is_emergency' => ['nullable', 'boolean'],
        ];
    }
}
