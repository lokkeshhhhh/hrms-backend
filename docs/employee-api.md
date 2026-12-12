# Employee API reference

This reference covers all 85 registrations in [routes/api/employee.php](../routes/api/employee.php) including 81 protected employee routes, two canonical public upload routes, and two public compatibility paths.

## Contents

- [Access and database conventions](#access-and-database-conventions)
- [Employee lifecycle schema](#employee-lifecycle-schema)
- [Public candidate uploads](#public-candidate-uploads)
- [Directory and onboarding](#directory-and-onboarding)
- [Documents and references](#documents-and-references)
- [Employee details and lookups](#employee-details-and-lookups)
- [Accounts and self-service](#accounts-and-self-service)
- [Career history and employment changes](#career-history-and-employment-changes)
- [Offboarding and settlement](#offboarding-and-settlement)
- [Letters and forms](#letters-and-forms)

## Access and database conventions

- Protected routes use Sanctum, the active-user check, and every permission shown for the route. Public candidate routes use an encrypted employee token and throttling at 15 requests per minute. Upload submissions also validate reCAPTCHA. [Middleware registration](../bootstrap/app.php) · [EnsureUserIsActive](../app/Http/Middleware/EnsureUserIsActive.php) · [Permission](../app/Enums/Permission.php) · [Permission catalog](../config/hrms-permissions.php) · [Encrypt](../app/Traits/Encrypt.php)
- An employee row ID is `employees.id`. The issued employee code is `employees.employee_id`. The attached login uses `employees.user_id`. Route parameters and body fields identify different record types in some workflows, which each route documents. [Employee](../app/Models/Employee.php)
- **Reads** and **Writes** list the tables used by the handler, validation, relationships, and downstream actions. The common access checks can use `users`, `employees`, `personal_access_tokens`, and the Spatie tables `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, and `role_has_permissions`. Those checks are shared by protected routes. A write to `queues` applies when mail uses the database queue. External calls and private files are described in the route logic. [User](../app/Models/User.php) · [Queue configuration](../config/queue.php) · [PrivateMedia](../app/Support/PrivateMedia.php)
- Most structured responses use the module resource wrapper. Routes can also return a direct JSON response, a PDF, or a private attachment. [ApiController](../app/Http/Controllers/Api/ApiController.php) · [ModuleDataResource](../app/Http/Resources/ModuleDataResource.php) · [ApiPayload](../app/Support/ApiPayload.php)
- The staged workflow starts with a candidate record, then document collection and review, followed by ID and work email assignment, HRMS account creation, and mailbox provisioning. HRMS account creation checks identity, role, and both email addresses. Document approval remains an HR workflow step without an account-creation gate. [OnboardingService::storeInitialData](../app/Services/Employee/OnboardingService.php#L96) · [EmployeeAccountService::createNewUser](../app/Services/Employee/EmployeeAccountService.php#L58) · [EmployeeAccountService::createEmail](../app/Services/Employee/EmployeeAccountService.php#L141)

The invitation, expired-link, rejected-document, HRMS credentials, and webmail credential mailables each reference a view that is missing from this checkout. The routes show where the messages are queued. Delivering those messages requires the corresponding templates. [EmployeeJoiningConfirmed](../app/Mail/EmployeeJoiningConfirmed.php) · [ExpiredLinkRequested](../app/Mail/ExpiredLinkRequested.php) · [RejectedDocumentsReupload](../app/Mail/RejectedDocumentsReupload.php) · [EmployeeCredentialsGenerated](../app/Mail/EmployeeCredentialsGenerated.php) · [WebmailAccountCreated](../app/Mail/WebmailAccountCreated.php)

## Employee lifecycle schema

| Table | Purpose |
| --- | --- |
| [users](../database/migrations/2026_12_12_182259_create_users_table.php) | HRMS login accounts and document workflow actors. |
| [activity_log](../database/migrations/2026_12_12_182302_create_activity_log_table.php) | Audit trail for private employee document downloads. |
| [departments](../database/migrations/2026_12_12_192347_create_departments_table.php) | Top-level organization units. |
| [sub_departments](../database/migrations/2026_12_12_192348_create_sub_departments_table.php) | Teams within a department. |
| [designations](../database/migrations/2026_12_12_192349_create_designations_table.php) | Department and optional team assignments for job titles. |
| [headquarters](../database/migrations/2026_12_12_192350_create_headquarters_table.php) | Primary and secondary offices. |
| [employees](../database/migrations/2026_12_12_192351_create_employees_table.php) | Employee identity, typed organization, employment, and payroll columns, grouped JSONB details, lifecycle status, and references. |
| [employee_document_types](../database/migrations/2026_12_12_182303_create_employee_document_types_table.php) | Document category, instructions, upload rules, and default request flags. |
| [employee_document_requests](../database/migrations/2026_12_12_192352_create_employee_document_requests_table.php) | Employee document assignments, due dates, status, and JSONB notes. |
| [employee_documents](../database/migrations/2026_12_12_192354_create_employee_documents_table.php) | One private file per submission, with review, physical receipt, and JSONB notes. |
| [career_histories](../database/migrations/2026_12_12_192353_create_career_histories_table.php) | Career updates and snapshots of previous organization and compensation details. |

Shared tables used by individual routes include role data, salary records, leave quotas, and project memberships. A database created with only the active employee lifecycle migrations needs the shared schema for those branches. The archived schema lists those tables for reference. [Local setup](../README.md) · [Archived schema](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php)

### Employee detail objects

Detail write routes accept JSON objects with the keys below that belong to the route. Existing flat request fields are also accepted where applicable. The API rejects unknown object keys. PostgreSQL enforces the shape of stored JSONB objects and the type and constraints of individual columns. Department, sub-department and designation are required for both onboarding paths. The API checks that the sub-department and designation belong to the selected department and that a team-specific designation matches the selected sub-department. Foreign keys reference departments, sub-departments, designations, offices, and manager accounts.

| Object | Fields |
| --- | --- |
| `contact_details` | `primary_phone` and optional `secondary_phone` objects with `country_code` and `mobile_number`, plus `personal_email` |
| `address` | `address_line_one`, `address_line_two`, `address_line_three`, `city`, `state`, `country`, `zip_code` |
| `bank_details` | `bank_name`, `branch_name`, `account_number`, `ifsc_code`, `upi_id` |
| `emergency_contact_details` | `blood_group` and up to five `contacts` with `name`, `country_code`, `phone_number`, and `relation` |
| `payroll_details` | `ctc`, `uan_number`, `esic_number` |
| `organization_details` | `department_id`, `sub_department_id`, `designation_id`, `pri_hq_id`, `sec_hq_id`, `people_manager_id`, `sub_manager_id`, `reporting_manager_id` |
| `document_details` | `doc_link_expiry_date`, `is_doc_link_expired`, `received_documents` |
| `employment_details` | `joining_date`, `is_probation`, `probation_period`, `appointment_date`, `resignation_date`, `resignation_acceptance_date`, `notice_period_duration`, `fnf_date`, `deboarding_date` |

`organization_details`, `employment_details`, and `payroll_details` group related fields in the API. Their values are stored as individual PostgreSQL columns. Employment dates use the date type and CTC uses `numeric(12,2)`. The API validates CTC as nonnegative with up to two decimal places, employment periods as nonnegative whole numbers, and UAN and ESIC as 12- and 17-digit strings.

The joining date is required. Direct onboarding can provide `document_details.received_documents` as a list of labels. HRMS manages the upload-link expiry date and closure flag.

Age is calculated from date of birth. Annual CTC appears in `payroll_details` in the API. Monthly CTC is derived when needed, and actual basic pay remains part of salary calculations. The probation flag in the employment object records the employee’s probation terms. The status enum represents their current workflow stage. [Employee details validation](../app/Http/Requests/Employee/EmployeeDetailsRequest.php) · [Employee model](../app/Models/Employee.php)

| Employee status | Values |
| --- | --- |
| Employment and access | `0` inactive, `1` active, `2` onboarding, `3` suspended, `4` hidden, `5` probation |
| Separation recorded | `6` resigned, `7` terminated |
| Deboarded | `8` resigned, `9` terminated |
| Settlement complete | `10` resigned, `11` terminated |
| Access suspended during pending separation | `12` resigned, `13` terminated |

Submission states are `0` rejected, `1` accepted, and `2` pending verification. Document request states are `0` rejected, `1` fulfilled, `2` pending verification, `3` pending upload, and `4` pending physical receipt. Reference results are null until reviewed, then `0` failed or `1` verified. [EmployeeStatus](../app/Enums/Employee/EmployeeStatus.php) · [DocumentStatus](../app/Enums/Employee/DocumentStatus.php) · [DocumentRequestStatus](../app/Enums/Employee/DocumentRequestStatus.php) · [ReferenceStatus](../app/Enums/Employee/ReferenceStatus.php)

## Public candidate uploads

The upload form receives one `upload_key` per request, in the form `documents[<requestId>]`. Each request exposes its current policy under `document_type`. Send one file for each mandatory type and include optional files as needed. When the type requires details, send `document_metadata[<requestId>][document_number]`, `issue_date`, `expiry_date`, and `issuing_authority` using the same nested format. Dates use `YYYY-MM-DD` and the expiry date must be on or after the issue date if both are supplied. Legacy named upload fields still work when a name identifies one request. A past due date remains visible and the token expiry governs upload access.

### `GET /api/employee-onboarding/{hashedID}`

**Route name** `employee.uploadDocumentsReferences` · **Access** Public candidate token

Decrypts the token and loads pending or rejected requests if the link is open and within its expiry date. Returns request IDs, upload keys, policy and due-date information, supported phone codes, and the reference count. Invalid tokens return 400. Each public entry sets `document_url` to null.

- **Reads** [employees](../app/Models/Employee.php), [employee_document_requests](../app/Models/EmployeeDocumentRequest.php), [employee_document_types](../app/Models/EmployeeDocumentType.php), [countries](../app/Models/Country.php).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L19) · [EmployeeDocumentController::uploadDocumentsReferences](../app/Http/Controllers/Api/Employee/EmployeeDocumentController.php#L56) · [DocumentService::uploadDocumentsReferences](../app/Services/Employee/DocumentService.php#L86) · [Encrypt](../app/Traits/Encrypt.php) · [DocumentRequestStatus](../app/Enums/Employee/DocumentRequestStatus.php)

### `POST /api/employee-onboarding/submissions`

**Route name** `employee.storeDocumentsAndReferences` · **Access** Public candidate token

Validates multipart `id` (the encrypted token), `g-recaptcha-response`, files, metadata, and optional references. Expired or closed links return HTTP 410. References accept a list or the legacy separate arrays for each field. Locks the employee and requests before checking the current policies. Each accepted file creates a submission and leaves earlier submissions intact. The request advances according to its verification and physical-receipt requirements. Adds references if the employee has none and closes the link for review. Storage is cleaned up if the transaction fails.

- **Reads** [employees](../app/Models/Employee.php), [employee_document_requests](../app/Models/EmployeeDocumentRequest.php), [employee_document_types](../app/Models/EmployeeDocumentType.php).
- **Writes** [employees](../app/Models/Employee.php), [employee_document_requests](../app/Models/EmployeeDocumentRequest.php), [employee_documents](../app/Models/EmployeeDocument.php).
- **Code** [Route declaration](../routes/api/employee.php#L20) · [EmployeeDocumentController::storeDocumentsAndReferences](../app/Http/Controllers/Api/Employee/EmployeeDocumentController.php#L61) · [OnboardingSubmissionRequest](../app/Http/Requests/Employee/Document/OnboardingSubmissionRequest.php#L33) · [DocumentService::storeDocumentsAndReferences](../app/Services/Employee/DocumentService.php#L137) · [DocumentUploadPolicy](../app/Services/Employee/DocumentUploadPolicy.php) · [ReferenceService::append](../app/Services/Employee/ReferenceService.php#L41) · [Encrypt](../app/Traits/Encrypt.php) · [Recaptcha](../app/Rules/Recaptcha.php) · [PrivateMedia](../app/Support/PrivateMedia.php)

### `GET /api/upload-documents-and-references/{hashedID}`

**Route name** Compatibility alias · **Access** Public candidate token

Compatibility endpoint for previously issued links. It uses the canonical GET workflow with the same token, expiry, policy, and upload fields.

- **Reads** [employees](../app/Models/Employee.php), [employee_document_requests](../app/Models/EmployeeDocumentRequest.php), [employee_document_types](../app/Models/EmployeeDocumentType.php), [countries](../app/Models/Country.php).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L24) · [EmployeeDocumentController::uploadDocumentsReferences](../app/Http/Controllers/Api/Employee/EmployeeDocumentController.php#L56) · [DocumentService::uploadDocumentsReferences](../app/Services/Employee/DocumentService.php#L86) · [Encrypt](../app/Traits/Encrypt.php)

### `POST /api/store-uploaded-documents-and-references`

**Route name** Compatibility alias · **Access** Public candidate token

Compatibility endpoint for existing upload clients. It uses the canonical POST workflow with the same upload policies, private storage, submission history, and link closure.

- **Reads** [employees](../app/Models/Employee.php), [employee_document_requests](../app/Models/EmployeeDocumentRequest.php), [employee_document_types](../app/Models/EmployeeDocumentType.php).
- **Writes** [employees](../app/Models/Employee.php), [employee_document_requests](../app/Models/EmployeeDocumentRequest.php), [employee_documents](../app/Models/EmployeeDocument.php).
- **Code** [Route declaration](../routes/api/employee.php#L25) · [EmployeeDocumentController::storeDocumentsAndReferences](../app/Http/Controllers/Api/Employee/EmployeeDocumentController.php#L61) · [OnboardingSubmissionRequest](../app/Http/Requests/Employee/Document/OnboardingSubmissionRequest.php#L33) · [DocumentService::storeDocumentsAndReferences](../app/Services/Employee/DocumentService.php#L137) · [DocumentUploadPolicy](../app/Services/Employee/DocumentUploadPolicy.php) · [ReferenceService::append](../app/Services/Employee/ReferenceService.php#L41) · [Encrypt](../app/Traits/Encrypt.php) · [Recaptcha](../app/Rules/Recaptcha.php) · [PrivateMedia](../app/Support/PrivateMedia.php)

## Directory and onboarding

### `GET /api/employees`

**Route name** `employee.index` · **Access** `employee.view` and `employee.directory.access`

Returns visible active, exiting, and onboarding employees as separate lists. Resigned and terminated employees appear in the exiting list until settlement. Includes counts for references and document requests by status, plus `pending_email_creation` as 0 or 1 from the employee’s mailbox flag. Also returns active organization and document options, career update dropdowns, configured employee roles, and phone codes.

- **Reads** [employees](../app/Models/Employee.php), [employee_document_requests](../app/Models/EmployeeDocumentRequest.php), [departments](../app/Models/Department.php), [sub_departments](../app/Models/SubDepartment.php), [designations](../app/Models/Designation.php), [roles](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L1241), [model_has_roles](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L966), [dropdowns](../app/Models/Dropdown.php), [employee_document_types](../app/Models/EmployeeDocumentType.php), [countries](../app/Models/Country.php).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L31) · [EmployeeController::index](../app/Http/Controllers/Api/Employee/EmployeeController.php#L18) · [EmployeeService::index](../app/Services/Employee/EmployeeService.php#L31) · [EmployeeStatus](../app/Enums/Employee/EmployeeStatus.php) · [DocumentRequestStatus](../app/Enums/Employee/DocumentRequestStatus.php) · [Employee configuration](../config/variable.php)

### `GET /api/employees/archived`

**Route name** `employee.archived` · **Access** `employee.archive.view` and `employee.directory.access`

Returns employees marked inactive or hidden, together with document request and reference counts, `pending_email_creation` flag, the actor's role, and country phone codes. Employees removed by soft deletion are excluded by the model's soft-delete scope.

- **Reads** [employees](../app/Models/Employee.php), [employee_document_requests](../app/Models/EmployeeDocumentRequest.php), [departments](../app/Models/Department.php), [sub_departments](../app/Models/SubDepartment.php), [designations](../app/Models/Designation.php), [roles](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L1241), [model_has_roles](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L966), [countries](../app/Models/Country.php).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L32) · [EmployeeController::index](../app/Http/Controllers/Api/Employee/EmployeeController.php#L18) · [EmployeeService::index](../app/Services/Employee/EmployeeService.php#L31) · [EmployeeStatus](../app/Enums/Employee/EmployeeStatus.php) · [DocumentRequestStatus](../app/Enums/Employee/DocumentRequestStatus.php)

### `GET /api/employees/{id}`

**Route name** `employee.view` · **Access** `employee.profile.view` and `employee.directory.access`

Finds one employee by numeric row ID and serializes it through EmployeeResource. The caller's permissions determine which personal, emergency, banking, and salary fields are exposed and whether the document upload URL is included.

- **Reads** [employees](../app/Models/Employee.php).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L33) · [EmployeeController::view](../app/Http/Controllers/Api/Employee/EmployeeController.php#L23) · [EmployeeService::view](../app/Services/Employee/EmployeeService.php#L71) · [EmployeeResource](../app/Http/Resources/EmployeeResource.php) · [Encrypt](../app/Traits/Encrypt.php)

### `GET /api/employees/{id}/edit`

**Route name** `employee.edit` · **Access** `employee.profile.edit.view` and `employee.update`

Loads the employee and salary bifurcations ordered by validity date. Returns eligible managers, employee and organization options, countries, HQs, status options, and a generated password suggestion. If the employee has no issued ID, returns a department-based ID suggestion. Submit the suggestion through the work-settings route to save it.

- **Reads** [employees](../app/Models/Employee.php), [salary_bifurcations](../app/Models/SalaryBifurcation.php), [users](../app/Models/User.php), [roles](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L1241), [model_has_roles](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L966), [departments](../app/Models/Department.php), [designations](../app/Models/Designation.php), [sub_departments](../app/Models/SubDepartment.php), [countries](../app/Models/Country.php), [headquarters](../app/Models/Headquarter.php).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L34) · [EmployeeController::edit](../app/Http/Controllers/Api/Employee/EmployeeController.php#L28) · [EmployeeService::edit](../app/Services/Employee/EmployeeService.php#L76) · [EmployeeIdService](../app/Services/Employee/EmployeeIdService.php) · [EmployeeResource](../app/Http/Resources/EmployeeResource.php) · [Employee configuration](../config/variable.php)

### `DELETE /api/employees/{id}`

**Route name** `employee.destroy` · **Access** `employee.record.delete` and `employee.delete`

Soft-deletes the employee by writing `deleted_at`. The employee row and its issued code stay in the database.

- **Reads** [employees](../app/Models/Employee.php).
- **Writes** [employees](../app/Models/Employee.php).
- **Code** [Route declaration](../routes/api/employee.php#L35) · [EmployeeController::destroy](../app/Http/Controllers/Api/Employee/EmployeeController.php#L63) · [EmployeeService::destroy](../app/Services/Employee/EmployeeService.php#L156) · [EmployeeStatus](../app/Enums/Employee/EmployeeStatus.php)

### `POST /api/employees`

**Route name** `adminemployee.store` · **Access** `employee.onboarding.create` and `employee.create`

Creates a candidate in status `2` after checking role assignment and verifying that the selected active sub-department and designation belong to the department. The request requires an appointment date, and the saved appointment date is calculated from the joining date and probation. Weekends and applicable holidays are skipped when probation applies. Returns 201 with the employee record. Account creation is a later action.

- **Reads** [countries](../app/Models/Country.php), [departments](../app/Models/Department.php), [sub_departments](../app/Models/SubDepartment.php), [designations](../app/Models/Designation.php), [roles](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L1241), [holidays](../app/Models/Holiday.php).
- **Writes** [employees](../app/Models/Employee.php).
- **Code** [Route declaration](../routes/api/employee.php#L40) · [OnboardingController::storeInitialData](../app/Http/Controllers/Api/Employee/OnboardingController.php#L29) · [OnboardingService::storeInitialData](../app/Services/Employee/OnboardingService.php#L96) · [InitialEmployeeCreationRequest](../app/Http/Requests/Employee/InitialEmployeeCreationRequest.php#L24) · [RoleAssignment](../app/Support/RoleAssignment.php) · [EmploymentSetupService](../app/Services/Employee/EmploymentSetupService.php) · [DateCalculator](../app/Actions/DateCalculator.php) · [EmployeeStatus](../app/Enums/Employee/EmployeeStatus.php)

### `GET /api/employees/onboarding/options`

**Route name** `employee.create` · **Access** `employee.onboarding.options.view` and `employee.create`

Returns the form options for employee creation. Lists current managers with employee records, active department and designation options, configured employment roles, active visible employees, and countries. Also returns a randomly generated password suggestion.

- **Reads** [users](../app/Models/User.php), [roles](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L1241), [model_has_roles](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L966), [employees](../app/Models/Employee.php), [departments](../app/Models/Department.php), [designations](../app/Models/Designation.php), [countries](../app/Models/Country.php).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L41) · [OnboardingController::create](../app/Http/Controllers/Api/Employee/OnboardingController.php#L17) · [OnboardingService::create](../app/Services/Employee/OnboardingService.php#L34) · [Employee configuration](../config/variable.php)

### `POST /api/employees/onboarding/direct`

**Route name** `employee.store` · **Access** `employee.onboarding.create_with_account` and `employee.create`

Creates the HRMS user and employee in one transaction after checking the supplied employee code, work email, and role. An optional photo is stored, the appointment date is calculated, and leave quotas and configured default projects are initialized. The employee is marked as awaiting mailbox provisioning. A second transaction attempts provisioning after the records commit and clears the flag on success. The account starts suspended unless a hidden or inactive status applies. Restoring access starts probation if the employee is still within their probation period.

- **Reads** [employees](../app/Models/Employee.php), [users](../app/Models/User.php), [roles](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L1241), [departments](../app/Models/Department.php), [designations](../app/Models/Designation.php), [sub_departments](../app/Models/SubDepartment.php), [holidays](../app/Models/Holiday.php), [leave_types](../app/Models/LeaveType.php), [leave_quotas](../app/Models/LeaveQuota.php), [settings](../app/Models/Setting.php), [project_employees](../app/Models/ProjectEmployee.php).
- **Writes** [users](../app/Models/User.php), [model_has_roles](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L966), [employees](../app/Models/Employee.php), [leave_quotas](../app/Models/LeaveQuota.php), [project_employees](../app/Models/ProjectEmployee.php).
- **Code** [Route declaration](../routes/api/employee.php#L42) · [OnboardingController::store](../app/Http/Controllers/Api/Employee/OnboardingController.php#L22) · [OnboardingService::store](../app/Services/Employee/OnboardingService.php#L48) · [EmployeeRequest](../app/Http/Requests/Employee/EmployeeRequest.php#L11) · [EmployeeIdService](../app/Services/Employee/EmployeeIdService.php) · [EmployeeAccountService::createAccount](../app/Services/Employee/EmployeeAccountService.php#L45) · [EmployeePhotoService](../app/Services/Employee/EmployeePhotoService.php) · [EmploymentSetupService](../app/Services/Employee/EmploymentSetupService.php) · [DateCalculator](../app/Actions/DateCalculator.php) · [RoleAssignment](../app/Support/RoleAssignment.php) · [EmployeeEmailService](../app/Services/Employee/EmployeeEmailService.php) · [Employee configuration](../config/variable.php)

### `POST /api/employees/onboarding/invitations`

**Route name** `employee.sendJoiningConfirmationEmail` · **Access** `employee.onboarding.invitation.send`

Accepts employee row `id`, recipient, subject, and body. Select requests using `document_fields`, `other_document_fields`, or `document_requests` objects. Each object specifies `employee_document_type_id` and can provide `document_field`, `due_date`, and `remarks` for a new request. Mandatory upload and physical receipt follow the selected type. The email must match a saved personal email. Opens the link for 30 days, records the requester and notes, and queues the invitation after commit. The legacy custom-label list uses the configured active Other type.

- **Reads** [employees](../app/Models/Employee.php), [employee_document_requests](../app/Models/EmployeeDocumentRequest.php), [employee_document_types](../app/Models/EmployeeDocumentType.php).
- **Writes** [employees](../app/Models/Employee.php), [employee_document_requests](../app/Models/EmployeeDocumentRequest.php), [queues](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L1157).
- **Code** [Route declaration](../routes/api/employee.php#L43) · [OnboardingController::sendJoiningConfirmationEmail](../app/Http/Controllers/Api/Employee/OnboardingController.php#L36) · [JoiningConfirmationRequest](../app/Http/Requests/Employee/JoiningConfirmationRequest.php#L20) · [OnboardingService::sendJoiningConfirmationEmail](../app/Services/Employee/OnboardingService.php#L108) · [DocumentService::requestDocuments](../app/Services/Employee/DocumentService.php#L185) · [EmployeeJoiningConfirmed](../app/Mail/EmployeeJoiningConfirmed.php) · [Encrypt](../app/Traits/Encrypt.php) · [Employee configuration](../config/variable.php)

### `POST /api/employees/onboarding/invitations/resend`

**Route name** `employee.resendExpiredLink` · **Access** `employee.onboarding.invitation.resend`

Reopens document submission for 30 days for the selected employee and queues an email to the saved personal address after commit. Requires a personal email. The route can also reopen an already open link.

- **Reads** [employees](../app/Models/Employee.php).
- **Writes** [employees](../app/Models/Employee.php), [queues](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L1157).
- **Code** [Route declaration](../routes/api/employee.php#L44) · [OnboardingController::resendExpiredLink](../app/Http/Controllers/Api/Employee/OnboardingController.php#L43) · [OnboardingService::resendExpiredLink](../app/Services/Employee/OnboardingService.php#L133) · [EmployeeRecordRequest](../app/Http/Requests/Employee/EmployeeRecordRequest.php#L9) · [Encrypt](../app/Traits/Encrypt.php) · [ExpiredLinkRequested](../app/Mail/ExpiredLinkRequested.php)

### `POST /api/employees/{employee}/onboarding/activate`

**Route name** `employee.activate` · **Access** `employee.onboarding.activate`

Activates an onboarding employee as Active or Probation according to their appointment date. Account creation and suspension are handled separately. First-time ID and work email assignment through work settings requires the employee to still be in Onboarding.

- **Reads** [employees](../app/Models/Employee.php).
- **Writes** [employees](../app/Models/Employee.php).
- **Code** [Route declaration](../routes/api/employee.php#L45) · [OnboardingController::activateEmployee](../app/Http/Controllers/Api/Employee/OnboardingController.php#L57) · [OnboardingService::activateEmployee](../app/Services/Employee/OnboardingService.php#L164) · [EmployeeStatus](../app/Enums/Employee/EmployeeStatus.php) · [EmployeeDetailsService::updateAdditionalWorkDetails](../app/Services/Employee/EmployeeDetailsService.php#L46)

### `DELETE /api/employees/{id}/onboarding`

**Route name** `employee.destroyNew` · **Access** `employee.onboarding.delete` and `employee.delete`

Locks and permanently deletes an onboarding record only when it has no linked user account. Requests, their submissions, and JSONB notes are deleted by foreign-key cascades. A linked record such as career history can prevent deletion. This operation leaves private files on disk.

- **Reads** [employees](../app/Models/Employee.php).
- **Writes** [employees](../app/Models/Employee.php), [employee_document_requests](../app/Models/EmployeeDocumentRequest.php), [employee_documents](../app/Models/EmployeeDocument.php).
- **Code** [Route declaration](../routes/api/employee.php#L50) · [EmployeeController::destroyNew](../app/Http/Controllers/Api/Employee/EmployeeController.php#L58) · [EmployeeService::destroyNew](../app/Services/Employee/EmployeeService.php#L145) · [EmployeeStatus](../app/Enums/Employee/EmployeeStatus.php) · [employee_document_requests migration](../database/migrations/2026_12_12_192352_create_employee_document_requests_table.php) · [employee_documents migration](../database/migrations/2026_12_12_192354_create_employee_documents_table.php) · [career_histories migration](../database/migrations/2026_12_12_192353_create_career_histories_table.php)

## Documents and references

Document type categories use the following JSON values. `identity_proof`, `address_proof`, `educational`, `previous_employment`, `banking_and_financial`, `legal_and_compliance`, `medical`, `professional_certifications`, `personal`, and `other`. [EmployeeDocumentCategory](../app/Enums/Employee/EmployeeDocumentCategory.php)

Document types apply the same upload and physical receipt requirements to all their requests. The default policy allows one PDF up to 2,048 KB per submission and requires HR verification for uploaded files. Upload, physical receipt, and document details are optional by default. Types can change file formats and size, require an upload, require details or a physical copy, and bypass HR verification. [EmployeeDocumentTypeRequest](../app/Http/Requests/Employee/EmployeeDocumentTypeRequest.php) · [DocumentUploadPolicy](../app/Services/Employee/DocumentUploadPolicy.php)

The admin list returns the stable request `id` and the current `submission_id`. Use the request ID for actions and each submission's URL for downloads. Pass `submission_id` when reviewing, replacing, receiving, or removing a document to reject stale actions with HTTP 409. Older submissions remain available while their request is active.

### `GET /api/employees/document-types`

**Route name** `employeeDocumentTypes.index` · **Access** `employee.document_types.view`

Lists active and inactive document types with their upload policies. Results are sorted by `sort_order`, then by name.

- **Reads** [employee_document_types](../app/Models/EmployeeDocumentType.php).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L55) · [EmployeeDocumentController::documentTypes](../app/Http/Controllers/Api/Employee/EmployeeDocumentController.php#L25) · [DocumentService::documentTypes](../app/Services/Employee/DocumentService.php#L32) · [employee_document_types migration](../database/migrations/2026_12_12_182303_create_employee_document_types_table.php) · [EmployeeDocumentType](../app/Models/EmployeeDocumentType.php)

### `POST /api/employees/document-types`

**Route name** `employeeDocumentTypes.store` · **Access** `employee.document_types.create`

Creates a type with a unique code, a category enum value, and validated file, metadata, verification, and physical-receipt policies. Normalizes the name and generates a code when the caller omits one. Returns the created type with HTTP 201.

- **Reads** [employee_document_types](../app/Models/EmployeeDocumentType.php).
- **Writes** [employee_document_types](../app/Models/EmployeeDocumentType.php).
- **Code** [Route declaration](../routes/api/employee.php#L56) · [EmployeeDocumentController::storeDocumentType](../app/Http/Controllers/Api/Employee/EmployeeDocumentController.php#L30) · [EmployeeDocumentTypeRequest](../app/Http/Requests/Employee/EmployeeDocumentTypeRequest.php#L20) · [DocumentService::createType](../app/Services/Employee/DocumentService.php#L37) · [DocumentUploadPolicy](../app/Services/Employee/DocumentUploadPolicy.php) · [EmployeeDocumentCategory](../app/Enums/Employee/EmployeeDocumentCategory.php) · [EmployeeDocumentType](../app/Models/EmployeeDocumentType.php)

### `POST /api/employees/document-types/{employeeDocumentType}`

**Route name** `employeeDocumentTypes.update` · **Access** `employee.document_types.update`

Updates the supplied fields of a bound type. Name and code uniqueness checks ignore that type. Open requests follow the current type policy. Turning off required physical receipt fulfills requests that were waiting only for receipt.

- **Reads** [employee_document_types](../app/Models/EmployeeDocumentType.php), [employee_document_requests](../app/Models/EmployeeDocumentRequest.php).
- **Writes** [employee_document_types](../app/Models/EmployeeDocumentType.php), [employee_document_requests](../app/Models/EmployeeDocumentRequest.php).
- **Code** [Route declaration](../routes/api/employee.php#L57) · [EmployeeDocumentController::updateDocumentType](../app/Http/Controllers/Api/Employee/EmployeeDocumentController.php#L37) · [EmployeeDocumentTypeRequest](../app/Http/Requests/Employee/EmployeeDocumentTypeRequest.php#L20) · [DocumentService::updateType](../app/Services/Employee/DocumentService.php#L47) · [DocumentUploadPolicy](../app/Services/Employee/DocumentUploadPolicy.php) · [EmployeeDocumentCategory](../app/Enums/Employee/EmployeeDocumentCategory.php) · [EmployeeDocumentType](../app/Models/EmployeeDocumentType.php)

### `PATCH /api/employees/document-types/{employeeDocumentType}/status`

**Route name** `employeeDocumentTypes.toggleStatus` · **Access** `employee.document_types.status.update`

Sets the explicit active flag. Active types can be selected for new requests. Existing requests retain their linked type and policies when it is deactivated.

- **Reads** [employee_document_types](../app/Models/EmployeeDocumentType.php).
- **Writes** [employee_document_types](../app/Models/EmployeeDocumentType.php).
- **Code** [Route declaration](../routes/api/employee.php#L58) · [EmployeeDocumentController::toggleDocumentTypeStatus](../app/Http/Controllers/Api/Employee/EmployeeDocumentController.php#L44) · [DocumentTypeStatusRequest](../app/Http/Requests/Employee/Document/DocumentTypeStatusRequest.php#L9) · [DocumentService::setTypeStatus](../app/Services/Employee/DocumentService.php#L66) · [EmployeeDocumentType](../app/Models/EmployeeDocumentType.php)

### `POST /api/employees/documents/search`

**Route name** `employee.documentsIndex` · **Access** `employee.documents.view`

Lists document requests with employee identity, current status, the latest submission, and submission history. An optional numeric `employee_id` filters the results. Also returns an employee selector and unrequested active types, excluding the configured Other type from the comparison. Sensitive document numbers and issuing authorities require download permission.

- **Reads** [employees](../app/Models/Employee.php), [employee_document_requests](../app/Models/EmployeeDocumentRequest.php), [employee_documents](../app/Models/EmployeeDocument.php), [employee_document_types](../app/Models/EmployeeDocumentType.php).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L63) · [EmployeeDocumentController::uploadedDocuments](../app/Http/Controllers/Api/Employee/EmployeeDocumentController.php#L74) · [UploadedDocumentsRequest](../app/Http/Requests/Employee/Document/UploadedDocumentsRequest.php#L9) · [DocumentService::uploadedDocuments](../app/Services/Employee/DocumentService.php#L279) · [EmployeeDocumentRequest](../app/Models/EmployeeDocumentRequest.php) · [EmployeeDocument](../app/Models/EmployeeDocument.php) · [DocumentRequestStatus](../app/Enums/Employee/DocumentRequestStatus.php) · [Employee configuration](../config/variable.php)

### `GET /api/employees/documents/{employeeDocument}/download`

**Route name** `employee.documents.download` · **Access** `employee.documents.download`

Resolves the bound submission and its active request and employee, then streams the private attachment under its original filename. Records a document-access activity. A missing file, removed request, or archived employee record returns HTTP 404.

- **Reads** [employee_documents](../app/Models/EmployeeDocument.php), [employee_document_requests](../app/Models/EmployeeDocumentRequest.php), [employees](../app/Models/Employee.php).
- **Writes** [activity_log](../database/migrations/2026_12_12_182302_create_activity_log_table.php).
- **Code** [Route declaration](../routes/api/employee.php#L64) · [EmployeeDocumentController::download](../app/Http/Controllers/Api/Employee/EmployeeDocumentController.php#L51) · [DocumentService::download](../app/Services/Employee/DocumentService.php#L238) · [EmployeeDocument](../app/Models/EmployeeDocument.php) · [PrivateMedia](../app/Support/PrivateMedia.php) · [EmployeeDocumentAccessed](../app/Events/EmployeeDocumentAccessed.php) · [LogDocumentAccessActivity](../app/Listeners/LogDocumentAccessActivity.php)

### `POST /api/employees/documents/remarks`

**Route name** `employee.viewDocumentRemarks` · **Access** `employee.documents.remarks.view`

Accepts the request `id` and returns JSONB notes from the request and its submissions newest first, with actor IDs and names when available.

- **Reads** [employee_document_requests](../app/Models/EmployeeDocumentRequest.php), [employee_documents](../app/Models/EmployeeDocument.php), [employees](../app/Models/Employee.php), [employee_document_types](../app/Models/EmployeeDocumentType.php), [users](../app/Models/User.php).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L65) · [EmployeeDocumentController::fetchEmployeeDocumentRemarks](../app/Http/Controllers/Api/Employee/EmployeeDocumentController.php#L69) · [DocumentRecordRequest](../app/Http/Requests/Employee/Document/DocumentRecordRequest.php#L9) · [DocumentService::remarks](../app/Services/Employee/DocumentService.php#L249) · [DocumentService::recordRemark](../app/Services/Employee/DocumentService.php#L435) · [EmployeeDocumentRequest](../app/Models/EmployeeDocumentRequest.php) · [EmployeeDocument](../app/Models/EmployeeDocument.php)

### `POST /api/employees/documents/upload`

**Route name** `employee.hrDocumentUpload` · **Access** `employee.documents.upload`

Accepts a request `id`, a multipart `document` or its legacy named file field, and the applicable fields under `metadata`. Creates a new submission under the request and preserves previous files and reviews. The type policy governs size, format, metadata and whether HR verification is required.

- **Reads** [employee_document_requests](../app/Models/EmployeeDocumentRequest.php), [employee_documents](../app/Models/EmployeeDocument.php), [employees](../app/Models/Employee.php), [employee_document_types](../app/Models/EmployeeDocumentType.php).
- **Writes** [employee_document_requests](../app/Models/EmployeeDocumentRequest.php), [employee_documents](../app/Models/EmployeeDocument.php).
- **Code** [Route declaration](../routes/api/employee.php#L66) · [EmployeeDocumentController::hrDocumentUpload](../app/Http/Controllers/Api/Employee/EmployeeDocumentController.php#L96) · [ReplaceDocumentRequest](../app/Http/Requests/Employee/Document/ReplaceDocumentRequest.php#L11) · [DocumentService::replace](../app/Services/Employee/DocumentService.php#L332) · [DocumentService::saveUpload](../app/Services/Employee/DocumentService.php#L395) · [DocumentUploadPolicy](../app/Services/Employee/DocumentUploadPolicy.php) · [PrivateMedia](../app/Support/PrivateMedia.php) · [EmployeeDocumentRequest](../app/Models/EmployeeDocumentRequest.php) · [EmployeeDocument](../app/Models/EmployeeDocument.php)

### `POST /api/employees/documents/additional-uploads`

**Route name** `employee.hrAdditionalDocumentUpload` · **Access** `employee.documents.add`

Accepts the employee `id`, active `employee_document_type_id`, multipart `document`, `remarks`, and applicable fields under `metadata`. Requires `document_field` for the configured Other type. Creates a request or reuses one for the same employee, type and label, then saves a new submission using that type’s policy.

- **Reads** [employee_document_requests](../app/Models/EmployeeDocumentRequest.php), [employees](../app/Models/Employee.php), [employee_document_types](../app/Models/EmployeeDocumentType.php).
- **Writes** [employee_document_requests](../app/Models/EmployeeDocumentRequest.php), [employee_documents](../app/Models/EmployeeDocument.php).
- **Code** [Route declaration](../routes/api/employee.php#L67) · [EmployeeDocumentController::hrAdditionalDocumentUpload](../app/Http/Controllers/Api/Employee/EmployeeDocumentController.php#L103) · [AdditionalDocumentRequest](../app/Http/Requests/Employee/Document/AdditionalDocumentRequest.php#L12) · [DocumentService::add](../app/Services/Employee/DocumentService.php#L351) · [DocumentService::requestDocument](../app/Services/Employee/DocumentService.php#L205) · [DocumentService::saveUpload](../app/Services/Employee/DocumentService.php#L395) · [DocumentUploadPolicy](../app/Services/Employee/DocumentUploadPolicy.php) · [PrivateMedia](../app/Support/PrivateMedia.php) · [Employee configuration](../config/variable.php)

### `POST /api/employees/documents/verify`

**Route name** `employee.toggleDocVerificationStatus` · **Access** `employee.documents.verify`

Reviews the latest submission for the request `id`. Send `status` as `1` to accept or `0` to reject. Rejection requires `remarks`. Records `actioned_by`, `actioned_at`, and any supplied `remarks` as `action_reason` for either decision. Updates the request status and returns HTTP 204. A verified request that requires a physical copy remains open until receipt.

- **Reads** [employee_document_requests](../app/Models/EmployeeDocumentRequest.php), [employee_documents](../app/Models/EmployeeDocument.php), [employees](../app/Models/Employee.php), [employee_document_types](../app/Models/EmployeeDocumentType.php).
- **Writes** [employee_document_requests](../app/Models/EmployeeDocumentRequest.php), [employee_documents](../app/Models/EmployeeDocument.php).
- **Code** [Route declaration](../routes/api/employee.php#L68) · [EmployeeDocumentController::toggleDocVerificationStatus](../app/Http/Controllers/Api/Employee/EmployeeDocumentController.php#L82) · [VerifyDocumentRequest](../app/Http/Requests/Employee/Document/VerifyDocumentRequest.php#L11) · [DocumentService::verify](../app/Services/Employee/DocumentService.php#L316) · [DocumentStatus](../app/Enums/Employee/DocumentStatus.php) · [DocumentRequestStatus](../app/Enums/Employee/DocumentRequestStatus.php)

### `POST /api/employees/documents/physical-receipt`

**Route name** `employee.markDocumentAsReceived` · **Access** `employee.documents.receive`

Records the actor and timestamp on the latest submission where physical receipt is permitted or required. Repeating receipt is a no-op. The request becomes fulfilled after its verification and receipt requirements are met.

- **Reads** [employee_document_requests](../app/Models/EmployeeDocumentRequest.php), [employee_documents](../app/Models/EmployeeDocument.php), [employees](../app/Models/Employee.php), [employee_document_types](../app/Models/EmployeeDocumentType.php).
- **Writes** [employee_document_requests](../app/Models/EmployeeDocumentRequest.php), [employee_documents](../app/Models/EmployeeDocument.php).
- **Code** [Route declaration](../routes/api/employee.php#L69) · [EmployeeDocumentController::markDocumentAsReceived](../app/Http/Controllers/Api/Employee/EmployeeDocumentController.php#L110) · [DocumentRecordRequest](../app/Http/Requests/Employee/Document/DocumentRecordRequest.php#L9) · [DocumentService::markDocumentAsReceived](../app/Services/Employee/DocumentService.php#L367) · [DocumentRequestStatus](../app/Enums/Employee/DocumentRequestStatus.php) · [EmployeeDocument](../app/Models/EmployeeDocument.php)

### `POST /api/employees/documents/remove`

**Route name** `employee.removeDocumentRecord` · **Access** `employee.documents.delete` and `employee.documents.delete_access`

Soft-deletes the request and its submissions and records the actor. Normal search and download routes exclude removed records. Their notes and files are retained.

- **Reads** [employee_document_requests](../app/Models/EmployeeDocumentRequest.php), [employee_documents](../app/Models/EmployeeDocument.php), [employees](../app/Models/Employee.php), [employee_document_types](../app/Models/EmployeeDocumentType.php).
- **Writes** [employee_document_requests](../app/Models/EmployeeDocumentRequest.php), [employee_documents](../app/Models/EmployeeDocument.php).
- **Code** [Route declaration](../routes/api/employee.php#L70) · [EmployeeDocumentController::removeDocumentRecord](../app/Http/Controllers/Api/Employee/EmployeeDocumentController.php#L117) · [DocumentRecordRequest](../app/Http/Requests/Employee/Document/DocumentRecordRequest.php#L9) · [DocumentService::remove](../app/Services/Employee/DocumentService.php#L382) · [EmployeeDocumentRequest](../app/Models/EmployeeDocumentRequest.php) · [EmployeeDocument](../app/Models/EmployeeDocument.php)

### `POST /api/employees/documents/replacement-invitations`

**Route name** `employee.resendForRejectedDocuments` · **Access** `employee.documents.request_replacement`

Finds rejected requests for the employee, reopens the candidate link for 30 days, records a notification on each request, and queues the email with the requested names. Requires a saved personal email. Returns a message when there are no rejected requests.

- **Reads** [employees](../app/Models/Employee.php), [employee_document_requests](../app/Models/EmployeeDocumentRequest.php), [employee_document_types](../app/Models/EmployeeDocumentType.php).
- **Writes** [employees](../app/Models/Employee.php), [employee_document_requests](../app/Models/EmployeeDocumentRequest.php), [queues](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L1157).
- **Code** [Route declaration](../routes/api/employee.php#L75) · [OnboardingController::resendForRejectedDocuments](../app/Http/Controllers/Api/Employee/OnboardingController.php#L50) · [EmployeeRecordRequest](../app/Http/Requests/Employee/EmployeeRecordRequest.php#L9) · [OnboardingService::resendForRejectedDocuments](../app/Services/Employee/OnboardingService.php#L143) · [DocumentService::recordRemark](../app/Services/Employee/DocumentService.php#L435) · [RejectedDocumentsReupload](../app/Mail/RejectedDocumentsReupload.php) · [Encrypt](../app/Traits/Encrypt.php) · [DocumentRequestStatus](../app/Enums/Employee/DocumentRequestStatus.php)

### `POST /api/employees/references/search`

**Route name** `employee.referencesIndex` · **Access** `employee.references.view`

Reads the employee's JSONB reference array using the numeric `employee_id`. Returns each reference with employee identity and formatted timestamps.

- **Reads** [employees](../app/Models/Employee.php).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L80) · [EmployeeReferenceController::references](../app/Http/Controllers/Api/Employee/EmployeeReferenceController.php#L17) · [ReferenceService::forEmployee](../app/Services/Employee/ReferenceService.php#L16) · [EmployeeReferencesRequest](../app/Http/Requests/Employee/Reference/EmployeeReferencesRequest.php#L9) · [employees migration](../database/migrations/2026_12_12_192351_create_employees_table.php)

### `POST /api/employees/{employee}/references`

**Route name** `employee.hrReferenceAdd` · **Access** `employee.references.create`

Validates name, email, designation, and organization with optional phone and country code. Locks the employee row and appends a reference with a stable numeric ID and a null verification result.

- **Reads** [employees](../app/Models/Employee.php).
- **Writes** [employees](../app/Models/Employee.php).
- **Code** [Route declaration](../routes/api/employee.php#L81) · [EmployeeReferenceController::hrReferenceAdd](../app/Http/Controllers/Api/Employee/EmployeeReferenceController.php#L29) · [ReferenceService::add](../app/Services/Employee/ReferenceService.php#L32) · [AddReferenceRequest](../app/Http/Requests/Employee/Reference/AddReferenceRequest.php#L9) · [ReferenceStatus](../app/Enums/Employee/ReferenceStatus.php) · [employees migration](../database/migrations/2026_12_12_192351_create_employees_table.php)

### `POST /api/employees/references/verify`

**Route name** `employee.updateReferenceVerification` · **Access** `employee.references.verify`

Uses the reference ID to locate and lock the owning employee. Replaces the pending result with `1` (verified) or `0` (failed), then saves the JSONB array. Missing or already reviewed references return 404.

- **Reads** [employees](../app/Models/Employee.php).
- **Writes** [employees](../app/Models/Employee.php).
- **Code** [Route declaration](../routes/api/employee.php#L82) · [EmployeeReferenceController::updateReferenceVerification](../app/Http/Controllers/Api/Employee/EmployeeReferenceController.php#L22) · [ReferenceService::verify](../app/Services/Employee/ReferenceService.php#L74) · [VerifyReferenceRequest](../app/Http/Requests/Employee/Reference/VerifyReferenceRequest.php#L11) · [ReferenceStatus](../app/Enums/Employee/ReferenceStatus.php) · [employees migration](../database/migrations/2026_12_12_192351_create_employees_table.php)

## Employee details and lookups

### `POST /api/employees/{employee}/personal-details`

**Route name** `employee.personalDetails` · **Access** `employee.personal_details.update`

Updates the employee's name, date of birth, gender, and `contact_details`. Primary phone and personal email are required, and a secondary phone requires both parts when supplied. The API derives age from date of birth. Clears omitted optional fields handled by the service. Synchronizes the linked user's display name when present.

- **Reads** [employees](../app/Models/Employee.php), [users](../app/Models/User.php).
- **Writes** [employees](../app/Models/Employee.php), [users](../app/Models/User.php).
- **Code** [Route declaration](../routes/api/employee.php#L87) · [EmployeeDetailsController::personalDetails](../app/Http/Controllers/Api/Employee/EmployeeDetailsController.php#L21) · [EmployeeDetailsService::updatePersonalDetails](../app/Services/Employee/EmployeeDetailsService.php#L22) · [PersonalDetailRequest](../app/Http/Requests/Employee/PersonalDetailRequest.php#L22) · [employees migration](../database/migrations/2026_12_12_192351_create_employees_table.php)

### `POST /api/employees/{employee}/emergency-details`

**Route name** `employee.emergencyDetails` · **Access** `employee.emergency_contacts.update`

Updates the blood group and emergency contacts. A `contacts` list replaces the saved list and accepts zero to five contacts. The legacy single-contact payload edits the first entry and preserves the others.

- **Reads** [employees](../app/Models/Employee.php).
- **Writes** [employees](../app/Models/Employee.php).
- **Code** [Route declaration](../routes/api/employee.php#L88) · [EmployeeDetailsController::emergencyDetails](../app/Http/Controllers/Api/Employee/EmployeeDetailsController.php#L28) · [EmployeeDetailsService::updateEmergencyDetails](../app/Services/Employee/EmployeeDetailsService.php#L31) · [EmergencyDetailRequest](../app/Http/Requests/Employee/EmergencyDetailRequest.php#L22) · [employees migration](../database/migrations/2026_12_12_192351_create_employees_table.php)

### `POST /api/employees/{employee}/address-details`

**Route name** `employee.addressDetails` · **Access** `employee.address.update`

Updates the address object with its required first line, optional second and third lines, city, state, country, and postal code.

- **Reads** [employees](../app/Models/Employee.php).
- **Writes** [employees](../app/Models/Employee.php).
- **Code** [Route declaration](../routes/api/employee.php#L89) · [EmployeeDetailsController::addressDetails](../app/Http/Controllers/Api/Employee/EmployeeDetailsController.php#L35) · [EmployeeDetailsService::updateAddressDetails](../app/Services/Employee/EmployeeDetailsService.php#L36) · [AddressDetailRequest](../app/Http/Requests/Employee/AddressDetailRequest.php#L22) · [employees migration](../database/migrations/2026_12_12_192351_create_employees_table.php)

### `POST /api/employees/{employee}/work-details`

**Route name** `employee.workDetails` · **Access** `employee.work_details.update`

Updates organization and reporting-line details. Validates that the designation and sub-department belong to the submitted department. Manager references are looked up using the linked user IDs of non-deleted employee records. Omitted sub-manager and people-manager fields are cleared.

- **Reads** [employees](../app/Models/Employee.php), [departments](../app/Models/Department.php), [sub_departments](../app/Models/SubDepartment.php), [designations](../app/Models/Designation.php).
- **Writes** [employees](../app/Models/Employee.php).
- **Code** [Route declaration](../routes/api/employee.php#L90) · [EmployeeDetailsController::workDetails](../app/Http/Controllers/Api/Employee/EmployeeDetailsController.php#L42) · [EmployeeDetailsService::updateWorkDetails](../app/Services/Employee/EmployeeDetailsService.php#L41) · [WorkDetailRequest](../app/Http/Requests/Employee/WorkDetailRequest.php#L24) · [employees migration](../database/migrations/2026_12_12_192351_create_employees_table.php)

### `POST /api/employees/{employee}/work-settings`

**Route name** `employee.additionalWorkDetails` · **Access** `employee.work_settings.update`

Validates role assignment and HQ capacity for a move to on-site work. Recalculates probation and appointment dates. For an Onboarding employee with neither an ID nor work email, it validates and saves both, including the department sequence and email uniqueness. If the role changes for a linked user, it removes the previous role and assigns the new one.

- **Reads** [employees](../app/Models/Employee.php), [roles](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L1241), [headquarters](../app/Models/Headquarter.php), [users](../app/Models/User.php), [departments](../app/Models/Department.php), [holidays](../app/Models/Holiday.php), [model_has_roles](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L966).
- **Writes** [employees](../app/Models/Employee.php), [model_has_roles](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L966).
- **Code** [Route declaration](../routes/api/employee.php#L91) · [EmployeeDetailsController::additionalWorkDetails](../app/Http/Controllers/Api/Employee/EmployeeDetailsController.php#L49) · [EmployeeDetailsService::updateAdditionalWorkDetails](../app/Services/Employee/EmployeeDetailsService.php#L46) · [AdditionalWorkDetailRequest](../app/Http/Requests/Employee/AdditionalWorkDetailRequest.php#L23) · [EmployeeIdService](../app/Services/Employee/EmployeeIdService.php) · [RoleAssignment](../app/Support/RoleAssignment.php) · [EmploymentSetupService](../app/Services/Employee/EmploymentSetupService.php) · [DateCalculator](../app/Actions/DateCalculator.php) · [EmployeeStatus](../app/Enums/Employee/EmployeeStatus.php) · [Employee configuration](../config/variable.php)

### `POST /api/employees/{employee}/banking-details`

**Route name** `employee.bankingDetails` · **Access** `employee.banking.update`

Normalizes PAN and verifies its format and uniqueness among active and onboarding records. Stores bank name, branch, account number, IFSC, and UPI in `bank_details`, and writes UAN and ESIC to their own columns. The API accepts those identifiers in `payroll_details`. The account number remains text to retain leading zeroes. Omitted bank fields are cleared and omitted statutory identifiers keep their stored values.

- **Reads** [employees](../app/Models/Employee.php).
- **Writes** [employees](../app/Models/Employee.php).
- **Code** [Route declaration](../routes/api/employee.php#L92) · [EmployeeDetailsController::bankingDetails](../app/Http/Controllers/Api/Employee/EmployeeDetailsController.php#L56) · [EmployeeDetailsService::updateBankDetails](../app/Services/Employee/EmployeeDetailsService.php#L103) · [BankingDetailRequest](../app/Http/Requests/Employee/BankingDetailRequest.php#L23) · [employees migration](../database/migrations/2026_12_12_192351_create_employees_table.php) · [EmployeeResource](../app/Http/Resources/EmployeeResource.php)

### `POST /api/employees/{employee}/salary-details`

**Route name** `employee.salaryDetails` · **Access** `employee.salary_details.update`

Accepts annual CTC with up to two decimal places and stores it in the employee’s `ctc` column. Monthly CTC is calculated from the annual value. Returns a link to the employee directory. Salary bifurcation history is handled by other workflows.

- **Reads** [employees](../app/Models/Employee.php).
- **Writes** [employees](../app/Models/Employee.php).
- **Code** [Route declaration](../routes/api/employee.php#L93) · [EmployeeDetailsController::salaryDetails](../app/Http/Controllers/Api/Employee/EmployeeDetailsController.php#L63) · [EmployeeDetailsService::updateSalaryDetails](../app/Services/Employee/EmployeeDetailsService.php#L108) · [SalaryDetailRequest](../app/Http/Requests/Employee/SalaryDetailRequest.php#L7) · [employees migration](../database/migrations/2026_12_12_192351_create_employees_table.php)

### `POST /api/employees/lookups/pincode`

**Route name** `employee.pincode` · **Access** `employee.pincode.lookup`

Validates an Indian six-digit `pincode`, calls the Postal PIN Code API, and puts the provider's response body into a JSON response. Beyond the shared access checks, the handler performs no database work.

- **Reads** None.
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L98) · [EmployeeController::pincode](../app/Http/Controllers/Api/Employee/EmployeeController.php#L38) · [EmployeeService::pincode](../app/Services/Employee/EmployeeService.php#L125) · [EmployeePincodeRequest](../app/Http/Requests/Employee/EmployeePincodeRequest.php#L9)

### `POST /api/employees/lookups/organization`

**Route name** `employee.fetchSubDepartmentAndDesignation` · **Access** `employee.organization.view`

Interprets body `id` as a department ID and returns its active sub-departments and designations. The route does not load or require an employee row.

- **Reads** [sub_departments](../app/Models/SubDepartment.php), [designations](../app/Models/Designation.php).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L99) · [EmployeeController::fetchSubDepartmentAndDesignation](../app/Http/Controllers/Api/Employee/EmployeeController.php#L48) · [EmployeeService::fetchSubDepartmentAndDesignation](../app/Services/Employee/EmployeeService.php#L187) · [EmployeeRecordRequest](../app/Http/Requests/Employee/EmployeeRecordRequest.php#L9)

### `POST /api/employees/lookups/salary-bifurcation`

**Route name** `employee.fetchActiveBifurcation` · **Access** `employee.salary_bifurcation.view`

Returns an employee's salary bifurcations ordered by `valid_from` descending. Despite the old handler name, the query includes all versions for that employee.

- **Reads** [salary_bifurcations](../app/Models/SalaryBifurcation.php).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L100) · [EmployeeController::fetchActiveBifurcation](../app/Http/Controllers/Api/Employee/EmployeeController.php#L33) · [EmployeeService::fetchActiveBifurcation](../app/Services/Employee/EmployeeService.php#L118) · [EmployeeReferencesRequest](../app/Http/Requests/Employee/Reference/EmployeeReferencesRequest.php#L9)

### `POST /api/employees/lookups/salaries`

**Route name** `employee.salaries` · **Access** `employee.salaries.view`

Returns HTML table rows in the `salaries` response field for the numeric `employee_id`. The rows show the month, total salary, and paid or due label. Paid rows use the salary row's update date in the displayed payment date column.

- **Reads** [salaries](../app/Models/Salary.php).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L101) · [EmployeeController::salaries](../app/Http/Controllers/Api/Employee/EmployeeController.php#L53) · [EmployeeService::salaries](../app/Services/Employee/EmployeeService.php#L195) · [EmployeeReferencesRequest](../app/Http/Requests/Employee/Reference/EmployeeReferencesRequest.php#L9)

### `POST /api/employees/work-location`

**Route name** `employee.wfhStatusUpdate` · **Access** `employee.work_location.update`

Interprets body `id` as the linked user ID. Updates `is_wfh` from boolean `status`. When moving the person to office-only work, counts active on-site employees at their primary HQ and returns a capacity error if that count equals the HQ capacity.

- **Reads** [employees](../app/Models/Employee.php), [headquarters](../app/Models/Headquarter.php).
- **Writes** [employees](../app/Models/Employee.php).
- **Code** [Route declaration](../routes/api/employee.php#L106) · [EmployeeController::wfhStatusUpdate](../app/Http/Controllers/Api/Employee/EmployeeController.php#L43) · [EmployeeService::wfhStatusUpdate](../app/Services/Employee/EmployeeService.php#L163) · [EmployeeWorkLocationRequest](../app/Http/Requests/Employee/EmployeeWorkLocationRequest.php#L9)

## Accounts and self-service

### `POST /api/employees/accounts/email-suggestions`

**Route name** `employee.generateEmailAddress` · **Access** `employee.account.email.suggest`

Accepts first name, last name, and date of birth. Builds a lowercase work-email local part using the first name and day/month. Tries one-character last-name alternatives when the address is already used, including by a soft-deleted row. Returns the available local part or an empty string. This is a suggestion and does not reserve or create an address.

- **Reads** [users](../app/Models/User.php), [employees](../app/Models/Employee.php).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L111) · [EmployeeAccountController::generateEmailAddress](../app/Http/Controllers/Api/Employee/EmployeeAccountController.php#L15) · [EmployeeAccountService::generateUniqueEmailAddress](../app/Services/Employee/EmployeeAccountService.php#L28) · [EmployeeEmailAddressRequest](../app/Http/Requests/Employee/EmployeeEmailAddressRequest.php#L9) · [Employee configuration](../config/variable.php)

### `POST /api/employees/{employee}/account`

**Route name** `employee.createNewUser` · **Access** `employee.account.create` and `employee.create`

Requires an issued employee ID, role, work email, personal email, and no existing linked user. Creates the user with a generated password, assigns the role, links and unsuspends the employee, initializes leave and configured projects, then queues credentials to the personal email after commit. Sets the employee’s `mailbox_pending` flag. Document and reference approvals are not checked by this action.

- **Reads** [employees](../app/Models/Employee.php), [users](../app/Models/User.php), [roles](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L1241), [leave_types](../app/Models/LeaveType.php), [leave_quotas](../app/Models/LeaveQuota.php), [settings](../app/Models/Setting.php), [project_employees](../app/Models/ProjectEmployee.php).
- **Writes** [users](../app/Models/User.php), [model_has_roles](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L966), [employees](../app/Models/Employee.php), [leave_quotas](../app/Models/LeaveQuota.php), [project_employees](../app/Models/ProjectEmployee.php), [queues](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L1157).
- **Code** [Route declaration](../routes/api/employee.php#L112) · [EmployeeAccountController::createNewUser](../app/Http/Controllers/Api/Employee/EmployeeAccountController.php#L28) · [EmployeeAccountService::createNewUser](../app/Services/Employee/EmployeeAccountService.php#L58) · [RoleAssignment](../app/Support/RoleAssignment.php) · [EmploymentSetupService](../app/Services/Employee/EmploymentSetupService.php) · [EmployeeAccountService::createAccount](../app/Services/Employee/EmployeeAccountService.php#L45) · [EmployeeCredentialsGenerated](../app/Mail/EmployeeCredentialsGenerated.php) · [Employee configuration](../config/variable.php)

### `POST /api/employees/{employee}/account/suspension`

**Route name** `employee.toggleStatus` · **Access** `employee.account.suspension.update` and `employee.update`

Flips suspension on the employee. When unsuspending a record with no linked user it runs the account creation flow, which also requires `employee.create`. Otherwise only suspension is saved and the configured mailbox provider is notified after commit outside local and test environments. Account-related tables and queued credentials apply only to the creation branch.

- **Reads** [employees](../app/Models/Employee.php), [users](../app/Models/User.php), [roles](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L1241), [leave_types](../app/Models/LeaveType.php), [leave_quotas](../app/Models/LeaveQuota.php), [settings](../app/Models/Setting.php), [project_employees](../app/Models/ProjectEmployee.php).
- **Writes** [employees](../app/Models/Employee.php), [users](../app/Models/User.php), [model_has_roles](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L966), [leave_quotas](../app/Models/LeaveQuota.php), [project_employees](../app/Models/ProjectEmployee.php), [queues](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L1157).
- **Code** [Route declaration](../routes/api/employee.php#L113) · [EmployeeAccountController::toggleStatus](../app/Http/Controllers/Api/Employee/EmployeeAccountController.php#L23) · [EmployeeAccountService::toggleStatus](../app/Services/Employee/EmployeeAccountService.php#L90) · [EmployeeAccountService::setSuspension](../app/Services/Employee/EmployeeAccountService.php#L116) · [EmployeeAccountService::createNewUser](../app/Services/Employee/EmployeeAccountService.php#L58) · [EmploymentSetupService](../app/Services/Employee/EmploymentSetupService.php) · [RoleAssignment](../app/Support/RoleAssignment.php) · [EmployeeEmailService](../app/Services/Employee/EmployeeEmailService.php) · [EmployeeCredentialsGenerated](../app/Mail/EmployeeCredentialsGenerated.php)

### `POST /api/employees/{employee}/mailbox`

**Route name** `employee.createEmail` · **Access** `employee.mailbox.create`

Requires the employee’s `mailbox_pending` flag and both email addresses. Generates a mailbox password, attempts provider provisioning, clears the flag on success, and queues separate webmail credentials. If provisioning fails, the flag remains set for retry. Local and test environments skip the external provisioning call.

- **Reads** [employees](../app/Models/Employee.php).
- **Writes** [employees](../app/Models/Employee.php), [queues](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L1157).
- **Code** [Route declaration](../routes/api/employee.php#L114) · [EmployeeAccountController::createMailAccount](../app/Http/Controllers/Api/Employee/EmployeeAccountController.php#L33) · [EmployeeAccountService::createEmail](../app/Services/Employee/EmployeeAccountService.php#L141) · [EmployeeAccountService::provisionMailbox](../app/Services/Employee/EmployeeAccountService.php#L164) · [EmployeeEmailService](../app/Services/Employee/EmployeeEmailService.php) · [WebmailAccountCreated](../app/Mail/WebmailAccountCreated.php) · [Employee configuration](../config/variable.php)

### `GET /api/employees/me/profile`

**Route name** `profile` · **Access** `employee.self.profile.view`

Finds the signed-in user's employee row and returns the most recently created payout with a populated paid date, plus the sum of deductions on paid salary rows. Both values default to zero when the user has no employee row.

- **Reads** [employees](../app/Models/Employee.php), [salaries](../app/Models/Salary.php).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L119) · [EmployeePortalController::profile](../app/Http/Controllers/Api/Hr/EmployeePortalController.php#L13) · [EmployeePortalService::profile](../app/Services/Hr/EmployeePortalService.php#L31)

### `POST /api/employees/me/preferences`

**Route name** `user.configUpdate` · **Access** `employee.self.preferences.update`

Uses the current user and replaces their configuration with a one-entry object built from request `key` and `status`. The handler reads these fields directly from the request.

- **Reads** [users](../app/Models/User.php).
- **Writes** [users](../app/Models/User.php).
- **Code** [Route declaration](../routes/api/employee.php#L120) · [EmployeePortalController::configUpdate](../app/Http/Controllers/Api/Hr/EmployeePortalController.php#L58) · [EmployeePortalService::configUpdate](../app/Services/Hr/EmployeePortalService.php#L183)

### `POST /api/employees/me/password`

**Route name** `user.changePassword` · **Access** `employee.self.password.update`

Checks `current_password` and validates `new_password` against the confirmation and configured password rules. Saves the new password and calls web logout and session invalidation. The session calls require a session-enabled request and do not revoke Sanctum tokens in this handler. Session storage is conditional on the configured driver.

- **Reads** [users](../app/Models/User.php).
- **Writes** [users](../app/Models/User.php), [sessions](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L1372).
- **Code** [Route declaration](../routes/api/employee.php#L121) · [EmployeePortalController::changePassword](../app/Http/Controllers/Api/Hr/EmployeePortalController.php#L53) · [EmployeePortalService::changePassword](../app/Services/Hr/EmployeePortalService.php#L166) · [AuthenticationService](../app/Services/Users/AuthenticationService.php) · [EnsureUserIsActive](../app/Http/Middleware/EnsureUserIsActive.php)

### `POST /api/employees/me/mailbox/password`

**Route name** `user.changeMailPassword` · **Access** `employee.self.mailbox.password.update`

Validates the new password and confirmation and requires a linked employee. Uses the employee's login email for the mailbox provider update outside the local environment. The HRMS password and local database are not updated by this handler.

- **Reads** [employees](../app/Models/Employee.php).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L122) · [EmployeePortalController::changeMailPassword](../app/Http/Controllers/Api/Hr/EmployeePortalController.php#L18) · [EmployeePortalService::changeMailPassword](../app/Services/Hr/EmployeePortalService.php#L44) · [EmployeeEmailService](../app/Services/Employee/EmployeeEmailService.php) · [Employee configuration](../config/variable.php)

### `GET /api/employees/me/activity`

**Route name** `activityLog` · **Access** `employee.self.activity.view`

Lists the signed-in user's received activities from the last 30 days ordered newest first. This uses the plural activity table, distinct from the document-access audit table.

- **Reads** [activity_logs](../app/Models/ActivityLog.php).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L123) · [EmployeePortalController::activityLog](../app/Http/Controllers/Api/Hr/EmployeePortalController.php#L73) · [EmployeePortalService::activityLog](../app/Services/Hr/EmployeePortalService.php#L244)

### `POST /api/employees/me/profile/photo`

**Route name** `employee.updateProfile` · **Access** `employee.self.profile.update`

Validates an uploaded image up to 5 MB and looks up the signed-in user's employee row. A submitted user ID must match the actor. Stores the photo and updates the image filename. Deletes the new file if updating the database fails.

- **Reads** [employees](../app/Models/Employee.php).
- **Writes** [employees](../app/Models/Employee.php).
- **Code** [Route declaration](../routes/api/employee.php#L128) · [EmployeeController::updateProfile](../app/Http/Controllers/Api/Employee/EmployeeController.php#L68) · [EmployeeService::updateProfile](../app/Services/Employee/EmployeeService.php#L133) · [EmployeeProfilePhotoRequest](../app/Http/Requests/Employee/EmployeeProfilePhotoRequest.php#L9) · [EmployeePhotoService](../app/Services/Employee/EmployeePhotoService.php)

## Career history and employment changes

### `GET /api/employees/career`

**Route name** `employees.career.index` · **Access** `employee.career.view`

Returns organization-wide career history grouped by employee for admin and HR. For other permitted users, returns only records attached to their own employee row.

- **Reads** [career_histories](../app/Models/CareerHistory.php), [employees](../app/Models/Employee.php), [dropdowns](../app/Models/Dropdown.php), [departments](../app/Models/Department.php), [designations](../app/Models/Designation.php), [users](../app/Models/User.php), [roles](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L1241), [model_has_roles](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L966).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L133) · [EmployeeCareerHistoryController::index](../app/Http/Controllers/Api/Employee/EmployeeCareerHistoryController.php#L15) · [EmployeeCareerHistoryService::index](../app/Services/Employee/EmployeeCareerHistoryService.php#L24)

### `POST /api/employees/career`

**Route name** `employee.career.store` · **Access** `employee.career.create`

Requires an update type, effective date, employee and management remarks, and a changed CTC or organization assignment. Locks the employee, snapshots previous values, and updates the employee alongside the history row. A salary change requires an existing salary bifurcation master for the employee. The calculator closes the previous open version and creates a new one starting on the effective date.

- **Reads** [employees](../app/Models/Employee.php), [dropdowns](../app/Models/Dropdown.php), [departments](../app/Models/Department.php), [sub_departments](../app/Models/SubDepartment.php), [designations](../app/Models/Designation.php), [salary_bifurcations](../app/Models/SalaryBifurcation.php), [salary_bifurcation_masters](../app/Models/SalaryBifurcationMaster.php).
- **Writes** [career_histories](../app/Models/CareerHistory.php), [employees](../app/Models/Employee.php), [salary_bifurcations](../app/Models/SalaryBifurcation.php).
- **Code** [Route declaration](../routes/api/employee.php#L134) · [EmployeeCareerHistoryController::store](../app/Http/Controllers/Api/Employee/EmployeeCareerHistoryController.php#L20) · [EmployeeCareerHistoryService::store](../app/Services/Employee/EmployeeCareerHistoryService.php#L40) · [CareerChangeRequest](../app/Http/Requests/Employee/Career/CareerChangeRequest.php#L11) · [SalaryCalculationService::calculateAttributes](../app/Services/SalaryCalculationService.php#L19) · [SalaryCalculationService::calculateAndCreate](../app/Services/SalaryCalculationService.php#L397) · [career_histories migration](../database/migrations/2026_12_12_192353_create_career_histories_table.php)

### `GET /api/employees/career/{id}`

**Route name** `employee.career.view` · **Access** `employee.career.record.view`

Finds the career history row by path `id` and requires an existing employee relation. Returns the row with department and designation choices, career update types, and the actor's role.

- **Reads** [career_histories](../app/Models/CareerHistory.php), [employees](../app/Models/Employee.php), [departments](../app/Models/Department.php), [sub_departments](../app/Models/SubDepartment.php), [designations](../app/Models/Designation.php), [dropdowns](../app/Models/Dropdown.php), [roles](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L1241), [model_has_roles](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L966).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L135) · [EmployeeCareerHistoryController::view](../app/Http/Controllers/Api/Employee/EmployeeCareerHistoryController.php#L30) · [EmployeeCareerHistoryService::view](../app/Services/Employee/EmployeeCareerHistoryService.php#L122) · [career_histories migration](../database/migrations/2026_12_12_192353_create_career_histories_table.php)

### `POST /api/employees/career/{id}`

**Route name** `employee.career.edit` · **Access** `employee.career.update`

Locks the history row and its employee, updates the requested compensation or organization details, and applies the changes to the employee immediately. For compensation, updates or creates the effective-dated bifurcation and adjusts neighboring validity periods.

- **Reads** [career_histories](../app/Models/CareerHistory.php), [employees](../app/Models/Employee.php), [dropdowns](../app/Models/Dropdown.php), [departments](../app/Models/Department.php), [sub_departments](../app/Models/SubDepartment.php), [designations](../app/Models/Designation.php), [salary_bifurcations](../app/Models/SalaryBifurcation.php), [salary_bifurcation_masters](../app/Models/SalaryBifurcationMaster.php).
- **Writes** [career_histories](../app/Models/CareerHistory.php), [employees](../app/Models/Employee.php), [salary_bifurcations](../app/Models/SalaryBifurcation.php).
- **Code** [Route declaration](../routes/api/employee.php#L136) · [EmployeeCareerHistoryController::edit](../app/Http/Controllers/Api/Employee/EmployeeCareerHistoryController.php#L35) · [EmployeeCareerHistoryService::edit](../app/Services/Employee/EmployeeCareerHistoryService.php#L134) · [CareerChangeRequest](../app/Http/Requests/Employee/Career/CareerChangeRequest.php#L11) · [SalaryCalculationService::calculateAttributes](../app/Services/SalaryCalculationService.php#L19) · [career_histories migration](../database/migrations/2026_12_12_192353_create_career_histories_table.php)

### `POST /api/employees/career/notifications`

**Route name** `employee.career.mail` · **Access** `employee.career.notify`

Loads the career change from body `id`, prepares the employee's new role, organization, date, and compensation details, and sends the career update mailable to the work address. The subject uses the new designation. The handler does not update the career record.

- **Reads** [career_histories](../app/Models/CareerHistory.php), [employees](../app/Models/Employee.php), [departments](../app/Models/Department.php), [designations](../app/Models/Designation.php), [sub_departments](../app/Models/SubDepartment.php).
- **Writes** [queues](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L1157).
- **Code** [Route declaration](../routes/api/employee.php#L137) · [EmployeeCareerHistoryController::mail](../app/Http/Controllers/Api/Employee/EmployeeCareerHistoryController.php#L40) · [EmployeeCareerHistoryService::mail](../app/Services/Employee/EmployeeCareerHistoryService.php#L227) · [EmployeeRecordRequest](../app/Http/Requests/Employee/EmployeeRecordRequest.php#L9) · [SendCareerUpdate](../app/Mail/SendCareerUpdate.php) · [update_mail.blade.php](../resources/views/backend/employee/update_mail.blade.php) · [Employee configuration](../config/variable.php)

### `POST /api/employees/career/revoke`

**Route name** `employee.career.revoke` · **Access** `employee.career.revoke` and `employee.career.revoke_access`

Only the latest career change can be revoked. Restores the employee's previous organization or salary values from the saved snapshot or available earlier records. For a salary change, removes the affected bifurcation and reopens the previous version when found. Deletes the career history row in the same transaction.

- **Reads** [career_histories](../app/Models/CareerHistory.php), [employees](../app/Models/Employee.php), [salary_bifurcations](../app/Models/SalaryBifurcation.php).
- **Writes** [career_histories](../app/Models/CareerHistory.php), [employees](../app/Models/Employee.php), [salary_bifurcations](../app/Models/SalaryBifurcation.php).
- **Code** [Route declaration](../routes/api/employee.php#L138) · [EmployeeCareerHistoryController::revokeCareer](../app/Http/Controllers/Api/Employee/EmployeeCareerHistoryController.php#L45) · [EmployeeCareerHistoryService::revokeCareer](../app/Services/Employee/EmployeeCareerHistoryService.php#L240) · [EmployeeRecordRequest](../app/Http/Requests/Employee/EmployeeRecordRequest.php#L9) · [career_histories migration](../database/migrations/2026_12_12_192353_create_career_histories_table.php)

### `POST /api/employees/career/lookups/organization`

**Route name** `employee.fetch.designationAndDepartments` · **Access** `employee.career.lookups.view`

Interprets body `id` as the department and returns its sub-departments and designations for the career editor. This lookup includes inactive records.

- **Reads** [sub_departments](../app/Models/SubDepartment.php), [designations](../app/Models/Designation.php).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L139) · [EmployeeCareerHistoryController::fetchSubDepartmentAndDesignation](../app/Http/Controllers/Api/Employee/EmployeeCareerHistoryController.php#L25) · [EmployeeCareerHistoryService::fetchSubDepartmentAndDesignation](../app/Services/Employee/EmployeeCareerHistoryService.php#L114) · [EmployeeRecordRequest](../app/Http/Requests/Employee/EmployeeRecordRequest.php#L9)

### `GET /api/employees/me/career`

**Route name** `employee.view.career` · **Access** `employee.self.career.view`

Returns career history belonging to the employee linked to the signed-in user. Applies the self-service scope for every caller, including admins and HR.

- **Reads** [career_histories](../app/Models/CareerHistory.php), [employees](../app/Models/Employee.php).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L144) · [EmployeeCareerHistoryController::index](../app/Http/Controllers/Api/Employee/EmployeeCareerHistoryController.php#L15) · [EmployeeCareerHistoryService::index](../app/Services/Employee/EmployeeCareerHistoryService.php#L24)

### `POST /api/employees/employment/convert`

**Route name** `employee.convertToEmployee` · **Access** `employee.employment.convert` and `employee.update`

Accepts numeric employee row `id`, checks assignment of the configured employee role, and sets it on the employee. Adds that role to a linked user when present. This handler does not remove any existing user roles.

- **Reads** [employees](../app/Models/Employee.php), [roles](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L1241), [users](../app/Models/User.php), [model_has_roles](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L966).
- **Writes** [employees](../app/Models/Employee.php), [model_has_roles](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L966).
- **Code** [Route declaration](../routes/api/employee.php#L147) · [EmployeeDetailsController::convertToEmployee](../app/Http/Controllers/Api/Employee/EmployeeDetailsController.php#L70) · [EmployeeDetailsService::convertToEmployee](../app/Services/Employee/EmployeeDetailsService.php#L113) · [EmployeeRecordRequest](../app/Http/Requests/Employee/EmployeeRecordRequest.php#L9) · [RoleAssignment](../app/Support/RoleAssignment.php) · [Employee configuration](../config/variable.php)

## Offboarding and settlement

### `POST /api/employees/offboarding/resignations`

**Route name** `employee.resignationProcess` · **Access** `employee.offboarding.resignation.create`

Accepts the employee ID, a Resigned or Terminated status, the last working day, and optional dates, notice duration, and buyout details. The legacy `exit_type` input also maps to the corresponding status. Saves the inputs and rejects employees whose settlement is complete. If the last working day has passed, suspends the employee and schedules a mailbox suspension outside local and test environments.

- **Reads** [employees](../app/Models/Employee.php).
- **Writes** [employees](../app/Models/Employee.php).
- **Code** [Route declaration](../routes/api/employee.php#L151) · [OffboardingController::resignationProcess](../app/Http/Controllers/Api/Employee/OffboardingController.php#L29) · [OffboardingService::saveResignation](../app/Services/Employee/OffboardingService.php#L48) · [ResignationRequest](../app/Http/Requests/Employee/Offboarding/ResignationRequest.php#L22) · [EmployeeAccountService::setSuspension](../app/Services/Employee/EmployeeAccountService.php#L116) · [EmployeeEmailService](../app/Services/Employee/EmployeeEmailService.php) · [ExitType](../app/Enums/Employee/ExitType.php) · [ExitStatus](../app/Enums/Employee/ExitStatus.php)

### `POST /api/employees/offboarding/resignations/update`

**Route name** `employee.updateResignationDetails` · **Access** `employee.offboarding.resignation.update`

Updates the last working day and final settlement date. An admin can also update exit type, resignation and acceptance dates, notice duration, and buyout details. A settled record is rejected, and a past last working day triggers suspension.

- **Reads** [employees](../app/Models/Employee.php), [roles](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L1241), [model_has_roles](../database/migrations/Legacy/2026_12_12_182258_create_hrms_schema.php#L966).
- **Writes** [employees](../app/Models/Employee.php).
- **Code** [Route declaration](../routes/api/employee.php#L152) · [OffboardingController::updateResignationDetails](../app/Http/Controllers/Api/Employee/OffboardingController.php#L36) · [OffboardingService::saveResignation](../app/Services/Employee/OffboardingService.php#L48) · [ResignationRequest](../app/Http/Requests/Employee/Offboarding/ResignationRequest.php#L22) · [EmployeeAccountService::setSuspension](../app/Services/Employee/EmployeeAccountService.php#L116) · [EmployeeEmailService](../app/Services/Employee/EmployeeEmailService.php) · [ExitType](../app/Enums/Employee/ExitType.php) · [ExitStatus](../app/Enums/Employee/ExitStatus.php)

### `POST /api/employees/offboarding/resignations/revoke`

**Route name** `employee.revokeResignation` · **Access** `employee.offboarding.resignation.revoke`

Accepts body `employee_id`, clears separation, notice, buyout, and settlement details, and restores the employee to Active or Probation if settlement is incomplete. Suspension is managed separately.

- **Reads** [employees](../app/Models/Employee.php).
- **Writes** [employees](../app/Models/Employee.php).
- **Code** [Route declaration](../routes/api/employee.php#L153) · [OffboardingController::revokeResignation](../app/Http/Controllers/Api/Employee/OffboardingController.php#L43) · [OffboardingService::revokeResignation](../app/Services/Employee/OffboardingService.php#L69) · [RevokeResignationRequest](../app/Http/Requests/Employee/Offboarding/RevokeResignationRequest.php#L9) · [ExitStatus](../app/Enums/Employee/ExitStatus.php)

### `POST /api/employees/offboarding/complete`

**Route name** `employee.finishDeboarding` · **Access** `employee.offboarding.complete`

Processes a pending exit. Optional multipart file fields with an underscore use the configured active Other type. Send matching metadata as `document_metadata[<fileField>][<detail>]` where the type requires it. The files are stored privately as individual submissions before the employee is marked deboarded.

- **Reads** [employees](../app/Models/Employee.php), [employee_document_requests](../app/Models/EmployeeDocumentRequest.php), [employee_document_types](../app/Models/EmployeeDocumentType.php).
- **Writes** [employees](../app/Models/Employee.php), [employee_document_requests](../app/Models/EmployeeDocumentRequest.php), [employee_documents](../app/Models/EmployeeDocument.php).
- **Code** [Route declaration](../routes/api/employee.php#L154) · [OffboardingController::finishDeboard](../app/Http/Controllers/Api/Employee/OffboardingController.php#L17) · [FinishOffboardingRequest](../app/Http/Requests/Employee/Offboarding/FinishOffboardingRequest.php#L11) · [OffboardingService::finishDeboard](../app/Services/Employee/OffboardingService.php#L21) · [DocumentService::saveUpload](../app/Services/Employee/DocumentService.php#L395) · [DocumentUploadPolicy](../app/Services/Employee/DocumentUploadPolicy.php) · [PrivateMedia](../app/Support/PrivateMedia.php) · [ExitStatus](../app/Enums/Employee/ExitStatus.php) · [Employee configuration](../config/variable.php)

### `POST /api/employees/{employee}/offboarding/notice-period`

**Route name** `employee.extendNoticePeriod` · **Access** `employee.offboarding.notice_period.extend`

Updates the last working day and optional final settlement date for a pending separation. Clears suspension and attempts to unsuspend the mailbox after commit outside local and test environments.

- **Reads** [employees](../app/Models/Employee.php).
- **Writes** [employees](../app/Models/Employee.php).
- **Code** [Route declaration](../routes/api/employee.php#L159) · [OffboardingController::extendNoticePeriod](../app/Http/Controllers/Api/Employee/OffboardingController.php#L50) · [OffboardingService::extendNoticePeriod](../app/Services/Employee/OffboardingService.php#L91) · [ExtendNoticePeriodRequest](../app/Http/Requests/Employee/Offboarding/ExtendNoticePeriodRequest.php#L7) · [ExitStatus](../app/Enums/Employee/ExitStatus.php) · [EmployeeAccountService::setSuspension](../app/Services/Employee/EmployeeAccountService.php#L116) · [EmployeeEmailService](../app/Services/Employee/EmployeeEmailService.php)

### `GET /api/employees/{employee}/offboarding/dues`

**Route name** `employee.duesData` · **Access** `employee.offboarding.dues.view`

Returns unrecovered assigned assets and their stock and asset type, plus the employee's salaries with on-hold status `2`. This endpoint is a read of dues for review.

- **Reads** [employees](../app/Models/Employee.php), [assets](../app/Models/Asset.php), [asset_stocks](../app/Models/AssetStock.php), [asset_types](../app/Models/AssetType.php), [salaries](../app/Models/Salary.php).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L160) · [OffboardingController::duesData](../app/Http/Controllers/Api/Employee/OffboardingController.php#L64) · [OffboardingService::getDuesData](../app/Services/Employee/OffboardingService.php#L101)

### `POST /api/employees/{employee}/offboarding/settlement`

**Route name** `employee.completeFnf` · **Access** `employee.offboarding.settlement.complete`

Sets employee status to Inactive, exit status to Settled, and suspension on. Disables the linked user and schedules mailbox suspension where configured. Repeating it on a settled employee returns success. This handler updates exit and account state without posting salary payments or recovering assets.

- **Reads** [employees](../app/Models/Employee.php), [users](../app/Models/User.php).
- **Writes** [employees](../app/Models/Employee.php), [users](../app/Models/User.php).
- **Code** [Route declaration](../routes/api/employee.php#L161) · [OffboardingController::completeFnf](../app/Http/Controllers/Api/Employee/OffboardingController.php#L57) · [OffboardingService::completeFnf](../app/Services/Employee/OffboardingService.php#L118) · [EmployeeStatus](../app/Enums/Employee/EmployeeStatus.php) · [ExitStatus](../app/Enums/Employee/ExitStatus.php) · [EmployeeAccountService::setSuspension](../app/Services/Employee/EmployeeAccountService.php#L116) · [EmployeeEmailService](../app/Services/Employee/EmployeeEmailService.php)

## Letters and forms

### `POST /api/employees/letters/offer`

**Route name** `employee.generateOfferLetter` · **Access** `employee.letters.offer.generate`

Accepts the employee row ID and offer date. Include `internship_duration_months` to print the duration on an internship offer. Uses the reporting manager, designation, probation, role, and compensation to render the offer PDF. Compensation prefers an open salary bifurcation and otherwise uses CTC or annualized basic salary. Logs document access.

- **Reads** [employees](../app/Models/Employee.php), [users](../app/Models/User.php), [designations](../app/Models/Designation.php), [salary_bifurcations](../app/Models/SalaryBifurcation.php).
- **Writes** [activity_log](../database/migrations/2026_12_12_182302_create_activity_log_table.php).
- **Code** [Route declaration](../routes/api/employee.php#L166) · [EmploymentLetterController::generateOfferLetter](../app/Http/Controllers/Api/Employee/EmploymentLetterController.php#L85) · [EmploymentLetterService::generateOfferLetter](../app/Services/Employee/EmploymentLetterService.php#L249) · [OfferLetterRequest](../app/Http/Requests/Employee/Letter/OfferLetterRequest.php#L9) · [offerLetter.blade.php](../resources/views/backend/onBoardingDoc/offerLetter.blade.php) · [Letterhead template](../resources/views/layouts/letterhead.blade.php) · [EmployeeDocumentAccessed](../app/Events/EmployeeDocumentAccessed.php) · [LogDocumentAccessActivity](../app/Listeners/LogDocumentAccessActivity.php) · [Employee configuration](../config/variable.php)

### `POST /api/employees/letters/experience`

**Route name** `employee.printExperienceLetter` · **Access** `employee.letters.experience.generate`

Accepts employee row ID and the experience statement type. Renders the experience PDF with employment dates, duration, designation, and the selected character statement. Logs document access.

- **Reads** [employees](../app/Models/Employee.php), [designations](../app/Models/Designation.php).
- **Writes** [activity_log](../database/migrations/2026_12_12_182302_create_activity_log_table.php).
- **Code** [Route declaration](../routes/api/employee.php#L167) · [EmploymentLetterController::printExperienceLetter](../app/Http/Controllers/Api/Employee/EmploymentLetterController.php#L75) · [EmploymentLetterService::printExperienceLetter](../app/Services/Employee/EmploymentLetterService.php#L140) · [ExperienceLetterRequest](../app/Http/Requests/Employee/Letter/ExperienceLetterRequest.php#L9) · [experienceLetter.blade.php](../resources/views/backend/deboardingDoc/experienceLetter.blade.php) · [Letterhead template](../resources/views/layouts/letterhead.blade.php) · [HR signature template](../resources/views/layouts/hrDiv.blade.php) · [EmployeeDocumentAccessed](../app/Events/EmployeeDocumentAccessed.php) · [LogDocumentAccessActivity](../app/Listeners/LogDocumentAccessActivity.php)

### `POST /api/employees/letters/relieving`

**Route name** `employee.printRelievingLetter` · **Access** `employee.letters.relieving.generate`

Accepts employee row ID and exit type. Renders a relieving PDF using the supplied exit type, stored work and exit dates, and buyout details. Logs access.

- **Reads** [employees](../app/Models/Employee.php), [designations](../app/Models/Designation.php).
- **Writes** [activity_log](../database/migrations/2026_12_12_182302_create_activity_log_table.php).
- **Code** [Route declaration](../routes/api/employee.php#L168) · [EmploymentLetterController::printRelievingLetter](../app/Http/Controllers/Api/Employee/EmploymentLetterController.php#L80) · [EmploymentLetterService::printRelievingLetter](../app/Services/Employee/EmploymentLetterService.php#L155) · [RelievingLetterRequest](../app/Http/Requests/Employee/Letter/RelievingLetterRequest.php#L11) · [relievingLetter.blade.php](../resources/views/backend/deboardingDoc/relievingLetter.blade.php) · [Letterhead template](../resources/views/layouts/letterhead.blade.php) · [HR signature template](../resources/views/layouts/hrDiv.blade.php) · [EmployeeDocumentAccessed](../app/Events/EmployeeDocumentAccessed.php) · [LogDocumentAccessActivity](../app/Listeners/LogDocumentAccessActivity.php) · [ExitType](../app/Enums/Employee/ExitType.php)

### `GET /api/employees/{id}/letters/appointment`

**Route name** `employee.printAppointmentLetter` · **Access** `employee.letters.appointment.generate`

Uses the employee's appointment date and designation, an open salary bifurcation, and the configured or resolved HR manager. The open bifurcation is required. Streams the appointment PDF and logs document access.

- **Reads** [employees](../app/Models/Employee.php), [designations](../app/Models/Designation.php), [salary_bifurcations](../app/Models/SalaryBifurcation.php).
- **Writes** [activity_log](../database/migrations/2026_12_12_182302_create_activity_log_table.php).
- **Code** [Route declaration](../routes/api/employee.php#L173) · [EmploymentLetterController::printAppointmentLetter](../app/Http/Controllers/Api/Employee/EmploymentLetterController.php#L25) · [EmploymentLetterService::printAppointmentLetter](../app/Services/Employee/EmploymentLetterService.php#L63) · [appointmentLetter.blade.php](../resources/views/backend/onBoardingDoc/appointmentLetter.blade.php) · [EmployeeDocumentAccessed](../app/Events/EmployeeDocumentAccessed.php) · [LogDocumentAccessActivity](../app/Listeners/LogDocumentAccessActivity.php) · [Employee configuration](../config/variable.php)

### `GET /api/employees/{id}/letters/agreement`

**Route name** `employee.printAgreement` · **Access** `employee.letters.agreement.generate`

Selects the staff agreement template when the configured employee role matches and the intern template otherwise. Supplies employment label and agreement date, streams the PDF, and logs document access.

- **Reads** [employees](../app/Models/Employee.php).
- **Writes** [activity_log](../database/migrations/2026_12_12_182302_create_activity_log_table.php).
- **Code** [Route declaration](../routes/api/employee.php#L174) · [EmploymentLetterController::printAgreementV2](../app/Http/Controllers/Api/Employee/EmploymentLetterController.php#L20) · [EmploymentLetterService::printAgreementV2](../app/Services/Employee/EmploymentLetterService.php#L39) · [employeeAgreementV2.blade.php](../resources/views/backend/onBoardingDoc/employeeAgreementV2.blade.php) · [internAgreementV2.blade.php](../resources/views/backend/onBoardingDoc/internAgreementV2.blade.php) · [Letterhead template](../resources/views/layouts/letterhead.blade.php) · [EmployeeDocumentAccessed](../app/Events/EmployeeDocumentAccessed.php) · [LogDocumentAccessActivity](../app/Listeners/LogDocumentAccessActivity.php) · [Employee configuration](../config/variable.php)

### `GET /api/employees/{id}/letters/asset-policy`

**Route name** `employee.printAssetPolicy` · **Access** `employee.letters.asset_policy.generate`

Loads currently assigned, unrecovered assets and uses the latest such asset's update date as the issue date, falling back to today. Streams the asset policy PDF.

- **Reads** [employees](../app/Models/Employee.php), [assets](../app/Models/Asset.php).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L175) · [EmploymentLetterController::printAssetPolicy](../app/Http/Controllers/Api/Employee/EmploymentLetterController.php#L15) · [EmploymentLetterService::printAssetPolicy](../app/Services/Employee/EmploymentLetterService.php#L19) · [assetPolicy.blade.php](../resources/views/backend/onBoardingDoc/assetPolicy.blade.php) · [Letterhead template](../resources/views/layouts/letterhead.blade.php)

### `GET /api/employees/{id}/letters/relieving`

**Route name** `employee.relievingLetter` · **Access** `employee.letters.relieving.view`

Renders the relieving PDF from the employee's recorded exit type and dates. Defaults to resignation for an unset exit type, passes stored buyout information, and logs document access.

- **Reads** [employees](../app/Models/Employee.php), [designations](../app/Models/Designation.php).
- **Writes** [activity_log](../database/migrations/2026_12_12_182302_create_activity_log_table.php).
- **Code** [Route declaration](../routes/api/employee.php#L176) · [EmploymentLetterController::relievingLetter](../app/Http/Controllers/Api/Employee/EmploymentLetterController.php#L50) · [EmploymentLetterService::relievingLetter](../app/Services/Employee/EmploymentLetterService.php#L173) · [relievingLetter.blade.php](../resources/views/backend/deboardingDoc/relievingLetter.blade.php) · [Letterhead template](../resources/views/layouts/letterhead.blade.php) · [HR signature template](../resources/views/layouts/hrDiv.blade.php) · [EmployeeDocumentAccessed](../app/Events/EmployeeDocumentAccessed.php) · [LogDocumentAccessActivity](../app/Listeners/LogDocumentAccessActivity.php) · [ExitType](../app/Enums/Employee/ExitType.php)

### `GET /api/employees/{id}/letters/intern-certificate`

**Route name** `employee.printInternCertificate` · **Access** `employee.letters.intern_certificate.generate`

Renders the short landscape A4 certificate with the employee's name, designation, and deboarding date.

- **Reads** [employees](../app/Models/Employee.php), [designations](../app/Models/Designation.php).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L177) · [EmploymentLetterController::printInternCertificate](../app/Http/Controllers/Api/Employee/EmploymentLetterController.php#L55) · [EmploymentLetterService::printInternCertificate](../app/Services/Employee/EmploymentLetterService.php#L193) · [certificate.blade.php](../resources/views/backend/deboardingDoc/certificate.blade.php)

### `GET /api/employees/{id}/letters/certificate`

**Route name** `employee.printCertificate` · **Access** `employee.letters.certificate.generate`

Renders the detailed internship certificate showing designation and duration, with the configured or default HR designation.

- **Reads** [employees](../app/Models/Employee.php), [designations](../app/Models/Designation.php).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L178) · [EmploymentLetterController::printCertificate](../app/Http/Controllers/Api/Employee/EmploymentLetterController.php#L35) · [EmploymentLetterService::printCertificate](../app/Services/Employee/EmploymentLetterService.php#L98) · [internCertificate.blade.php](../resources/views/backend/deboardingDoc/internCertificate.blade.php) · [Letterhead template](../resources/views/layouts/letterhead.blade.php) · [HR signature template](../resources/views/layouts/hrDiv.blade.php) · [Employee configuration](../config/variable.php)

### `GET /api/employees/{id}/letters/consent`

**Route name** `employee.printConsent` · **Access** `employee.letters.consent.generate`

Renders the exit consent PDF using the employee's name, issued identifier, and designation. The template produces the consent form for the stated settlement.

- **Reads** [employees](../app/Models/Employee.php), [designations](../app/Models/Designation.php).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L179) · [EmploymentLetterController::printConsent](../app/Http/Controllers/Api/Employee/EmploymentLetterController.php#L30) · [EmploymentLetterService::printConsent](../app/Services/Employee/EmploymentLetterService.php#L85) · [consent.blade.php](../resources/views/backend/deboardingDoc/consent.blade.php)

### `GET /api/employees/{id}/letters/document-consent`

**Route name** `employee.documentConsent` · **Access** `employee.letters.document_consent.generate`

Renders the employee's document consent PDF from the employee record. This is a generated form rather than an uploaded employee document.

- **Reads** [employees](../app/Models/Employee.php).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L180) · [EmploymentLetterController::printDocumentConsent](../app/Http/Controllers/Api/Employee/EmploymentLetterController.php#L40) · [EmploymentLetterService::printDocumentConsent](../app/Services/Employee/EmploymentLetterService.php#L112) · [documentConsent.blade.php](../resources/views/backend/deboardingDoc/documentConsent.blade.php)

### `GET /api/employees/{id}/letters/settlement`

**Route name** `employee.printFnfSettlement` · **Access** `employee.letters.settlement.generate`

Renders the final settlement statement with the employee and HR signatory information, then logs document access. The designation table is used for the HR title when configured. Closing the case is handled by the separate settlement action.

- **Reads** [employees](../app/Models/Employee.php), [designations](../app/Models/Designation.php).
- **Writes** [activity_log](../database/migrations/2026_12_12_182302_create_activity_log_table.php).
- **Code** [Route declaration](../routes/api/employee.php#L181) · [EmploymentLetterController::printFnfSettlement](../app/Http/Controllers/Api/Employee/EmploymentLetterController.php#L45) · [EmploymentLetterService::printFnfSettlement](../app/Services/Employee/EmploymentLetterService.php#L125) · [fnfSettlement.blade.php](../resources/views/backend/deboardingDoc/fnfSettlement.blade.php) · [Letterhead template](../resources/views/layouts/letterhead.blade.php) · [HR signature template](../resources/views/layouts/hrDiv.blade.php) · [EmployeeDocumentAccessed](../app/Events/EmployeeDocumentAccessed.php) · [LogDocumentAccessActivity](../app/Listeners/LogDocumentAccessActivity.php) · [Employee configuration](../config/variable.php)

### `GET /api/employees/{id}/letters/acknowledgement`

**Route name** `employee.printAcknowledgementLetter` · **Access** `employee.letters.acknowledgement.generate`

Builds an acknowledgement PDF with employment dates, designation, contact details, and assigned projects that are active and incomplete.

- **Reads** [employees](../app/Models/Employee.php), [designations](../app/Models/Designation.php), [project_employees](../app/Models/ProjectEmployee.php), [projects](../app/Models/Project.php).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L182) · [EmploymentLetterController::printAcknowledgementLetter](../app/Http/Controllers/Api/Employee/EmploymentLetterController.php#L60) · [EmploymentLetterService::printAcknowledgementLetter](../app/Services/Employee/EmploymentLetterService.php#L206) · [acknowledgementLetter.blade.php](../resources/views/backend/deboardingDoc/acknowledgementLetter.blade.php) · [Letterhead template](../resources/views/layouts/letterhead.blade.php)

### `GET /api/employees/{id}/letters/intern-acknowledgement`

**Route name** `employee.printInternAcknowledgementLetter` · **Access** `employee.letters.intern_acknowledgement.generate`

Builds the internship acknowledgement PDF with the employee's duration, designation, contact details, and active incomplete projects.

- **Reads** [employees](../app/Models/Employee.php), [designations](../app/Models/Designation.php), [project_employees](../app/Models/ProjectEmployee.php), [projects](../app/Models/Project.php).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L183) · [EmploymentLetterController::printInternAcknowledgementLetter](../app/Http/Controllers/Api/Employee/EmploymentLetterController.php#L65) · [EmploymentLetterService::printInternAcknowledgementLetter](../app/Services/Employee/EmploymentLetterService.php#L221) · [internAcknowledgementLetter.blade.php](../resources/views/backend/deboardingDoc/internAcknowledgementLetter.blade.php)

### `GET /api/employees/{id}/letters/exit-interview`

**Route name** `employee.printExitInterview` · **Access** `employee.letters.exit_interview.generate`

Renders the exit interview form populated with employee identity. It produces the PDF without persisting interview responses.

- **Reads** [employees](../app/Models/Employee.php).
- **Writes** None.
- **Code** [Route declaration](../routes/api/employee.php#L184) · [EmploymentLetterController::printExitInterview](../app/Http/Controllers/Api/Employee/EmploymentLetterController.php#L70) · [EmploymentLetterService::printExitInterview](../app/Services/Employee/EmploymentLetterService.php#L236) · [exitInterview.blade.php](../resources/views/backend/deboardingDoc/exitInterview.blade.php)
