<?php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Services\Employee\EmployeeAccountService;
use App\Services\Employee\EmployeeEmailService;
use App\Services\Employee\WorkEmailService;
use App\Support\ApiPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class EmployeeAccountController extends Controller
{
    public function __construct(
        private readonly EmployeeAccountService $accounts,
        private readonly EmployeeEmailService $mailboxes,
        private readonly WorkEmailService $email,
    ) {}

    /**
     * Validates and reserves the work address, updates the linked login if present, and revokes its tokens after a change.
     */
    public function updateWorkEmail(Request $request, Employee $employee): JsonResponse
    {
        $data = $request->validate(['work_email' => 'required|email|max:191', 'reason' => 'sometimes|required|string|max:500']);
        $this->email->assign($employee, $request->user(), $data['work_email'], $data['reason'] ?? null);

        return ApiPayload::send(message: 'Work email saved.');
    }

    /**
     * Enables or suspends the linked user after checking the actor's authority and the employee's access eligibility.
     */
    public function toggleStatus(Request $request, Employee $employee): JsonResponse
    {
        $data = $request->validate(['enabled' => 'required|boolean']);
        $this->accounts->setAccess($employee, $request->user(), (bool) $data['enabled']);

        return ApiPayload::send(message: 'Account access updated.');
    }

    /**
     * Checks onboarding readiness, links a disabled user with the employment role, and queues a password setup invitation.
     */
    public function createNewUser(Request $request, Employee $employee): JsonResponse
    {
        $user = $this->accounts->provision($employee, $request->user());

        return ApiPayload::send(['user_id' => $user->uuid], 'Employee account provisioned.');
    }

    /**
     * Reissues an unclaimed setup invitation after rechecking provisioning requirements.
     */
    public function resendSetup(Request $request, Employee $employee): JsonResponse
    {
        $this->accounts->resendSetup($employee, $request->user());

        return ApiPayload::send(message: 'Account setup invitation queued.');
    }

    /**
     * Consumes the one-use invitation, saves the employee-selected password, and revokes any existing tokens.
     */
    public function acceptSetup(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => 'required|string|size:64|alpha_num:ascii', 'password' => 'required|string|min:12|max:72|confirmed']);
        $this->accounts->acceptSetup($data['token'], $data['password']);

        return ApiPayload::send(message: 'Account setup completed.');
    }

    /**
     * Creates the employee's work mailbox with the configured provider and updates the local pending flag on success.
     */
    public function createMailAccount(Request $request, Employee $employee): JsonResponse
    {
        $data = $request->validate(['password' => 'required|string|min:16|max:72']);
        $this->mailboxes->provision($employee, $request->user(), $data['password']);

        return ApiPayload::send(message: 'Mailbox provisioned.');
    }

    /**
     * Looks up the work mailbox and returns its current provider state.
     */
    public function mailboxStatus(Employee $employee): JsonResponse
    {
        return ApiPayload::send($this->mailboxes->status((string) $employee->work_email));
    }

    /**
     * Suspends or restores mailbox access through the provider independently of HRMS login access.
     */
    public function suspendMailbox(Request $request, Employee $employee): JsonResponse
    {
        $data = $request->validate(['suspended' => 'required|boolean']);
        $this->mailboxes->setSuspended($employee, $request->user(), (bool) $data['suspended']);

        return ApiPayload::send(message: 'Mailbox access updated.');
    }

    /**
     * Checks whether the configured mailbox provider accepts the application's credentials.
     */
    public function testMailbox(): JsonResponse
    {
        $this->mailboxes->testConnection();

        return ApiPayload::send(['connected' => true]);
    }
}
