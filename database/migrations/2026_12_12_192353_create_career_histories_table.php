<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Expression;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('career_histories', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(new Expression('gen_random_uuid()'));
            $table->bigInteger('employee_id');
            $table->date('effective_date');
            $table->bigInteger('dropdown_id');
            $table->decimal('ctc', 12, 2)->nullable();
            $table->decimal('monthly_ctc', 12, 2)->nullable();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->unsignedBigInteger('sub_department_id')->nullable();
            $table->unsignedBigInteger('designation_id')->nullable();
            $table->smallInteger('career_transition')->nullable();
            $table->text('employee_remark');
            $table->text('managment_remark');
            $table->unsignedBigInteger('created_by');
            $table->timestamps();
            $table->softDeletes();
            $table->decimal('previous_ctc', 12, 2)->nullable();
            $table->decimal('previous_monthly_ctc', 12, 2)->nullable();
            $table->unsignedBigInteger('previous_department_id')->nullable();
            $table->unsignedBigInteger('previous_sub_department_id')->nullable();
            $table->unsignedBigInteger('previous_designation_id')->nullable();
            $table->smallInteger('has_previous_details')->default(0)
                ->comment('1 if the previous work or salary values were captured for a possible revocation');
            $table->index('dropdown_id');
            $table->index('employee_id', 'career_histories_employee_id_foreign');

            $table->foreign('employee_id', 'career_histories_employee_id_foreign')
                ->references('id')->on('employees')
                ->onUpdate('no action')->onDelete('no action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('career_histories');
    }
};
