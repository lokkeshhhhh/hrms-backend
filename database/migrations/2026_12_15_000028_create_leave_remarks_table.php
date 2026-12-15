<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_remarks', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->foreignId('leave_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('given_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->string('action', 40)->default('remark');
            $table->text('remarks');
            $table->timestampsTz();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('leave_remarks');

    }
};
