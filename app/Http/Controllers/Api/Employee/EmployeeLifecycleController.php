<?php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\Employee\OnboardingPolicyRequest;
use App\Models\Employee;
use App\Services\Employee\EmployeePolicySettings;
use App\Services\Employee\OnboardingReadinessService;
use App\Services\Employee\OnboardingService;
use App\Services\Employee\ProbationService;
use App\Support\ApiPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class EmployeeLifecycleController extends Controller
{
    public function __construct(
        private readonly EmployeePolicySettings $settings,
        private readonly OnboardingReadinessService $readiness,
        private readonly OnboardingService $onboarding,
        private readonly ProbationService $probation,
    ) {}

    public function onboardingPolicy(): JsonResponse
    {
        return ApiPayload::send($this->readiness->policy());
    }

    public function updateOnboardingPolicy(OnboardingPolicyRequest $request): JsonResponse
    {
        $this->settings->put('onboarding', $request->validated(), $request->user());

        return $this->onboardingPolicy();
    }

    public function readiness(Employee $employee): JsonResponse
    {
        return ApiPayload::send($this->readiness->evaluate($employee));
    }

    public function approve(Request $request, Employee $employee): JsonResponse
    {
        $approval = $request->validate(['approval' => 'required|in:hr,manager']);
        $this->readiness->approve($employee, $request->user(), $approval['approval']);

        return ApiPayload::send(message: 'Onboarding review recorded.');
    }

    public function recordException(Request $request, Employee $employee): JsonResponse
    {
        $data = $request->validate(['requirement' => 'required|string|max:80', 'reason' => 'required|string|max:500']);
        $this->readiness->except($employee, $request->user(), $data['requirement'], $data['reason']);

        return ApiPayload::send(message: 'Onboarding exception recorded.');
    }

    public function revokeInvitation(Request $request, Employee $employee): JsonResponse
    {
        $this->onboarding->revokeUploadLink($employee, $request->user());

        return ApiPayload::send(message: 'Candidate invitation revoked.');
    }

    public function complete(Request $request, Employee $employee): JsonResponse
    {
        $this->onboarding->complete($employee, $request->user());

        return ApiPayload::send(message: 'Onboarding completed.');
    }

    public function probationPolicy(): JsonResponse
    {
        return ApiPayload::send($this->probation->policy());
    }

    public function updateProbationPolicy(Request $request): JsonResponse
    {
        $data = $request->validate([
            'employment_types' => 'present|array|list|max:4',
            'employment_types.*' => 'required|integer|distinct|between:1,4',
            'duration_days' => 'required|integer|between:0,3660',
            'day_type' => 'required|in:calendar,working',
            'automatic_confirmation' => 'required|boolean',
            'hr_approval_required' => 'required|boolean',
            'manager_review_required' => 'required|boolean',
            'extensions_allowed' => 'required|boolean',
            'reminder_days' => 'sometimes|array|list|max:10',
            'reminder_days.*' => 'required|integer|distinct|between:0,365',

            'confirmation_document_type' => ['present', 'nullable', 'uuid', Rule::exists('employee_document_types', 'uuid')->where('status', 1)->withoutTrashed()],
        ]);
        $this->settings->put('probation', $data, $request->user());

        return $this->probationPolicy();
    }

    public function reviewProbation(Request $request, Employee $employee): JsonResponse
    {
        $data = $request->validate(['approval' => 'required|in:hr,manager', 'reason' => 'required|string|max:500']);
        $this->probation->review($employee, $request->user(), $data['approval'], $data['reason']);

        return ApiPayload::send(message: 'Probation review recorded.');
    }

    public function extendProbation(Request $request, Employee $employee): JsonResponse
    {
        $data = $request->validate(['probation_end_date' => 'required|date_format:Y-m-d', 'reason' => 'required|string|max:500']);
        $this->probation->extend($employee, $request->user(), $data['probation_end_date'], $data['reason']);

        return ApiPayload::send(message: 'Probation extended.');
    }

    public function confirmProbation(Request $request, Employee $employee): JsonResponse
    {
        $this->probation->confirm($employee, $request->user());

        return ApiPayload::send(message: 'Probation confirmed.');
    }
}
