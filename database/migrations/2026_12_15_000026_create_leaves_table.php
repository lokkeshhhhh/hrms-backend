<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leaves', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('leave_type_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('leave_year_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('leave_policy_rule_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('leave_policy_assignment_id')->nullable()->index()->constrained()->restrictOnDelete();
            $table->foreignId('applicant_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->foreignId('converted_from_id')->nullable()->unique()->constrained('leaves')->restrictOnDelete();
            $table->uuid('submission_uuid')->nullable();
            $table->string('submission_hash', 64)->nullable();
            $table->unsignedInteger('revision')->default(1);
            $table->date('date');
            $table->string('duration', 12);
            $table->decimal('quantity', 8, 2);
            $table->text('memo')->nullable();
            $table->text('remarks')->nullable();
            $table->smallInteger('status')->default(2);
            foreach (['is_sanctioned', 'is_info_requested', 'is_emergency', 'is_sandwich', 'cancellation_requested'] as $flag) {
                $table->boolean($flag)->default(false);
            }
            $table->timestampTz('decided_at')->nullable();
            $table->index(['employee_id', 'date', 'status']);
            $table->index(['status', 'date']);
            $table->index(['employee_id', 'submission_uuid']);
            $table->timestampsTz();
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE leaves
                ADD CHECK (status IN (0,1,2,3) AND revision >= 1),
                ADD CHECK ((duration = 'single' AND quantity = 1) OR (duration IN ('first_half','second_half') AND quantity = 0.5)),
                ADD CONSTRAINT active_leave_slots EXCLUDE USING gist (employee_id WITH =, date WITH =,
                    (CASE duration WHEN 'single' THEN int4range(0,2) WHEN 'first_half' THEN int4range(0,1)
                        ELSE int4range(1,2) END) WITH &&) WHERE (status IN (1,2));
            SQL);

    }

    public function down(): void
    {
        Schema::dropIfExists('leaves');

    }
};
