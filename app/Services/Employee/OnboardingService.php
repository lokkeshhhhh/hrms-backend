<?php

namespace App\Services\Employee;

use App\Enums\Employee\DocumentRequestStatus;
use App\Enums\Employee\EmployeeStatus;
use App\Mail\EmployeeJoiningConfirmed;
use App\Mail\ExpiredLinkRequested;
use App\Mail\RejectedDocumentsReupload;
use App\Models\Country;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\EmployeeDocumentRequest;
use App\Models\User;
use App\Support\RoleAssignment;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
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

    public function create()
    {
        $managers = User::role('manager')->withWhereHas('employee')->get()->pluck('employee')->all();
        $departments = Department::where('status', 1)->orderBy('name', 'asc')->get();
        $designations = Designation::where('status', 1)->orderBy('name', 'asc')->get();
        $countries = Country::all();
        $employees = Employee::working()->get();
        $newEmployeeRoles = [config('variable.employee_role_id'), config('variable.intern_role_id'), config('variable.contract_employee_role_id')];
        $roles = Role::whereIn('id', $newEmployeeRoles)->orderBy('name', 'asc')->get();
        $password = bin2hex(random_bytes(8));

        return compact('countries', 'departments', 'managers', 'designations', 'roles', 'employees', 'password');
    }

    public function store(array $data, User $actor): Employee
    {
        $image = null;
        try {
            $employee = DB::transaction(function () use ($data, $actor, &$image) {
                $this->ids->lock();
                abort_if(Employee::withTrashed()->where('employee_id', $data['employee_id'])->exists(), 422, 'Employee ID is already in use.');
                $role = Role::where('guard_name', 'web')->findOrFail($data['role_id']);
                $user = $this->accounts->createAccount($actor, $role, $data['fname'].' '.$data['lname'], $data['email_address'], $data['password']);

                if ($data['image'] ?? null) {
                    $image = $this->photos->storeMedia($data['image']);
                }

                $probationDays = ($data['is_probation'] ?? true) ? (int) ($data['probation_period'] ?? 0) : 0;
                $employee = Employee::create(Arr::except($data, ['image', 'password', 'probation_period', 'status', 'is_hidden', 'is_probation']) + [
                    'status' => ! empty($data['is_hidden']) ? EmployeeStatus::Hidden
                        : (isset($data['status']) && (int) $data['status'] === EmployeeStatus::Inactive->value
                            ? EmployeeStatus::Inactive : EmployeeStatus::Suspended),
                    'user_id' => $user->id,
                    'mailbox_pending' => true,
                    'image' => $image,
                    'is_probation' => $probationDays > 0,
                    'probation_period' => $probationDays,
                    'appointment_date' => $this->setup->appointmentDate($data['joining_date'], $probationDays),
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

        return Employee::create(Arr::except($data, 'appointment_date') + [
            'is_probation' => $data['probation_period'] > 0,
            'appointment_date' => $this->setup->appointmentDate($data['joining_date'], (int) $data['probation_period']),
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
            $employee->update(['status' => $employee->activeStatus()]);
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
