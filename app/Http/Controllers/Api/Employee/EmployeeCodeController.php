<?php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\Employee\EmployeeCodeSettingsRequest;
use App\Models\Employee;
use App\Services\Employee\EmployeeIdService;
use App\Support\ApiPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class EmployeeCodeController extends Controller
{
    public function __construct(private readonly EmployeeIdService $codes) {}

    public function show(): JsonResponse
    {
        return ApiPayload::send($this->codes->configuration());
    }

    public function options(): JsonResponse
    {
        return ApiPayload::send(['formats' => EmployeeIdService::FORMATS, 'components' => EmployeeIdService::COMPONENTS]);
    }

    public function update(EmployeeCodeSettingsRequest $request): JsonResponse
    {
        return ApiPayload::send($this->codes->configure($request->validated(), $request->user()));
    }

    public function preview(Employee $employee): JsonResponse
    {
        return ApiPayload::send(['employee_code' => $employee->employee_code ?? $this->codes->preview($employee)]);
    }

    public function assign(Request $request, Employee $employee): JsonResponse
    {
        $data = $request->validate([
            'employee_code' => 'sometimes|required|string|max:191',
            'reason' => 'required_with:employee_code|string|max:500',
        ]);

        return ApiPayload::send(['employee_code' => $this->codes->assign($employee, $request->user(), $data['employee_code'] ?? null, $data['reason'] ?? null)]);
    }
}
