<?php

namespace App\Services\Employee;

use App\Enums\Employee\DocumentRequestStatus;
use App\Enums\Employee\EmployeeStatus;
use App\Http\Resources\EmployeeResource;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\Headquarter;
use App\Models\Salary;
use App\Models\SalaryBifurcation;
use App\Models\SubDepartment;
use App\Models\User;
use App\Support\ApiPagination;
use App\Support\ApiPayload;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

final class EmployeeService
{
    public function __construct(private readonly EmployeeIdService $ids, private readonly EmployeePhotoService $photos) {}

    public function index(string $group, ApiPagination $page): LengthAwarePaginator
    {
        $query = Employee::selectEmployeeFields(['id', 'status', 'is_hidden', 'exit_type', 'resignation_date', 'fnf_date', 'opted_for_buyout', 'buyout_amount', 'notice_period_days', 'fname', 'lname', 'mname', 'pri_country_code', 'pri_phone_number', 'work_email', 'employee_code', 'role_id', 'is_wfh', 'department_id', 'designation_id', 'appointment_date', 'joining_date', 'employment_type', 'probation_end_date', 'confirmation_date', 'is_suspended', 'user_id', 'deboarding_date', 'last_working_date', 'separation_type', 'sub_department_id', 'personal_email', 'ctc', 'is_doc_link_expired', 'resignation_acceptance_date', 'exit_status', 'mailbox_pending as pending_email_creation'])->withCasts(['pending_email_creation' => 'integer'])->when($group === 'archived',
            fn ($query) => $query->whereIn('status', EmployeeStatus::archived()),
            fn ($query) => $query->whereNotIn('status', EmployeeStatus::archived()),
        )->selectRaw('jsonb_array_length("references") AS total_references')->withCount(['documentRequests as total_documents', 'documentRequests as total_asked_documents' => function ($query) {
            $query->where('status', DocumentRequestStatus::PendingUpload->value);
        }, 'documentRequests as total_uploaded_documents' => function ($query) {
            $query->where('status', DocumentRequestStatus::PendingVerification->value);
        }, 'documentRequests as total_verified_documents' => function ($query) {
            $query->whereIn('status', [DocumentRequestStatus::Fulfilled->value, DocumentRequestStatus::PendingPhysicalReceipt->value]);
        }, 'documentRequests as total_rejected_documents' => function ($query) {
            $query->where('status', DocumentRequestStatus::Rejected->value);
        }])->with(['department:id,name', 'subDepartment:id,name', 'role:id,name', 'designation:id,name'])->orderBy('fname')->orderBy('id');
        match ($group) {
            'onboarding' => $query->where('status', EmployeeStatus::Onboarding),
            'exiting' => $query->whereIn('status', EmployeeStatus::separating()),
            'active' => $query->whereNotIn('status', [EmployeeStatus::Onboarding, ...EmployeeStatus::separating()]),
            default => null,
        };

        return $query->paginate($page->perPage, page: $page->page)
            ->through(fn (Employee $employee) => $employee->append('status_label')->toArray() + ['directory_group' => $employee->status->directoryGroup()]);
    }

    public function view(int $id, bool $includeIdPreview): array
    {
        $employee = Employee::findOrFail($id);
        $data = ['employee' => EmployeeResource::make($employee)];
        if ($includeIdPreview && $employee->employee_code === null) {
            $data['generatedEmployeeId'] = $this->ids->preview($employee);
        }

        return $data;
    }

    public function fetchActiveBifurcation(int $employeeId, ApiPagination $page): LengthAwarePaginator
    {
        return SalaryBifurcation::where('employee_id', $employeeId)->latest('valid_from')->latest('id')
            ->paginate($page->perPage, page: $page->page);
    }

    public function pincode(string $pin)
    {
        $pincode = 'https://api.postalpincode.in/pincode/'.$pin;
        $response = Http::withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', 'Content-Type' => 'application/json'])->get($pincode);

        $response->throw();

        return ApiPayload::send($response->json());
    }

    public function updateProfile(User $actor, UploadedFile $file): void
    {
        $employee = $actor->employee()->firstOrFail();
        $filename = $this->photos->storeMedia($file);
        try {
            $employee->update(['profile_image' => $filename]);
        } catch (Throwable $error) {
            $this->photos->delete($filename);
            throw $error;
        }
    }

    public function destroyNew(int $id)
    {
        DB::transaction(function () use ($id) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($id);
            abort_unless($employee->status === EmployeeStatus::Onboarding && ! $employee->user_id, 422, 'Only onboarding records without an account can be deleted through this endpoint.');
            $employee->delete();
        });

        return ApiPayload::result('message', 'Employee deleted successfully.');
    }

    public function destroy(int $id)
    {
        // TODO:: Needs proper checks
        Employee::findOrFail($id)->delete();

        return ApiPayload::result('message', 'Employee deleted successfully.');
    }

    public function wfhStatusUpdate(int $userId, bool $remote): void
    {
        DB::transaction(function () use ($userId, $remote): void {
            $employee = Employee::where('user_id', $userId)->lockForUpdate()->firstOrFail();
            if (! $remote && $employee->is_wfh && $employee->primary_hq_id !== null) {
                $headquarter = Headquarter::query()->lockForUpdate()->findOrFail($employee->primary_hq_id);
                abort_if($headquarter->capacity !== null && $headquarter->primaryOnSiteEmployees()->count() >= $headquarter->capacity,
                    422, 'This headquarters has no available seats for on-site employees.');
            }

            $employee->update(['is_wfh' => $remote]);
        });
    }

    public function organizationOptions(int $departmentId, string $resource, bool $includeInactive, ApiPagination $page): LengthAwarePaginator
    {
        $query = $resource === 'designations' ? Designation::query() : SubDepartment::query();

        return $query->where('department_id', $departmentId)
            ->when(! $includeInactive, fn ($query) => $query->active())
            ->forListing()->paginate($page->perPage, page: $page->page);
    }

    public function salaries(int $employeeId, ApiPagination $page): LengthAwarePaginator
    {
        return Salary::where('employee_id', $employeeId)->latest('created_at')->latest('id')
            ->paginate($page->perPage, ['id', 'salary_date', 'total_salary', 'status', 'paid_date'], page: $page->page);
    }
}
