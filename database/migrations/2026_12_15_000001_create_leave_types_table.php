<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->string('name', 150)->unique();
            $table->string('code', 64)->unique();
            $table->string('category', 24)->default('paid');
            $table->boolean('status')->default(true);
            $table->timestampsTz();
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE leave_types ADD CHECK (category IN ('paid','unpaid','work','special')),
            ADD CHECK (code ~ '^[a-z][a-z0-9_]*$');
            SQL);

    }

    public function down(): void
    {
        Schema::dropIfExists('leave_types');

    }
};
