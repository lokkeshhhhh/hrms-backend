<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_approvals', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->foreignId('leave_id')->constrained()->restrictOnDelete();
            $table->foreignId('manager_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('revision');
            $table->unsignedSmallInteger('sequence');
            $table->string('stage', 12);
            $table->smallInteger('status')->default(2);
            $table->timestampTz('decided_at')->nullable();
            $table->timestampTz('escalated_at')->nullable();
            $table->timestampTz('activated_at')->nullable();
            $table->unique(['leave_id', 'revision', 'sequence']);
            $table->index(['status', 'activated_at']);
            $table->timestampsTz();
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE leave_approvals ADD CHECK (stage IN ('manager','hr') AND status IN (0,1,2,3) AND sequence > 0);
            SQL);

    }

    public function down(): void
    {
        Schema::dropIfExists('leave_approvals');

    }
};
