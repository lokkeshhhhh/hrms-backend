<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Expression;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_document_requests', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(new Expression('gen_random_uuid()'));
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_document_type_id')->constrained()->restrictOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('document_field', 191)->nullable()->comment('Optional display name overriding the document type name');
            $table->date('due_date')->nullable()->comment('Requested delivery date shown to the uploader');
            $table->enum('status', ['0', '1', '2', '3', '4'])->default('3')->comment('0 rejected, 1 fulfilled, 2 pending verification, 3 pending upload, 4 pending physical receipt');
            $table->jsonb('remarks')->default('[]')->comment('Request notes and history as an array of objects');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['employee_id', 'status']);
            $table->index('employee_document_type_id', 'employee_doc_requests_type_index');
            $table->index('requested_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_document_requests');
    }
};
