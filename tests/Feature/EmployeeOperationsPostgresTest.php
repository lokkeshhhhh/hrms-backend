<?php

namespace Tests\Feature;

use App\Enums\Employee\EmployeeStatus;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\Role;
use App\Models\Salary;
use App\Models\StorageConnection;
use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowInstance;
use App\Services\Employee\EmployeeCardService;
use App\Services\Employee\EmployeePolicySettings;
use App\Services\Employee\OffboardingService;
use App\Services\Storage\ManagedFileService;
use App\Services\Storage\StorageConnectionService;
use App\Services\Storage\StorageMigrationService;
use App\Services\Workflow\WorkflowExecution;
use Database\Seeders\PermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

final class EmployeeOperationsPostgresTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('pgsql', config('database.default'));
        $this->seed(PermissionSeeder::class);
        $this->admin = $this->admin();
        $this->actingAs($this->admin, 'sanctum');
    }

    public function test_self_service_profile_returns_the_employee_summary_and_existing_payroll_fields(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['email' => 'anita@example.test', 'status' => true]);
        $user->assignRole('employee');
        $department = Department::create(['name' => 'Development']);
        $designation = Designation::create(['name' => 'Engineer', 'department_id' => $department->id, 'min_ctc' => 0]);
        $employee = $this->employee(EmployeeStatus::Active, [
            'user_id' => $user->id, 'work_email' => $user->email, 'employee_code' => 'DEV-0001',
            'department_id' => $department->id, 'designation_id' => $designation->id,
        ]);
        $this->actingAs($user, 'sanctum');
        $path = '/api/v1/employees/me/profile';
        $this->getJson($path)->assertOk()->assertJsonPath('data.employee.profile_photo_url', null);
        $this->post($path.'/photo', ['image' => UploadedFile::fake()->image('profile.png')])->assertOk();

        if (! Schema::hasTable('salaries')) {
            $this->getJson($path)->assertOk()
                ->assertJsonPath('data.employee.id', $employee->uuid)
                ->assertJsonPath('data.lastPayout', 0)
                ->assertJsonPath('data.totalDeposits', 0);

            // The archived payroll schema is optional on a fresh installation.
            Schema::create('salaries', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('employee_id')->constrained();
                $table->double('working_days');
                $table->double('total_salary');
                $table->unsignedSmallInteger('status');
                $table->double('monthly_deduction');
                $table->dateTime('salary_date');
                $table->dateTime('paid_date')->nullable();
                $table->timestamps();
            });
        }
        Salary::create([
            'employee_id' => $employee->id, 'working_days' => 20, 'total_salary' => 50000,
            'status' => 1, 'monthly_deduction' => 1250, 'salary_date' => today(),
        ])->forceFill(['paid_date' => today()])->save();

        $response = $this->getJson($path)->assertOk()
            ->assertJsonPath('data.lastPayout.total_salary', 50000)
            ->assertJsonPath('data.totalDeposits', 1250);
        $photoUrl = url($path.'/photo');
        $this->assertEquals([
            'id' => $employee->uuid,
            'name' => 'Anita Rao',
            'employee_code' => 'DEV-0001',
            'work_email' => 'anita@example.test',
            'department' => ['id' => $department->uuid, 'name' => 'Development'],
            'designation' => ['id' => $designation->uuid, 'name' => 'Engineer'],
            'profile_photo_url' => $photoUrl,
        ], $response->json('data.employee'));
        $this->get($response->json('data.employee.profile_photo_url'))->assertOk()->assertDownload('profile.png');
    }

    public function test_self_service_profile_keeps_payroll_defaults_without_a_linked_employee(): void
    {
        $this->getJson('/api/v1/employees/me/profile')->assertOk()->assertExactJson([
            'code' => 200,
            'data' => ['employee' => null, 'lastPayout' => 0, 'totalDeposits' => 0],
            'message' => null,
        ]);
    }

    public function test_settlement_requires_deboarding_approval_and_recorded_payment_and_is_idempotent(): void
    {
        $employee = $this->employee(EmployeeStatus::Resigned, [
            'separation_type' => 1, 'last_working_date' => today()->toDateString(),
            'fnf_date' => today()->addMonth()->toDateString(),
        ]);
        $route = '/api/v1/employees/'.$employee->uuid.'/offboarding';
        $this->postJson($route.'/settlement')->assertUnprocessable();
        app(OffboardingService::class)->finishDeboard($employee->id, [], $this->admin->id, []);

        $this->putJson($route.'/settlement/calculation', [
            'currency' => 'INR',
            'items' => [['kind' => 'earning', 'label' => 'Approved wages', 'amount_minor' => 45000],
                ['kind' => 'deduction', 'label' => 'Approved deduction', 'amount_minor' => 5000]],
        ])->assertSuccessful()->assertJsonPath('data.net_minor', 40000);
        $unprivileged = User::factory()->create(['status' => true]);
        $this->actingAs($unprivileged, 'sanctum')->postJson($route.'/settlement/approval')->assertForbidden();
        $this->actingAs($this->admin, 'sanctum')->postJson($route.'/settlement/approval')->assertSuccessful();
        $this->postJson($route.'/settlement')->assertUnprocessable();
        $payment = ['reference' => 'test-ledger-payment-1', 'amount_minor' => 40000, 'paid_at' => now()->subMinute()->toIso8601String()];
        $this->postJson($route.'/settlement/payment', array_replace($payment, ['amount_minor' => 123]))->assertUnprocessable();
        $this->postJson($route.'/settlement/payment', $payment)->assertSuccessful();
        $this->postJson($route.'/settlement/payment', $payment)->assertSuccessful();
        $this->postJson($route.'/settlement')->assertSuccessful();
        $completed = $employee->refresh()->fnf_completed_at;
        $this->postJson($route.'/settlement')->assertSuccessful();
        $this->assertSame(EmployeeStatus::ResignedSettled, $employee->refresh()->status);
        $this->assertTrue($completed->equalTo($employee->fnf_completed_at));
        $this->assertSame($payment['reference'], $employee->settlement->payment_reference);
    }

    public function test_card_pdf_verification_discloses_no_employee_record_and_invalidates_on_separation(): void
    {
        $employee = $this->employee(EmployeeStatus::Active, ['employee_code' => 'CARD-0001']);
        $path = '/api/v1/employees/'.$employee->uuid.'/id-card';
        app(EmployeePolicySettings::class)->put('id_card', ['qr_verification' => true, 'organization_name' => 'Test organization'], $this->admin);
        $this->getJson($path)->assertSuccessful()->assertJsonPath('data.front.employee_code', 'CARD-0001');
        $pdf = $this->get($path.'/pdf')->assertSuccessful()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $verification = URL::signedRoute('employees.card.verify', ['employee' => $employee->uuid], absolute: false);
        $this->getJson($verification)->assertExactJson(['code' => 200, 'data' => ['valid' => true, 'organization' => 'Test organization'], 'message' => null]);
        $employee->update(['status' => EmployeeStatus::Terminated]);
        $this->assertFalse(app(EmployeeCardService::class)->eligible($employee));
        $this->getJson($verification)->assertJsonPath('data.valid', false);
        $this->getJson(strtok($verification, '?').'?signature=invalid')->assertForbidden();
    }

    public function test_storage_round_trip_and_source_retention_with_a_mocked_s3_disk(): void
    {
        Queue::fake();
        $local = Storage::fake('local');
        $remote = Storage::fake('mock-s3');
        config(['filesystems.disks.local.root' => $local->path('')]);
        Storage::shouldReceive('disk')->with('local')->andReturn($local);
        Storage::shouldReceive('build')->andReturnUsing(function (array $config) use ($remote) {
            $this->assertTrue($config['throw']);

            return $remote;
        });

        $files = app(ManagedFileService::class);
        $file = $files->upload(UploadedFile::fake()->createWithContent('data.csv', "test,data\n"), 'hrms/files', $this->admin->id);
        $home = StorageConnection::where('active', true)->firstOrFail();
        $cloud = app(StorageConnectionService::class)->save([
            'name' => 'Archive', 'bucket' => 'hrms-test-bucket', 'region' => 'ap-south-1', 'authentication' => 'access_key',
            'access_key' => 'test-access-key', 'secret_key' => 'test-secret',
        ], $this->admin);
        $this->assertStringNotContainsString('test-secret', $cloud->getRawOriginal('credentials'));
        $this->assertArrayNotHasKey('credentials', $cloud->toArray());
        $this->assertTrue($home->refresh()->active);
        $migrations = app(StorageMigrationService::class);
        $this->assertTrue($migrations->preflight($cloud)['can_start']);
        $toCloud = $migrations->start($cloud, $this->admin);
        $late = $files->upload(UploadedFile::fake()->createWithContent('late.txt', 'second content'), 'hrms/files', $this->admin->id);
        $this->assertSame($home->id, $late->storage_connection_id);
        $migrations->run($toCloud->id);
        $this->assertSame('completed', $toCloud->refresh()->status);
        $this->assertSame($cloud->id, $file->refresh()->storage_connection_id);
        $this->assertSame($cloud->id, $late->refresh()->storage_connection_id);
        $this->assertSame($file->sha256, $files->checksum($remote, $file->path));
        $local->assertExists($file->path);
        $reverse = $migrations->start($home, $this->admin);
        $migrations->run($reverse->id);
        $this->assertSame('completed', $reverse->refresh()->status);
        $this->assertSame($home->id, $file->refresh()->storage_connection_id);
        $remote->assertExists($file->path);
        $this->assertTrue($home->refresh()->active);
    }

    public function test_storage_missing_source_conflict_retry_and_cancellation_preserve_file_locations(): void
    {
        Queue::fake();
        $local = Storage::fake('local');
        $remote = Storage::fake('mock-s3');
        config(['filesystems.disks.local.root' => $local->path('')]);
        Storage::shouldReceive('disk')->with('local')->andReturn($local);
        Storage::shouldReceive('build')->andReturn($remote);
        $file = app(ManagedFileService::class)->upload(
            UploadedFile::fake()->createWithContent('data.txt', 'verified contents'), 'hrms/files', $this->admin->id,
        );
        $destination = app(StorageConnectionService::class)->save([
            'name' => 'Private archive', 'bucket' => 'hrms-backup-test', 'region' => 'ap-south-1', 'authentication' => 'iam_role',
        ], $this->admin);
        $migrations = app(StorageMigrationService::class);
        $remote->put($file->path, 'conflicting data');
        $this->assertContains('destination_path_conflict', array_column($migrations->preflight($destination)['issues'], 'type'));
        $remote->delete($file->path);
        $execution = $migrations->start($destination, $this->admin);
        $local->put($file->path, 'unexpected corruption');
        $migrations->run($execution->id);
        $this->assertSame('blocked', $execution->refresh()->status);
        $this->assertSame('source_integrity_failed', $execution->items()->sole()->failure);
        $this->assertNotSame($destination->id, $file->refresh()->storage_connection_id);
        $remote->assertMissing($file->path);

        $local->put($file->path, 'verified contents');
        $migrations->retry($execution, $this->admin);
        $migrations->run($execution->id);
        $this->assertSame('completed', $execution->refresh()->status);
        $this->assertSame($destination->id, $file->refresh()->storage_connection_id);
        $this->assertNull($execution->items()->sole()->failure);

        $localConnection = StorageConnection::where('provider', 'local')->firstOrFail();
        $reverse = $migrations->start($localConnection, $this->admin);
        $migrations->cancel($reverse, $this->admin);
        $migrations->run($reverse->id);
        $this->assertSame('cancelled', $reverse->refresh()->status);
        $this->assertSame($destination->id, $file->refresh()->storage_connection_id);
    }

    public function test_workflow_versions_are_immutable_and_duplicate_delivery_keeps_one_execution(): void
    {
        $definition = ['trigger' => 'employee_created', 'steps' => [
            ['key' => 'assign_email', 'type' => 'request_work_email'],
            ['key' => 'wait_to_join', 'type' => 'wait_until', 'depends_on' => ['assign_email'], 'config' => ['date' => 'joining_date']],
        ]];
        $workflowPath = '/api/v1/workflows';
        $bad = array_replace($definition, ['steps' => [
            ['key' => 'loop', 'type' => 'request_work_email', 'depends_on' => ['loop']],
        ]]);
        $this->postJson($workflowPath.'/validate', ['definition' => $bad])->assertUnprocessable();
        $workflowUuid = $this->postJson($workflowPath, ['name' => 'Test intake', 'definition' => $definition])->assertCreated()->json('data.uuid');
        $path = $workflowPath.'/'.$workflowUuid;
        $originalVersion = $this->postJson($path.'/publish')->assertCreated()->json('data.uuid');
        $this->putJson($path.'/enabled', ['enabled' => true])->assertSuccessful();
        $employee = $this->employee(EmployeeStatus::Onboarding, ['joining_date' => today()->addDay()->toDateString()]);
        $execution = app(WorkflowExecution::class);
        $execution->deliver();
        $execution->deliver();
        $this->assertSame(1, WorkflowInstance::where('employee_id', $employee->id)->count());
        $instance = WorkflowInstance::where('employee_id', $employee->id)->firstOrFail();
        $execution->run($instance->id);
        $this->assertSame('waiting', $instance->refresh()->status);
        $step = $instance->steps()->where('step_key', 'assign_email')->firstOrFail();
        $resolution = $workflowPath.'/executions/'.$instance->uuid.'/steps/'.$step->uuid.'/resolution';
        $this->postJson($resolution, ['approved' => true, 'reason' => 'Reviewed'])->assertUnprocessable();
        $employee->update(['work_email' => 'workflow@example.test']);
        $this->postJson($resolution, ['approved' => true, 'reason' => 'Reviewed'])->assertSuccessful();
        $this->putJson($path.'/draft', ['definition' => ['trigger' => 'employee_created', 'steps' => [
            ['key' => 'other', 'type' => 'request_references'],
        ]]])->assertSuccessful();
        $this->postJson($path.'/publish')->assertCreated()->assertJsonPath('data.version', 2);
        $this->assertSame($originalVersion, $instance->refresh()->version->uuid);
        $execution->run($instance->id);
        $this->assertSame('waiting', $instance->refresh()->status);
        $this->travel(2)->days();
        $execution->run($instance->id);
        $this->assertSame('completed', $instance->refresh()->status);

        $workflow = Workflow::where('uuid', $workflowUuid)->firstOrFail();
        $this->expectException(QueryException::class);
        $workflow->publishedVersion()->update(['trigger' => 'settlement_completed']);
    }

    private function employee(EmployeeStatus $status, array $attributes = []): Employee
    {
        return Employee::create($attributes + [
            'fname' => 'Anita', 'lname' => 'Rao', 'status' => $status, 'joining_date' => today()->subWeek()->toDateString(),
            'pri_country_code' => '+91', 'pri_phone_number' => '9876543210', 'personal_email' => 'employee@example.test',
        ]);
    }

    private function admin(): User
    {
        $user = User::factory()->create(['status' => true]);
        $user->assignRole(Role::findByName('admin', 'web'));

        return $user;
    }
}
