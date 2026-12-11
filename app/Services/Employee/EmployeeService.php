<?php

// * USE "./vendor/bin/pint app/Http/Controllers/EmployeeController.php" for formatting. Always format before committing.

namespace App\Services\Employee;

use App\Events\DocumentReceivedPhysically;
use App\Events\DocumentRecordCreated;
use App\Events\DocumentReuploadMailSent;
use App\Events\DocumentUploaded;
use App\Events\DocumentVerificationStatusUpdated;
use App\Events\EmployeeDocumentAccessed;
use App\Http\Requests\Employee\AdditionalWorkDetailRequest;
use App\Http\Requests\Employee\AddressDetailRequest;
use App\Http\Requests\Employee\BankingDetailRequest;
use App\Http\Requests\Employee\EmergencyDetailRequest;
use App\Http\Requests\Employee\JoiningConfirmationRequest;
use App\Http\Requests\Employee\PersonalDetailRequest;
use App\Http\Requests\Employee\SalaryDetailRequest;
use App\Http\Requests\Employee\WorkDetailRequest;
use App\Http\Requests\EmployeeRequest;
use App\Http\Requests\EmployeeUpdateRequest;
use App\Http\Requests\InitialEmployeeCreationRequest;
use App\Http\Resources\EmployeeResource;
use App\Mail\EmployeeJoiningConfirmed;
use App\Mail\ExpiredLinkRequested;
use App\Mail\RejectedDocumentsReupload;
use App\Models\Asset;
use App\Models\Country;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Dropdown;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\EmployeeDocumentRemark;
use App\Models\EmployeeDocumentType;
use App\Models\EmployeeReference;
use App\Models\Headquarter;
use App\Models\Holiday;
use App\Models\LeaveQuota;
use App\Models\LeaveType;
use App\Models\ProjectEmployee;
use App\Models\Salary;
use App\Models\SalaryBifurcation;
use App\Models\Setting;
use App\Models\SubDepartment;
use App\Models\User;
use App\Rules\Recaptcha;
use App\Support\ApiPayload;
use App\Support\LegacyImage as Image;
use App\Support\RoleAssignment;
use App\Traits\Encrypt;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;

class EmployeeService
{
    use Encrypt;

    public function index()
    {
        if (auth()->user()->cannot('employee.read')) {
            return ApiPayload::result('error', 'Unauthorized access.');
        }
        $isArchiveRoute = request()->routeIs('employee.archived');
        $employees = Employee::select(['id', 'status', 'is_hidden', 'exit_type', 'resignation_date', 'fnf_date', 'opted_for_buyout', 'buyout_amount', 'notice_period_duration', 'fname', 'lname', 'mname', 'pri_country_code', 'pri_phone_number', 'email_address', 'employee_id', 'role_id', 'is_wfh', 'department_id', 'designation_id', 'appointment_date', 'joining_date', 'is_suspended', 'user_id', 'deboarding_date', 'sub_department_id', 'personal_email', 'ctc', 'is_doc_link_expired', 'resignation_acceptance_date', 'exit_status'])->when($isArchiveRoute, function ($query) {
            $query->where('status', 0)->orWhere('is_hidden', 1);
        }, function ($query) {
            $query->where(function ($query) {
                $query->whereIn('status', [1, 2]);
            })->where('is_hidden', 0);
        })->withCount(['employeeWithoutEmail as pending_email_creation', 'employeeReferences as total_references', 'employeeDocuments as total_documents', 'employeeDocuments as total_asked_documents' => function ($query) {
            $query->where('document_status', 3);
        }, 'employeeDocuments as total_uploaded_documents' => function ($query) {
            $query->where('document_status', 2);
        }, 'employeeDocuments as total_verified_documents' => function ($query) {
            $query->where('document_status', 1);
        }, 'employeeDocuments as total_rejected_documents' => function ($query) {
            $query->where('document_status', 0);
        }])->with(['department:id,name', 'subDepartment:id,name', 'role:id,name', 'designation:id,name'])->oldest('fname')->get();
        if ($isArchiveRoute) {
            $inactiveEmployees = $employees;
        } else {
            $filteredRecords = $employees->filter(function (Employee $employee) {
                return $employee->status === 1 && $employee->is_hidden === 0;
            });
            $activeEmployees = $filteredRecords->whereNull('resignation_date')->values();
            $exitingEmployees = $filteredRecords->whereNotNull('resignation_date')->values();
            $newEmployees = $employees->where('status', 2)->values();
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
        $userRole = auth()->user()->roles->first()->name;
        $countryPhoneCodes = Country::whereNotNull('phonecode')->distinct()->pluck('phonecode')->sort();
        if ($isArchiveRoute) {
            return compact('inactiveEmployees', 'userRole', 'countryPhoneCodes');
        }

        return compact('newEmployees', 'exitingEmployees', 'activeEmployees', 'departments', 'dropdowns', 'userRole', 'countryPhoneCodes', 'employeeDocumentOptions', 'employeeRoles');
    }

    public function create()
    {
        if (auth()->user()->hasPermissionTo('employee.create')) {
            $managers = [];
            $users = User::whereHas('roles', function ($q) {
                $q->where('name', 'manager');
            })->get();
            foreach ($users as $user) {
                $manager = Employee::where('user_id', $user->id)->orderBy('fname', 'asc')->first();
                if ($manager) {
                    $managers[] = $manager;
                }
            }
            $departments = Department::where('status', 1)->orderBy('name', 'asc')->get();
            $designations = Designation::where('status', 1)->orderBy('name', 'asc')->get();
            $countries = Country::all();
            $employees = Employee::where('status', '1')->where('is_hidden', '0')->get();
            $newEmployeeRoles = [config('variable.employee_role_id'), config('variable.intern_role_id'), config('variable.contract_employee_role_id')];
            $roles = Role::whereIn('id', $newEmployeeRoles)->orderBy('name', 'asc')->get();
            $password = bin2hex(random_bytes(8));

            return compact('countries', 'departments', 'managers', 'designations', 'roles', 'employees', 'password');
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    public function store(EmployeeRequest $request)
    {
        if (auth()->user()->hasPermissionTo('employee.create')) {
            $user = User::where('email', $request->email_address)->active()->first();
            if ($user === null) {
                $role = Role::where('guard_name', 'web')->findOrFail($request->role_id);
                RoleAssignment::assertAssignable($request->user(), $role);
                $user = new User;
                $user->name = $request->fname.' '.$request->lname;
                $user->email = $request->email_address;
                $user->password = bcrypt($request->password);
                $user->assignRole($role->name);
            } else {
                return ApiPayload::result('error', 'Email already exists. Please check the email and try again.');
            }
            if ($user->save()) {
                // Create Email using API
                $password = $request->password;
                $email = explode('@', $request->email_address);
                $roleId = $request->role_id;
                if ($roleId == config('variable.employee_role_id')) {
                    $response = Http::withBasicAuth(config('variable.email_generator_username'), config('variable.email_generator_password'))->get(config('variable.email_generator_url').'add_pop?email='.$email[0].'&password='.$password.'&quota=500&domain='.config('variable.email_generator_domain'));
                } else {
                    $response = Http::withBasicAuth(config('variable.email_generator_username'), config('variable.email_generator_password'))->get(config('variable.email_generator_url').'add_pop?email='.$email[0].'&password='.$password.'&quota=100&domain='.config('variable.email_generator_domain'));
                }
                $appointmentDate = $this->getAppointmentDate($request->is_probation, $request->probation_duration, $request->joining_date);
                $employee = new Employee;
                if (! empty($request->hasFile('image'))) {
                    $filename = Str::slug($request->fname.$request->lname.$request->employee_id);
                    $imageUrl = $this->storeMedia($request->file('image'), $filename);
                    if ($imageUrl) {
                        $employee->image = $imageUrl;
                    } else {
                        return ApiPayload::result('error', 'An error occurred. Please try again.');
                    }
                }
                if ($request->received_documents != null) {
                    $receivedDocuments = implode(', ', $request->received_documents);
                } else {
                    $receivedDocuments = null;
                }
                $employee->user_id = $user->id;
                $employee->employee_id = $request->employee_id;
                $employee->fname = $request->fname;
                $employee->lname = $request->lname;
                $employee->department_id = $request->department_id;
                $employee->designation_id = $request->designation_id;
                $employee->joining_date = $request->joining_date;
                $employee->is_probation = $request->is_probation;
                $employee->probation_period = $request->is_probation == 1 ? $request->probation_period : 0;
                $employee->reporting_manager_id = $request->reporting_manager_id;
                $employee->email_address = $request->email_address;
                $employee->pri_country_code = $request->pri_country_code;
                $employee->pri_phone_number = $request->pri_phone_number;
                $employee->sec_country_code = $request->sec_country_code;
                $employee->sec_phone_number = $request->sec_phone_number;
                $employee->address = $request->address;
                $employee->city = $request->city;
                $employee->state = $request->state;
                $employee->country = $request->country;
                $employee->zip_code = $request->zip_code;
                $employee->pan = $request->pan;
                $employee->dob = $request->dob;
                $employee->gender = $request->gender;
                $employee->age = $request->age;
                $employee->basic_salary = $request->basic_salary;
                $employee->status = $request->status;
                $employee->role_id = $roleId;
                // $employee->blood_group = $request->blood_group;
                // $employee->emergency_contact_name = $request->emergency_contact_name;
                // $employee->emergency_contact_number = $request->emergency_contact_number;
                // $employee->emergency_contact_country_code = $request->emergency_contact_country_code;
                // $employee->emergency_contact_relation = $request->emergency_contact_relation;
                $employee->bank_name = $request->bank_name;
                $employee->branch_name = $request->branch_name;
                $employee->account_number = $request->account_number;
                $employee->ifsc_code = $request->ifsc_code;
                $employee->upi_id = $request->upi_id;
                $employee->uan_number = $request->uan_number;
                $employee->esic_number = $request->esic_number;
                $employee->received_documents = $receivedDocuments;
                $employee->is_hidden = $request->is_hidden ?? 0;
                $employee->sub_manager_id = $request->sub_manager_id;
                $employee->guardian_name = $request->guardian_name;
                $employee->appointment_date = $appointmentDate;
                $employee->ctc = $request->ctc;
                $employee->duration = $request->duration;
                $employee->sub_department_id = $request->sub_department_id;
                $employee->is_wfh = $request->is_wfh ?? 0;
                $employee->people_manager = $request->people_manager;
                $employee->personal_email = $request->personal_email;
                if ($employee->save()) {
                    $this->assignDefaultProject($employee->id);
                    $this->createLeaveQuota($employee);

                    return ApiPayload::result('message', 'Employee added successfully');
                } else {
                    User::where('email', $request->email_address)->delete();

                    return ApiPayload::result('error', 'An error occurred. Please try again.');
                }
            } else {
                User::where('email', $request->email_address)->delete();

                return ApiPayload::result('error', 'An error occurred. Please try again');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Store an Employee to the database.
     */
    public function storeInitialData(InitialEmployeeCreationRequest $request)
    {
        $role = Role::where('guard_name', 'web')->findOrFail($request->role_id);
        RoleAssignment::assertAssignable($request->user(), $role);
        $isProbation = $request->probation_period > 0;
        $appointmentDate = $this->getAppointmentDate($isProbation, $request->probation_period, $request->joining_date);
        $employee = Employee::create(['fname' => $request->fname, 'mname' => $request->mname, 'lname' => $request->lname, 'personal_email' => $request->personal_email, 'pri_country_code' => $request->pri_country_code, 'pri_phone_number' => $request->pri_phone_number, 'department_id' => $request->department_id, 'sub_department_id' => $request->sub_department_id, 'designation_id' => $request->designation_id, 'role_id' => $request->role_id, 'joining_date' => $request->joining_date, 'probation_period' => $request->probation_period, 'is_probation' => $isProbation, 'appointment_date' => $appointmentDate, 'ctc' => $request->ctc, 'status' => 2]);

        return response()->json(['employee' => $employee, 'message' => 'Employee added successfully.'], 201);
    }

    public function sendJoiningConfirmationEmail(JoiningConfirmationRequest $request)
    {
        $otherLabels = $request->validated('other_document_fields', []);
        $otherType = config('variable.other_employee_document_type_id');
        if ($otherLabels !== [] && ! EmployeeDocumentType::whereKey($otherType)->exists()) {
            ApiPayload::invalid(['other_document_fields' => 'Configure the other document type before requesting custom documents.']);
        }

        $employee = DB::transaction(function () use ($request, $otherLabels, $otherType) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($request->validated('id'));
            abort_if($employee->personal_email && strcasecmp($employee->personal_email, $request->validated('email')) !== 0, 422, 'Use the employee’s personal email.');
            $employee->doc_link_expiry_date = Carbon::today()->addDays(30)->toDateString();
            $employee->is_doc_link_expired = false;
            $employee->save();

            foreach ($request->validated('document_fields', []) as $typeId) {
                $document = $employee->employeeDocuments()->firstOrCreate(['employee_document_type_id' => $typeId]);
                if ($document->wasRecentlyCreated) {
                    DocumentRecordCreated::dispatch($document);
                }
            }

            foreach ($otherLabels as $label) {
                $document = $employee->employeeDocuments()->firstOrCreate([
                    'employee_document_type_id' => $otherType,
                    'document_field' => $label,
                ]);
                if ($document->wasRecentlyCreated) {
                    DocumentRecordCreated::dispatch($document);
                }
            }

            return $employee;
        });

        $hrName = config('variable.hr_name');
        $documentUrl = $employee->document_upload_url;
        $body = $request->validated('body')."\n\n".$documentUrl."\n\nBest Regards,\n\n".$hrName."\nHR Manager\nGlobal Lancers";
        Mail::to($request->validated('email'))->queue(new EmployeeJoiningConfirmed($request->validated('mail_subject'), $body));

        return response()->json(['success' => true, 'message' => 'Onboarding email queued successfully.', 'document_upload_url' => $documentUrl]);
    }

    public function uploadDocumentsReferences($hashedID)
    {
        $decryptedID = $this->decrypt($hashedID);
        /** @var Employee|null */
        $employee = Employee::where('id', $decryptedID)->select(['id', 'doc_link_expiry_date', 'is_doc_link_expired'])->withCount('employeeReferences as total_employee_references')->first();
        if (! $decryptedID || is_null($employee)) {
            abort(400, 'Invalid URL');
        }
        $canAccess = true;
        $message = '';
        /*
            *Link expired can be true due to the following reasons:
                1. Document was uploaded by hiree and is under verification (unrelated to expiration date).
                2. Expiration date has passed.
        */
        $isLinkExpired = $employee->is_doc_link_expired || ! $employee->doc_link_expiry_date || Carbon::parse($employee->doc_link_expiry_date)->endOfDay()->isPast();
        if ($isLinkExpired) {
            $canAccess = false;
            $expirtyDate = $employee->doc_link_expiry_date ? Carbon::parse($employee->doc_link_expiry_date)->endOfDay() : Carbon::yesterday();
            $notExpiredByDate = $expirtyDate->isFuture();
            if ($notExpiredByDate) {
                $message = 'Document verification is under process. If you have any queries, please contact the Global Lancers HR team.';
            } else {
                $message = 'The link has expired, contact the Global Lancers HR team to re-activate the link.';
            }
        }
        $employeeDocuments = [];
        if ($canAccess) {
            $employeeDocuments = EmployeeDocument::for($decryptedID)->without('employee')->where(function ($query) {
                $query->whereIn('document_status', [0, 3]);
            })->select(['id', 'employee_document_type_id', 'document_field', 'document_status'])->get();
        }
        $countryPhoneCodes = Country::whereNotNull('phonecode')->pluck('phonecode');
        $totalReferences = $employee->total_employee_references;

        return compact('hashedID', 'canAccess', 'message', 'employeeDocuments', 'countryPhoneCodes', 'totalReferences');
    }

    public function storeDocumentsAndReferences(Request $request)
    {
        $request->validate(['id' => ['required', 'string', 'max:1024']]);
        $employeeId = $this->decrypt($request->id);
        abort_unless($employeeId, 400, 'Invalid onboarding link.');
        $employee = Employee::query()->withCount('employeeReferences as total_employee_references')->findOrFail($employeeId);
        abort_if($employee->is_doc_link_expired || ! $employee->doc_link_expiry_date || Carbon::parse($employee->doc_link_expiry_date)->endOfDay()->isPast(), 410, 'The onboarding link has expired.');
        $request->merge(['id' => $employeeId]);
        $employeeDocuments = EmployeeDocument::for($employeeId)->whereIn('document_status', [0, 3])->select(['id', 'employee_id', 'employee_document_type_id', 'document_field'])->get();
        $rules = ['id' => 'required|exists:employees,id', 'g-recaptcha-response' => ['required', new Recaptcha]];
        $messages = [];
        foreach ($employeeDocuments as $key => $employeeDocument) {
            $fieldName = $employeeDocument->document_field ?? $employeeDocument->documentType->name;
            $requiredFieldName = str_replace(' ', '_', $fieldName).'_'.$employeeDocument->employee_document_type_id;
            $rules[$requiredFieldName] = 'required|file|mimes:pdf|max:2048';
            $messages[$requiredFieldName.'.required'] = $fieldName.' is required.';
            $messages[$requiredFieldName.'.file'] = 'Field must be a file.';
            $messages[$requiredFieldName.'.mimes'] = 'Field must be a file of type: PDF.';
            $messages[$requiredFieldName.'.max'] = 'Document may not be greater than 2MB.';
        }
        $request->validate($rules, $messages);
        $files = $request->allFiles();
        $filePath = 'storage/employee-documents/'.$request->id.'/';
        foreach ($files as $requestKey => $file) {
            $pos = strripos($requestKey, '_');
            if ($pos === false) {
                continue;
            }
            $employeeDocumentTypeId = substr($requestKey, $pos + 1);
            $employeeDocumentFieldName = str_replace('_', ' ', substr($requestKey, 0, $pos));
            $employeeDocument = EmployeeDocument::for($request->id)->where('employee_document_type_id', $employeeDocumentTypeId)->whereIn('document_status', [0, 3]);
            if ($employeeDocumentTypeId == config('variable.other_employee_document_type_id')) {
                $employeeDocument = $employeeDocument->where('document_field', $employeeDocumentFieldName);
            }
            $employeeDocument = $employeeDocument->first();
            if (! $employeeDocument) {
                continue;
            }
            $fileName = storeMedia($file, str_replace([' ', '/'], '-', strtolower($employeeDocumentFieldName)), $filePath);
            $fileName = is_string($fileName) ? $fileName : '';
            $employeeDocument->document = $fileName;
            $employeeDocument->document_status = 2;
            $employeeDocument->save();
            DocumentUploaded::dispatch($employeeDocument);
        }
        if ($employee->total_employee_references < 1 && is_array($request->input('references.name'))) {
            for ($i = 0; $i < count($request->references['name']); $i += 1) {
                $allFieldsExist = $request->references['name'][$i] && $request->references['email'][$i] && $request->references['designation'][$i] && $request->references['organization'][$i];
                if (! $allFieldsExist) {
                    continue;
                }
                $countryCode = array_key_exists('country_code', $request->references) && array_key_exists($i, $request->references['country_code']) ? $request->references['country_code'][$i] : null;
                $phone = $request->references['phone'][$i];
                $formattedPhone = null;
                if ($phone) {
                    $formattedPhone = $countryCode ? $countryCode.'-'.$phone : $phone;
                }
                $employeeReference = new EmployeeReference(['employee_id' => $request->id, 'name' => $request->references['name'][$i], 'phone' => $formattedPhone, 'email' => $request->references['email'][$i], 'designation' => $request->references['designation'][$i], 'organization' => $request->references['organization'][$i]]);
                $employeeReference->save();
            }
        }
        $data = ['message' => 'Your form submission was successful, the documents have been uploaded.', 'success' => true];

        return response()->json($data, 200);
    }

    public function fetchEmployeeDocumentRemarks(Request $request)
    {
        $employeeDocuments = EmployeeDocumentRemark::where('employee_document_id', $request->id)->with('actionByUser:id,name')->latest()->get();

        return response()->json(['data' => $employeeDocuments]);
    }

    public function uploadedDocuments(Request $request)
    {
        $employees = Employee::select(['id', 'fname', 'mname', 'lname'])->get();
        $employeeDocuments = EmployeeDocument::query();
        $singleEmployee = false;
        $selectedEmployeeID = null;
        if ($request->employee_id) {
            $selectedEmployeeID = $request->employee_id;
            $employeeDocuments->where('employee_id', $request->employee_id);
            $singleEmployee = true;
        }
        $employeeDocuments = $employeeDocuments->with('employee:id,fname,mname,lname')->oldest('employee_id')->get();
        $uploadedDocumentIds = $employeeDocuments->where('employee_document_type_id', '!=', config('variable.other_employee_document_type_id'))->pluck('employee_document_type_id');
        $remainingDocuments = EmployeeDocumentType::active()->whereNotIn('id', $uploadedDocumentIds)->get();

        return compact('employeeDocuments', 'singleEmployee', 'employees', 'selectedEmployeeID', 'remainingDocuments');
    }

    public function toggleDocVerificationStatus(Request $request)
    {
        $request->validate(['remarks' => 'required_if:status,0'], ['remarks.required_if' => 'Reason for rejection is required']);
        /** @var EmployeeDocument|null */
        $employeeDocument = EmployeeDocument::where('id', $request->id)->first();
        if (is_null($employeeDocument)) {
            return response()->json(['success' => false, 'message' => 'Document does not exist, please check & retry.'], 404);
        }
        if (! in_array($request->status, [0, 1])) {
            return response()->json(['success' => false, 'message' => 'Invalid status update request, please retry.'], 400);
        }
        $employeeDocument->document_status = $request->status;
        $employeeDocument->save();
        DocumentVerificationStatusUpdated::dispatch($employeeDocument, $request->remarks ?? 'Marked as verified.');

        return response()->json(['success' => true, 'message' => 'Status updated successfully.'], 204);
    }

    public function hrDocumentUpload(Request $request)
    {
        /** @var EmployeeDocument|null */
        $employeeDocument = EmployeeDocument::where('id', $request->id)->with('documentType:id,name')->first();
        if (is_null($employeeDocument)) {
            return response()->json(['message' => 'Could not upload document, please retry.'], 404);
        }
        $requestedKey = str_replace(' ', '_', $employeeDocument->document_field ?? $employeeDocument->documentType->name);
        $request->validate([$requestedKey => 'required|file|mimes:pdf|max:2048'], [$requestedKey.'.required' => $requestedKey.' is required.', $requestedKey.'.file' => 'Field must be a file.', $requestedKey.'.mimes' => 'Field must be a file of type: PDF.', $requestedKey.'.max' => 'Document may not be greater than 2MB.']);
        $files = $request->allFiles();
        $fileKey = array_key_first($files);
        if (is_null($fileKey)) {
            return response()->json(['message' => 'Could not upload document, please retry.'], 400);
        }
        $filePath = 'storage/employee-documents/'.$employeeDocument->employee_id.'/';
        $fileName = storeMedia($request->file($requestedKey), strtolower($requestedKey), $filePath);
        $fileName = is_string($fileName) ? $fileName : '';
        $employeeDocument->document = $fileName;
        $employeeDocument->document_status = 2;
        $employeeDocument->save();
        DocumentUploaded::dispatch($employeeDocument, true);

        return response()->json(['message' => 'Document uploaded successfully.']);
    }

    public function hrAdditionalDocumentUpload(Request $request)
    {
        $request->validate(['id' => 'required|exists:employees,id', 'employee_document_type_id' => 'required|exists:employee_document_types,id', 'document' => 'required|file|mimes:pdf|max:2048', 'document_field' => 'required_if:employee_document_type_id,'.config('variable.other_employee_document_type_id'), 'remarks' => 'required'], ['document.required' => 'Document is required', 'document.file' => 'Field must be a file', 'document.mimes' => 'Field must be a file of type: PDF.', 'document.max' => 'Document may not be greater than 2MB', 'document_field.required_if' => 'Please specify document name', 'remarks.required' => 'Remarks field is required']);
        $files = $request->allFiles();
        $fileKey = array_key_first($files);
        if (is_null($fileKey)) {
            return response()->json(['message' => 'Could not upload document, please retry.'], 400);
        }
        $employeeDocumentType = EmployeeDocumentType::where('id', $request->employee_document_type_id)->first();
        $requestedKey = $request->employee_document_type_id == config('variable.other_employee_document_type_id') ? $request->document_field : $employeeDocumentType->name;
        $requestedKey = str_replace([' ', '/'], '_', $requestedKey);
        $filePath = 'storage/employee-documents/'.$request->id.'/';
        $fileName = storeMedia($request->file('document'), strtolower($requestedKey), $filePath);
        $fileName = is_string($fileName) ? $fileName : '';
        $employeeDocument = new EmployeeDocument;
        $employeeDocument->employee_document_type_id = $request->employee_document_type_id;
        $employeeDocument->employee_id = $request->id;
        $employeeDocument->document_field = $request->document_field;
        $employeeDocument->document = $fileName;
        $employeeDocument->document_status = 2;
        $employeeDocument->save();
        DocumentUploaded::dispatch($employeeDocument, true, $request->remarks);

        return response()->json(['message' => 'Document uploaded successfully.']);
    }

    public function markDocumentAsReceived(Request $request)
    {
        /** @var EmployeeDocument|null */
        $employeeDocument = EmployeeDocument::where('id', $request->id)->first();
        if (is_null($employeeDocument)) {
            return response()->json(['message' => 'Could not upload document, please retry.'], 404);
        }
        $employeeDocument->is_physically_received = true;
        $employeeDocument->save();
        DocumentReceivedPhysically::dispatch($employeeDocument);

        return response()->json(['message' => 'Document marked as received successfully.']);
    }

    public function references(Request $request)
    {
        $employeeReferences = EmployeeReference::where('employee_id', $request->employee_id)->with('employee:id,fname,mname,lname')->oldest('employee_id')->get();

        return response()->json(['references' => $employeeReferences]);
    }

    public function updateReferenceVerification(Request $request)
    {
        /** @var EmployeeReference|null */
        $employeeReference = EmployeeReference::where('id', $request->id)->whereNull('is_verified')->first();
        if (is_null($employeeReference)) {
            return response()->json(['message' => 'Reference does not exist, please check.'], 404);
        }
        $employeeReference->is_verified = $request->status;
        $employeeReference->save();

        return response()->json(['message' => 'Reference verification status updated successfully.']);
    }

    public function resendExpiredLink(Request $request)
    {
        /** @var Employee|null */
        $employee = Employee::where('id', $request->id)->select(['id', 'personal_email', 'fname', 'mname', 'lname', 'doc_link_expiry_date', 'is_doc_link_expired'])->first();
        if (is_null($employee)) {
            return response()->json(['message' => 'Employee record not found, please check & retry.'], 404);
        }
        Mail::to($employee->personal_email)->queue(new ExpiredLinkRequested($employee->documentUploadUrl, $employee->fullName));
        $employee->doc_link_expiry_date = Carbon::today()->addDays(30)->format('Y-m-d');
        $employee->is_doc_link_expired = false;
        $employee->save();

        return response()->json(['message' => 'Link sent successfully.']);
    }

    public function resendForRejectedDocuments(Request $request)
    {
        $id = (int) $request->id;
        $rejectedEmployeeDocuments = EmployeeDocument::for($id)->rejected()->get();
        if ($rejectedEmployeeDocuments->count() < 1) {
            return response()->json(['message' => 'No rejected documents found.']);
        }
        /** @var Employee */
        $employee = $rejectedEmployeeDocuments->first()->employee;
        $documentListArr = $rejectedEmployeeDocuments->map(function (EmployeeDocument $employeeDocument) {
            return $employeeDocument->document_field ?? $employeeDocument->documentType->name;
        })->all();
        array_unshift($documentListArr, '');
        $documentList = implode("\n- ", $documentListArr);
        Mail::to($employee->personal_email)->queue(new RejectedDocumentsReupload($employee->fullName, $employee->documentUploadUrl, $documentList));
        // TODO: Confirm expiry date attribute update.
        $employee->is_doc_link_expired = false;
        // $event->employeeDocument->employee->doc_link_expiry_date = Carbon::today()->addWeek()->format('Y-m-d');
        $employee->save();
        $rejectedEmployeeDocuments->each(function (EmployeeDocument $employeeDocument) {
            DocumentReuploadMailSent::dispatch($employeeDocument);
        });

        return response()->json(['message' => 'Document reupload mail sent successfully.']);
    }

    public function view($id)
    {
        if (auth()->user()->hasPermissionTo('employee.read')) {
            $employee = Employee::where('id', $id)->first();
            $salary = Salary::where('employee_id', $id)->first();

            return ['employee' => EmployeeResource::make($employee)];
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    public function edit($id)
    {
        if (! auth()->user()->hasPermissionTo('employee.update')) {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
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
            $generatedEmployeeId = (new EmployeeService)->createUniqueEmployeeId($employee);
        }
        $headquarters = Headquarter::get();

        $employee = EmployeeResource::make($employee);

        return compact('employee', 'departments', 'managers', 'roles', 'subManagers', 'password', 'statuses', 'countryPhoneCodes', 'generatedEmployeeId', 'headquarters');
    }

    public function fetchActiveBifurcation(Request $request)
    {
        $salaryBifurcations = SalaryBifurcation::where('employee_id', $request->employee_id)->latest('valid_from')->get();

        return response()->json(['salaryBifurcations' => $salaryBifurcations]);
    }

    // public function update(EmployeeUpdateRequest $request, Employee $employee)
    // {
    //     return (new EmployeeService)->updateRecord($employee, $request);
    // }
    public function storeMedia($file, $filename)
    {
        if (! empty($file)) {
            $savelocation = 'storage/images/employees/';
            if (! file_exists($savelocation)) {
                mkdir($savelocation, 0755, true);
            }
            $imagename = $filename.'.'.$file->getClientOriginalExtension();
            Image::make($file->getRealPath())->save($savelocation.$imagename);

            return $imagename;
        }
    }

    public function toggleStatus(Request $request, Employee $employee)
    {
        return (new EmployeeService)->toggleStatus($employee);
    }

    public function pincode(Request $request)
    {
        $pin = $request->pincode;
        $pincode = 'https://api.postalpincode.in/pincode/'.$pin;
        $response = Http::withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', 'Content-Type' => 'application/json'])->get($pincode);

        return response()->json($response->body());
    }

    public function updateProfile(Request $request)
    {
        $employee = Employee::where('user_id', $request->id)->first();
        if ($employee) {
            $filename = Str::slug($employee->fullName.$employee->employee_id);
            $imageUrl = $this->storeMedia($request->file('image'), $filename);
            $employee->image = $imageUrl;
            if ($employee->save()) {
                return ApiPayload::result('message', 'Profile picture updated successfully.');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    public function destroyNew($id)
    {
        if (auth()->user()->hasPermissionTo('employee.delete')) {
            /** @var Employee|null */
            $employee = Employee::where('id', $id)->first();
            if ($employee->forceDelete()) {
                return ApiPayload::result('message', 'Employee deleted successfully.');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    public function destroy($id)
    {
        if (auth()->user()->hasPermissionTo('employee.delete')) {
            $employee = Employee::where('id', $id)->first();
            if ($employee->delete()) {
                return ApiPayload::result('message', 'Employee deleted successfully.');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    public function printAssetPolicy($id)
    {
        $employee = Employee::where('id', $id)->first();
        if ($employee) {
            $assets = Asset::where('is_recovered', '0')->where('employee_id', $employee->id)->get();
            $latestAsset = Asset::where('is_recovered', '0')->where('employee_id', $employee->id)->latest()->first();
            if ($latestAsset) {
                $issueDate = Carbon::parse($latestAsset->updated_at)->format('d F Y');
            } else {
                $issueDate = Carbon::today()->format('d F Y');
            }
            $pdf = Pdf::loadView('backend.onBoardingDoc.assetPolicy', compact('assets', 'employee', 'issueDate'));
            $filename = 'Asset_Policy-'.Str::slug($employee->fullName, '_').$employee->employee_id.'.pdf';

            return $pdf->stream($filename);
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again');
        }
    }

    public function printAgreementV2($id)
    {
        $employee = Employee::where('id', $id)->first();
        if ($employee) {
            $types = [config('variable.employee_role_id') => 'FULL-TIME EMPLOYEE', config('variable.intern_role_id') => 'FULL-TIME INTERN'];
            // Append properties to employee object
            $employee->employment_type = $types[$employee->role_id] ?? 'FULL-TIME EMPLOYEE';
            $employee->agreement_date = now()->format('d F, Y');
            if ($employee->role_id == config('variable.employee_role_id')) {
                $view = 'backend.onBoardingDoc.employeeAgreementV2';
                $filename = 'Employee_Agreement-'.Str::slug($employee->fullName, '_').$employee->employee_id.'.pdf';
            } else {
                $view = 'backend.onBoardingDoc.internAgreementV2';
                $filename = 'Intern_Agreement-'.Str::slug($employee->fullName, '_').$employee->employee_id.'.pdf';
            }
            $pdf = Pdf::loadView($view, compact('employee'));
            EmployeeDocumentAccessed::dispatch($employee, 'Agreement V2 document accessed.');

            return $pdf->stream($filename);
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again');
        }
    }

    public function printAppointmentLetter($id)
    {
        $employee = Employee::where('id', $id)->first();
        $appointmentDate = Carbon::parse($employee->appointment_date)->format('d F Y');
        $employeeName = $employee->fullName;
        $hr = Employee::where('designation_id', config('variable.hr_designation'))->latest()->first();
        $hrManager = $hr ? $hr->fullName : config('variable.hr_name');
        $salaryBifurcation = SalaryBifurcation::where('employee_id', $employee->id)->where('valid_to', '=', null)->first();
        if ($salaryBifurcation) {
            $fixedSalary = $salaryBifurcation->ctc ?? $employee->ctc ?? $employee->basic_salary * 12;
            $pdf = Pdf::loadView('backend.onBoardingDoc.appointmentLetter', compact('employee', 'appointmentDate', 'employeeName', 'hrManager', 'salaryBifurcation', 'fixedSalary'));
            $filename = 'Appointment_Letter-'.Str::slug($employee->fullName, '_').$employee->employee_id.'.pdf';
            EmployeeDocumentAccessed::dispatch($employee, 'Job Appointment letter accessed.');

            return $pdf->stream($filename);
        } else {
            return ApiPayload::result('error', "Salary Bifurcation Doesn't Exists. Please Create And Try Again.");
        }
    }

    public function convertToEmployee(Request $request)
    {
        if (auth()->user()->hasPermissionTo('employee.update')) {
            $employee = Employee::where('id', $request->id)->first();
            if ($employee) {
                $role = Role::where('id', config('variable.employee_role_id'))->first();
                $employee->role_id = $role->id;
                $user = User::where('id', $employee->user_id)->first();
                if ($user) {
                    $user->assignRole($role->name);
                }
                if ($employee->update()) {
                    return response()->json(['success' => 'Status changed successfully.']);
                } else {
                    return response()->json(['error' => 'An error occurred. Please try again.']);
                }
            } else {
                return response()->json(['error' => 'An error occurred. Please try again.']);
            }
        } else {
            return response()->json(['error' => 'Unauthorized Access.']);
        }
    }

    public function printConsent($id)
    {
        $employee = Employee::where('id', $id)->first();
        if ($employee) {
            $pdf = Pdf::loadView('backend.deboardingDoc.consent', compact('employee'));
            $filename = 'Consent_Letter-'.Str::slug($employee->fullName, '_').$employee->employee_id.'.pdf';

            return $pdf->stream($filename);
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    public function printCertificate($id)
    {
        $employee = Employee::where('id', $id)->first();
        if ($employee) {
            /** @var Designation|null */
            $designation = Designation::where('id', config('variable.hr_designation'))->select(['id', 'name'])->first();
            $designationName = $designation ? $designation->name : 'HR Manager';
            $pdf = Pdf::loadView('backend.deboardingDoc.internCertificate', compact('employee', 'designationName'));
            $filename = 'Internship_Certificate-'.Str::slug($employee->fullName, '_').$employee->employee_id.'.pdf';

            return $pdf->stream($filename);
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    public function printDocumentConsent($id)
    {
        $employee = Employee::where('id', $id)->first();
        if ($employee) {
            $pdf = Pdf::loadView('backend.deboardingDoc.documentConsent', compact('employee'));
            $filename = 'Document_Consent-'.Str::slug($employee->fullName, '_').$employee->employee_id.'.pdf';

            return $pdf->stream($filename);
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    public function printFnfSettlement($id)
    {
        $employee = Employee::where('id', $id)->first();
        if ($employee) {
            /** @var Designation|null */
            $designation = Designation::where('id', config('variable.hr_designation'))->select(['id', 'name'])->first();
            $designationName = $designation ? $designation->name : 'HR Manager';
            $pdf = Pdf::loadView('backend.deboardingDoc.fnfSettlement', compact('employee', 'designationName'));
            $filename = 'FNF_Settlement-'.Str::slug($employee->fullName, '_').$employee->employee_id.'.pdf';
            EmployeeDocumentAccessed::dispatch($employee, 'FnF Settlement letter accessed.');

            return $pdf->stream($filename);
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    public function printExperienceLetter(Request $request)
    {
        $employee = Employee::where('id', $request->id)->first();
        if ($employee) {
            $character = $request->type;
            /** @var Designation|null */
            $designation = Designation::where('id', config('variable.hr_designation'))->select(['id', 'name'])->first();
            $designationName = $designation ? $designation->name : 'HR Manager';
            $pdf = Pdf::loadView('backend.deboardingDoc.experienceLetter', compact('employee', 'character', 'designationName'));
            $filename = 'Experience_Letter-'.Str::slug($employee->fullName, '_').$employee->employee_id.'.pdf';
            EmployeeDocumentAccessed::dispatch($employee, 'Experience letter accessed.');

            return $pdf->stream($filename);
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    public function printRelievingLetter(Request $request)
    {
        $employee = Employee::where('id', $request->id)->first();
        $resignationDate = $employee->resignation_date ?? date('Y-m-d');
        $noticePeriodType = $employee->opted_for_buyout ?? 0;
        // TODO: Update for cases where someone is released "Immediately"
        $type = $request->type;
        if ($employee) {
            /** @var Designation|null */
            $designation = Designation::where('id', config('variable.hr_designation'))->select(['id', 'name'])->first();
            $designationName = $designation ? $designation->name : 'HR Manager';
            $pdf = Pdf::loadView('backend.deboardingDoc.relievingLetter', compact('employee', 'resignationDate', 'noticePeriodType', 'type', 'designationName'));
            $filename = 'Relieving_Letter-'.Str::slug($employee->fullName, '_').$employee->employee_id.'.pdf';
            EmployeeDocumentAccessed::dispatch($employee, 'Relieving letter accessed.');

            return $pdf->stream($filename);
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    public function relievingLetter($id)
    {
        try {
            /** @var Employee|null */
            $employee = Employee::where('id', $id)->select(['id', 'fname', 'mname', 'lname', 'employee_id', 'joining_date', 'exit_type', 'resignation_date', 'deboarding_date', 'designation_id', 'opted_for_buyout'])->first();
            abort_if(is_null($employee), 404, 'Employee not found.');
            $employee->load('designation:id,name');
            $type = $employee->exit_type ?? 1;
            // Consider Resignation for all those whose exit_type is null.
            $noticePeriodType = $employee->opted_for_buyout;
            /** @var Designation|null */
            $designation = Designation::where('id', config('variable.hr_designation'))->select(['id', 'name'])->first();
            $designationName = $designation ? $designation->name : 'HR Manager';
            $pdf = Pdf::loadView('backend.deboardingDoc.relievingLetter', compact('employee', 'designationName', 'type', 'noticePeriodType'));
            $filename = 'Relieving_Letter-'.Str::slug($employee->fullName, '_').$employee->employee_id.'.pdf';
            EmployeeDocumentAccessed::dispatch($employee, 'Relieving letter accessed.');

            return $pdf->stream($filename);
        } catch (\Throwable $th) {
            return ApiPayload::exception($th);
        }
    }

    public function printInternCertificate($id)
    {
        $employee = Employee::where('id', $id)->first();
        if ($employee) {
            $pdf = Pdf::loadView('backend.deboardingDoc.certificate', compact('employee'))->setPaper('a4', 'landscape');
            $filename = 'Certificate-'.Str::slug($employee->fullName, '_').$employee->employee_id.'.pdf';

            return $pdf->stream($filename);
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    public function fetchSubDepartmentAndDesignation(Request $request)
    {
        $subDepartments = SubDepartment::where('department_id', $request->id)->where('status', 1)->get();
        $designations = Designation::where('department_id', $request->id)->where('status', 1)->get();

        return response()->json(['sub_department' => $subDepartments, 'designations' => $designations], 200);
    }

    public function salaries(Request $request)
    {
        $salaryRecords = Salary::where('employee_id', $request->employee_id)->orderBy('created_at', 'desc')->get();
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

    public function printAcknowledgementLetter($id)
    {
        $employee = Employee::where('id', $id)->first();
        if ($employee) {
            $allProjects = ProjectEmployee::where('employee_id', $employee->id)->with('project')->get();
            $projects = $allProjects->pluck('project')->where('status', '1')->where('is_completed', '0');
            $pdf = Pdf::loadView('backend.deboardingDoc.acknowledgementLetter', compact('employee', 'projects'));
            $filename = 'Acknowledgement_Letter-'.Str::slug($employee->fullName, '_').$employee->employee_id.'.pdf';

            return $pdf->stream($filename);
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    public function printInternAcknowledgementLetter($id)
    {
        $employee = Employee::where('id', $id)->first();
        if ($employee) {
            $allProjects = ProjectEmployee::where('employee_id', $employee->id)->with('project')->get();
            $projects = $allProjects->pluck('project')->where('status', '1')->where('is_completed', '0');
            $pdf = Pdf::loadView('backend.deboardingDoc.internAcknowledgementLetter', compact('employee', 'projects'));
            $filename = 'Intern_Acknowledgement_Letter-'.Str::slug($employee->fullName, '_').$employee->employee_id.'.pdf';

            return $pdf->stream($filename);
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    public function printExitInterview($id)
    {
        $employee = Employee::where('id', $id)->first();
        if ($employee) {
            $pdf = Pdf::loadView('backend.deboardingDoc.exitInterview', compact('employee'));
            $filename = 'Exit_Interview-'.Str::slug($employee->fullName, '_').$employee->employee_id.'.pdf';

            return $pdf->stream($filename);
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    public function wfhStatusUpdate(Request $request)
    {
        $employee = Employee::where('user_id', $request->id)->first();
        if ($employee) {
            if ($request->status == 0 && $employee->pri_hq_id) {
                $priHq = Headquarter::where('id', $employee->pri_hq_id)->withCount(['priEmployee as priEmployees' => function ($query) {
                    $query->where('is_wfh', 0)->where('status', 1);
                }])->first();
                $priHqEmployees = $priHq->priEmployees;
                if ($priHqEmployees == $priHq->capacity) {
                    return response()->json(['error' => 'Cannot restrict from WFH as HQ- '.$priHq->name.' is already full with office only employee.']);
                }
            }
            $employee->is_wfh = $request->status;
            if ($employee->update()) {
                return response()->json(['success' => 'Status changed successfully.']);
            } else {
                return response()->json(['error' => 'An error occurred. Please try again.']);
            }
        } else {
            return response()->json(['error' => 'An error occurred. Please try again.']);
        }
    }

    public function assignDefaultProject($employeeId)
    {
        $defaultProjects = Setting::where('id', config('variable.default_project_ids'))->first();
        if ($defaultProjects) {
            $projects = explode(',', $defaultProjects->value);
            if ($projects) {
                foreach ($projects as $project) {
                    $projectEmployees = new ProjectEmployee;
                    $projectEmployees->employee_id = $employeeId;
                    $projectEmployees->project_id = $project;
                    $projectEmployees->save();
                }
            }
        }
    }

    /**
     * Creates default leave_quota record (of 0 leaves for each active leave_type) for the employee.
     */
    private function createLeaveQuota(Employee $employee)
    {
        $leaveTypes = LeaveType::where('status', true)->select(['id', 'status'])->get();
        foreach ($leaveTypes as $key => $leaveType) {
            $leaveQuota = new LeaveQuota(['leave_type_id' => $leaveType->id, 'employee_id' => $employee->id, 'credit' => 0]);
            $leaveQuota->save();
        }
    }

    /**
     * Get appointment date based on probation duration  (if on probation) and joining date.
     */
    private function getAppointmentDate(bool $isProbation, $probationDuration, $joiningDate)
    {
        $joiningDate = Carbon::parse($joiningDate);
        $appointmentDate = $joiningDate;
        if ($isProbation) {
            $tempAppointmentDate = $joiningDate->addDays($probationDuration);
            $appointmentDate = $this->afterHolidaysAndWeekends($tempAppointmentDate);
        }

        return $appointmentDate;
    }

    /**
     * Checks if a date falls on a weekend and adds day(s) to it. Also checks for
     * existing holidays on the given date and returns the date if no holidays/weekends.
     */
    private function afterHolidaysAndWeekends(Carbon $date)
    {
        while (true) {
            if ($date->isSunday()) {
                $date->addDay();

                continue;
            } elseif ($date->isSaturday()) {
                $date->addDays(2);

                continue;
            }
            $existingHoliday = Holiday::where('date', $date)->exists();
            if (! $existingHoliday) {
                break;
            } else {
                $date->addDay();
            }
        }

        return $date;
    }

    public function finishDeboard(Request $request)
    {
        DB::beginTransaction();
        try {
            /** @var Employee|null */
            $employee = Employee::where('id', $request->id)->select(['id', 'exit_status'])->first();
            abort_if(is_null($employee), Response::HTTP_NOT_FOUND, 'Record not found, please check & retry.');
            $employee->exit_status = 1;
            $employee->save();
            $filePath = 'storage/employee-documents/'.$employee->id.'/';
            $otherEmpDocType = config('variable.other_employee_document_type_id');
            $allFiles = $request->allFiles();
            foreach ($allFiles as $requestKey => $file) {
                $pos = strripos($requestKey, '_');
                if ($pos === false) {
                    continue;
                }
                $employeeDocumentFieldName = str_replace('_', ' ', $requestKey);
                $fileName = str_replace([' ', '/'], '-', strtolower($employeeDocumentFieldName));
                $fileName = storeMedia($file, $fileName, $filePath);
                $employeeDocument = EmployeeDocument::create(['employee_document_type_id' => $otherEmpDocType, 'employee_id' => $employee->id, 'document_field' => $employeeDocumentFieldName, 'document' => $fileName, 'document_status' => 2]);
                DocumentUploaded::dispatch($employeeDocument, $isAdminAction = true);
            }
            DB::commit();

            return response()->json(['message' => 'Employee deboarded successfully successfully.']);
        } catch (\Throwable $th) {
            DB::rollBack();
            logger()->error('Deboarding process error.', ['Throwable' => $th]);

            return response()->json(['message' => $th->getMessage()], $th instanceof HttpException ? $th->getStatusCode() : 500);
        }
    }

    public function resignationProcess(Request $request)
    {
        /** @var Employee|null */
        $employee = Employee::where('id', $request->id)->first();
        if (is_null($employee)) {
            return response()->json(['error' => 'Employee not found, please check & retry.']);
        }
        // Disable calculations on the backend and store as per request (discussion on 18/10/2024).
        // $tmpLastWorkingDay = Carbon::parse($request->deboarding_date);
        // $lastWorkingDay = $dateCalculator->execute($tmpLastWorkingDay);
        // $tmpFnfDate = Carbon::parse($request->fnf_date);
        // $fnfDate = $dateCalculator->execute($tmpFnfDate);
        $employee->exit_type = $request->exit_type;
        $employee->resignation_date = $request->resignation_date;
        $employee->opted_for_buyout = boolval($request->opted_for_buyout);
        $employee->buyout_amount = $request->buyout_amount;
        $employee->resignation_acceptance_date = $request->resignation_acceptance_date;
        $employee->notice_period_duration = $request->notice_period_duration;
        $employee->deboarding_date = $request->deboarding_date;
        // Last Working Day = Deboarding Date (discussion on 17/10/2024).
        $employee->fnf_date = $request->fnf_date;
        $employee->save();
        $employee->deboarding_date < date('Y-m-d') && ! $employee->is_suspended && (new EmployeeService)->toggleStatus($employee);

        return response()->json(['success' => 'Employee resignation details stored successfully']);
    }

    public function revokeResignation(Request $request)
    {
        try {
            $employee = Employee::where('id', $request->employee_id)->first();
            if (is_null($employee)) {
                return response()->json(['error' => 'Employee not found, please check & retry.']);
            }
            $employee->exit_type = null;
            $employee->exit_status = 0;
            $employee->resignation_date = null;
            $employee->opted_for_buyout = null;
            $employee->buyout_amount = null;
            $employee->resignation_acceptance_date = null;
            $employee->notice_period_duration = null;
            $employee->deboarding_date = null;
            $employee->fnf_date = null;
            $employee->save();

            return response()->json(['success' => 'Employee resignation revoked successfully.']);
        } catch (\Throwable $th) {
            return response()->json(['error' => $th->getMessage()]);
        }
    }

    public function updateResignationDetails(Request $request)
    {
        /** @var bool $adminRole */
        $adminRole = auth()->user()->hasRole('admin');
        /** @var Employee|null */
        $employee = Employee::where('id', $request->id)->when($adminRole, function ($query) {
            $query->select(['id', 'resignation_date', 'opted_for_buyout', 'buyout_amount', 'resignation_acceptance_date', 'notice_period_duration', 'deboarding_date', 'fnf_date', 'email_address', 'is_suspended']);
        }, function ($query) {
            $query->select(['id', 'deboarding_date', 'fnf_date', 'email_address', 'is_suspended']);
        })->first();
        if (is_null($employee)) {
            return response()->json(['error' => 'Employee not found, please check & retry.']);
        }
        if ($adminRole) {
            $employee->exit_type = $request->exit_type;
            $employee->resignation_date = $request->resignation_date;
            $employee->opted_for_buyout = boolval($request->opted_for_buyout);
            $employee->buyout_amount = $request->buyout_amount;
            $employee->resignation_acceptance_date = $request->resignation_acceptance_date;
            $employee->notice_period_duration = $request->notice_period_duration;
        }
        $employee->deboarding_date = $request->deboarding_date;
        $employee->fnf_date = $request->fnf_date;
        $employee->save();
        $employee->deboarding_date < date('Y-m-d') && ! $employee->is_suspended && (new EmployeeService)->toggleStatus($employee);

        return response()->json(['success' => 'Employee resignation details updated successfully.']);
    }

    public function generateEmailAddress(Request $request)
    {
        $generatedEmailAddress = (new EmployeeService)->generateUniqueEmailAddress($request->dob, $request->fname, $request->lname);

        return response()->json(['generatedEmailAddress' => $generatedEmailAddress]);
    }

    public function createNewUser(Request $request, Employee $employee)
    {
        return (new EmployeeService)->createNewUser($employee);
    }

    public function activateEmployee(Request $request, Employee $employee)
    {
        $employee->status = 1;
        $employee->save();

        return response()->json(['message' => 'Employee status updated successfully.']);
    }

    public function hrReferenceAdd(Request $request, Employee $employee)
    {
        $request->validate(['name' => 'required|max:191', 'email' => 'required|email|max:191', 'organization' => 'required|max:191', 'designation' => 'required|max:191']);
        $phone = $request->phone ? $request->country_code ? $request->country_code.'-'.$request->phone : $request->phone : null;
        $employeeReference = new EmployeeReference(['employee_id' => $employee->id, 'name' => $request->name, 'phone' => $phone, 'email' => $request->email, 'designation' => $request->designation, 'organization' => $request->organization]);
        $employeeReference->save();

        return response()->json(['message' => 'Reference added successfully.']);
    }

    public function personalDetails(PersonalDetailRequest $request, Employee $employee)
    {
        return (new EmployeeService)->updateRecord($employee, $request, 'personal-details');
    }

    public function emergencyDetails(EmergencyDetailRequest $request, Employee $employee)
    {
        return (new EmployeeService)->updateRecord($employee, $request, 'emergency-details');
    }

    public function addressDetails(AddressDetailRequest $request, Employee $employee)
    {
        return (new EmployeeService)->updateRecord($employee, $request, 'address-details');
    }

    public function workDetails(WorkDetailRequest $request, Employee $employee)
    {
        return (new EmployeeService)->updateRecord($employee, $request, 'work-details');
    }

    public function additionalWorkDetails(AdditionalWorkDetailRequest $request, Employee $employee)
    {
        return (new EmployeeService)->updateRecord($employee, $request, 'additional-work-details');
    }

    public function bankingDetails(BankingDetailRequest $request, Employee $employee)
    {
        return (new EmployeeService)->updateRecord($employee, $request, 'bank-details');
    }

    public function salaryDetails(SalaryDetailRequest $request, Employee $employee)
    {
        return (new EmployeeService)->updateRecord($employee, $request, 'salary-details');
    }

    public function extendNoticePeriod(Request $request, Employee $employee)
    {
        return (new EmployeeService)->extendNoticePeriod($request, $employee);
    }

    public function duesData(Employee $employee)
    {
        return (new EmployeeService)->getDuesData($employee);
    }

    public function completeFnf(Request $request, Employee $employee)
    {
        return (new EmployeeService)->completeFnf($employee);
    }

    public function generateOfferLetter(Request $request)
    {
        /** @var ?Employee $employeeRecord */
        $employeeRecord = Employee::where('id', $request->id)->select(['id', 'fname', 'mname', 'lname', 'reporting_manager_id', 'joining_date', 'basic_salary', 'ctc', 'designation_id', 'probation_period', 'role_id', 'duration'])->with(['reportingManager:id,name', 'designation:id,name'])->first();
        if (is_null($employeeRecord)) {
            return ApiPayload::result('error', 'Employee record not found.');
        }
        $candidateName = $employeeRecord->fullName;
        $reportingManager = $employeeRecord->reporting_manager_id ? $employeeRecord->reportingManager->name : 'N/A';
        $joiningDate = Carbon::parse($employeeRecord->joining_date)->format('d F, Y');
        $offerDate = Carbon::parse($request->offer_letter_date)->format('d F, Y');
        $salaryBifurcation = SalaryBifurcation::where('employee_id', $employeeRecord->id)->where('valid_to', null)->first();
        $fixedSalary = $salaryBifurcation ? $salaryBifurcation->ctc : $employeeRecord->ctc ?? $employeeRecord->basic_salary * 12;
        $designation = $employeeRecord->designation_id ? $employeeRecord->designation->name : 'N/A';
        $probationPeriod = $employeeRecord->probation_period;
        $employee = $employeeRecord->role_id == config('variable.employee_role_id');
        $intern = $employeeRecord->role_id == config('variable.intern_role_id');
        $duration = $employeeRecord->duration.' Months';
        EmployeeDocumentAccessed::dispatch($employeeRecord, 'Offer Letter document generated.');

        return Pdf::loadView('backend.onBoardingDoc.offerLetter', compact('candidateName', 'reportingManager', 'joiningDate', 'fixedSalary', 'probationPeriod', 'designation', 'employee', 'intern', 'duration', 'offerDate'))->stream('Offer_Letter_'.str_replace(' ', '_', $candidateName).'.pdf');
    }

    public function removeDocumentRecord(Request $request)
    {
        if (auth()->user()->cannot('employee.remove_document')) {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }
        $employeeDocument = EmployeeDocument::where('id', $request->id)->first();
        if (! $employeeDocument) {
            return response()->json(['message' => 'Record not found.'], 404);
        }
        $employeeDocument->delete();

        return response()->json(['message' => 'Record removed successfully.']);
    }

    public function createMailAccount(Request $request, Employee $employee)
    {
        return (new EmployeeService)->createEmail($employee);
    }
}
