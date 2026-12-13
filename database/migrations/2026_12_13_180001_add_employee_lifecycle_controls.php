<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('settings')) {
            Schema::create('settings', function (Blueprint $table) {
                $table->id();
                $table->string('key')->index();
                $table->text('value');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('queues')) {
            Schema::create('queues', function (Blueprint $table) {
                $table->id();
                $table->string('queue')->index();
                $table->longText('payload');
                $table->unsignedTinyInteger('attempts');
                $table->unsignedInteger('reserved_at')->nullable();
                $table->unsignedInteger('available_at');
                $table->unsignedInteger('created_at');
            });
        }

        DB::statement("CREATE UNIQUE INDEX settings_employee_policy_unique ON settings (key) WHERE left(key, 16) = 'employee.policy.'");

        Schema::table('employees', function (Blueprint $table) {
            $table->jsonb('probation_review')->default('{}');
            $table->jsonb('onboarding_review')->default('{}');
            $table->timestampTz('onboarding_completed_at')->nullable();
            $table->timestampTz('fnf_completed_at')->nullable();
            $table->string('account_setup_token_hash', 64)->nullable()->unique();
            $table->timestampTz('account_setup_expires_at')->nullable();
            $table->uuid('onboarding_invitation_version')->nullable();
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE employees
                ALTER COLUMN department_id DROP NOT NULL,
                ALTER COLUMN sub_department_id DROP NOT NULL,
                ALTER COLUMN designation_id DROP NOT NULL,
                ALTER COLUMN joining_date DROP NOT NULL,
                ALTER COLUMN employment_type DROP NOT NULL,
                ALTER COLUMN employment_type DROP DEFAULT;

            ALTER TABLE employees ADD CONSTRAINT employees_organization_parent_check
                CHECK (department_id IS NOT NULL OR (designation_id IS NULL AND sub_department_id IS NULL));
            SQL);

        // The old dedicated suspension states had disabled access even when users.status was true.
        // Preserve that restriction when access moves to the user account.
        DB::statement("UPDATE users SET status = 0 FROM employees WHERE employees.user_id = users.id AND employees.status IN ('3', '12', '13')");
        DB::statement("UPDATE employees SET status = CASE status WHEN '12' THEN '6' ELSE '7' END WHERE status IN ('12', '13')");
    }

    public function down(): void
    {
        throw new RuntimeException('Restore from a pre-deployment backup to roll back lifecycle data.');
    }
};
