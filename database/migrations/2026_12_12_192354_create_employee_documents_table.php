<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Expression;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_documents', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(new Expression('gen_random_uuid()'));
            $table->foreignId('employee_document_request_id')->constrained(indexName: 'employee_docs_request_fk')->cascadeOnDelete();
            $table->string('file_name', 191)->comment('Original filename shown when downloading');
            $table->string('file_path')->unique()->comment('One file on the private local storage disk');
            $table->string('mime_type', 127)->comment('MIME type detected from the uploaded file');
            $table->unsignedBigInteger('file_size')->comment('File size in bytes');
            $table->string('document_number', 191)->nullable();
            $table->date('issue_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->string('issuing_authority', 191)->nullable();
            $table->enum('status', ['0', '1', '2'])->default('2')->comment('0 rejected, 1 accepted, 2 pending verification');
            $table->foreignId('actioned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('actioned_at')->nullable();
            $table->text('action_reason')->nullable()->comment('Reason supplied for the latest approval or rejection');
            $table->foreignId('physically_received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('physically_received_at')->nullable();
            $table->jsonb('remarks')->default('[]')->comment('Upload, review and physical receipt notes as an array of objects');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['employee_document_request_id', 'id'], 'employee_docs_request_history_index');
            $table->index('actioned_by');
            $table->index('physically_received_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_documents');
    }
};
