<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_work_schedules', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->foreignId('employee_id')->nullable()->constrained()->restrictOnDelete();
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->smallInteger('working_days_mask');
            $table->smallInteger('holiday_audience')->default(1);
            $table->timestampsTz();
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE leave_work_schedules ADD CHECK (working_days_mask BETWEEN 1 AND 127 AND holiday_audience IN (1,2)
                AND (effective_until IS NULL OR effective_until >= effective_from)),
                ADD CONSTRAINT leave_work_schedule_dates EXCLUDE USING gist
                    ((coalesce(employee_id,0)) WITH =, daterange(effective_from,effective_until,'[]') WITH &&);
            SQL);

    }

    public function down(): void
    {
        Schema::dropIfExists('leave_work_schedules');

    }
};
