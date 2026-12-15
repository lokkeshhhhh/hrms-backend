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

    /**
     * Checks exit readiness, saves any clearance documents, dates deboarding, and disables HRMS access.
     */
    public function finishDeboard(FinishOffboardingRequest $request)
    {
        $data = $request->validated();
        $id = $data['id'];
        $metadata = $data['document_metadata'] ?? [];
        unset($data['id'], $data['document_metadata']);

        $this->service->finishDeboard($id, $data, $request->user()->id, $metadata);

        return ApiPayload::send(message: 'Employee deboarded successfully.');
    }

    /**
     * Records or edits a pending resignation or termination and suspends access if the last working date has passed.
     */
    public function resignationProcess(ResignationRequest $request)
    {
        $this->service->saveResignation($request->validated(), true);

        return ApiPayload::send(message: 'Employee resignation details stored successfully');
    }

    /**
     * Records or edits a pending resignation or termination and suspends access if the last working date has passed.
     */
    public function updateResignationDetails(ResignationRequest $request)
    {
        $this->service->saveResignation($request->validated(), $request->user()->hasRole('admin'));

        return ApiPayload::send(message: 'Employee resignation details updated successfully.');
    }

    /**
     * Clears an eligible pending resignation and restores the employment status while preserving account access settings.
     */
    public function revokeResignation(RevokeResignationRequest $request)
    {
        $this->service->revokeResignation($request->validated('employee_id'));

        return ApiPayload::send(message: 'Employee resignation revoked successfully.');
    }

    /**
     * Moves an unexpired notice period to a later date and clears approval for the previous dates.
     */
    public function extendNoticePeriod(ExtendNoticePeriodRequest $request, Employee $employee)
    {
        $this->service->extendNoticePeriod($employee, $request->validated());

        return ApiPayload::send(message: 'Notice period extended successfully.');
    }

    /**
     * Closes and timestamps an exit after deboarding, clearance, approval, and payment recording are complete.
     */
    public function completeFnf(Request $request, Employee $employee)
    {
        $this->service->completeFnf($employee, $request->user());

        return ApiPayload::send(message: 'Employee archived successfully.');
    }

    /**
     * Returns unrecovered assigned assets and on-hold salaries for the employee's clearance review.
     */
    public function duesData(Employee $employee)
    {
        return ApiPayload::send($this->service->getDuesData($employee));
    }

    /**
     * Loads the separation approval and departmental clearance policy.
     */
    public function policy(): JsonResponse
    {
        return ApiPayload::send($this->readiness->policy());
    }

    /**
     * Saves a policy under a PostgreSQL transaction lock and logs the previous and updated values.
     */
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

    /**
     * Reports unresolved department clearances, assets, dues, and settlement milestones for the employee's exit.
     */
    public function readiness(Employee $employee): JsonResponse
    {
        return ApiPayload::send($this->readiness->evaluate($employee));
    }

    /**
     * Records and audits a separation approval or a resolution for a department, asset, or financial due.
     */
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

    /**
     * Returns the employee's saved full-and-final settlement, if one exists.
     */
    public function settlement(Employee $employee): JsonResponse
    {
        return ApiPayload::send($employee->settlement);
    }

    /**
     * Stores earnings and deductions for a deboarded employee and calculates the net amount in minor units.
     */
    public function calculate(Request $request, Employee $employee): JsonResponse
    {
        $data = $request->validate([
            'currency' => 'required|string|regex:/^[A-Z]{3}$/iD',
            'items' => 'required|array|list|min:1|max:100',
            'items.*' => 'required|array:kind,label,amount_minor,source,leave_quantity',
            'items.*.kind' => 'required|in:earning,deduction',
            'items.*.label' => 'required|string|max:191',
            'items.*.amount_minor' => 'required|integer|between:0,999999999999',
            'items.*.source' => 'nullable|required_with:items.*.leave_quantity|uuid',
            'items.*.leave_quantity' => 'nullable|numeric|decimal:0,2|gt:0|max:366',
        ]);

        return ApiPayload::send($this->settlements->calculate($employee, $request->user(), $data));
    }

    /**
     * Checks clearance and required settlement line items before locking the approved calculation.
     */
    public function approve(Request $request, Employee $employee): JsonResponse
    {
        return ApiPayload::send($this->settlements->approve($employee, $request->user()));
    }

    /**
     * Records an external payment or reconciled zero balance against the approved settlement amount.
     */
    public function recordPayment(Request $request, Employee $employee): JsonResponse
    {
        $data = $request->validate(['reference' => 'required|string|max:191', 'amount_minor' => 'required|integer|between:-99999999999900,99999999999900', 'paid_at' => 'required|date']);

        return ApiPayload::send($this->settlements->recordPayment($employee, $request->user(), $data));
    }
}
