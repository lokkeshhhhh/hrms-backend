# HRMS Backend

Laravel 13 JSON API for employee onboarding and exits, document verification, attendance, timelogs, leaves, payroll, assets, users and roles, project management, recruitment, and HR operations.

## Local setup

Install PHP 8.4.1 or later in the PHP 8 series, Composer, PostgreSQL, and the PHP `pdo_pgsql` and `gd` extensions. On a fresh checkout, install the dependencies and create the local application key.

```sh
composer install
cp .env.example .env
php artisan key:generate
```

Create a fresh PostgreSQL database named `hrms_backend` and enter its connection details in `.env`. The active migrations create `users` first, then the organization and employee lifecycle, document access audit, and Laravel cache and job batch tables. Departments, sub-departments, designations, and headquarters are created before employee records. The consolidated source schema is available in `database/migrations/Legacy`. Employee document requests reference employee records and user accounts, and each submitted file is stored under its request.

```sh
php artisan migrate
```

The revised create migrations apply to fresh databases. Existing databases retain their original layout and records. Full API setup and seeding also require the shared permissions and country data. Once that schema is installed, run:

```sh
php artisan db:seed
php artisan hrms:create-admin admin@example.com
php artisan serve
```

`POST /api/auth/login` accepts `email`, `password`, and an optional `device_name`. Send the returned token as `Authorization: Bearer <token>` on protected requests. `GET /api/auth/me` returns the signed-in user and their permissions. `POST /api/auth/logout` revokes the current token.

## API modules

Routes are grouped in `routes/api/` by feature. Use `php artisan route:list --path=api` to see paths, HTTP methods, and names. Permissions are defined by module in `config/hrms-permissions.php` and maintained by `PermissionSeeder`. The health endpoint is `GET /api/health`.

Employee management and self-service routes are under `/api/employees`. The HTTP methods and request fields remain the same when moving to the new paths.

| Action | Endpoint |
| --- | --- |
| View the directory | `GET /api/employees` |
| Start onboarding | `POST /api/employees` |
| Create an employee with an account | `POST /api/employees/onboarding/direct` |
| Send a joining invitation | `POST /api/employees/onboarding/invitations` |
| Manage document types | `/api/employees/document-types` |
| Download an employee document | `GET /api/employees/documents/{employeeDocument}/download` |
| Create an HRMS account | `POST /api/employees/{employee}/account` |
| View the signed-in employee profile | `GET /api/employees/me/profile` |
| Open a candidate upload link | `GET /api/employee-onboarding/{hashedID}` |
| Submit candidate documents | `POST /api/employee-onboarding/submissions` |

Previously issued candidate links can still use the original public upload paths. See the [employee API reference](docs/employee-api.md) for request IDs, file and metadata fields, and document review states.

The templates under `resources/views` generate documents, spreadsheets, and email. Employee onboarding documents and recruitment attachments uploaded through the API use private storage.

## Deployment configuration

Configure the HRMS settings in `.env.example` for the workflows in use. Set the corresponding task statuses, leave types, recruitment statuses, document types, and other reference IDs after creating their records. Attendance uses configured office IP addresses and optional geocoding. Onboarding and interview emails use Laravel mail and queues. Public document submission uses the configured reCAPTCHA secret.

Run `php artisan queue:work` to process queued jobs and `php artisan schedule:work` for local scheduled tasks. The database queue uses `queues`, since `jobs` holds recruitment positions.

## Tests

```sh
php artisan test
```
