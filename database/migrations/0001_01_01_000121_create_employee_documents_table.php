<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_documents', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('employee_id');
            $table->bigInteger('employee_document_type_id');
            $table->string('document_field', 191)->nullable()->comment('Custom label overriding the document type name');
            $table->string('document', 191)->nullable()->comment('Filename in the employee private storage directory');
            $table->smallInteger('is_physically_received')->default(0);
            $table->enum('document_status', ['0', '1', '2', '3'])->default('3')
                ->comment('0 rejected, 1 verified, 2 awaiting verification, 3 awaiting upload');
            $table->timestamps();
            $table->index('employee_document_type_id', 'employee_documents_employee_document_type_id_foreign');
            $table->index('employee_id', 'employee_documents_employee_id_foreign');

            $table->foreign('employee_document_type_id', 'employee_documents_employee_document_type_id_foreign')
                ->references('id')->on('employee_document_types')
                ->onUpdate('no action')->onDelete('no action');
            $table->foreign('employee_id', 'employee_documents_employee_id_foreign')
                ->references('id')->on('employees')
                ->onUpdate('no action')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_documents');
    }
};
