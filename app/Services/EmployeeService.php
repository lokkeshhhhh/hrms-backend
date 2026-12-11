<?php

namespace App\Services;

use App\Actions\DateCalculator;
use App\Mail\EmployeeCredentialsGenerated;
use App\Mail\WebmailAccountCreated;
use App\Models\Employee;
use App\Models\EmployeesWithoutEmail;
use App\Models\Headquarter;
use App\Models\LeaveQuota;
use App\Models\LeaveType;
use App\Models\Setting;
use App\Models\User;
use App\Support\RoleAssignment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;

class EmployeeService
{
    /**
     * Generates a unique employee ID for a given employee.
     *
     * The ID format is composed of the department code, a letter (starting from 'A'),
     * a two-digit number (starting from '01'), and the last two digits of the current year.
     * If there are existing employee IDs for the given department and role, the new ID
     * is incremented based on the latest ID. If the calendar year has changed, the ID
     * is reset to default values. If the employee is a contract hiree, a 'C' is appended.
     *
     * The generated ID follows the format:
     * - `<DepartmentCode>`
     * - `<Letter>`
     * - `<Number>`
     * - `<Year>`
     * - `[<ContractIndicator>]`
     *
     * For example:
     * - `DA0124` for a new employee in the Development team.
     * - `DA0224` if the last ID was `DA0124` and it's still the same year.
     * - `DA0124C` for a contract employee in the same department.
     * - `DA0125` if the year changes to 2025.
     *
     * @param  Employee  $employee  The employee for whom the ID is being generated.
     * @return string The generated unique employee ID.
     */
    public function createUniqueEmployeeId(Employee $employee): string
    {
        $employee->load('department:id,code');
        $departmentCode = $employee->department->code;

        $defaultChar = 'A';
        $defaultNumber = '01';
        $defaultYear = date('y');
        $employeeId = $departmentCode.$defaultChar.$defaultNumber.$defaultYear;

        /** @var string|null $latestEmployeeId */
        $latestEmployeeId = Employee::where('department_id', $employee->department_id)
            ->whereNotNull('employee_id')
            ->pluck('employee_id')
            ->sort(function ($a, $b) {
                if (substr($a, -1) == 'C') {
                    $a = substr($a, 0, strlen($a) - 1);
                    $b = substr($b, 0, strlen($b) - 1);
                }

                $yearA = (int) substr($a, -2);
                $numberA = (int) substr($a, -4, 2);
                $letterA = substr($a, -5, 1);

                $yearB = (int) substr($b, -2);
                $numberB = (int) substr($b, -4, 2);
                $letterB = substr($b, -5, 1);

                $combinedA = sprintf('%s%02d', $letterA, $numberA);
                $combinedB = sprintf('%s%02d', $letterB, $numberB);

                if ($yearA !== $yearB) {
                    return $yearA <=> $yearB;
                }

                if ($combinedA !== $combinedB) {
                    return $combinedA <=> $combinedB;
                }

                return 0;
            })
            ->last();

        $isContractEmployee = $employee->role_id == config('variable.contract_employee_role_id');
        if (! is_null($latestEmployeeId)) {
            $latestYear = $isContractEmployee ? substr($latestEmployeeId, -3, 2) : substr($latestEmployeeId, -2, 2); // 21, 22, 23, ...
            $char = $defaultChar;
            $number = $defaultNumber;

            if ($latestYear == $defaultYear) {
                $latestChar = $isContractEmployee ? ord($latestEmployeeId[-6]) : ord($latestEmployeeId[-5]); // A, B, C, ...
                $latestNumber = (int) ($isContractEmployee ? substr($latestEmployeeId, -5, 2) : substr($latestEmployeeId, -4, 2)); // 01, 02, 03, ...

                $char = $latestNumber < 99 ? chr($latestChar) : chr($latestChar + 1);
                $number = $latestNumber < 99
                    ? sprintf('%02d', $latestNumber + 1)
                    : '01';
            }

            $employeeId = $departmentCode.$char.$number.$defaultYear;
        }

        if ($isContractEmployee) {
            $employeeId .= 'C';
        }

        return $employeeId;
    }

    /**
     * Generate a unique email address based on the provided date of birth, first name, and last name.
     *
     * Constructs a unique email address using the first name, date of birth (in 'dm' format), and last name.
     * If a collision occurs, appends successive characters from the last name until a unique email address is found
     * or all characters from the last name are used. If no unique email address could be generated, an empty string
     * is returned.
     *
     * @param  string  $dob  The date of birth in a format recognized by Carbon (e.g., 'Y-m-d').
     * @param  string  $fname  The first name of the user.
     * @param  string  $lname  The last name of the user.
     * @return string The generated unique email address.
     */
    public function generateUniqueEmailAddress(string $dob, string $fname, string $lname)
    {
        // * skipping middle in the unique email because in most rare case it will create a conflict where employees first name, last name and dob will be same as any other employee.
        $fname = strtolower($fname);
        $lname = strtolower($lname);
        $dob = Carbon::parse($dob)->format('dm');
        $domain = '@lancersglobal.co.in';
        $additional = '';

        for ($i = 0; $i < strlen($lname); $i += 1) {
            $generatedEmailAddress = $fname.$additional.$dob.$domain;
            $userExists = User::whereEmail($generatedEmailAddress)->exists();
            if (! $userExists) {
                return $fname.$additional.$dob;
            }

            $additional = $lname[$i];
        }

        return '';
    }

    private function createUserRecord(array $request)
    {
        $data = [
            'success' => false,
            'message' => 'Unauthorized action.',
            'user_id' => null,
        ];

        if (auth()->user()->hasPermissionTo('employee.create')) {
            /** @var bool $userExistsWithEmail */
            $userExistsWithEmail = User::active()->where('email', $request['email_address'])->exists();
            if ($userExistsWithEmail) {
                $data['message'] = 'User with provided email already exists, please check & retry.';

                return $data;
            }

            /** @var bool $roleDoesntExist */
            $role = Role::where('guard_name', 'web')->find($request['role_id']);
            if ($role === null) {
                $data['message'] = 'Role not found, please check & retry.';

                return $data;
            }

            RoleAssignment::assertAssignable(auth()->user(), $role);
            $user = new User;
            $user->name = $request['name'];
            $user->email = $request['email_address'];
            $user->password = bcrypt($request['password']);
            $user->save();

            $user->assignRole($role);

            $data['user_id'] = $user->id;
            $data['message'] = 'User created successfully.';
            $data['success'] = true;
        }

        return $data;
    }

    private function assignDefaultProject(Employee $employee)
    {
        /** @var Setting|null */
        $defaultProjectsSetting = Setting::where('id', config('variable.default_project_ids'))->first();
        if (is_null($defaultProjectsSetting)) {
            return;
        }

        $projectIds = explode(',', $defaultProjectsSetting->value);
        if (count($projectIds) > 0) {
            $projectIds = array_map(function ($projectId) {
                return ['project_id' => $projectId];
            }, $projectIds);

            $employee->projectEmployees()->createMany($projectIds);
        }
    }

    private function checkEmployeeId(string $employeeId)
    {
        $isContractHiree = $employeeId[strlen($employeeId) - 1] == 'C';
        if ($isContractHiree) {
            $departmentPrefix = substr($employeeId, 0, -6);
            $yearSuffix = substr($employeeId, -3, 3);
        } else {
            $departmentPrefix = substr($employeeId, 0, -5);
            $yearSuffix = substr($employeeId, -2, 2);
        }

        $likeTerm = '%'.$departmentPrefix.'___'.$yearSuffix.'%';
        /** @var ?string $maxEmployeeId */
        $maxEmployeeId = Employee::where('employee_id', 'LIKE', $likeTerm)->max('employee_id');

        if (is_null($maxEmployeeId) || $employeeId > $maxEmployeeId) {
            return [
                'is_validated' => true,
                'message' => null,
            ];
        }

        return [
            'is_validated' => false,
            'message' => 'Employee ID is not as per sequence. The latest employee ID is '.$maxEmployeeId.', please check.',
        ];
    }

    private function checkEmailAddress(string $emailAddress)
    {
        $existingActiveUser = User::whereEmail($emailAddress)->active()->exists();
        if ($existingActiveUser) {
            return [
                'is_validated' => false,
                'message' => 'User with the given email address already exists, please check.',
            ];
        }

        $existingActiveOrNewEmployee = Employee::where('status', 2)->where('email_address', $emailAddress)->exists();
        if ($existingActiveOrNewEmployee) {
            return [
                'is_validated' => false,
                'message' => 'A new employee record with the given email address already exists, please check.',
            ];
        }

        return [
            'is_validated' => true,
            'message' => null,
        ];
    }

    private function updatePersonalDetails(Employee $employee, Request $request)
    {
        if (isset($employee->user_id)) {
            $employee->load('user');
            $employee->user->name = $request->mname ? $request->fname.' '.$request->mname.' '.$request->lname : $request->fname.' '.$request->lname;
            $employee->user->save();
        }

        $employee->fname = $request->fname;
        $employee->mname = $request->mname;
        $employee->lname = $request->lname;
        $employee->pri_country_code = $request->pri_country_code;
        $employee->pri_phone_number = $request->pri_phone_number;
        $employee->sec_country_code = $request->sec_country_code;
        $employee->sec_phone_number = $request->sec_phone_number;
        $employee->personal_email = $request->personal_email;
        $employee->dob = $request->dob;
        $employee->gender = $request->gender;
        $employee->age = $request->age;

        $employee->save();

        return response()->json(['message' => 'Personal details updated successfully.']);
    }

    private function updateEmergencyDetails(Employee $employee, Request $request)
    {
        $employee->emergency_contact_country_code = $request->emergency_contact_country_code;
        $employee->emergency_contact_name = $request->emergency_contact_name;
        $employee->emergency_contact_number = $request->emergency_contact_number;
        $employee->emergency_contact_relation = $request->emergency_contact_relation;
        $employee->blood_group = $request->blood_group;

        $employee->save();

        return response()->json(['message' => 'Emergency details updated successfully.']);
    }

    private function updateAddressDetails(Employee $employee, Request $request)
    {
        $employee->address = $request->address;
        $employee->city = $request->city;
        $employee->state = $request->state;
        $employee->country = $request->country;
        $employee->zip_code = $request->zip_code;

        $employee->save();

        return response()->json(['message' => 'Address details updated successfully.']);
    }

    private function updateWorkDetails(Employee $employee, Request $request)
    {
        $employee->department_id = $request->department_id;
        $employee->sub_department_id = $request->sub_department_id;
        $employee->designation_id = $request->designation_id;
        $employee->reporting_manager_id = $request->reporting_manager_id;
        $employee->sub_manager_id = $request->sub_manager_id;
        $employee->people_manager = $request->people_manager;

        $employee->save();

        return response()->json(['message' => 'Work details updated successfully.']);
    }

    private function updateAdditionalWorkDetails(Employee $employee, Request $request)
    {
        if ($employee->status == 2 && is_null($employee->email_address) && is_null($employee->employee_id)) {
            $employeeId = strtoupper($request->employee_id);
            $validated = $this->checkEmployeeId($employeeId);
            if (! $validated['is_validated']) {
                return back()->withInput()->withErrors(['invalid_email_address' => $validated['message']]);
            }

            $validated = $this->checkEmailAddress($request->email_address);
            if (! $validated['is_validated']) {
                return back()->withInput()->withErrors(['invalid_email_address' => $validated['message']]);
            }

            $employee->employee_id = $request->employee_id;
            $employee->email_address = $request->email_address;
        }
        if ($request->sec_headquarter_id && ($request->pri_headquarter_id == $request->sec_headquarter_id)) {
            return response()->json(['message' => 'Primary and Secondary headquarters cannot be same.', 'error' => 'headquarters']);
        }

        $priHq = Headquarter::where('id', $request->pri_headquarter_id)
            ->withCount([
                'priEmployee as priEmployees' => function ($query) {
                    $query->where('is_wfh', 0)->where('status', 1);
                },
            ])->first();
        $priHqEmployees = $priHq->priEmployees;

        if (! $request->is_wfh && ($priHqEmployees >= $priHq->capacity && ($request->is_wfh != $employee->is_wfh || $request->pri_headquarter_id != $employee->pri_hq_id))) {
            return response()->json(['message' => 'Selected primary headquarter is already full.', 'error' => 'headquarters']);
        }

        $existingRoleId = $employee->role_id;
        $role = Role::where('guard_name', 'web')->findOrFail($request->role_id);
        RoleAssignment::assertAssignable(auth()->user(), $role);
        $isProbation = $request->probation_period > 0;
        $appointmentDate = $this->getAppointmentDate($isProbation, intval($request->probation_period), $request->joining_date);

        $employee->is_probation = $isProbation;
        $employee->probation_period = $request->probation_period;
        $employee->joining_date = $request->joining_date;
        $employee->appointment_date = $appointmentDate;
        $employee->role_id = $request->role_id;
        $employee->duration = $request->duration;
        $employee->is_hidden = $request->is_hidden ?? 0;
        $employee->is_wfh = $request->is_wfh ?? 0;
        $employee->pri_hq_id = $request->pri_headquarter_id;
        $employee->sec_hq_id = $request->sec_headquarter_id;

        $employee->save();

        if (isset($employee->user_id) && $existingRoleId != $employee->role_id) {
            $employee->load('user');
            if ($existingRoleId) {
                $employee->user->removeRole((int) $existingRoleId);
            }
            $employee->user->assignRole($role);
        }

        return response()->json(['message' => 'Additional work details updated successfully.']);
    }

    private function updateBankDetails(Employee $employee, Request $request)
    {
        $employee->pan = $request->pan;
        $employee->account_number = $request->account_number;
        $employee->upi_id = $request->upi_id;
        $employee->ifsc_code = $request->ifsc_code;
        $employee->bank_name = $request->bank_name;
        $employee->branch_name = $request->branch_name;
        $employee->uan_number = $request->uan_number;
        $employee->esic_number = $request->esic_number;

        $employee->save();

        return response()->json(['message' => 'Banking details updated successfully.']);
    }

    private function updateSalaryDetails(Employee $employee, Request $request)
    {
        $employee->ctc = $request->ctc;
        $employee->basic_salary = $request->ctc ? ($request->ctc / 12) : null;

        $employee->save();

        session()->flash('message', 'Employee record updated successfully.');

        return response()->json(['message' => 'Salary details updated successfully.', 'route' => route('employee.index')]);
    }

    public function updateRecord(Employee $employee, Request $request, string $updateType)
    {
        switch ($updateType) {
            case 'personal-details':
                return $this->updatePersonalDetails($employee, $request);
                break;
            case 'emergency-details':
                return $this->updateEmergencyDetails($employee, $request);
                break;
            case 'address-details':
                return $this->updateAddressDetails($employee, $request);
                break;
            case 'work-details':
                return $this->updateWorkDetails($employee, $request);
                break;
            case 'additional-work-details':
                return $this->updateAdditionalWorkDetails($employee, $request);
                break;
            case 'bank-details':
                return $this->updateBankDetails($employee, $request);
                break;
            case 'salary-details':
                return $this->updateSalaryDetails($employee, $request);
                break;
            default:
                return response()->json(['message' => 'Invalid request.'], 400);
                break;
        }
    }

    // TODO: Create some better DateCalculator service (handle generic/special cases).
    /**
     * Get appointment date based on probation duration (if on probation) and joining date.
     */
    private function getAppointmentDate(bool $isProbation, int $probationDuration, string|Carbon $joiningDate)
    {
        if (is_string($joiningDate)) {
            $joiningDate = Carbon::parse($joiningDate);
        }

        $appointmentDate = $joiningDate;
        if ($isProbation) {
            $dateCalculator = new DateCalculator;

            $tempAppointmentDate = $joiningDate->addDays($probationDuration);
            $appointmentDate = $dateCalculator->execute($tempAppointmentDate);
        }

        return $appointmentDate;
    }

    // TODO: Handle using LeaveQuotaService.
    /**
     * Creates default leave_quota record (of 0 leaves for each active leave_type, if not already existing) for the employee.
     */
    private function createLeaveQuota(Employee $employee)
    {
        $allLeaveTypes = LeaveType::where('status', true)->pluck('id');
        $existingLeaveQuotaTypes = LeaveQuota::where('employee_id', $employee->id)->pluck('leave_type_id');

        foreach ($allLeaveTypes->diff($existingLeaveQuotaTypes)->all() as $key => $leaveType) {
            $leaveQuota = new LeaveQuota([
                'leave_type_id' => $leaveType,
                'employee_id' => $employee->id,
                'credit' => 0,
            ]);

            $leaveQuota->save();
        }
    }

    public function createNewUser(Employee $employee)
    {
        if (isset($employee->user_id)) {
            return response()->json(['message' => 'A user record is already associated with this employee, please check.'], 400);
        }

        $pwd = generatePassword(16);
        $data = $this->createUserRecord([
            'email_address' => $employee->email_address,
            'role_id' => $employee->role_id,
            'name' => $employee->fullName,
            'password' => $pwd,
        ]);

        if (! $data['success']) {
            return response()->json(['message' => $data['message']], 400);
        }

        $employee->user_id = $data['user_id'];
        $employee->is_suspended = false;
        $employee->status = 1;
        $employee->save();

        $employee->employeeWithoutEmail()->create();

        Mail::to($employee->personal_email)->queue(new EmployeeCredentialsGenerated($employee, $pwd, (config('variable.hrms_login_url') ?: config('app.url'))));

        $this->createLeaveQuota($employee);

        $this->assignDefaultProject($employee);

        return response()->json(['message' => 'Employee status successfully updated.']);
    }

    public function toggleStatus(Employee $employee)
    {
        if ((! app()->runningConsoleCommand('employee:suspend-deboarded')) && ! auth()->user()->hasPermissionTo('employee.update')) {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }

        $newSuspensionStatus = ! $employee->is_suspended;

        $newUserRequest = $newSuspensionStatus == false && is_null($employee->user_id);
        if ($newUserRequest) {
            return $this->createNewUser($employee);
        }

        $employee->is_suspended = $newSuspensionStatus;
        $employee->save();

        if (! app()->isLocal()) {
            $employeeEmailService = new EmployeeEmailService;
            $employee->is_suspended == false ? $employeeEmailService->unsuspend($employee->email_address) : $employeeEmailService->suspend($employee->email_address);
        }

        return response()->json(['message' => 'Suspension status updated successfully.']);
    }

    public function extendNoticePeriod(Request $request, Employee $employee)
    {
        $employee->update([
            'deboarding_date' => $request->deboarding_date,
            'fnf_date' => $request->fnf_date,
            'is_suspended' => false,
        ]);

        if (! app()->isLocal()) {
            (new EmployeeEmailService)->unsuspend($employee->email_address);
        }

        return response()->json(['message' => 'Notice period extended successfully.']);
    }

    public function getDuesData(Employee $employee)
    {
        $employee->load([
            'assignedAssets:id,employee_id,is_recovered,asset_stock_id,assigned_on' => [
                'assetStock:id,asset_type_id,serial_number,asset_code' => [
                    'assetType:id,brand,model',
                ],
            ],
            'Salaries' => function ($query) {
                $query->where('status', 2);
            },
        ]);

        return response()->json([
            'unrecovered_assets' => $employee->assignedAssets,
            'on_hold_salaries' => $employee->Salaries,
        ]);
    }

    public function completeFnf(Employee $employee)
    {
        try {
            $employee->load('user');

            $employee->update([
                'status' => 0,
                'is_suspended' => 1,
                'exit_status' => 2,
            ]);
            $employee->user->update([
                'status' => 0,
            ]);

            if (! app()->isLocal()) {
                (new EmployeeEmailService)->suspend($employee->email_address);
            }

            return response()->json(['message' => 'Employee archived successfully.']);
        } catch (\Throwable $th) {
            return response()->json(['message' => $th->getMessage()], $th instanceof HttpException ? $th->getStatusCode() : 500);
        }
    }

    public function createEmail(Employee $employee)
    {
        $employee->loadCount('employeeWithoutEmail as pending_email_creation');
        if ($employee->pending_email_creation === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Employee already has an email account.',
            ], 400);
        }

        $isSuccessful = true;
        $pwd = generatePassword(16);
        if (! app()->isLocal()) {
            $isSuccessful = (new EmployeeEmailService)->create([
                'email_address' => $employee->email_address,
                'role_id' => $employee->role_id,
                'password' => $pwd,
            ]);
        }

        if (! $isSuccessful) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while creating the email account, please contact administration.',
            ]);
        }

        EmployeesWithoutEmail::where('employee_id', $employee->id)->delete();

        Mail::to($employee->personal_email)->queue(new WebmailAccountCreated($employee, $pwd, 'https://webmail.lancersglobal.co.in/'));

        return response()->json([
            'success' => true,
            'message' => 'Email account created successfully.',
        ]);
    }
}
