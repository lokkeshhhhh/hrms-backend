<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_policy_assignments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('leave_policy_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('assigned_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->index(['employee_id', 'effective_from']);
            $table->timestampsTz();
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE leave_policy_assignments
                ADD CHECK (effective_until IS NULL OR effective_until >= effective_from),
                ADD CONSTRAINT leave_policy_assignment_dates EXCLUDE USING gist
                    (employee_id WITH =, daterange(effective_from,effective_until,'[]') WITH &&);
            SQL);

    }

    public function down(): void
    {
        Schema::dropIfExists('leave_policy_assignments');

    }
};
