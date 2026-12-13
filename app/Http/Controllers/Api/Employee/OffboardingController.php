<?php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Employee\Offboarding\ExtendNoticePeriodRequest;
use App\Http\Requests\Employee\Offboarding\FinishOffboardingRequest;
use App\Http\Requests\Employee\Offboarding\ResignationRequest;
use App\Http\Requests\Employee\Offboarding\RevokeResignationRequest;
use App\Models\Employee;
use App\Services\Employee\EmployeePolicySettings;
use App\Services\Employee\EmployeeSettlementService;
use App\Services\Employee\OffboardingReadinessService;
use App\Services\Employee\OffboardingService;
use App\Support\ApiPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class OffboardingController extends ApiController
{
    public function __construct(
        private readonly OffboardingService $service,
        private readonly OffboardingReadinessService $readiness,
        private readonly EmployeeSettlementService $settlements,
        private readonly EmployeePolicySettings $settings,
    ) {}

    public function finishDeboard(FinishOffboardingRequest $request)
    {
        $data = $request->validated();
        $id = $data['id'];
        $metadata = $data['document_metadata'] ?? [];
        unset($data['id'], $data['document_metadata']);

        $this->service->finishDeboard($id, $data, $request->user()->id, $metadata);

        return ApiPayload::send(message: 'Employee deboarded successfully.');
    }

    public function resignationProcess(ResignationRequest $request)
    {
        $this->service->saveResignation($request->validated(), true);

        return ApiPayload::send(message: 'Employee resignation details stored successfully');
    }

    public function updateResignationDetails(ResignationRequest $request)
    {
        $this->service->saveResignation($request->validated(), $request->user()->hasRole('admin'));

        return ApiPayload::send(message: 'Employee resignation details updated successfully.');
    }

    public function revokeResignation(RevokeResignationRequest $request)
    {
        $this->service->revokeResignation($request->validated('employee_id'));

        return ApiPayload::send(message: 'Employee resignation revoked successfully.');
    }

    public function extendNoticePeriod(ExtendNoticePeriodRequest $request, Employee $employee)
    {
        $this->service->extendNoticePeriod($employee, $request->validated());

        return ApiPayload::send(message: 'Notice period extended successfully.');
    }

    public function completeFnf(Request $request, Employee $employee)
    {
        $this->service->completeFnf($employee, $request->user());

        return ApiPayload::send(message: 'Employee archived successfully.');
    }

    public function duesData(Employee $employee)
    {
        return ApiPayload::send($this->service->getDuesData($employee));
    }

    public function policy(): JsonResponse
    {
        return ApiPayload::send($this->readiness->policy());
    }

    public function updatePolicy(Request $request): JsonResponse
    {
        $data = $request->validate([
            'require_separation_approval' => 'required|boolean',
            'required_clearance_departments' => 'present|array|list|max:50',
            'required_clearance_departments.*' => ['required', 'uuid', 'distinct:ignore_case', Rule::exists('departments', 'uuid')->withoutTrashed()],
        ]);
        $data['required_clearance_departments'] = array_map(strtolower(...), $data['required_clearance_departments']);
        $this->settings->put('offboarding', $data, $request->user());

        return $this->policy();
    }

    public function readiness(Employee $employee): JsonResponse
    {
        return ApiPayload::send($this->readiness->evaluate($employee));
    }

    public function review(Request $request, Employee $employee): JsonResponse
    {
        $data = $request->validate([
            'kind' => 'required|in:separation,departments,assets,dues',
            'item' => 'required_unless:kind,separation|uuid',
            'resolution' => 'required|in:approved,cleared,deducted,waived,alternative,included,paid_separately',
            'reason' => 'required|string|max:1000',
        ]);
        if (isset($data['item'])) {
            $data['item'] = strtolower($data['item']);
        }
        $this->readiness->review($employee, $request->user(), $data);

        return ApiPayload::send(message: 'Offboarding review recorded.');
    }

    public function settlement(Employee $employee): JsonResponse
    {
        return ApiPayload::send($employee->settlement);
    }

    public function calculate(Request $request, Employee $employee): JsonResponse
    {
        $data = $request->validate([
            'currency' => 'required|string|regex:/^[A-Z]{3}$/iD',
            'items' => 'required|array|list|min:1|max:100',
            'items.*' => 'required|array:kind,label,amount_minor,source',
            'items.*.kind' => 'required|in:earning,deduction',
            'items.*.label' => 'required|string|max:191',
            'items.*.amount_minor' => 'required|integer|between:0,999999999999',
            'items.*.source' => 'nullable|uuid',
        ]);

        return ApiPayload::send($this->settlements->calculate($employee, $request->user(), $data));
    }

    public function approve(Request $request, Employee $employee): JsonResponse
    {
        return ApiPayload::send($this->settlements->approve($employee, $request->user()));
    }

    public function recordPayment(Request $request, Employee $employee): JsonResponse
    {
        $data = $request->validate(['reference' => 'required|string|max:191', 'amount_minor' => 'required|integer|between:-99999999999900,99999999999900', 'paid_at' => 'required|date']);

        return ApiPayload::send($this->settlements->recordPayment($employee, $request->user(), $data));
    }
}
