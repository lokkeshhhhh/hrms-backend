# HRMS lifecycle, managed storage and workflows

The API prefix is `/api/v1`. Use the employee, document, workflow and storage UUIDs returned in API responses. Employee codes are business identifiers. Protected endpoints accept a Sanctum bearer token and the specified permission. Successful JSON responses use `{"code":200,"data":{},"message":null}`. Validation errors return HTTP 422 with `errors`. Invalid tokens and forbidden actions typically return 401 or 403. Conflicting workflow or storage states can return 409. PDF and file endpoints stream the requested media. [Employee API reference](employee-api.md) · [Postman collection](postman/hrms-employees-and-users.postman_collection.json)

## Onboarding and accounts

1. `POST /employees` creates an onboarding record with `fname`, `lname`, `personal_email`, `pri_country_code` and `pri_phone_number`. Supported personal and organization information may be supplied if known. Department, team, designation, employment type and joining date can be completed later. Creation requires `employee.onboarding.create` and `employee.create`.
2. Use the existing document request and reference endpoints to collect and verify records. Mandatory, verification and physical receipt flags come from active document types. Candidate upload links expire after 30 calendar days and each issue rotates the signed identifier. `DELETE /employees/{employee}/onboarding/invitation` revokes the current link with `employee.onboarding.invitation.send`.
3. Complete organization assignments with `POST /employees/{employee}/work-details` and employment terms with `POST /employees/{employee}/work-settings`. Work settings accept `joining_date`, `employment_type`, optional `appointment_date`, `probation_period_days`, `primary_hq_id`, `secondary_hq_id` and `is_wfh`. Use employment types 1 full-time, 2 contract, 3 professional and 4 stipend.
4. Assign identity using the separate code and work email endpoints. `PUT /employees/{employee}/work-email` requires `employee.work_email.update`. Send `{"work_email":"employee@example.org","reason":"Directory correction"}`. A reason is required for changes. A linked account's email is updated in the same transaction and its issued tokens are revoked.
5. Review readiness with `GET /employees/{employee}/onboarding/readiness` and `employee.onboarding.review`. The response includes `requirements`, `completed`, `pending`, operation-specific `blocking`, `exceptions` and `eligible` flags for `provision`, `activate` and `complete`. Submit `{"approval":"hr"}` or `{"approval":"manager"}` to `POST /employees/{employee}/onboarding/approvals`. HR approval requires `employee.onboarding.review`. Manager approval requires the actual reporting manager. `POST /employees/{employee}/onboarding/exceptions` accepts `requirement` and `reason` and requires `employee.onboarding.exception`. System requirements such as live employment, identity and a linked account for activation cannot be waived.
6. `POST /employees/{employee}/account` provisions a disabled account and queues a setup invitation to the personal address. It requires `employee.account.create` and `employee.create`. The account response includes `data.user_id`. Pending tokens can be rotated with `POST /employees/{employee}/account/setup-invitation`. The employee sends `token`, `password` and `password_confirmation` to public `POST /auth/employee-account/setup`. Tokens expire in 24 hours. The database stores a hash and the queued message is encrypted. Passwords require 12 to 72 characters, subject to the configured hasher's byte limit.
7. Activate using `POST /employees/{employee}/onboarding/activate` with `employee.onboarding.activate`. Activation requires a provisioned account, consistent identity, a reached joining date and the configured readiness policy. `POST /employees/{employee}/account/suspension` takes an explicit `{"enabled":true}` or `false` and requires `employee.account.suspension.update` and `employee.update`. Suspensions revoke API tokens. Pre-joining access is configurable and defaults to disabled.
8. `POST /employees/{employee}/onboarding/complete` checks completion readiness, records the actual completion time and closes the candidate link. It requires `employee.onboarding.review`.

`POST /employees/onboarding/direct` shares the same staged creation, code, work email and account services. It requires the direct onboarding and creation grants. It accepts employment details and optional `employee_code` with `code_reason`, `work_email` and `provision_account`. Optional provisioning uses the regular permissions and readiness gates. Clients must omit `password`, `status` and `is_hidden`.

`GET|PUT /employees/settings/onboarding` uses `employee.policy.manage`. Example replacement payload

```json
{
  "minimum_references": 1,
  "require_verified_references": true,
  "required_employment_fields": ["appointment_date", "primary_hq_id"],
  "require_hr_approval": true,
  "require_manager_approval": false,
  "policy_required_from": "provision",
  "allow_pre_joining_access": false,
  "require_enabled_account_for_completion": true,
  "work_email_domains": ["example.org"],
  "access_during_notice": true
}
```

`policy_required_from` accepts `provision`, `activate` or `complete`. Also supported as required employment fields are `reporting_manager_id`, `people_manager_id` and `ctc`. An empty work domain list permits any valid domain.

### Employee codes

`GET|PUT /employees/settings/code` and `GET /employees/settings/code/options` require `employee.policy.manage`. The eight presets cover organization, department, team, office, employment type and date components. A custom definition can order any supported components once. Static tokens use 1 to 24 letters or digits. Select exactly one sequence. Supported separators are empty, hyphen, underscore and slash. The sequence starts at a positive integer with minimum padding from 1 to 12. Scope values are `organization`, `department`, `office` and `employment_type`. A scoped format includes that scope component. Yearly resets include the full year. Monthly resets also include the month. Modes are `automatic`, `manual` and `automatic_with_override`.

```json
{
  "format": "department_sequence",
  "separator": "",
  "start": 2024,
  "padding": 1,
  "scope": "department",
  "reset": "never",
  "mode": "automatic_with_override"
}
```

`GET /employees/{employee}/code/preview` and `POST /employees/{employee}/code` require `employee.code.assign`. Preview can return null when required inputs are missing or manual mode is configured. It does not write counters. For manual assignment or correction add `employee.code.override` and submit `{"employee_code":"DEV2024","reason":"Approved assignment"}`. A PostgreSQL transaction lock protects counter allocation and an issued-code registry reserves normalized codes across renames, archives and deletes. Existing case is retained on imported records.

Use `GET /employees/code/next` with `employee.code.assign` to look up the next available code before creating the employee. Send only the inputs needed by the saved format. The supported query parameters are `department_id`, `sub_department_id`, and `primary_hq_id` as UUIDs, `employment_type` as `1` to `4`, and `joining_date` as `YYYY-MM-DD`. For the default department–year–sequence format, send `?department_id=<department UUID>&joining_date=2026-12-15`. A sequence-only format accepts an empty query.

The response contains `data.employee_code`. Missing required inputs or a manual-only policy return HTTP 422. This lookup leaves the sequence and issued-code registry untouched. Once the employee exists, call `POST /employees/{employee}/code` to issue the code. Concurrent assignments may change which code is next.

### Mailbox administration

Configure the HTTPS provider using the existing `EMAIL_GENERATOR_URL`, `EMAIL_GENERATOR_DOMAIN`, `EMAIL_GENERATOR_USERNAME` and `EMAIL_GENERATOR_PASSWORD` environment variables. Use a separate provider credential from the notification SMTP account. `POST /employees/settings/mailbox/test`, `GET /employees/{employee}/mailbox` and `PUT /employees/{employee}/mailbox/suspension` require `employee.mailbox.manage`. Send `{"suspended":true}` or `false` for suspension or restoration. `POST /employees/{employee}/mailbox` requires `employee.mailbox.create` and a strong administrator-provided `password`. Mailbox operations are independent of employment and account state. Verify the deployed provider accepts the secured request format before rollout. Workflow mailbox suspension and restoration additionally require `HRMS_WORKFLOW_MAILBOX_ENABLED=true` and an explicitly enabled step. [cPanel email API](https://api.docs.cpanel.net/specifications/cpanel.openapi/email-accounts)

### Probation

`GET|PUT /employees/settings/probation` uses `employee.policy.manage`. Set `employment_types`, `duration_days`, `day_type` (`calendar` or `working`), `automatic_confirmation`, `manager_review_required`, `hr_approval_required`, `extensions_allowed`, `confirmation_document_type` (UUID or null), and optional `reminder_days`. Working days exclude weekends and configured employee holidays. Reminder offsets emit scheduled workflow events. The configured confirmation document must have an approved latest submission.

`POST /employees/{employee}/probation/reviews` takes `approval` (`manager` or `hr`) and `reason`. `POST /employees/{employee}/probation/extensions` takes `probation_end_date` and `reason`. `POST /employees/{employee}/probation/confirm` confirms an eligible due probation. HR reviews, extensions and confirmation use `employee.probation.review`. The schedule uses the same confirmation rules and defaults to manual confirmation. Formal appointment dates and actual confirmation dates remain separate from the scheduled probation end.

### Separation and settlement

Use the existing resignation, termination, notice and completion routes to set separation type, effective date and last working date. `termination_date` is available for termination records. Notice access is controlled by onboarding/access policy. Tokens and sessions are evaluated on protected requests and expire for employment access after the local last working date. Revocation is limited to pending resignations before the last working date has passed. Revocation and notice extensions do not restore access automatically.

`GET|PUT /employees/settings/offboarding` requires `employee.policy.manage`. Use `{"require_separation_approval":true,"required_clearance_departments":["<department UUID>"]}`. The following paths are under `/employees/{employee}/offboarding`.

| Method and path | Permission and request |
|---|---|
| `GET /readiness` | `employee.offboarding.review`. Returns blockers, required clearances, actual progress, and recorded resolutions. |
| `POST /reviews` | `employee.offboarding.review`. Send `kind` (`separation`, `departments`, `assets`, `dues`), an `item` UUID for item reviews, `resolution` and `reason`. Department clearances use `cleared`. Asset resolutions are `deducted`, `waived` and `alternative`. Dues resolutions are `included`, `waived` and `paid_separately`. |
| `GET /settlement` | `employee.offboarding.dues.view`. Returns the calculation and recorded approval and payment times. |
| `PUT /settlement/calculation` | `employee.settlement.calculate`. Send currency and items. Items have `kind` (`earning` or `deduction`), `label`, integer `amount_minor` and optional `source` UUID. Include a matching line for a deducted asset or included due. |
| `POST /settlement/approval` | `employee.settlement.approve`. Approves the calculated amount after clearance. |
| `POST /settlement/payment` | `employee.settlement.payment`. Send `reference`, `paid_at` and the exact approved `amount_minor`. This records an external payment or an explicitly reconciled zero balance. |
| `POST /settlement` | `employee.offboarding.settlement.complete`. Closes an approved, recorded settlement and records `fnf_completed_at`. Repeated closure is idempotent. |

The scheduled `fnf_date` is a milestone. `deboarding_date` records actual deboarding. Historical settled states remain readable with unknown payment and completion timestamps left empty.

## Managed storage

`GET|POST /storage/connections` lists and adds storage connections. Configure S3 using `name`, `bucket`, `region`, optional `prefix`, and `authentication` (`iam_role` for the SDK credential chain or `access_key`). The access-key method also accepts `access_key`, `secret_key` and optional `session_token`. Secrets are encrypted with the Laravel application key and omitted from configuration responses. Use bucket Block Public Access, server-side encryption and a dedicated prefix. The application performs streamed reads and disallows overwrites at an S3 destination.

Grant `s3:ListBucket` for the relevant bucket prefix, and `s3:GetObject`, `s3:PutObject`, and `s3:DeleteObject` for the managed prefix and isolated connection-test objects. Restrict cleanup access in HRMS to the role holding `storage.source.cleanup`. The application uses SSE-S3 for new objects. [Laravel filesystem](https://laravel.com/php/docs/13.x/filesystem) · [Amazon S3 policy actions](https://docs.aws.amazon.com/AmazonS3/latest/userguide/using-with-s3-policy-actions.html)

| Method and path | Purpose |
|---|---|
| `PUT /storage/connections/{connection}/credentials` | Rotate access-key credentials or select IAM role authentication for the same bucket and prefix. |
| `POST /storage/connections/{connection}/test` | Isolated read, write, list and delete test. |
| `POST /storage/connections/{connection}/migration-preflight` | Count and size estimates, connectivity, file availability and path conflicts. |
| `POST /storage/migrations` | Queue a provider switch. Send `{"destination":"<connection UUID>"}`. Choose an earlier provider to reverse a switch. |
| `GET /storage/migrations` | List migrations using `page` and `per_page`. |
| `GET /storage/migrations/{migration}` | Inspect status, transferred counts and bytes, and failure count. |
| `GET /storage/migrations/{migration}/items?failed=1` | Inspect recorded transfer failures or omit the filter for all attempted files. |
| `POST /storage/migrations/{migration}/retry` | Resume an interrupted open migration after resolving its failures. |
| `POST /storage/migrations/{migration}/cancel` | Cancel further transfer. Completed item locations remain authoritative. |
| `DELETE /storage/migrations/{migration}/items/{item}/source` | Delete a verified retained copy after 30 days with the additional cleanup permission. |

All storage endpoints require `storage.manage`. Configuration and connection testing never change the active write target. Uploads continue using the active connection during transfer. Each verified file's location is switched independently. The last reconciliation uses an exclusive write lock to include uploads committed during the transfer. SHA-256 and size are used for verification rather than ETag semantics. Inconsistent files remain blocked and the error category appears in the item list. After cancellation, use preflight and start against the desired provider to reconcile mixed locations.

Employee documents and photos, generated workflow appointment letters, ID card branding, and private attachments routed through the shared storage adapter use the registry. Document download URLs can be created with `GET /employees/documents/{document}/download-link` and the existing download permission. Signed links expire after five minutes and work only with the issuing authenticated account.

## Digital employee ID cards

`GET|PUT /employees/settings/id-card` and `POST /employees/settings/id-card/logo` require `employee.policy.manage`. Upload the card logo as multipart field `logo` and use its UUID in the settings. Set `organization_name`, `logo`, `template` (`classic` or `compact`), `orientation`, two RGB hex colors, ordered `front_fields`, `back_fields` and `qr_verification`.

`GET /employees/{employee}/id-card` returns preview data and `GET /employees/{employee}/id-card/pdf` returns the PDF. They require `employee.id_card.view`. Employees use the corresponding `/employees/me/id-card` routes with their own-profile permission. The signed, rate-limited verification route returns current eligibility and, for valid cards, the organization name. Separation immediately invalidates the card. PDFs are generated on demand and private photo downloads have their own authorized routes.

## Workflow automation

`GET /workflows/options` returns triggers, allowlisted conditions, actions, human tasks, controls and eight templates. Workflows begin disabled. `POST /workflows` accepts `name` and `definition`. Use `PUT /workflows/{workflow}/draft`, `POST /workflows/validate` and `GET /workflows/{workflow}/versions` to manage definitions. Publishing via `POST /workflows/{workflow}/publish` freezes that version. Enable or disable with `PUT /workflows/{workflow}/enabled` and `{"enabled":true}`. Disablement stops new executions. Existing executions retain their pinned version. `DELETE /workflows/{workflow}` archives the workflow.

```json
{
  "trigger": "onboarding_started",
  "steps": [
    {"key": "request_email", "type": "request_work_email"},
    {"key": "ready", "type": "wait_for_readiness", "depends_on": ["request_email"], "config": {"stage": "provision"}},
    {"key": "account", "type": "provision_account", "depends_on": ["ready"], "retries": 2}
  ]
}
```

Use `conditions` on the definition or `when` on a step with `field`, `operator` (`eq` or `ne`) and `value`. Steps can depend on earlier steps and can branch using `on_rejection_of` with an earlier human step. Each definition supports up to 30 steps. Scheduled waits accept joining date, last working date, probation end or a relative delay. Event waits read the employee's durable event stream. Step retries support 0 to 5 retries. Optional `timeout_minutes` bounds a waiting step.

`GET /workflows/tasks` lists pending tasks for the signed-in actor. `GET /workflows/executions` lists executions. `GET /workflows/executions/{instance}` includes the pinned version and steps. `POST /workflows/executions/{instance}/steps/{step}/resolution` accepts `approved` and `reason`. The actual approving user needs `workflow.resolve` and the applicable business permission or reporting-manager relationship. `POST /workflows/executions/{instance}/control` takes `{"operation":"retry"}`, `resume` or `cancel`. Read and draft operations require `workflow.manage`. Publication and operational controls require `workflow.publish`. Automated steps use the current permissions and access of the user who published the pinned version.

## Migration and operations

- Back up PostgreSQL and the private filesystem before deploying. Use `composer install --no-dev`, `php artisan migrate --force` and `php artisan db:seed --class=PermissionSeeder --force`. Preserve `APP_KEY` across deployments. Pause workers while deploying schema and application code together. The data migrations require a coordinated backup restore for rollback.
- Run `php artisan storage:register-legacy` before the first provider switch. It registers old document, profile and supported attachment paths. Review missing records and restore the source files before migration. Historical files and relationships remain in place until reviewed.
- Run Laravel's minute scheduler through `php artisan schedule:run` in cron. Run workers for `default`, `employee-workflows`, and `storage-migrations`. The storage worker needs a timeout of at least 600 seconds and a queue visibility or retry window larger than that timeout. For example, use `DB_QUEUE_RETRY_AFTER=900` and `php artisan queue:work --queue=storage-migrations --timeout=600`.
- Configure `APP_URL` for setup URLs and card verification, `APP_TIMEZONE` for date rules, a shared cache for worker locks and a real mail transport for setup invitations. Reseed permissions after deploying. Use the separate PostgreSQL test database documented in the README.
- The schema additions include employee review and invitation fields, issued codes and counters, settlement approvals and payments, managed file and storage migration tables, and workflow definitions and execution history. Older access-suspended separation states migrate to the corresponding notice states with the linked account disabled. Historical facts with unknown dates or approvals remain unknown.
- The archived schema documents optional payroll, asset, project and legacy HR modules. Their real integration requires the corresponding tables and production configuration. Test S3 and webmail in a controlled provider environment before enabling them. Mocked test results do not establish live credentials or permissions.
