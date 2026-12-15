<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_attachments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->foreignId('leave_id')->index()->constrained()->restrictOnDelete();
            $table->string('path', 255);
            $table->string('filename', 255);
            $table->string('mime_type', 100);
            $table->unsignedInteger('size');
            $table->unique(['leave_id', 'path']);
            $table->timestampsTz();
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE leave_attachments ADD CHECK (size > 0 AND size <= 10485760);
            SQL);

    }

    public function down(): void
    {
        Schema::dropIfExists('leave_attachments');

    }
};
