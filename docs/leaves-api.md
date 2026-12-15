# Leave management API

The API uses `/api/v1`, Sanctum bearer authentication, JSON response envelopes, and public UUIDs for records and relationship fields. Successful list responses contain `data` and `meta.pagination`. Supply `page` and `per_page` (maximum 100). Endpoints that query leave applications accept `employee_id`, `leave_type_id`, `leave_year_id`, `status`, `from`, `until`, `search`, `sort`, and `direction` where applicable. Report filters vary with the report.

The [HRMS Postman collection](postman/hrms-employees-and-users.postman_collection.json) includes requests, permissions, UUID variables, and example responses in the Leave Management folder.

## Endpoint groups

| Endpoint or group | Operations | Permission |
| --- | --- | --- |
| `/leave-types` | List, create, read, update, deactivate | `leave_type.read/create/update/delete` |
| `/leave-policies` | List, create, read, update, delete drafts, publish, archive, duplicate, list versions, manage rules, list assignments | `leave_policy.read/create/update/delete` |
| `/leave-policy-assignments` | List, assign, bulk assign, update, delete unused future assignments | `leave_policy.assign` |
| `/employees/{employee}/leave-policy` | Resolve the employee policy for an optional date | Personal `leave.read` or `leave_policy.read` |
| `/leave-work-schedules` | List and create effective-dated employee or organization schedules | `leave_policy.assign` |
| `/leave-years` | List, create, read, update and delete unused cycles, read settlement runs | `leave_year.read/create/update/delete` |
| `/leave-years/{year}/settlement/{preview,execute}` | Preview or execute settlement | `leave_year.close` |
| `/leave-quotas` | List, read, view own, view an employee, adjust, preview allocation, allocate, read transactions, reconcile | `leave_quota.read/create/update/log`, or scoped `leave.read` |
| `/leave-logs`, `/leave-allocation-runs` | Search ledger and allocation history | `leave_quota.log`, `leave_quota.read` |
| `/leaves` | List, preview and submit, show, edit, request cancellation, view remarks, attachments, and approvals | `leave.read`, `leave.read_all`, `leave.create`, `leave.update`, `leave.cancel`, `leave.delete` as applicable |
| `/leaves/{leave}/…` | Approve, reject, approve or reject cancellation, sanction, request or provide information, mark unsanctioned, assign approver | Stage-specific `leave.update_status` or `leave.manager_approve`, `leave.assign` for assignment, `leave.update` for employee responses |
| `/manager/leaves`, `/leaves/approval-queue` | Manager view and active-stage queue | `leave.manager_approve` or `leave.update_status` according to scope |
| `/leaves/{calendar,summary,statistics}` | Scoped calendar and status totals | `leave.read`, `leave.read_all`, or `leave.manager_approve` |
| `/leave-reports/{balances,transactions,usage,carry-forward}` | Administrative reports | `leave_report.read` |
| `/leaves/holidays` | List, add, change, and delete holidays by audience | `holiday.read/create/update/delete` |

Employee UUID possession does not convey access. HR decisions use the existing `leave.update_status` permission. Assigning an approver uses `leave.assign`. An override requires `leave.override`, a rule that allows overrides, and an audit reason. `leave_type.admin_only` grants use of restricted types. The API retains compatible leave type, manager review, quota listing, and holiday paths under `/leaves`. Destructive quota resets have been removed.

## Submit or preview leave

Send one date, an inclusive `start` and `end` range, or a `dates` array. Each eligible date creates an independent application. A range or list supports up to 366 dates. Duration values are `single`, `first_half`, and `second_half`. The legacy values `multiple` and `half` are accepted as a full-day range and a first half, respectively. Send `memo` when the applicable rule requires it. Use `multipart/form-data` for an attachment. Files may be JPEG, PNG, or PDF and up to 10 MiB.

```json
{
  "type": "dee85273-eab1-4db1-96ed-e685a362a84a",
  "dates": ["2027-01-04", "2027-01-05"],
  "duration": "single",
  "memo": "Family appointment"
}
```

Use a UUID in the `Idempotency-Key` header or `submission_uuid` field. Retrying an identical submission returns its existing application records. Reusing a key with different dates, duration, applicant, reason, type, override reason, or file content returns HTTP 409. A newly accepted submission includes `leaves`, `excluded_dates`, and `submission_uuid`. A preview returns calculated dates, leave types, quantities, emergency flags, sandwich dates, and exclusions without creating records.

An application reserves quota in the cycle covering its leave date. The API returns HTTP 422 when a policy, eligibility, document, allowance, or balance check fails. An overlap, a state conflict, or an unsafe deletion can return HTTP 409. Missing or inaccessible records return HTTP 404 on scoped reads. Permission failures return HTTP 403. Submitted applications remain available for audit. Cancel them through the cancellation endpoint.

## Approval and attachments

Status values are `0` rejected, `1` approved, `2` pending, and `3` cancelled. A pending stage becomes actionable when the preceding stage is approved. A manager must belong to an active project with the employee and match any assigned approver. Sanction and approval are independent. An information request blocks approval until the employee responds or completes an allowed edit. An authorized edit creates a new review revision. Earlier approvals, remarks, and ledger entries remain available.

Cancellation of pending leave releases a reservation. Cancellation of approved leave refunds usage after required authorization. Past-date employee cancellation is prohibited. An administrative historical correction requires both a policy that allows overrides and an audit reason. Processed payroll can block attendance changes.

Use `GET /leaves/{leave}/attachments` to find attachments and `GET /leaves/{leave}/attachments/{attachment}/download` to retrieve one. A shared file can be referenced by more than one leave record. Download authorization checks both the leave and the attachment. Downloads are served as attachments from private storage.

## Effective policy and calendar administration

Create a draft policy, add validated rules, and publish it. A patch to a released policy creates a new draft version. Releasing a new version retires the previous version from the new effective date. Existing bookings retain their stored rule and version. Publication is blocked if the previous version already has applications in the new version's date range.

Employee creation accepts `leave_policy_id` when the actor has assignment permission. Without a selection, onboarding uses the default applicable on the joining date or creation date if joining is unknown. Application and allocation resolution always use the business date. Bulk assignment accepts `employee_ids`, `department_id`, `designation_id`, `hq_id`, and `employment_type`. Supply at least one selector. Selected filters are combined.

Working schedules use ISO weekday numbers 1–7 and audience 1 for employee holidays or 2 for client holidays. Employee schedules take precedence over organization schedules. Where neither exists, `config/leave.php` supplies the organization workweek and the employee holiday audience. Configure the schedules used by the organization before enabling leave submissions.

See the [schema and operations guide](leaves-implementation-report.md) for configuration defaults, ledger accounting, deployment, and dependency details.
