<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_document_remarks', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('employee_document_id');
            $table->bigInteger('action_by')->nullable();
            $table->text('remarks');
            $table->jsonb('changes')->comment('Document changes captured by the event subscriber');
            $table->smallInteger('is_visible')->default(1)->comment('1 permits the remark to be shown to the candidate');
            $table->timestamps();
            $table->index('action_by');
            $table->index('employee_document_id', 'employee_document_remarks_employee_document_id_foreign');

            $table->foreign('employee_document_id', 'employee_document_remarks_employee_document_id_foreign')
                ->references('id')->on('employee_documents')
                ->onUpdate('no action')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_document_remarks');
    }
};
