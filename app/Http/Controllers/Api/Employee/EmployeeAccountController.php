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

    public function updateWorkEmail(Request $request, Employee $employee): JsonResponse
    {
        $data = $request->validate(['work_email' => 'required|email|max:191', 'reason' => 'sometimes|required|string|max:500']);
        $this->email->assign($employee, $request->user(), $data['work_email'], $data['reason'] ?? null);

        return ApiPayload::send(message: 'Work email saved.');
    }

    public function toggleStatus(Request $request, Employee $employee): JsonResponse
    {
        $data = $request->validate(['enabled' => 'required|boolean']);
        $this->accounts->setAccess($employee, $request->user(), (bool) $data['enabled']);

        return ApiPayload::send(message: 'Account access updated.');
    }

    public function createNewUser(Request $request, Employee $employee): JsonResponse
    {
        $user = $this->accounts->provision($employee, $request->user());

        return ApiPayload::send(['user_id' => $user->uuid], 'Employee account provisioned.');
    }

    public function resendSetup(Request $request, Employee $employee): JsonResponse
    {
        $this->accounts->resendSetup($employee, $request->user());

        return ApiPayload::send(message: 'Account setup invitation queued.');
    }

    public function acceptSetup(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => 'required|string|size:64|alpha_num:ascii', 'password' => 'required|string|min:12|max:72|confirmed']);
        $this->accounts->acceptSetup($data['token'], $data['password']);

        return ApiPayload::send(message: 'Account setup completed.');
    }

    public function createMailAccount(Request $request, Employee $employee): JsonResponse
    {
        $data = $request->validate(['password' => 'required|string|min:16|max:72']);
        $this->mailboxes->provision($employee, $request->user(), $data['password']);

        return ApiPayload::send(message: 'Mailbox provisioned.');
    }

    public function mailboxStatus(Employee $employee): JsonResponse
    {
        return ApiPayload::send($this->mailboxes->status((string) $employee->work_email));
    }

    public function suspendMailbox(Request $request, Employee $employee): JsonResponse
    {
        $data = $request->validate(['suspended' => 'required|boolean']);
        $this->mailboxes->setSuspended($employee, $request->user(), (bool) $data['suspended']);

        return ApiPayload::send(message: 'Mailbox access updated.');
    }

    public function testMailbox(): JsonResponse
    {
        $this->mailboxes->testConnection();

        return ApiPayload::send(['connected' => true]);
    }
}
