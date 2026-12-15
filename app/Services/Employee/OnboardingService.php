<?php

namespace App\Services\Employee;

use App\Enums\Employee\DocumentRequestStatus;
use App\Enums\Employee\EmployeeStatus;
use App\Enums\Permission;
use App\Mail\EmployeeJoiningConfirmed;
use App\Mail\ExpiredLinkRequested;
use App\Mail\RejectedDocumentsReupload;
use App\Models\Employee;
use App\Models\EmployeeDocumentRequest;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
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
        private readonly ProbationService $probation,
        private readonly OnboardingReadinessService $readiness,
        private readonly WorkEmailService $email,
    ) {}

    /**
     * Creates a direct-hire candidate and optionally attaches a photo, assigns identity, and provisions the HRMS account.
     */
    public function store(array $data, User $actor): Employee
    {
        abort_unless($actor->can(Permission::EmployeeOnboardingCreateWithAccount->value) && $actor->can(Permission::EmployeeCreate->value), 403);
        $image = null;
        $employee = null;
        try {
            return DB::transaction(function () use ($data, $actor, &$image, &$employee) {
                $employee = $this->storeInitialData(Arr::except($data, ['profile_image', 'employee_code', 'work_email', 'code_reason', 'provision_account']), $actor);
                if ($data['profile_image'] ?? null) {
                    $image = $this->photos->upload($employee, $data['profile_image'], $actor->id);
                }
                if (isset($data['employee_code'])) {
                    $this->ids->assign($employee, $actor, $data['employee_code'], $data['code_reason'] ?? null);
                } elseif ($data['provision_account'] ?? false) {
                    $this->ids->assign($employee, $actor);
                }
                if (isset($data['work_email'])) {
                    $this->email->assign($employee, $actor, $data['work_email']);
                }
                if ($data['provision_account'] ?? false) {
                    $this->accounts->provision($employee, $actor);
                }

                return $employee->refresh();
            });
        } catch (Throwable $error) {
            if ($image !== null && ! Employee::query()->whereKey($employee->id)->exists()) {
                $this->photos->discard($image);
            }
            throw $error;
        }
    }

    /**
     * Creates a candidate record and applies probation terms when the joining date and employment type are known.
     */
    public function storeInitialData(array $data, ?User $actor = null): Employee
    {
        $policyId = $data['leave_policy_id'] ?? null;
        abort_if($policyId && ! $actor?->can(Permission::LeavePolicyAssign->value), 403);
        $employee = new Employee(Arr::except($data, ['is_probation', 'probation_period_days', 'probation_end_date', 'confirmation_date', 'leave_policy_id']) + [
            'status' => EmployeeStatus::Onboarding,
            'employment_type' => null,
        ]);
        if ($employee->joining_date !== null && $employee->employment_type !== null) {
            $employee->fill($this->probation->terms($employee, $data));
        } elseif (! empty($data['probation_period_days'])) {
            throw ValidationException::withMessages(['probation_period_days' => 'Set the joining date and employment type before defining probation.']);
        }

        return DB::transaction(function () use ($employee, $policyId, $actor) {
            $employee->save();
            $this->setup->assignLeavePolicy($employee, $policyId, $actor?->id);

            return $employee;
        });
    }

    /**
     * Opens a candidate invitation, records requested documents, and queues the upload URL after commit.
     */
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

    /**
     * Rotates the candidate upload link and queues it to the saved personal email.
     */
    public function resendExpiredLink(int $id): void
    {
        DB::transaction(function () use ($id) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($id);
            abort_unless($employee->personal_email, 422, 'Set the employee’s personal email first.');
            $this->openUploadLink($employee);
            DB::afterCommit(fn () => Mail::to($employee->personal_email)->queue(new ExpiredLinkRequested($employee->document_upload_url, $employee->fullName)));
        });
    }

    /**
     * Sends a replacement invitation for rejected files and adds the request to their audit history.
     */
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

    /**
     * Checks activation readiness, starts active employment or probation, and initializes employment entitlements.
     */
    public function activateEmployee(Employee $employee, User $actor): void
    {
        abort_unless($actor->can(Permission::EmployeeActivate->value), 403);
        DB::transaction(function () use ($employee, $actor) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            if (in_array($employee->status, [EmployeeStatus::Active, EmployeeStatus::Probation], true)) {
                return;
            }
            abort_unless($employee->status === EmployeeStatus::Onboarding, 422, 'Only onboarding employees can be activated.');
            $this->readiness->enforce($employee, 'activate');
            $employee->update($employee->activationDetails());
            $this->setup->initialize($employee);
            activity('onboarding')->performedOn($employee)->causedBy($actor)
                ->event('employment_activated')->log('Employment activated');
        });
    }

    /**
     * Checks final onboarding readiness, timestamps completion, and closes candidate uploads.
     */
    public function complete(Employee $employee, User $actor): void
    {
        abort_unless($actor->can(Permission::EmployeeOnboardingReview->value), 403);
        DB::transaction(function () use ($employee, $actor) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            if ($employee->onboarding_completed_at !== null) {
                return;
            }
            $this->readiness->enforce($employee, 'complete');
            $employee->forceFill(['onboarding_completed_at' => now(), 'is_doc_link_expired' => true])->save();
            activity('onboarding')->performedOn($employee)->causedBy($actor)
                ->event('completed')->log('Onboarding completed');
        });
    }

    /**
     * Invalidates the current candidate upload link without removing prior submissions.
     */
    public function revokeUploadLink(Employee $employee, User $actor): void
    {
        abort_unless($actor->can(Permission::EmployeeOnboardingInvitationSend->value), 403);
        DB::transaction(function () use ($employee, $actor) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            $employee->forceFill(['is_doc_link_expired' => true, 'onboarding_invitation_version' => (string) Str::uuid()])->save();
            activity('onboarding')->performedOn($employee)->causedBy($actor)
                ->event('invitation_revoked')->log('Candidate invitation revoked');
        });
    }

    /**
     * Issues a new version of an eligible candidate's 30-day upload invitation.
     */
    private function openUploadLink(Employee $employee): void
    {
        abort_if($employee->exit_type !== null || $employee->onboarding_completed_at !== null, 422, 'The employee is unavailable for candidate uploads.');
        $employee->forceFill([
            'onboarding_invitation_version' => (string) Str::uuid(),
            'doc_link_expiry_date' => today()->addDays(30)->toDateString(),
            'is_doc_link_expired' => false,
        ])->save();
    }
}
