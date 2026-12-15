<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_cycle_runs', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->foreignId('leave_year_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->string('kind', 24);
            $table->string('execution_key', 128)->unique();
            $table->date('effective_on');
            $table->jsonb('result')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->index(['kind', 'effective_on']);
            $table->timestampsTz();
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE leave_cycle_runs ADD CHECK (kind IN ('allocation','settlement','initialization','proration','reconciliation','exit_settlement'));
            SQL);

    }

    public function down(): void
    {
        Schema::dropIfExists('leave_cycle_runs');

    }
};
