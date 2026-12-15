<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_quotas', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('leave_type_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('leave_year_id')->index()->constrained()->restrictOnDelete();
            foreach (['opening', 'accrued', 'carried_forward', 'adjustment', 'reserved', 'used', 'expired', 'encashed'] as $component) {
                $table->decimal($component, 8, 2)->default(0);
            }
            $table->timestampTz('settled_at')->nullable();
            $table->unique(['employee_id', 'leave_type_id', 'leave_year_id']);
            $table->timestampsTz();
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE leave_quotas ADD CHECK (opening >= 0 AND reserved >= 0 AND used >= 0 AND expired >= 0 AND encashed >= 0);
            SQL);

    }

    public function down(): void
    {
        Schema::dropIfExists('leave_quotas');

    }
};
