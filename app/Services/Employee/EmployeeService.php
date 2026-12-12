<?php

namespace App\Services\Employee;

use App\Enums\Employee\DocumentRequestStatus;
use App\Enums\Employee\EmployeeStatus;
use App\Http\Resources\EmployeeResource;
use App\Models\Country;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Dropdown;
use App\Models\Employee;
use App\Models\EmployeeDocumentType;
use App\Models\Headquarter;
use App\Models\Salary;
use App\Models\SalaryBifurcation;
use App\Models\SubDepartment;
use App\Models\User;
use App\Support\ApiPayload;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Throwable;

final class EmployeeService
{
    public function __construct(private readonly EmployeeIdService $ids, private readonly EmployeePhotoService $photos) {}

    public function index(bool $isArchiveRoute, User $actor)
    {
        $employees = Employee::select(['id', 'status', 'is_hidden', 'exit_type', 'resignation_date', 'fnf_date', 'opted_for_buyout', 'buyout_amount', 'notice_period_duration', 'fname', 'lname', 'mname', 'pri_country_code', 'pri_phone_number', 'email_address', 'employee_id', 'role_id', 'is_wfh', 'department_id', 'designation_id', 'appointment_date', 'joining_date', 'is_suspended', 'user_id', 'deboarding_date', 'sub_department_id', 'personal_email', 'ctc', 'is_doc_link_expired', 'resignation_acceptance_date', 'exit_status', 'mailbox_pending as pending_email_creation'])->withCasts(['pending_email_creation' => 'integer'])->when($isArchiveRoute, function ($query) {
            $query->where('status', EmployeeStatus::Inactive->value)->orWhere('is_hidden', 1);
        }, function ($query) {
            $query->where(function ($query) {
                $query->whereIn('status', [EmployeeStatus::Active->value, EmployeeStatus::Onboarding->value]);
            })->where('is_hidden', 0);
        })->selectRaw('jsonb_array_length("references") AS total_references')->withCount(['documentRequests as total_documents', 'documentRequests as total_asked_documents' => function ($query) {
            $query->where('status', DocumentRequestStatus::PendingUpload->value);
        }, 'documentRequests as total_uploaded_documents' => function ($query) {
            $query->where('status', DocumentRequestStatus::PendingVerification->value);
        }, 'documentRequests as total_verified_documents' => function ($query) {
            $query->whereIn('status', [DocumentRequestStatus::Fulfilled->value, DocumentRequestStatus::PendingPhysicalReceipt->value]);
        }, 'documentRequests as total_rejected_documents' => function ($query) {
            $query->where('status', DocumentRequestStatus::Rejected->value);
        }])->with(['department:id,name', 'subDepartment:id,name', 'role:id,name', 'designation:id,name'])->oldest('fname')->get();
        if ($isArchiveRoute) {
            $inactiveEmployees = $employees;
        } else {
            $filteredRecords = $employees->filter(function (Employee $employee) {
                return $employee->status === EmployeeStatus::Active && $employee->is_hidden === 0;
            });
            $activeEmployees = $filteredRecords->whereNull('resignation_date')->values();
            $exitingEmployees = $filteredRecords->whereNotNull('resignation_date')->values();
            $newEmployees = $employees->where('status', EmployeeStatus::Onboarding)->values();
            $departments = Department::where('status', 1)->with(['designations' => function ($query) {
                $query->where('status', 1)->select('id', 'department_id', 'name', 'status');
            }, 'subDepartments' => function ($query) {
                $query->where('status', 1);
            }])->get();
            $dropdowns = Dropdown::where('key', 'career_update_type')->get();
            $employeeDocumentOptions = EmployeeDocumentType::active()->get();
            $newEmployeeRoles = [config('variable.employee_role_id'), config('variable.intern_role_id'), config('variable.contract_employee_role_id')];
            $employeeRoles = Role::whereIn('id', $newEmployeeRoles)->oldest('name')->get();
        }
        $userRole = $actor->roles->first()?->name;
        $countryPhoneCodes = Country::whereNotNull('phonecode')->distinct()->pluck('phonecode')->sort();
        if ($isArchiveRoute) {
            return compact('inactiveEmployees', 'userRole', 'countryPhoneCodes');
        }

        return compact('newEmployees', 'exitingEmployees', 'activeEmployees', 'departments', 'dropdowns', 'userRole', 'countryPhoneCodes', 'employeeDocumentOptions', 'employeeRoles');
    }

    public function view(int $id): array
    {
        return ['employee' => EmployeeResource::make(Employee::findOrFail($id))];
    }

    public function edit($id)
    {
        /** @var Employee|null */
        $employee = Employee::where('id', $id)->with(['SalaryBifurcations' => function ($query) {
            return $query->latest('valid_from');
        }])->first();
        if (is_null($employee)) {
            return ApiPayload::result('error', 'Employee record does not exist, please check.');
        }
        $employee->total_salary_bifurcations = $employee->SalaryBifurcations->count();
        // * Managers
        $managers = User::whereHas('roles', function ($query) {
            $query->where('name', 'manager');
        })->withWhereHas('employee', function ($query) {
            $query->where('is_hidden', '0')->where('status', '1')->select(['id', 'user_id', 'fname', 'mname', 'lname', 'status', 'is_hidden']);
        })->get()->map(function (User $user) {
            return $user->employee;
        });
        $subManagers = Employee::select(['id', 'user_id', 'fname', 'mname', 'lname', 'status', 'is_hidden'])->where('status', '1')->where('is_hidden', '0')->orderBy('fname', 'asc')->get();
        // * Departments (with Sub Departments & Designations)
        $departments = Department::where('status', 1)->with(['designations' => function ($query) {
            $query->where('status', 1)->select('id', 'department_id', 'name', 'status');
        }, 'subDepartments' => function ($query) {
            $query->where('status', 1);
        }])->get();
        $countryPhoneCodes = Country::whereNotNull('phonecode')->pluck('phonecode');
        $password = bin2hex(random_bytes(8));
        $statuses = [['id' => 0, 'name' => 'Inactive'], ['id' => 1, 'name' => 'Active']];
        // * For role_id
        $employeeRoles = [config('variable.employee_role_id'), config('variable.intern_role_id'), config('variable.contract_employee_role_id')];
        $roles = Role::whereIn('id', $employeeRoles)->orderBy('name', 'asc')->get();
        $generatedEmployeeId = null;
        if (is_null($employee->employee_id)) {
            $generatedEmployeeId = $this->ids->preview($employee);
        }
        $headquarters = Headquarter::get();

        $employee = EmployeeResource::make($employee);

        return compact('employee', 'departments', 'managers', 'roles', 'subManagers', 'password', 'statuses', 'countryPhoneCodes', 'generatedEmployeeId', 'headquarters');
    }

    public function fetchActiveBifurcation(int $employeeId)
    {
        $salaryBifurcations = SalaryBifurcation::where('employee_id', $employeeId)->latest('valid_from')->get();

        return response()->json(['salaryBifurcations' => $salaryBifurcations]);
    }

    public function pincode(string $pin)
    {
        $pincode = 'https://api.postalpincode.in/pincode/'.$pin;
        $response = Http::withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', 'Content-Type' => 'application/json'])->get($pincode);

        return response()->json($response->body());
    }

    public function updateProfile(User $actor, UploadedFile $file): void
    {
        $employee = $actor->employee()->firstOrFail();
        $filename = $this->photos->storeMedia($file);
        try {
            $employee->update(['image' => $filename]);
        } catch (Throwable $error) {
            $this->photos->delete($filename);
            throw $error;
        }
    }

    public function destroyNew(int $id)
    {
        DB::transaction(function () use ($id) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($id);
            abort_unless($employee->status === EmployeeStatus::Onboarding && ! $employee->user_id, 422, 'Only onboarding records without an account can be permanently deleted.');
            $employee->forceDelete();
        });

        return ApiPayload::result('message', 'Employee deleted successfully.');
    }

    public function destroy(int $id)
    {
        Employee::findOrFail($id)->delete();

        return ApiPayload::result('message', 'Employee deleted successfully.');
    }

    public function wfhStatusUpdate(int $userId, bool $remote)
    {
        $employee = Employee::where('user_id', $userId)->first();
        if ($employee) {
            if (! $remote && $employee->pri_hq_id) {
                $priHq = Headquarter::where('id', $employee->pri_hq_id)->withCount(['priEmployee as priEmployees' => function ($query) {
                    $query->where('is_wfh', 0)->where('status', 1);
                }])->first();
                $priHqEmployees = $priHq->priEmployees;
                if ($priHqEmployees == $priHq->capacity) {
                    return response()->json(['error' => 'Cannot restrict from WFH as HQ- '.$priHq->name.' is already full with office only employee.']);
                }
            }
            $employee->is_wfh = $remote;
            if ($employee->update()) {
                return response()->json(['success' => 'Status changed successfully.']);
            } else {
                return response()->json(['error' => 'An error occurred. Please try again.']);
            }
        } else {
            return response()->json(['error' => 'An error occurred. Please try again.']);
        }
    }

    public function fetchSubDepartmentAndDesignation(int $departmentId)
    {
        $subDepartments = SubDepartment::where('department_id', $departmentId)->where('status', 1)->get();
        $designations = Designation::where('department_id', $departmentId)->where('status', 1)->get();

        return response()->json(['sub_department' => $subDepartments, 'designations' => $designations], 200);
    }

    public function salaries(int $employeeId)
    {
        $salaryRecords = Salary::where('employee_id', $employeeId)->orderBy('created_at', 'desc')->get();
        if (count($salaryRecords) > 0) {
            $data = [];
        } else {
            $data[0] = '<tr class="nk-tb-item"><td colspan="5" class="text-center p-2">No Records Found</td></tr>';
        }
        foreach ($salaryRecords as $key => $salary) {
            $item = '';
            if ($salary->status == 1) {
                $status = '<span class="badge badge-dim badge-success">Paid</span>';
                $paidDate = Carbon::parse($salary->updated_at)->format('d-m-Y');
            } else {
                $status = ' <span class="badge badge-dim badge-danger">Due</span>';
                $paidDate = 'N/A';
            }
            $item = '<tr class="nk-tb-item">
            <td class="nk-tb-col"> '.($key + 1).'</td>
            <td class="nk-tb-col">'.Carbon::parse($salary->salary_date)->format('M - Y').'</td>
            <td class="nk-tb-col">'.$salary->total_salary.'</td>
            <td class="nk-tb-col">'.$paidDate.'</td>
            <td class="nk-tb-col"> '.++$status.'</td></tr>';
            $data[$key] = $item;
        }
        $salaries = implode(' ', $data);

        return response(['salaries' => $salaries], 200);
    }
}
