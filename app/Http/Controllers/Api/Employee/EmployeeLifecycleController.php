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

    /**
     * Loads the policy used to check employee account provisioning, employment activation, and onboarding completion.
     */
    public function onboardingPolicy(): JsonResponse
    {
        return ApiPayload::send($this->readiness->policy());
    }

    /**
     * Saves a policy under a PostgreSQL transaction lock and logs the previous and updated values.
     */
    public function updateOnboardingPolicy(OnboardingPolicyRequest $request): JsonResponse
    {
        $this->settings->put('onboarding', $request->validated(), $request->user());

        return $this->onboardingPolicy();
    }

    /**
     * Evaluates documents, references, identity, and approvals and groups outstanding requirements by onboarding stage.
     */
    public function readiness(Employee $employee): JsonResponse
    {
        return ApiPayload::send($this->readiness->evaluate($employee));
    }

    /**
     * Records onboarding sign-off by authorized HR staff or the employee's assigned reporting manager.
     */
    public function approve(Request $request, Employee $employee): JsonResponse
    {
        $approval = $request->validate(['approval' => 'required|in:hr,manager']);
        $this->readiness->approve($employee, $request->user(), $approval['approval']);

        return ApiPayload::send(message: 'Onboarding review recorded.');
    }

    /**
     * Records a reasoned and audited exception for a requirement that the policy permits HR to waive.
     */
    public function recordException(Request $request, Employee $employee): JsonResponse
    {
        $data = $request->validate(['requirement' => 'required|string|max:80', 'reason' => 'required|string|max:500']);
        $this->readiness->except($employee, $request->user(), $data['requirement'], $data['reason']);

        return ApiPayload::send(message: 'Onboarding exception recorded.');
    }

    /**
     * Invalidates the current candidate upload link without removing prior submissions.
     */
    public function revokeInvitation(Request $request, Employee $employee): JsonResponse
    {
        $this->onboarding->revokeUploadLink($employee, $request->user());

        return ApiPayload::send(message: 'Candidate invitation revoked.');
    }

    /**
     * Checks final onboarding readiness, timestamps completion, and closes candidate uploads.
     */
    public function complete(Request $request, Employee $employee): JsonResponse
    {
        $this->onboarding->complete($employee, $request->user());

        return ApiPayload::send(message: 'Onboarding completed.');
    }

    /**
     * Loads the approved policy for probation terms, reviews, extensions, and confirmation.
     */
    public function probationPolicy(): JsonResponse
    {
        return ApiPayload::send($this->probation->policy());
    }

    /**
     * Saves a policy under a PostgreSQL transaction lock and logs the previous and updated values.
     */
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

    /**
     * Records the authorized manager or HR sign-off for the current probation end date.
     */
    public function reviewProbation(Request $request, Employee $employee): JsonResponse
    {
        $data = $request->validate(['approval' => 'required|in:hr,manager', 'reason' => 'required|string|max:500']);
        $this->probation->review($employee, $request->user(), $data['approval'], $data['reason']);

        return ApiPayload::send(message: 'Probation review recorded.');
    }

    /**
     * Moves the probation end date forward when permitted and resets reviews tied to the previous date.
     */
    public function extendProbation(Request $request, Employee $employee): JsonResponse
    {
        $data = $request->validate(['probation_end_date' => 'required|date_format:Y-m-d', 'reason' => 'required|string|max:500']);
        $this->probation->extend($employee, $request->user(), $data['probation_end_date'], $data['reason']);

        return ApiPayload::send(message: 'Probation extended.');
    }

    /**
     * Moves a due employee to Active after the required reviews and confirmation document have been checked.
     */
    public function confirmProbation(Request $request, Employee $employee): JsonResponse
    {
        $this->probation->confirm($employee, $request->user());

        return ApiPayload::send(message: 'Probation confirmed.');
    }
}
