# HRMS Backend

Laravel 13 JSON API for employee onboarding and exits, document verification, attendance, timelogs, leaves, payroll, assets, users and roles, project management, recruitment, and HR operations.

See the [leaves API guide](docs/leaves-api.md) for leave routes and setup.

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

The active migrations also create the roles, permissions, access token, and country tables needed for login and onboarding. Run the seeders before creating the administrator:

```sh
php artisan db:seed
php artisan hrms:create-admin admin@example.com
php artisan serve
```

`POST /api/v1/auth/login` accepts `email`, `password`, and an optional `device_name`. Send the returned token as `Authorization: Bearer <token>` on protected requests. `GET /api/v1/auth/me` returns the signed-in user and their permissions. `POST /api/v1/auth/logout` revokes the current token.

## API modules

The API uses the `/api/v1` prefix. Routes are grouped by feature in `routes/api/`. Use `php artisan route:list --path=api/v1` to see paths, HTTP methods, and names. Permission keys, modules, labels, descriptions, and default grants are defined in `App\Enums\Permission` and applied by `PermissionSeeder`. The health endpoint is `GET /api/v1/health`.

Employee management and self-service routes are under `/api/v1/employees`.

| Action | Endpoint |
| --- | --- |
| View the directory | `GET /api/v1/employees` |
| Start onboarding | `POST /api/v1/employees` |
| Create an employee through direct onboarding | `POST /api/v1/employees/onboarding/direct` |
| Send a joining invitation | `POST /api/v1/employees/onboarding/invitations` |
| Manage document types | `/api/v1/employees/document-types` |
| Download an employee document | `GET /api/v1/employees/documents/{employeeDocument}/download` |
| Create an HRMS account | `POST /api/v1/employees/{employee}/account` |
| View the signed-in employee profile | `GET /api/v1/employees/me/profile` |
| Open a candidate upload link | `GET /api/v1/employee-onboarding/{hashedID}` |
| Submit candidate documents | `POST /api/v1/employee-onboarding/submissions` |

See the [employee API reference](docs/employee-api.md) and [lifecycle, managed storage and workflow guide](docs/lifecycle-storage-workflows.md) for the API contracts, Postman collection, and deployment instructions.

The templates under `resources/views` generate documents, spreadsheets, and email. Employee onboarding documents and recruitment attachments uploaded through the API use private storage.

## Deployment configuration

Configure the HRMS settings in `.env.example` for the workflows in use. Set the corresponding task statuses, recruitment statuses, document types, and other reference IDs after creating their records. Configure leave types by stable code and publish their effective policy rules. Attendance uses configured office IP addresses and optional geocoding. Onboarding and interview emails use Laravel mail and queues. Public document submission uses the configured reCAPTCHA secret.

Run workers for the `default`, `employee-workflows`, and `storage-migrations` queues. Run `php artisan schedule:work` locally or Laravel’s minute scheduler in production. The database queue uses `queues`, since `jobs` holds recruitment positions. The storage queue worker requires `--timeout=600` with a longer queue retry window.

## Tests

Create a disposable PostgreSQL database named `hrms_backend_testing`. The test suite includes PostgreSQL integration tests that require the schema. Override `DB_HOST`, `DB_PORT`, `DB_USERNAME` and `DB_PASSWORD` for the test instance as needed.

```sh
APP_ENV=testing DB_DATABASE=hrms_backend_testing DB_URL= php artisan migrate
DB_DATABASE=hrms_backend_testing DB_URL= php artisan test
vendor/bin/pint --test --dirty
```
