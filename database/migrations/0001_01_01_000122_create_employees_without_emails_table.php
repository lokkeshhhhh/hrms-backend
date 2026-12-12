<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees_without_emails', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->unique()->comment('One pending mailbox per employee');
            $table->timestamps();

            $table->foreign('employee_id', 'employees_without_emails_employee_id_foreign')
                ->references('id')->on('employees')
                ->onUpdate('no action')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees_without_emails');
    }
};
