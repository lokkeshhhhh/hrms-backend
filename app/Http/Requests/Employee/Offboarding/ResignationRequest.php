<?php

namespace App\Http\Requests\Employee\Offboarding;

use App\Enums\Employee\EmployeeStatus;
use App\Enums\Employee\ExitType;
use App\Http\Requests\Employee\EmployeeDetailsRequest;
use Closure;
use Illuminate\Validation\Rule;

final class ResignationRequest extends EmployeeDetailsRequest
{
    protected function prepareForValidation(): void
    {
        $this->normalizeLastWorkingDate();
        parent::prepareForValidation();

        if ($this->missing('separation_type') && $this->has('exit_type')) {
            $this->merge(['separation_type' => $this->input('exit_type')]);
        }
        if (($type = $this->submittedExitType()) && ! $this->filled('separation_type')) {
            $this->merge(['separation_type' => $type->value]);
        }
    }

    public function rules(): array
    {
        return [
            'id' => 'required|integer|min:1',
            'status' => ['sometimes', Rule::enum(EmployeeStatus::class)->only([EmployeeStatus::Resigned, EmployeeStatus::Terminated]),
                function (string $attribute, mixed $value, Closure $fail) {
                    if ($this->submittedExitType()?->value !== $this->integer('separation_type')) {
                        $fail('The separation status must match the exit type.');
                    }
                },
            ],
            'separation_type' => [Rule::requiredIf($this->routeIs('employee.resignationProcess') || $this->user()->hasRole('admin')), 'nullable', Rule::enum(ExitType::class)],
            'separation_reason' => 'sometimes|nullable|string',
            'resignation_date' => 'nullable|date',
            'termination_date' => 'nullable|date',
            'opted_for_buyout' => 'nullable|boolean',
            'buyout_amount' => 'nullable|numeric|decimal:0,2|min:0|max:9999999999.99',
            'resignation_acceptance_date' => 'nullable|date',
            'notice_period_days' => 'nullable|integer|between:0,32767',
            'last_working_date' => 'required|date',
            'fnf_date' => 'nullable|date',
        ];
    }

    private function submittedExitType(): ?ExitType
    {
        return match (filter_var($this->input('status'), FILTER_VALIDATE_INT)) {
            EmployeeStatus::Resigned->value => ExitType::Resignation,
            EmployeeStatus::Terminated->value => ExitType::Termination,
            default => null,
        };
    }
}
