<?php

namespace App\Services\Employee;

use App\Enums\Employee\DocumentRequestStatus;
use App\Enums\Employee\EmployeeStatus;
use App\Mail\EmployeeJoiningConfirmed;
use App\Mail\ExpiredLinkRequested;
use App\Mail\RejectedDocumentsReupload;
use App\Models\Employee;
use App\Models\EmployeeDocumentRequest;
use App\Models\Role;
use App\Models\User;
use App\Support\RoleAssignment;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

final class OnboardingService
{
    public function __construct(
        private readonly EmploymentSetupService $setup,
        private readonly EmployeeAccountService $accounts,
        private readonly EmployeeIdService $ids,
        private readonly DocumentService $documents,
        private readonly EmployeePhotoService $photos,
    ) {}

    public function store(array $data, User $actor): Employee
    {
        $image = null;
        try {
            $employee = DB::transaction(function () use ($data, $actor, &$image) {
                $this->ids->lock();
                abort_if(Employee::withTrashed()->where('employee_code', $data['employee_code'])->exists(), 422, 'Employee ID is already in use.');
                $role = Role::where('guard_name', 'web')->findOrFail($data['role_id']);
                $user = $this->accounts->createAccount($actor, $role, $data['fname'].' '.$data['lname'], $data['work_email'], $data['password']);

                if ($data['profile_image'] ?? null) {
                    $image = $this->photos->storeMedia($data['profile_image']);
                }

                $probationDays = ($data['is_probation'] ?? true) ? (int) ($data['probation_period_days'] ?? 0) : 0;
                $appointment = $this->setup->appointmentDate($data['joining_date'], $probationDays);
                $employee = Employee::create(Arr::except($data, ['profile_image', 'password', 'probation_period_days', 'status', 'is_hidden', 'is_probation']) + [
                    'status' => ! empty($data['is_hidden']) ? EmployeeStatus::Hidden
                        : (isset($data['status']) && (int) $data['status'] === EmployeeStatus::Inactive->value
                            ? EmployeeStatus::Inactive : EmployeeStatus::Suspended),
                    'user_id' => $user->id,
                    'mailbox_pending' => true,
                    'profile_image' => $image,
                    'is_probation' => $probationDays > 0,
                    'probation_period_days' => $probationDays,
                    'appointment_date' => $appointment,
                    'probation_end_date' => $probationDays > 0 ? $appointment : null,
                ]);
                $this->setup->initialize($employee);

                return $employee;
            });
        } catch (Throwable $error) {
            if ($image) {
                $this->photos->delete($image);
            }
            throw $error;
        }

        DB::transaction(function () use ($employee, $data) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            if ($employee->mailbox_pending) {
                $this->accounts->provisionMailbox($employee, $data['password']);
            }
        });

        return $employee;
    }

    public function storeInitialData(array $data, User $actor): Employee
    {
        $role = Role::where('guard_name', 'web')->findOrFail($data['role_id']);
        RoleAssignment::assertAssignable($actor, $role);

        $appointment = $this->setup->appointmentDate($data['joining_date'], (int) $data['probation_period_days']);

        return Employee::create(Arr::except($data, 'appointment_date') + [
            'is_probation' => $data['probation_period_days'] > 0,
            'appointment_date' => $appointment,
            'probation_end_date' => $data['probation_period_days'] > 0 ? $appointment : null,
            'status' => EmployeeStatus::Onboarding,
        ]);
    }

    public function sendJoiningConfirmationEmail(array $data, int $actor): string
    {
        return DB::transaction(function () use ($data, $actor) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($data['id']);
            if ($employee->personal_email && strcasecmp($employee->personal_email, $data['email']) !== 0) {
                throw ValidationException::withMessages(['email' => 'Use the employee’s personal email.']);
            }
            $employee->personal_email ??= $data['email'];
            $this->openUploadLink($employee);
            $this->documents->requestDocuments(
                $employee,
                $data['document_fields'] ?? [],
                $data['other_document_fields'] ?? [],
                $data['document_requests'] ?? [],
                $actor,
            );

            $url = $employee->document_upload_url;
            $body = $data['body']."\n\n".$url."\n\nBest Regards,\n\n".config('variable.hr_name')."\nHR Manager\nGlobal Lancers";
            DB::afterCommit(fn () => Mail::to($employee->personal_email)->queue(new EmployeeJoiningConfirmed($data['mail_subject'], $body)));

            return $url;
        });
    }

    public function resendExpiredLink(int $id): void
    {
        DB::transaction(function () use ($id) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($id);
            abort_unless($employee->personal_email, 422, 'Set the employee’s personal email first.');
            $this->openUploadLink($employee);
            DB::afterCommit(fn () => Mail::to($employee->personal_email)->queue(new ExpiredLinkRequested($employee->document_upload_url, $employee->fullName)));
        });
    }

    public function resendForRejectedDocuments(int $id, int $actor): bool
    {
        return DB::transaction(function () use ($id, $actor) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($id);
            $requests = $employee->documentRequests()->where('status', DocumentRequestStatus::Rejected->value)
                ->with('documentType')->lockForUpdate()->get();
            if ($requests->isEmpty()) {
                return false;
            }
            abort_unless($employee->personal_email, 422, 'Set the employee’s personal email first.');
            $this->openUploadLink($employee);
            $list = $requests->map(fn (EmployeeDocumentRequest $request) => $request->document_field ?? $request->documentType->name)->implode("\n- ");
            foreach ($requests as $request) {
                $this->documents->recordRemark($request, 'reupload_invitation', 'Document reupload mail sent.', $actor);
            }
            DB::afterCommit(fn () => Mail::to($employee->personal_email)->queue(new RejectedDocumentsReupload($employee->fullName, $employee->document_upload_url, "\n- ".$list)));

            return true;
        });
    }

    public function activateEmployee(Employee $employee): void
    {
        DB::transaction(function () use ($employee) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            if (in_array($employee->status, [EmployeeStatus::Active, EmployeeStatus::Probation], true)) {
                return;
            }
            abort_unless($employee->status === EmployeeStatus::Onboarding, 422, 'Only onboarding employees can be activated.');
            $employee->update($employee->activationDetails());
        });
    }

    private function openUploadLink(Employee $employee): void
    {
        $employee->update([
            'doc_link_expiry_date' => today()->addDays(30)->toDateString(),
            'is_doc_link_expired' => false,
        ]);
    }
}
