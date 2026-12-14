<?php

namespace Tests\Feature;

use App\Enums\Employee\EmployeeStatus;
use App\Mail\EmployeeAccountSetup;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\Role;
use App\Models\SubDepartment;
use App\Models\User;
use App\Services\Employee\EmployeeIdService;
use App\Services\Employee\EmployeePolicySettings;
use App\Services\Employee\ProbationService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class EmployeeLifecyclePostgresTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    private const BASE = '/api/v1/employees';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('pgsql', config('database.default'));
        $this->seed(PermissionSeeder::class);
        $this->admin = User::factory()->create(['status' => true]);
        $this->admin->assignRole(Role::findByName('admin'));
    }

    public function test_staged_activation_keeps_account_access_separate_and_never_calls_mailbox_provider(): void
    {
        Mail::fake();
        Http::preventStrayRequests();
        $this->actingAs($this->admin, 'sanctum');
        $candidate = $this->postJson(self::BASE, [
            'fname' => 'Anita', 'lname' => 'Rao', 'pri_country_code' => '+91',
            'pri_phone_number' => '9876543210', 'personal_email' => 'candidate@example.test',
        ])->assertCreated()->json('data.employee');
        $employee = Employee::where('uuid', $candidate['id'])->firstOrFail();
        $this->assertNull($employee->joining_date);
        $this->assertNull($employee->employment_type);
        $this->assertNull($employee->department_id);
        $path = self::BASE.'/'.$employee->uuid;

        $this->postJson($path.'/onboarding/activate')->assertUnprocessable();
        $this->postJson($path.'/account')->assertUnprocessable();
        $this->assignOrganization($employee);
        $employee->update(['joining_date' => today()->toDateString(), 'employment_type' => 1]);
        $this->postJson($path.'/code')->assertSuccessful();
        $this->putJson($path.'/work-email', ['work_email' => 'Anita@Example.test'])->assertSuccessful();
        $this->postJson($path.'/account')->assertSuccessful();
        $this->postJson($path.'/account')->assertSuccessful();
        $employee->refresh();
        $this->assertSame(EmployeeStatus::Onboarding, $employee->status);
        $this->assertFalse($employee->user->status);

        Mail::assertQueued(EmployeeAccountSetup::class, 1);
        $mail = Mail::queued(EmployeeAccountSetup::class)->sole();
        $accept = '/api/v1/auth/employee-account/setup';
        $setup = ['token' => $mail->token, 'password' => 'chosen-password-123', 'password_confirmation' => 'chosen-password-123'];
        $this->postJson($accept, $setup)->assertSuccessful();
        $this->postJson($accept, $setup)->assertUnprocessable();

        $this->postJson($path.'/account/suspension', ['enabled' => true])->assertUnprocessable();
        $this->postJson($path.'/onboarding/activate')->assertSuccessful();
        $this->assertFalse($employee->refresh()->user->status);
        $this->postJson($path.'/account/suspension', ['enabled' => true])->assertSuccessful();
        $this->postJson($path.'/onboarding/complete')->assertSuccessful();
        $this->postJson($path.'/account/suspension', ['enabled' => false])->assertSuccessful();
        $this->assertSame(EmployeeStatus::Active, $employee->refresh()->status);
        $this->assertNotNull($employee->onboarding_completed_at);
        Http::assertNothingSent();
    }

    public function test_employee_code_preview_and_database_registry_preserve_legacy_and_retired_codes(): void
    {
        $employee = $this->candidate();
        $this->assignOrganization($employee);
        $codes = app(EmployeeIdService::class);
        $path = self::BASE.'/settings/code';
        $settings = ['format' => 'department_sequence', 'separator' => '', 'padding' => 1, 'start' => 2024,
            'scope' => 'department', 'reset' => 'never', 'mode' => 'automatic_with_override'];
        $this->actingAs($this->admin, 'sanctum')->putJson($path, $settings)
            ->assertSuccessful()->assertJsonPath('data.separator', '');
        $this->assertSame('DEV2024', $codes->preview($employee));
        $this->assertDatabaseCount('employee_code_sequences', 0);
        $this->assertSame('DEV2024', $codes->assign($employee, $this->admin));
        $this->assertSame('OVERRIDE/1', $codes->assign($employee, $this->admin, 'override/1', 'Correct assignment'));
        $employee->delete();
        $second = $this->candidate();
        $this->assignOrganization($second, false);
        $this->assertSame('DEV2025', $codes->preview($second));
        try {
            $codes->assign($second, $this->admin, 'dev2024', 'Attempt to issue again');
            $this->fail('A retired code was reissued.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('employee_code', $exception->errors());
        }
        $this->expectException(UniqueConstraintViolationException::class);
        $second->update(['employee_code' => 'dev2024']);
    }

    public function test_next_code_uses_the_sequence_without_creating_an_employee_or_reserving_the_code(): void
    {
        $department = Department::create(['name' => 'Development', 'code' => 'DEV']);
        $path = self::BASE.'/code/next';
        $query = http_build_query(['department_id' => $department->uuid, 'joining_date' => '2026-12-15']);
        $url = $path.'?'.$query;

        $this->actingAs(User::factory()->create(['status' => true]), 'sanctum')->getJson($url)->assertForbidden();
        $this->actingAs($this->admin, 'sanctum')->getJson($path)->assertUnprocessable()
            ->assertJsonValidationErrors(['department_id', 'joining_date']);
        $this->getJson($path.'?department_id='.$department->id.'&joining_date=2026-12-15')
            ->assertUnprocessable()->assertJsonValidationErrors('department_id');

        $employeeCount = Employee::count();
        $this->getJson($url)->assertOk()->assertJsonPath('data.employee_code', 'DEV-2026-0001');
        $this->getJson($url)->assertOk()->assertJsonPath('data.employee_code', 'DEV-2026-0001');
        $this->assertSame($employeeCount, Employee::count());
        $this->assertDatabaseCount('employee_code_sequences', 0);
        $this->assertDatabaseCount('issued_employee_codes', 0);

        $employee = $this->candidate();
        $employee->update(['department_id' => $department->id, 'joining_date' => '2026-12-15']);
        $this->postJson(self::BASE.'/'.$employee->uuid.'/code')->assertOk()->assertJsonPath('data.employee_code', 'DEV-2026-0001');
        $this->getJson($url)->assertOk()->assertJsonPath('data.employee_code', 'DEV-2026-0002');
    }

    public function test_next_code_accepts_only_the_inputs_required_by_the_configured_format(): void
    {
        $path = self::BASE.'/code/next';
        $settings = ['format' => 'type_year_month_sequence', 'separator' => '-', 'padding' => 3, 'start' => 20,
            'scope' => 'employment_type', 'reset' => 'monthly', 'mode' => 'automatic'];
        $this->actingAs($this->admin, 'sanctum')->putJson(self::BASE.'/settings/code', $settings)->assertOk();
        $this->getJson($path.'?joining_date=2027-02-01')->assertUnprocessable()->assertJsonValidationErrors('employment_type');
        $this->getJson($path.'?joining_date=2027-02-01&employment_type=2')->assertOk()->assertJsonPath('data.employee_code', 'CT-2027-02-020');

        $settings = array_replace($settings, ['format' => 'sequence_only', 'scope' => 'organization', 'reset' => 'never']);
        $this->putJson(self::BASE.'/settings/code', $settings)->assertOk();
        $this->getJson($path)->assertOk()->assertJsonPath('data.employee_code', '020');
        $this->putJson(self::BASE.'/settings/code', array_replace($settings, ['mode' => 'manual']))->assertOk();
        $this->getJson($path)->assertUnprocessable()->assertJsonValidationErrors('employee_code');
    }

    public function test_readiness_waives_policy_requirements_and_blocks_system_exceptions(): void
    {
        $employee = $this->candidate();
        app(EmployeePolicySettings::class)->put('onboarding', ['minimum_references' => 1], $this->admin);
        $path = self::BASE.'/'.$employee->uuid.'/onboarding';
        $this->actingAs($this->admin, 'sanctum')->postJson($path.'/exceptions', ['requirement' => 'employee_code', 'reason' => 'Test'])
            ->assertUnprocessable();
        $this->postJson($path.'/exceptions', ['requirement' => 'references', 'reason' => 'Authorized alternative review'])->assertSuccessful();
        $this->getJson($path.'/readiness')->assertSuccessful()->assertJsonPath('data.requirements.references.met', true)
            ->assertJsonPath('data.eligible.provision', false);
    }

    public function test_due_probation_requires_policy_permission_and_preserves_formal_appointment_date(): void
    {
        $employee = $this->candidate();
        $employee->update([
            'status' => EmployeeStatus::Probation, 'is_probation' => true, 'joining_date' => '2025-01-01',
            'probation_end_date' => '2025-02-01', 'appointment_date' => '2025-01-02',
        ]);
        $service = app(ProbationService::class);
        $this->assertFalse($service->confirm($employee, null));
        app(EmployeePolicySettings::class)->put('probation', ['automatic_confirmation' => true, 'hr_approval_required' => true], $this->admin);
        $this->assertFalse($service->confirm($employee, null));
        $service->review($employee, $this->admin, 'hr', 'Review complete');
        $this->assertTrue($service->confirm($employee, null));
        $this->assertTrue($service->confirm($employee, null));
        $this->assertSame('2025-01-02', $employee->refresh()->appointment_date);
        $this->assertSame(EmployeeStatus::Active, $employee->status);
    }

    public function test_existing_token_is_denied_after_last_working_date(): void
    {
        $employee = $this->candidate();
        $user = User::factory()->create();
        $employee->update(['user_id' => $user->id, 'status' => EmployeeStatus::Resigned,
            'joining_date' => today()->subMonth()->toDateString(), 'last_working_date' => today()->toDateString()]);
        $token = $user->createToken('test')->plainTextToken;
        $this->getJson('/api/v1/auth/me', ['Authorization' => 'Bearer '.$token])->assertSuccessful();
        $employee->update(['last_working_date' => today()->subDay()->toDateString()]);
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/auth/me', ['Authorization' => 'Bearer '.$token])->assertForbidden();
    }

    public function test_direct_hire_creates_a_candidate_and_provider_failure_cannot_change_lifecycle(): void
    {
        Http::preventStrayRequests();
        Http::fake(['https://mail.example.test/*' => Http::response(['result' => ['status' => 0]], 500)]);
        config([
            'variable.email_generator_url' => 'https://mail.example.test/execute/Email',
            'variable.email_generator_domain' => 'example.test',
            'variable.email_generator_username' => 'placeholder',
            'variable.email_generator_password' => 'mock-provider-credential',
        ]);
        $candidate = $this->candidate();
        $this->assignOrganization($candidate);
        $candidate->refresh()->load(['department', 'subDepartment', 'designation']);
        $this->actingAs($this->admin, 'sanctum');
        $data = [
            'fname' => 'Arya', 'lname' => 'Rao', 'pri_country_code' => '+91', 'pri_phone_number' => '9876543210',
            'personal_email' => 'direct@example.test', 'work_email' => 'work-direct@example.test',
            'department_id' => $candidate->department->uuid, 'sub_department_id' => $candidate->subDepartment->uuid,
            'designation_id' => $candidate->designation->uuid, 'joining_date' => today()->toDateString(),
            'employment_type' => 1, 'dob' => '1998-01-01', 'pan_number' => 'EXAMP1234L',
            'address' => ['address_line_1' => '100 Main Street', 'city' => 'Pune', 'state' => 'Maharashtra', 'country' => 'India', 'postal_code' => '411001'],
        ];
        $employeeUuid = $this->postJson(self::BASE.'/onboarding/direct', $data)->assertCreated()->json('data.employee.id');
        Http::assertNothingSent();
        $employee = Employee::where('uuid', $employeeUuid)->firstOrFail();
        $this->postJson(self::BASE.'/'.$employeeUuid.'/mailbox', ['password' => 'mock-mailbox-password-123'])->assertStatus(502);
        Http::assertSentCount(1);
        $this->assertSame(EmployeeStatus::Onboarding, $employee->refresh()->status);
        $this->assertNull($employee->user_id);
        $this->assertTrue($employee->mailbox_pending);
    }

    public function test_code_configurations_validate_scope_resets_roles_and_period_sequences(): void
    {
        $employee = $this->candidate();
        $this->assignOrganization($employee);
        $employee->update(['joining_date' => '2026-09-01']);
        $settings = ['format' => 'custom', 'components' => ['month', 'department', 'year', 'sequence', 'suffix'],
            'suffix' => 'staff', 'separator' => '/', 'padding' => 4, 'start' => 11, 'scope' => 'department', 'reset' => 'monthly', 'mode' => 'automatic'];
        $path = self::BASE.'/settings/code';
        $unprivileged = User::factory()->create(['status' => true]);
        $this->actingAs($unprivileged, 'sanctum')->putJson($path, $settings)->assertForbidden();
        $this->actingAs($this->admin, 'sanctum')->putJson($path, array_replace($settings, ['components' => ['sequence', 'month', 'department']]))->assertUnprocessable();
        $this->putJson($path, $settings)->assertSuccessful();
        $codes = app(EmployeeIdService::class);
        $this->assertSame('09/DEV/2026/0011/STAFF', $codes->assign($employee, $this->admin));
        $next = $this->candidate();
        $this->assignOrganization($next, false);
        $next->update(['joining_date' => '2026-10-01']);
        $this->assertSame('10/DEV/2026/0011/STAFF', $codes->assign($next, $this->admin));
        $employee->update(['joining_date' => '2027-02-01']);
        $this->assertSame('09/DEV/2026/0011/STAFF', $codes->assign($employee, $this->admin));
    }

    private function candidate(): Employee
    {
        return Employee::create([
            'fname' => 'Anita', 'lname' => 'Rao', 'status' => EmployeeStatus::Onboarding,
            'pri_country_code' => '+91', 'pri_phone_number' => '9876543210', 'personal_email' => 'candidate@example.test',
        ]);
    }

    private function assignOrganization(Employee $employee, bool $create = true): void
    {
        $department = $create ? Department::create(['name' => 'Development', 'code' => 'DEV']) : Department::firstOrFail();
        $team = $create ? SubDepartment::create(['name' => 'Backend', 'department_id' => $department->id]) : SubDepartment::firstOrFail();
        $designation = $create ? Designation::create(['name' => 'Engineer', 'department_id' => $department->id,
            'sub_department_id' => $team->id, 'min_ctc' => 0]) : Designation::firstOrFail();
        $employee->update(['department_id' => $department->id, 'sub_department_id' => $team->id, 'designation_id' => $designation->id]);
    }
}
