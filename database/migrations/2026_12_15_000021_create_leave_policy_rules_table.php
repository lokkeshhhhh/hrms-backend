<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_policy_rules', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->foreignId('leave_policy_id')->constrained()->restrictOnDelete();
            $table->foreignId('leave_type_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('rejection_leave_type_id')->nullable()->index()->constrained('leave_types')->restrictOnDelete();
            $table->unique(['leave_policy_id', 'leave_type_id']);
            $table->boolean('requires_quota')->default(true);
            $table->boolean('allow_negative_balance')->default(false);
            $table->boolean('prorate_joining')->default(false);
            $table->boolean('prorate_exit')->default(false);
            $table->boolean('accrue_during_probation')->default(true);
            $table->boolean('accrue_during_notice')->default(true);
            $table->boolean('allow_carry_forward')->default(false);
            $table->boolean('carry_forward_negative')->default(false);
            $table->boolean('allow_encashment')->default(false);
            $table->boolean('allow_next_year_booking')->default(false);
            $table->boolean('allow_during_probation')->default(true);
            $table->boolean('allow_during_notice')->default(true);
            $table->boolean('admin_only')->default(false);
            $table->boolean('restrict_permanent_wfh')->default(false);
            $table->boolean('allow_half_day')->default(false);
            $table->boolean('allow_backdated')->default(false);
            $table->boolean('reason_required')->default(true);
            $table->boolean('attachment_required')->default(false);
            $table->boolean('allow_emergency')->default(false);
            $table->boolean('emergency_attachment_required')->default(false);
            $table->boolean('sandwich_enabled')->default(false);
            $table->boolean('sandwich_weekly_offs')->default(false);
            $table->boolean('sandwich_holidays')->default(false);
            $table->boolean('sandwich_across_types')->default(false);
            $table->boolean('requires_sanction')->default(false);
            $table->boolean('rejection_reason_required')->default(true);
            $table->boolean('allow_override')->default(false);
            $table->boolean('allow_self_approval')->default(false);
            $table->boolean('allow_edit')->default(true);
            $table->boolean('allow_approved_edit')->default(false);
            $table->boolean('allow_cancel')->default(true);
            $table->boolean('cancellation_requires_approval')->default(false);
            $table->boolean('timelogs_required')->default(false);
            $table->boolean('clock_in_allowed')->default(true);
            $table->boolean('geofencing_exempt')->default(false);
            $table->boolean('restrict_discretionary_holidays')->default(false);
            $table->boolean('allow_birthday')->default(false);
            $table->boolean('allow_custom_discretionary')->default(false);
            $table->decimal('annual_quota', 8, 2)->default(0);
            $table->decimal('max_accumulated_balance', 8, 2)->nullable();
            $table->decimal('negative_balance_limit', 8, 2)->nullable();
            $table->decimal('max_carry_forward', 8, 2)->nullable();
            $table->decimal('carry_forward_percentage', 8, 2)->nullable();
            $table->decimal('max_encashment', 8, 2)->nullable();
            $table->decimal('min_duration', 8, 2)->default(0.5);
            $table->decimal('max_consecutive_duration', 8, 2)->nullable();
            $table->decimal('max_monthly_usage', 8, 2)->nullable();
            $table->decimal('max_annual_usage', 8, 2)->nullable();
            $table->decimal('attachment_after_duration', 8, 2)->nullable();
            $table->decimal('max_monthly_emergency', 8, 2)->nullable();
            $table->decimal('max_emergency_duration', 8, 2)->nullable();
            $table->decimal('sandwich_min_surrounding', 8, 2)->default(1);
            $table->decimal('additional_approval_after', 8, 2)->nullable();
            $table->decimal('min_approved_timelog_hours', 8, 2)->default(0);
            $table->integer('allocation_day')->default(1);
            $table->integer('min_service_days')->default(0);
            $table->integer('min_advance_notice')->default(0);
            $table->integer('max_advance_days')->nullable();
            $table->integer('max_backdated_days')->nullable();
            $table->integer('max_monthly_applications')->nullable();
            $table->integer('escalation_days')->nullable();
            $table->integer('cancellation_notice_days')->default(0);
            $table->string('allocation_frequency', 24)->default('annually');
            $table->string('allocation_method', 24)->default('automatic');
            $table->string('emergency_counting', 24)->default('quantity');
            $table->string('emergency_exceeded_action', 24)->default('reject');
            $table->string('approval_mode', 24)->default('hr');
            $table->string('approval_timing', 24)->default('anytime');
            $table->string('timelog_action', 24)->default('block');
            $table->string('working_day_restriction', 24)->default('working_days');
            $table->string('extra_working_compensation', 24)->nullable();
            $table->jsonb('seniority')->nullable();
            $table->jsonb('eligibility')->nullable();
            $table->jsonb('blackouts')->nullable();
            $table->jsonb('approval_levels')->nullable();
            $table->timestampsTz();
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE leave_policy_rules
                ADD CHECK (annual_quota >= 0),
                ADD CHECK (max_accumulated_balance >= 0),
                ADD CHECK (negative_balance_limit >= 0),
                ADD CHECK (max_carry_forward >= 0),
                ADD CHECK (carry_forward_percentage >= 0),
                ADD CHECK (max_encashment >= 0),
                ADD CHECK (min_duration >= 0),
                ADD CHECK (max_consecutive_duration >= 0),
                ADD CHECK (max_monthly_usage >= 0),
                ADD CHECK (max_annual_usage >= 0),
                ADD CHECK (attachment_after_duration >= 0),
                ADD CHECK (max_monthly_emergency >= 0),
                ADD CHECK (max_emergency_duration >= 0),
                ADD CHECK (sandwich_min_surrounding >= 0),
                ADD CHECK (additional_approval_after >= 0),
                ADD CHECK (min_approved_timelog_hours >= 0),
                ADD CHECK (allocation_day >= 0),
                ADD CHECK (min_service_days >= 0),
                ADD CHECK (min_advance_notice >= 0),
                ADD CHECK (max_advance_days >= 0),
                ADD CHECK (max_backdated_days >= 0),
                ADD CHECK (max_monthly_applications >= 0),
                ADD CHECK (escalation_days >= 0),
                ADD CHECK (cancellation_notice_days >= 0),
                ADD CHECK (allocation_frequency IN ('annually','monthly','quarterly','half_yearly')),
                ADD CHECK (allocation_method IN ('automatic','manual','event_based')),
                ADD CHECK (emergency_counting IN ('quantity','records')),
                ADD CHECK (emergency_exceeded_action IN ('reject','override','convert_to_lwp')),
                ADD CHECK (approval_mode IN ('hr','automatic','manager','manager_hr')),
                ADD CHECK (approval_timing IN ('anytime','before_date','on_or_after_date','after_date')),
                ADD CHECK (timelog_action IN ('block','warn','override')),
                ADD CHECK (working_day_restriction IN ('working_days','non_working_days','any_day')),
                ADD CHECK (extra_working_compensation IN ('monetary','compensatory_off','paid_leave_credit')),
                ADD CHECK (allocation_day BETWEEN 1 AND 31),
                ADD CHECK (carry_forward_percentage <= 100),
                ADD CHECK (min_duration >= 0.5),
                ADD CHECK (min_approved_timelog_hours <= 24),
                ADD CHECK (rejection_leave_type_id <> leave_type_id),
                ADD CHECK (requires_quota OR annual_quota = 0);
            CREATE FUNCTION guard_published_leave_rules() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE policy_id bigint;
            BEGIN
                IF TG_OP = 'INSERT' THEN policy_id := NEW.leave_policy_id; ELSE policy_id := OLD.leave_policy_id; END IF;
                IF (SELECT state FROM leave_policies WHERE id = policy_id FOR SHARE) <> 'draft'
                    OR (TG_OP = 'UPDATE' AND NEW.leave_policy_id <> OLD.leave_policy_id)
                THEN RAISE EXCEPTION 'Published leave rules are immutable' USING ERRCODE = '23514'; END IF;
                IF TG_OP = 'DELETE' THEN RETURN OLD; END IF;
                RETURN NEW;
            END;
            $$;
            CREATE TRIGGER leave_rule_immutable BEFORE INSERT OR UPDATE OR DELETE ON leave_policy_rules
                FOR EACH ROW EXECUTE FUNCTION guard_published_leave_rules();
            SQL);

    }

    public function down(): void
    {
        Schema::dropIfExists('leave_policy_rules');
        DB::statement('DROP FUNCTION guard_published_leave_rules()');
    }
};
