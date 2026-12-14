<?php

namespace App\Http\Controllers\Api\Employee;

use App\Enums\Employee\EmploymentType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Employee\EmployeeCodeSettingsRequest;
use App\Models\Employee;
use App\Services\Employee\EmployeeIdService;
use App\Support\ApiPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class EmployeeCodeController extends Controller
{
    public function __construct(private readonly EmployeeIdService $codes) {}

    /**
     * Loads the saved employee code format with defaults for formats saved before new settings were introduced.
     */
    public function show(): JsonResponse
    {
        return ApiPayload::send($this->codes->configuration());
    }

    /**
     * Lists the supported employee code formats and configurable components.
     */
    public function options(): JsonResponse
    {
        return ApiPayload::send(['formats' => EmployeeIdService::FORMATS, 'components' => EmployeeIdService::COMPONENTS]);
    }

    /**
     * Validates code components against the selected scope and reset period before saving the policy.
     */
    public function update(EmployeeCodeSettingsRequest $request): JsonResponse
    {
        return ApiPayload::send($this->codes->configure($request->validated(), $request->user()));
    }

    /**
     * Loads the saved employee code format with defaults for formats saved before new settings were introduced.
     */
    public function next(Request $request): JsonResponse
    {
        $configuration = $this->codes->configuration();
        if ($configuration['mode'] === 'manual') {
            throw ValidationException::withMessages(['employee_code' => 'The current policy requires manual employee codes.']);
        }

        $components = $configuration['components'];
        $team = Rule::exists('sub_departments', 'id')->withoutTrashed()->where('status', 1);
        if ($request->filled('department_id')) {
            $team->where('department_id', $request->integer('department_id'));
        }
        $data = $request->validate([
            'department_id' => [Rule::requiredIf(in_array('department', $components, true)), 'nullable', 'integer',
                Rule::exists('departments', 'id')->withoutTrashed()->where('status', 1)],
            'sub_department_id' => [Rule::requiredIf(in_array('sub_department', $components, true)), 'nullable', 'integer', $team],
            'primary_hq_id' => [Rule::requiredIf(in_array('office', $components, true)), 'nullable', 'integer',
                Rule::exists('headquarters', 'id')->withoutTrashed()->where('status', 1)],
            'employment_type' => [Rule::requiredIf(in_array('employment_type', $components, true)), 'nullable', Rule::enum(EmploymentType::class)],
            'joining_date' => [Rule::requiredIf(array_intersect(['year', 'short_year', 'month'], $components) !== []), 'nullable', 'date_format:Y-m-d'],
        ]);

        $code = $this->codes->preview(new Employee($data), $configuration);
        if ($code === null) {
            throw ValidationException::withMessages(['employee_code' => 'No code can be generated for these inputs. Check the organization codes and sequence settings.']);
        }

        return ApiPayload::send(['employee_code' => $code])->header('Cache-Control', 'no-store');
    }

    /**
     * Calculates an available employee code without advancing the sequence or registering the code as issued.
     */
    public function preview(Employee $employee): JsonResponse
    {
        return ApiPayload::send(['employee_code' => $employee->employee_code ?? $this->codes->preview($employee)]);
    }

    /**
     * Issues an automatic or authorized manual code under a transaction lock and records the change for audit.
     */
    public function assign(Request $request, Employee $employee): JsonResponse
    {
        $data = $request->validate([
            'employee_code' => 'sometimes|required|string|max:191',
            'reason' => 'required_with:employee_code|string|max:500',
        ]);

        return ApiPayload::send(['employee_code' => $this->codes->assign($employee, $request->user(), $data['employee_code'] ?? null, $data['reason'] ?? null)]);
    }
}
