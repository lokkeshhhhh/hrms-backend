<?php

namespace Tests\Feature;

use App\Enums\Employee\EmployeeStatus;
use App\Enums\Leaves\LeaveLedgerType;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\LeavePolicy;
use App\Models\LeaveQuota;
use App\Models\LeaveType;
use App\Models\SubDepartment;
use App\Models\User;
use App\Services\Leaves\LeaveLedger;
use App\Services\Leaves\LeavePolicyService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

final class ConcurrentLeavePostgresTest extends TestCase
{
    public function test_simultaneous_submissions_cannot_spend_the_same_entitlement(): void
    {
        $primary = DB::getDefaultConnection();
        $database = 'hrms_leave_race_'.bin2hex(random_bytes(6));
        $control = DB::connection($primary);
        $role = $control->selectOne('select rolcreatedb or rolsuper as can_create from pg_roles where rolname = current_user');
        if (! $role->can_create) {
            $this->markTestSkipped('The PostgreSQL test role needs CREATEDB for independent committed fixtures.');
        }
        $control->unprepared('CREATE DATABASE '.$database);
        config(['database.connections.leave_race' => array_replace($control->getConfig(), ['name' => 'leave_race', 'database' => $database, 'url' => null])]);
        DB::setDefaultConnection('leave_race');
        $processes = [];
        try {
            $this->assertSame(0, Artisan::call('migrate', ['--database' => 'leave_race', '--force' => true]));
            $department = Department::create(['name' => 'Support']);
            $team = SubDepartment::create(['department_id' => $department->id, 'name' => 'Operations']);
            $designation = Designation::create(['department_id' => $department->id, 'name' => 'Analyst', 'min_ctc' => 0]);
            $user = User::factory()->create(['status' => true]);
            $employee = Employee::create([
                'user_id' => $user->id, 'work_email' => $user->email, 'fname' => 'Race', 'lname' => 'Test',
                'pri_phone_number' => '9876543210', 'pri_country_code' => '+91', 'personal_email' => 'race@example.test',
                'status' => EmployeeStatus::Active, 'employment_type' => 1, 'joining_date' => '2026-01-01',
                'department_id' => $department->id, 'sub_department_id' => $team->id, 'designation_id' => $designation->id,
            ]);
            $type = LeaveType::create(['code' => 'personal', 'name' => 'Personal'])->refresh();
            $policy = LeavePolicy::create(['code' => 'default', 'name' => 'Default', 'effective_from' => '2026-01-01', 'is_default' => true])->refresh();
            $policy->rules()->create(['leave_type_id' => $type->id]);
            $policy = app(LeavePolicyService::class)->publish($policy);
            $year = app(LeavePolicyService::class)->year($policy, '2026-12-16', true);
            $ledger = app(LeaveLedger::class);
            $quota = $ledger->quota($employee->id, $type->id, $year);
            $ledger->post($quota, LeaveLedgerType::Opening, 100, 'opening', '2026-01-01');

            DB::beginTransaction();
            Employee::lockForUpdate()->findOrFail($employee->id);
            foreach (['2026-12-16', '2026-12-17'] as $date) {
                $worker = $this->worker($database, $user->id, $type->id, $date);
                $worker->start();
                $processes[] = $worker;
                $this->assertTrue($worker->waitUntil(fn ($stream, $data) => str_contains($data, 'ready')));
            }
            DB::commit();
            $outcomes = [];
            foreach ($processes as $worker) {
                $this->assertSame(0, $worker->wait(), $worker->getErrorOutput());
                $outcomes[] = trim(str_replace('ready', '', $worker->getOutput()));
            }
            sort($outcomes);
            $this->assertSame(['reserved', 'validation:balance'], $outcomes);
            $this->assertSame(1, Leave::of($employee->id)->count());
            $this->assertEquals('1.00', LeaveQuota::findOrFail($quota->id)->reserved);
        } finally {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            foreach ($processes as $worker) {
                $worker->stop(1);
            }
            DB::purge('leave_race');
            DB::setDefaultConnection($primary);
            $control->unprepared('DROP DATABASE '.$database);
        }
    }

    private function worker(string $database, int $user, int $type, string $date): Process
    {
        $script = <<<'PHP_WORKER'
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
Carbon\Carbon::setTestNow(Carbon\Carbon::parse('2026-12-14 10:00:00'));
$user = App\Models\User::findOrFail((int) $argv[1]);
echo "ready\n";
try {
    app(App\Services\Leaves\LeaveService::class)->submit($user, [
        'type' => (int) $argv[2],
        'date' => $argv[3],
        'memo' => 'Concurrent request',
    ]);
    echo "reserved\n";
} catch (Illuminate\Validation\ValidationException $exception) {
    echo 'validation:'.implode(',', array_keys($exception->errors()))."\n";
}
PHP_WORKER;

        return new Process([PHP_BINARY, '-r', $script, (string) $user, (string) $type, $date], base_path(), [
            'APP_ENV' => 'testing', 'DB_CONNECTION' => 'pgsql', 'DB_DATABASE' => $database, 'DB_URL' => '',
        ], timeout: 30);
    }
}
