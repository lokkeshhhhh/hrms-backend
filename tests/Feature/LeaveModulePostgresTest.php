<?php

namespace Tests\Feature;

use App\Enums\Employee\EmployeeStatus;
use App\Enums\Leaves\LeaveLedgerType;
use App\Enums\Leaves\LeaveStatus;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\LeaveLog;
use App\Models\LeavePolicy;
use App\Models\LeaveQuota;
use App\Models\LeaveType;
use App\Models\SubDepartment;
use App\Models\User;
use App\Services\Leaves\LeaveAccrualService;
use App\Services\Leaves\LeaveLedger;
use App\Services\Leaves\LeavePolicyService;
use App\Services\Leaves\LeaveSettlementService;
use Carbon\Carbon;
use Database\Seeders\PermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

final class LeaveModulePostgresTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/leaves';

    private const MEMO = 'Requesting leave to attend a family appointment and complete the required paperwork.';

    private User $admin;

    private User $user;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-14 10:00:00'));
        $this->seed(PermissionSeeder::class);
        $this->admin = $this->userWithRole('admin');
        $this->actingAs($this->admin, 'sanctum');
        $this->user = $this->userWithRole('employee');
        $department = Department::create(['name' => 'Operations']);
        $subDepartment = SubDepartment::create(['department_id' => $department->id, 'name' => 'Support']);
        $designation = Designation::create(['department_id' => $department->id, 'name' => 'Analyst', 'min_ctc' => 0]);
        $this->employee = Employee::create([
            'user_id' => $this->user->id,
            'work_email' => $this->user->email,
            'fname' => 'Anita',
            'lname' => 'Shah',
            'status' => EmployeeStatus::Active,
            'employment_type' => 1,
            'joining_date' => '2026-01-05',
            'pri_phone_number' => '9876543210',
            'pri_country_code' => '+91',
            'personal_email' => 'anita.personal@example.test',
            'department_id' => $department->id,
            'sub_department_id' => $subDepartment->id,
            'designation_id' => $designation->id,
        ]);
    }

    public function test_range_is_atomic_idempotent_and_cancels_one_date(): void
    {
        [$policy, $type] = $this->configure(['allow_half_day' => true, 'max_monthly_applications' => 1]);
        $quota = $this->openQuota($policy, $type, 200);
        $body = ['type' => $type->uuid, 'start' => '2026-12-18', 'end' => '2026-12-21', 'memo' => self::MEMO,
            'submission_uuid' => (string) Str::uuid()];
        $this->actingAs($this->user, 'sanctum')->postJson(self::URL.'/preview', $body)->assertOk()
            ->assertJsonCount(2, 'data.dates')->assertJsonPath('data.excluded_dates.0.reason', 'weekly_off');
        $this->assertDatabaseCount('leaves', 0);
        $result = $this->postJson(self::URL, $body)->assertCreated()->assertJsonCount(2, 'data.leaves');
        $id = $result->json('data.leaves.0.id');
        $this->assertTrue(Str::isUuid($id));
        $this->postJson(self::URL, $body)->assertOk()->assertJsonPath('data.leaves.0.id', $id);
        $this->postJson(self::URL, array_replace($body, ['memo' => 'Different']))->assertConflict();
        $this->patchJson(self::URL.'/'.$id, ['memo' => 'Updated details for the same submission'])->assertOk();
        $this->postJson(self::URL.'/'.$id.'/cancel')->assertOk();
        $this->postJson(self::URL.'/'.$id.'/cancel')->assertConflict();
        $this->assertEquals('1.00', $quota->fresh()->reserved);
        $this->assertDatabaseCount('leaves', 2);
        $this->assertSame([], app(LeaveLedger::class)->reconcile($quota->fresh()));
    }

    public function test_individual_approval_moves_reserved_to_used_and_cancellation_refunds_used(): void
    {
        [$policy,$type] = $this->configure(['cancellation_requires_approval' => true]);
        $quota = $this->openQuota($policy, $type, 200);
        $id = $this->apply($type, '2026-12-16');
        $this->actingAs($this->admin, 'sanctum')->postJson(self::URL.'/'.$id.'/approve')->assertOk()
            ->assertJsonPath('data.status', LeaveStatus::Approved->value);
        $this->assertEquals('0.00', $quota->fresh()->reserved);
        $this->assertEquals('1.00', $quota->fresh()->used);
        $this->actingAs($this->user, 'sanctum')->postJson(self::URL.'/'.$id.'/cancel')->assertOk()->assertJsonPath('data.cancellation_requested', true);
        $this->actingAs($this->admin, 'sanctum')->postJson(self::URL.'/'.$id.'/approve-cancellation')->assertOk();
        $this->assertEquals('0.00', $quota->fresh()->used);
        $entry = LeaveLog::where('transaction_type', 'refund')->firstOrFail();
        $this->assertNotNull($entry->reversal_of_id);
        $this->assertSame([], app(LeaveLedger::class)->reconcile($quota->fresh()));
    }

    public function test_complementary_halves_conflict_with_full_day_and_failed_edit_rolls_back(): void
    {
        [$policy,$type] = $this->configure(['allow_half_day' => true]);
        $quota = $this->openQuota($policy, $type, 200);
        $first = $this->apply($type, '2026-12-16', ['duration' => 'first_half']);
        $this->apply($type, '2026-12-16', ['duration' => 'second_half']);
        $this->postJson(self::URL, ['type' => $type->uuid, 'memo' => self::MEMO, 'date' => '2026-12-16'])->assertUnprocessable();
        $this->patchJson(self::URL.'/'.$first, ['duration' => 'second_half'])->assertUnprocessable();
        $this->assertEquals('1.00', $quota->fresh()->reserved);
        $this->assertEquals('first_half', Leave::where('uuid', $first)->value('duration'));
        $this->assertDatabaseCount('leave_logs', 3);
        $this->patchJson(self::URL.'/'.$first, ['date' => '2026-12-17'])->assertOk();
        $this->assertSame([], app(LeaveLedger::class)->reconcile($quota->fresh()));
    }

    public function test_short_balance_rolls_back_entire_submission(): void
    {
        [$policy,$type] = $this->configure();
        $this->openQuota($policy, $type, 100);
        $this->actingAs($this->user, 'sanctum')->postJson(self::URL, [
            'type' => $type->uuid, 'dates' => ['2026-12-16', '2026-12-17'], 'memo' => self::MEMO,
        ])->assertUnprocessable()->assertJsonValidationErrors('balance');
        $this->assertDatabaseCount('leaves', 0);
        $this->assertDatabaseCount('leave_logs', 1);
    }

    public function test_missing_policy_and_clients_cannot_set_emergency_status(): void
    {
        $type = $this->type('personal');
        $body = ['type' => $type->uuid, 'date' => '2026-12-14', 'memo' => self::MEMO];
        $this->actingAs($this->user, 'sanctum')->postJson(self::URL, $body)->assertUnprocessable();
        $this->postJson(self::URL, $body + ['is_emergency' => true])->assertUnprocessable()->assertJsonValidationErrors('is_emergency');
    }

    public function test_emergency_uses_half_day_quantity_and_notice_boundary(): void
    {
        [$policy,$type] = $this->configure(['allow_half_day' => true, 'allow_emergency' => true, 'min_advance_notice' => 2,
            'max_monthly_emergency' => '1.00']);
        $this->openQuota($policy, $type, 400);
        $first = $this->apply($type, '2026-12-14', ['duration' => 'first_half']);
        $this->apply($type, '2026-12-15', ['duration' => 'first_half']);
        $this->postJson(self::URL, ['type' => $type->uuid, 'date' => '2026-12-15', 'duration' => 'second_half', 'memo' => self::MEMO])->assertUnprocessable();
        $regular = $this->apply($type, '2026-12-16');
        $this->assertTrue(Leave::where('uuid', $first)->first()->is_emergency);
        $this->assertFalse(Leave::where('uuid', $regular)->first()->is_emergency);
    }

    public function test_emergency_can_convert_to_validated_quota_free_lwp(): void
    {
        $type = $this->type('personal');
        $lwp = $this->type('lwp', 'unpaid');
        $policy = $this->policy();
        $this->addRule($policy, $type, ['min_advance_notice' => 2, 'allow_emergency' => true, 'max_monthly_emergency' => 0,
            'emergency_exceeded_action' => 'convert_to_lwp']);
        $this->addRule($policy, $lwp, ['requires_quota' => false]);
        $this->publish($policy);
        $id = $this->apply($type, '2026-12-14');
        $this->assertSame($lwp->id, Leave::where('uuid', $id)->value('leave_type_id'));
        $this->assertDatabaseCount('leave_logs', 0);
    }

    public function test_manager_scope_sanction_timelogs_and_hr_sequence(): void
    {
        $this->createReviewFixtures();
        $manager = $this->userWithRole('manager');
        $outsider = $this->userWithRole('manager');
        DB::table('projects')->insert(['id' => 1, 'status' => 1]);
        DB::table('project_employees')->insert(['employee_id' => $this->employee->id, 'project_id' => 1]);
        DB::table('project_managers')->insert(['manager_id' => $manager->id, 'project_id' => 1]);
        [$policy,$type] = $this->configure([
            'approval_mode' => 'manager_hr', 'approval_timing' => 'after_date', 'timelogs_required' => true,
            'min_approved_timelog_hours' => '4.00', 'requires_sanction' => true, 'allow_backdated' => true,
        ], 'wfh');
        $this->openQuota($policy, $type, 200);
        $id = $this->apply($type, '2026-12-11');
        $path = self::URL.'/'.$id;
        $this->actingAs($outsider, 'sanctum')->getJson('/api/v1/manager/leaves')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson($path)->assertNotFound();
        $this->postJson($path.'/approve')->assertForbidden();
        $this->actingAs($this->admin, 'sanctum')->postJson($path.'/approve')->assertForbidden();
        $this->actingAs($manager, 'sanctum')->getJson(self::URL.'/approval-queue')->assertOk()->assertJsonCount(1, 'data');
        $this->postJson($path.'/approve')->assertUnprocessable();
        $this->postJson($path.'/sanction')->assertOk();
        $this->postJson($path.'/approve')->assertUnprocessable();
        DB::table('timelogs')->insert([
            ['user_id' => $this->user->id, 'date' => '2026-12-11', 'start_time' => '09:00:00', 'end_time' => '13:00:00', 'status' => 1],
        ]);
        $this->postJson($path.'/approve')->assertOk()->assertJsonPath('data.status', 2);
        $this->postJson($path.'/approve')->assertForbidden();
        $this->actingAs($this->admin, 'sanctum')->postJson($path.'/approve')->assertOk()->assertJsonPath('data.status', 1);
        $this->getJson($path.'/approvals')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_information_exchange_preserves_remarks_and_rejection_restores_balance(): void
    {
        [$policy,$type] = $this->configure();
        $quota = $this->openQuota($policy, $type, 200);
        $path = self::URL.'/'.$this->apply($type, '2026-12-21');
        $this->actingAs($this->admin, 'sanctum')->postJson($path.'/request-information', ['reason' => 'More details'])->assertOk();
        $this->postJson($path.'/request-information', ['reason' => 'Repeat'])->assertUnprocessable();
        $this->postJson($path.'/approve')->assertUnprocessable();
        $this->actingAs($this->user, 'sanctum')->postJson($path.'/provide-information', ['reason' => 'Details supplied'])->assertOk();
        $this->actingAs($this->admin, 'sanctum')->postJson($path.'/reject')->assertUnprocessable();
        $this->postJson($path.'/reject', ['reason' => 'Rejected after review'])->assertOk();
        $this->getJson($path.'/remarks')->assertOk()->assertJsonCount(3, 'data');
        $this->assertEquals('0.00', $quota->fresh()->reserved);
    }

    public function test_sandwich_is_added_once_and_released_on_rejection(): void
    {
        [$policy,$type] = $this->configure(['sandwich_enabled' => true, 'sandwich_weekly_offs' => true]);
        $quota = $this->openQuota($policy, $type, 500);
        $this->apply($type, '2026-12-18');
        $monday = $this->apply($type, '2026-12-21');
        $this->assertSame(['2026-12-19', '2026-12-20'], Leave::where('is_sandwich', true)->orderBy('date')->pluck('date')->all());
        $this->assertEquals('4.00', $quota->fresh()->reserved);
        $this->actingAs($this->admin, 'sanctum')->postJson(self::URL.'/'.$monday.'/reject', ['reason' => 'Rejected'])->assertOk();
        $this->assertSame(2, Leave::where('is_sandwich', true)->cancelled()->count());
        $this->assertEquals('1.00', $quota->fresh()->reserved);
    }

    public function test_employee_schedule_and_holiday_audience_control_exclusions(): void
    {
        [$policy,$type] = $this->configure(['requires_quota' => false]);
        $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/leave-work-schedules', [
            'employee_id' => $this->employee->uuid, 'effective_from' => '2026-12-01', 'working_days' => [2, 3, 4, 5, 6], 'holiday_audience' => 2,
        ])->assertCreated();
        $this->postJson(self::URL.'/holidays', ['date' => '2026-12-18', 'occasion' => 'Client holiday', 'applicable_to' => [2]])->assertOk();
        $this->actingAs($this->user, 'sanctum')->postJson(self::URL, [
            'type' => $type->uuid, 'memo' => self::MEMO, 'start' => '2026-12-18', 'end' => '2026-12-21',
        ])->assertCreated()->assertJsonPath('data.leaves.0.date', '2026-12-19')->assertJsonCount(3, 'data.excluded_dates');
    }

    public function test_monthly_accrual_rounds_to_exact_annual_quota_and_can_retry(): void
    {
        [$policy,$type] = $this->configure(['annual_quota' => '10.01', 'allocation_frequency' => 'monthly']);
        $accrual = app(LeaveAccrualService::class);
        $accrual->allocate($this->employee, '2026-12-14');
        $accrual->allocate($this->employee, '2026-12-14');
        $quota = LeaveQuota::where('leave_type_id', $type->id)->firstOrFail();
        $this->assertEquals('10.01', $quota->accrued);
        $this->assertDatabaseCount('leave_logs', 12);
        $this->assertSame([], app(LeaveLedger::class)->reconcile($quota));
    }

    public function test_settlement_applies_percentage_and_cap_and_retries_without_duplicate_transfer(): void
    {
        [$policy,$type] = $this->configure(['allow_carry_forward' => true, 'max_carry_forward' => '2.00', 'carry_forward_percentage' => 50,
            'allow_next_year_booking' => true]);
        $quota = $this->openQuota($policy, $type, 600);
        $year = $quota->leaveYear;
        $this->travelTo(Carbon::parse('2027-01-02'));
        $path = '/api/v1/leave-years/'.$year->uuid.'/settlement';
        $this->actingAs($this->admin, 'sanctum')->postJson($path.'/preview')->assertOk()->assertJsonPath('data.0.carry_forward', '2.00');
        $run = $this->postJson($path.'/execute')->assertOk()->assertJsonPath('data.result.carry_forward', '2.00')->json('data.id');
        $this->postJson($path.'/execute')->assertOk()->assertJsonPath('data.id', $run);
        $this->assertEquals('4.00', $quota->fresh()->expired);
        $next = LeaveQuota::where('leave_year_id', '!=', $year->id)->firstOrFail();
        $this->assertEquals('2.00', $next->carried_forward);
        $this->assertSame([], app(LeaveLedger::class)->reconcile($next));
        $this->apply($type, '2027-01-04');
    }

    public function test_released_rules_are_immutable_and_publishing_versions_preserves_resolution(): void
    {
        [$policy,$type] = $this->configure();
        $this->patchJson('/api/v1/leave-policies/'.$policy->uuid.'/rules/'.$policy->rules()->first()->uuid, ['annual_quota' => 10])->assertConflict();
        $new = $this->patchJson('/api/v1/leave-policies/'.$policy->uuid, ['effective_from' => '2027-01-01'])->assertOk()
            ->assertJsonPath('data.version', 2)->json('data.id');
        $this->postJson('/api/v1/leave-policies/'.$new.'/publish')->assertOk();
        $policies = app(LeavePolicyService::class);
        $this->assertSame(1, $policies->resolve($this->employee, '2026-12-31')->version);
        $this->assertSame(2, $policies->resolve($this->employee, '2027-01-01')->version);
    }

    public function test_assignment_overlap_is_rejected_and_uuid_read_is_scoped(): void
    {
        [$policy,$type] = $this->configure();
        $data = ['employee_id' => $this->employee->uuid, 'leave_policy_id' => $policy->uuid, 'effective_from' => '2026-12-15'];
        $this->postJson('/api/v1/leave-policy-assignments', $data)->assertCreated();
        $this->postJson('/api/v1/leave-policy-assignments', $data)->assertConflict();
        $this->assertDatabaseCount('leave_policy_assignments', 1);
        $this->actingAs($this->userWithRole('employee'), 'sanctum')->getJson('/api/v1/employees/'.$this->employee->uuid.'/leave-policy')->assertForbidden();
        $this->getJson('/api/v1/leave-reports/balances')->assertForbidden();
    }

    public function test_shared_private_attachment_survives_single_cancellation_and_rejects_other_users(): void
    {
        Storage::fake('local');
        [$policy,$type] = $this->configure(['requires_quota' => false, 'attachment_required' => true]);
        $this->actingAs($this->user, 'sanctum')->postJson(self::URL, ['type' => $type->uuid, 'date' => '2026-12-16', 'memo' => self::MEMO])->assertUnprocessable();
        $result = $this->post(self::URL, [
            'type' => $type->uuid, 'dates' => ['2026-12-16', '2026-12-17'], 'memo' => self::MEMO,
            'attachment' => UploadedFile::fake()->image('certificate.png'),
        ])->assertCreated();
        [$first,$second] = array_column($result->json('data.leaves'), 'id');
        $this->postJson(self::URL.'/'.$first.'/cancel')->assertOk();
        $file = $this->getJson(self::URL.'/'.$second.'/attachments')->assertOk()->json('data.0.id');
        $url = self::URL.'/'.$second.'/attachments/'.$file.'/download';
        $this->get($url)->assertDownload('certificate.png');
        $this->get(self::URL.'/'.$first.'/attachments/'.$file.'/download')->assertNotFound();
        $this->actingAs($this->userWithRole('employee'), 'sanctum')->get($url)->assertNotFound();
    }

    public function test_holiday_audiences_enforce_atomic_uniqueness(): void
    {
        $data = ['date' => '2026-12-18', 'occasion' => 'Client holiday', 'applicable_to' => [2]];
        $this->postJson(self::URL.'/holidays', $data)->assertOk();
        $this->postJson(self::URL.'/holidays', ['applicable_to' => [1, 2]] + $data)->assertConflict();
        $this->assertDatabaseCount('holidays', 1);
        $this->postJson(self::URL.'/holidays', ['applicable_to' => [1], 'occasion' => 'Employee holiday'] + $data)->assertOk();
    }

    public function test_database_rejects_ambiguous_default_policies_even_without_end_dates(): void
    {
        [$published,$type] = $this->configure();
        $second = $this->policy(['code' => 'another_default', 'effective_from' => '2026-12-01']);
        $this->addRule($second, $type, []);
        $this->postJson('/api/v1/leave-policies/'.$second->uuid.'/publish')->assertConflict();
        $this->assertSame('draft', $second->fresh()->state->value);
        $this->assertSame($published->id, app(LeavePolicyService::class)->resolve($this->employee, '2026-12-14')->id);
    }

    public function test_ledger_rows_are_immutable_at_the_database_level(): void
    {
        [$policy,$type] = $this->configure();
        $this->openQuota($policy, $type, 100);
        $id = LeaveLog::firstOrFail()->id;
        try {
            DB::transaction(fn () => DB::table('leave_logs')->where('id', $id)->update(['quantity' => 2]));
            $this->fail('PostgreSQL allowed mutation of a ledger row.');
        } catch (QueryException $exception) {
            $this->assertSame('23514', $exception->errorInfo[0]);
        }
        $this->assertEquals('1.00', LeaveLog::findOrFail($id)->quantity);
    }

    public function test_future_cycle_requires_own_confirmed_balance_and_keeps_reservations_separate(): void
    {
        [$policy,$type] = $this->configure(['allow_next_year_booking' => true, 'working_day_restriction' => 'any_day']);
        $current = $this->openQuota($policy, $type, 200);
        $params = ['type' => $type->uuid, 'dates' => ['2026-12-31', '2027-01-01'], 'memo' => self::MEMO];
        $this->actingAs($this->user, 'sanctum')->postJson(self::URL, $params)->assertUnprocessable();
        $this->assertEquals('0.00', $current->fresh()->reserved);
        $future = app(LeavePolicyService::class)->year($policy, '2027-01-01', true);
        $ledger = app(LeaveLedger::class);
        $quota = $ledger->quota($this->employee->id, $type->id, $future);
        $ledger->post($quota, LeaveLedgerType::Opening, 100, 'future-entitlement', '2027-01-01');
        $result = $this->postJson(self::URL, $params)->assertCreated()->json('data.leaves');
        $this->assertSame([$current->leaveYear->uuid, $future->uuid], array_column($result, 'leave_year_id'));
        $this->assertEquals('1.00', $current->fresh()->reserved);
        $this->assertEquals('1.00', $quota->fresh()->reserved);
    }

    public function test_post_close_rejection_releases_pending_quantity_without_refunding_the_new_cycle(): void
    {
        [$policy,$type] = $this->configure(['allow_carry_forward' => true]);
        $quota = $this->openQuota($policy, $type, 300);
        $id = $this->apply($type, '2026-12-17');
        $this->travelTo(Carbon::parse('2027-01-02 10:00:00'));
        $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/leave-years/'.$quota->leaveYear->uuid.'/settlement/execute')->assertOk();
        $this->postJson(self::URL.'/'.$id.'/reject', ['reason' => 'Decision after the year closed'])->assertOk();
        $this->assertEquals('1.00', $quota->fresh()->expired);
        $this->assertEquals('0.00', $quota->fresh()->reserved);
        $this->assertEquals('2.00', LeaveQuota::where('leave_year_id', '!=', $quota->leave_year_id)->firstOrFail()->carried_forward);
        $this->assertSame([], app(LeaveLedger::class)->reconcile($quota->fresh()));
    }

    public function test_negative_balance_limit_and_audited_adjustment_idempotency(): void
    {
        [$policy,$type] = $this->configure(['allow_negative_balance' => true, 'negative_balance_limit' => '0.50', 'allow_half_day' => true]);
        $quota = $this->openQuota($policy, $type, 50);
        $this->apply($type, '2026-12-16');
        $this->postJson(self::URL, ['type' => $type->uuid, 'date' => '2026-12-17', 'duration' => 'first_half', 'memo' => self::MEMO])
            ->assertUnprocessable()->assertJsonValidationErrors('balance');
        $adjust = ['employee_id' => $this->employee->uuid, 'leave_type_id' => $type->uuid, 'leave_year_id' => $quota->leaveYear->uuid,
            'quantity' => 1.0, 'effective_on' => '2026-12-14', 'idempotency_key' => (string) Str::uuid(), 'reason' => 'Authorized correction'];
        $this->postJson('/api/v1/leave-quotas/adjust', $adjust)->assertForbidden();
        $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/leave-quotas/adjust', $adjust)->assertOk()->assertJsonPath('data.available', '0.50');
        $this->postJson('/api/v1/leave-quotas/adjust', $adjust)->assertOk()->assertJsonPath('data.available', '0.50');
        $this->postJson('/api/v1/leave-quotas/adjust', array_replace($adjust, ['quantity' => 2]))->assertConflict();
        $this->assertSame(1, LeaveLog::where('transaction_type', 'adjustment')->count());
    }

    public function test_payroll_lock_rolls_back_approval_and_attendance_reconciles_half_days(): void
    {
        Schema::create('attendace_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->date('date');
            $table->integer('total_duration')->nullable();
            $table->smallInteger('is_half');
            $table->smallInteger('is_late');
            $table->bigInteger('leave_type')->nullable();
            $table->timestamps();
        });
        Schema::create('salaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id');
            $table->date('salary_date');
            $table->smallInteger('status');
            $table->smallInteger('is_fully_paid')->default(0);
        });
        [$policy,$type] = $this->configure(['allow_half_day' => true, 'allow_backdated' => true]);
        $quota = $this->openQuota($policy, $type, 100);
        $id = $this->apply($type, '2026-12-11', ['duration' => 'first_half']);
        DB::table('salaries')->insert(['employee_id' => $this->employee->id, 'salary_date' => '2026-12-15', 'status' => 3]);
        $this->actingAs($this->admin, 'sanctum')->postJson(self::URL.'/'.$id.'/approve')->assertConflict();
        $this->assertEquals('0.50', $quota->fresh()->reserved);
        $this->assertDatabaseCount('attendace_logs', 0);
        DB::table('salaries')->update(['status' => 0]);
        $this->postJson(self::URL.'/'.$id.'/approve')->assertOk();
        $this->assertDatabaseHas('attendace_logs', ['user_id' => $this->user->id, 'date' => '2026-12-11', 'is_half' => 1, 'leave_type' => $type->id]);
        $this->postJson(self::URL.'/'.$id.'/approve')->assertConflict();
        $this->assertDatabaseCount('attendace_logs', 1);
    }

    public function test_exit_settlement_posts_the_finance_confirmed_quantity_and_releases_remaining_entitlement(): void
    {
        [$policy,$type] = $this->configure(['allow_encashment' => true, 'max_encashment' => '1.50']);
        $quota = $this->openQuota($policy, $type, 300);
        $this->employee->update(['last_working_date' => '2026-12-14']);
        $settle = app(LeaveSettlementService::class);
        $settle->settleExit($this->employee, $this->admin->id, [[
            'kind' => 'earning', 'source' => $quota->uuid, 'amount_minor' => 25000, 'leave_quantity' => '1.25',
        ]]);
        $quota->refresh();
        $this->assertNotNull($quota->settled_at);
        $this->assertEquals('1.25', $quota->encashed);
        $this->assertEquals('1.75', $quota->expired);
        $this->assertSame([], app(LeaveLedger::class)->reconcile($quota));
    }

    public function test_paid_extra_working_credit_is_posted_and_reversed_independently(): void
    {
        $paid = $this->type('paid');
        $ewd = $this->type('ewd', 'work');
        $policy = $this->policy();
        $this->addRule($policy, $paid, []);
        $this->addRule($policy, $ewd, [
            'requires_quota' => false, 'working_day_restriction' => 'non_working_days', 'allow_half_day' => true,
            'approval_mode' => 'automatic', 'extra_working_compensation' => 'paid_leave_credit',
        ]);
        $this->publish($policy);
        $id = $this->apply($ewd, '2026-12-19', ['duration' => 'first_half']);
        $quota = LeaveQuota::where('leave_type_id', $paid->id)->firstOrFail();
        $this->assertEquals('0.50', $quota->adjustment);
        $this->postJson(self::URL.'/'.$id.'/cancel')->assertOk();
        $this->assertEquals('0.00', $quota->fresh()->adjustment);
        $this->assertSame([], app(LeaveLedger::class)->reconcile($quota->fresh()));
        $this->assertNotNull(LeaveLog::where('transaction_type', 'adjustment')->latest('id')->value('reversal_of_id'));
    }

    private function type(string $code, string $category = 'paid'): LeaveType
    {
        return LeaveType::create(['code' => $code, 'name' => ucfirst($code), 'category' => $category])->refresh();
    }

    private function policy(array $values = []): LeavePolicy
    {
        return LeavePolicy::create($values + ['code' => 'default', 'name' => 'Default', 'effective_from' => '2026-01-01', 'is_default' => true])->refresh();
    }

    private function addRule(LeavePolicy $policy, LeaveType $type, array $values): void
    {
        $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/leave-policies/'.$policy->uuid.'/rules',
            ['leave_type_id' => $type->uuid] + $values)->assertCreated();
    }

    private function publish(LeavePolicy $policy): void
    {
        $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/leave-policies/'.$policy->uuid.'/publish')->assertOk();
    }

    private function configure(array $rule = [], string $code = 'personal'): array
    {
        $type = $this->type($code);
        $policy = $this->policy();
        $this->addRule($policy, $type, $rule);
        $this->publish($policy);

        return [$policy->fresh(), $type];
    }

    private function openQuota(LeavePolicy $policy, LeaveType $type, int $units): LeaveQuota
    {
        $year = app(LeavePolicyService::class)->year($policy, '2026-12-14', true);
        $ledger = app(LeaveLedger::class);
        $quota = $ledger->quota($this->employee->id, $type->id, $year);
        $ledger->post($quota, LeaveLedgerType::Opening, $units, 'test:'.$quota->uuid, '2026-01-01');

        return $quota;
    }

    private function apply(LeaveType $type, string $date, array $options = []): string
    {
        return $this->actingAs($this->user, 'sanctum')->postJson(self::URL, $options + [
            'type' => $type->uuid, 'date' => $date, 'memo' => self::MEMO,
        ])->assertCreated()->json('data.leaves.0.id');
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create(['status' => true]);
        $user->assignRole($role);

        return $user;
    }

    private function createReviewFixtures(): void
    {
        if (! Schema::hasTable('projects')) {
            Schema::create('projects', function (Blueprint $table) {
                $table->id();
                $table->smallInteger('status');
                $table->softDeletes();
            });
            Schema::create('project_employees', function (Blueprint $table) {
                $table->foreignId('employee_id');
                $table->foreignId('project_id');
            });
            Schema::create('project_managers', function (Blueprint $table) {
                $table->foreignId('manager_id');
                $table->foreignId('project_id');
                $table->smallInteger('is_sub_manager')->default(0);
            });
        }
        if (! Schema::hasTable('timelogs')) {
            Schema::create('timelogs', function (Blueprint $table) {
                $table->foreignId('user_id');
                $table->date('date');
                $table->time('start_time');
                $table->time('end_time');
                $table->smallInteger('status');
            });
        }
    }
}
