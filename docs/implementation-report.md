# HRMS backend implementation report

## Delivered changes

| Area | Implementation |
|---|---|
| Employee lifecycle | Staged candidate records, separate employment details and identity operations, transactional readiness, explicit activation and onboarding completion, and shared direct-hire services. |
| Employee codes | Eight presets and custom ordering, all four separators, stable scope keys, start and padding, date resets, non-reserving previews, and audited manual changes. PostgreSQL locks allocation and retains a normalized registry of issued codes. |
| Accounts and mailboxes | Manual work email assignment and login synchronization, independent account provisioning and access, throttled expiring one-time setup, and separate webmail administration. Notices and access changes use the existing authentication and permission infrastructure. |
| Probation and separation | Distinct appointment and probation dates, review and extension APIs, policy-controlled confirmation, access checks at request time, clearance and asset resolutions, and distinct FnF calculation, approval, payment and closure. |
| Storage | Managed file registry, encrypted S3 connections, local and S3 resolution, streamed downloads and signed document download links, verified provider switching, failure tracking, retry, cancellation, reverse transfers and authorized source cleanup. Managed paths use UUID filenames. |
| ID cards | Configurable layouts, orientation, fields, organization branding, PDF rendering, secured self-service and rate-limited signed verification. Cards are generated on demand. |
| Workflows | Immutable published versions, an employee event outbox, persistent instances and tasks, ordered dependencies, conditions and rejection branches, waiting, retry and recovery controls, and configurable templates. Automated actions run through existing business services. |

HTTP contracts, example bodies, required permissions and operations are in the [lifecycle, storage and workflow guide](lifecycle-storage-workflows.md). The [employee API reference](employee-api.md) retains the organization, document, reference, directory and self-service contracts. The [Postman collection](postman/hrms-employees-and-users.postman_collection.json) includes policy, identity, account, storage, card, settlement and workflow requests.

## Schema and dependencies

- Seven forward migrations add staged nullability, onboarding and account setup fields, probation and offboarding reviews, settlement records, issued code reservations and counters, managed storage and transfer history, workflow definitions and execution state, database email guards and state constraints.
- Historical employee UUIDs, staff codes, relationships and archival states remain intact. Notice suspensions move to linked account state. Legacy generic suspension statuses retain their historical meaning and require review before employment actions are applied. The migration leaves historical payment, onboarding completion and settlement completion values empty when evidence is missing.
- New permissions cover policy management, code assignment and override, work email, readiness reviews and exceptions, probation, mailbox administration, clearance and settlement stages, storage and source cleanup, ID cards and workflow management. Reseed the existing permission catalog when deploying.
- Composer adds the Flysystem Amazon S3 adapter and transitively the AWS SDK. BaconQrCode generates printable QR images using PHP GD. The existing DomPDF renderer builds card PDFs.

## Verification

- PostgreSQL 14 migrations passed on a fresh database and on a separate synthetic database seeded against the old schema.
- The populated upgrade preserved historical case variants, linked user status and identity, the archive flag, and unknown settlement timestamps.
- Eight independent PostgreSQL processes allocated eight distinct consecutive codes in the same scope, beginning at the next number after an existing legacy code.
- The PostgreSQL regression suite passed 37 tests and 4,756 assertions. Coverage includes staged creation, direct hire, account invitation replay, work email, code configuration and retention, onboarding exceptions, probation, token cutoff, settlement, mocked mailbox failures, mocked S3 round trips and recovery, PDF and QR eligibility, and workflow versioning and event deduplication.
- The Postman collection validated against the Postman 2.1 schema with 192 requests. New URL templates matched registered Laravel routes. Repository-wide Pint, syntax checks for all 93 changed PHP files, and strict Composer validation passed. The repository has no configured static analyzer such as PHPStan or Psalm.

## Deployment and compatibility

Use the documented database and file backup procedure, migrate and reseed permissions, register historical managed files, configure real notification SMTP and set the application timezone and URL. Run the scheduler every minute and workers for `default`, `employee-workflows` and `storage-migrations`. Use the longer storage worker timeout and retry window. The migrations and tests ran in disposable PostgreSQL databases. Existing application and production databases were untouched.

Clients must move from generated email suggestions to explicit work-email assignment. Account setup uses a one-time invitation. Access changes require an explicit `enabled` value. Direct hire omits passwords and employment status fields. Work settings accept employment fields and identity has dedicated endpoints. FnF closure requires the recorded review, approval and payment stages. New profile photos use authorized downloads.

## Remaining scope and verification

- S3 and webmail were tested with substitutes. Live cPanel compatibility, IAM permissions, network behavior and real S3-to-S3 movement require a controlled provider environment. Provider preflight is a synchronous, bounded-memory inventory and should be load-tested at production file counts.
- The managed registry covers employee documents, employee photos, ID card branding, workflow-generated appointment letters, and supported attachments already using the private media adapter. Legacy referral resumes, public notice and badge files, project expense bills, and asset repair images still have module-specific file paths. Their legacy routes and files require additional integration before they can be included in an organization-wide provider migration.
- The archived deployment schema supplies asset, payroll, calendar and project tables for optional integrations. Production data and end-to-end payroll or asset synchronization were not verified against a real installation.
- The workflow runner provides appointment letter generation and optional mailbox suspension/restoration. Mailbox provisioning stays manual. Delivery or reconciliation through external mail, existing cPanel connections, and optional operational modules requires environment-level verification. Explicit storage cleanup is per verified migration item.
