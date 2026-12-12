<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('employee_id', 191)->nullable()->unique()->comment('Issued employee identifier retained after soft deletion');
            $table->string('fname', 191);
            $table->string('mname', 191)->nullable();
            $table->string('lname', 191);
            $table->bigInteger('department_id')->nullable();
            $table->bigInteger('designation_id')->nullable();
            $table->bigInteger('role_id')->nullable();
            $table->string('image', 191)->nullable();
            $table->date('joining_date');
            $table->date('doc_link_expiry_date')->nullable()->comment('Last date the candidate can use the document submission link');
            $table->smallInteger('is_doc_link_expired')->nullable()->comment('1 when closed for review or expired, 0 when open');
            $table->string('email_address', 191)->nullable();
            $table->boolean('mailbox_pending')->default(false)->comment('Work mailbox provisioning is pending');
            $table->integer('pri_country_code');
            $table->string('pri_phone_number', 191);
            $table->integer('sec_country_code')->nullable();
            $table->string('sec_phone_number', 191)->nullable();
            $table->text('address')->nullable();
            $table->string('city', 191)->nullable();
            $table->string('state', 191)->nullable();
            $table->string('country', 191)->nullable()->default('India');
            $table->string('zip_code', 191)->nullable();
            $table->string('pan', 191)->nullable();
            $table->string('gst', 191)->nullable();
            $table->date('dob')->nullable();
            $table->string('gender', 191)->nullable();
            $table->integer('age')->nullable();
            $table->decimal('basic_salary', 12, 2)->nullable();
            $table->string('uan_number', 191)->nullable();
            $table->string('esic_number', 191)->nullable();
            $table->enum('status', ['0', '1', '2'])->default('1')->comment('0 inactive, 1 active, 2 onboarding');
            $table->smallInteger('is_suspended')->default(1);
            $table->string('blood_group', 191)->nullable();
            $table->string('emergency_contact_name', 191)->nullable();
            $table->string('emergency_contact_country_code', 191)->nullable();
            $table->string('emergency_contact_number', 191)->nullable();
            $table->string('emergency_contact_relation', 191)->nullable();
            $table->string('bank_name', 191)->nullable()->comment('Bank used for payroll disbursement');
            $table->string('branch_name', 191)->nullable()->comment('Payroll bank branch');
            $table->string('account_number', 191)->nullable()->comment('Payroll account number stored as text to preserve leading zeroes');
            $table->string('ifsc_code', 191)->nullable()->comment('Indian Financial System Code of the payroll branch');
            $table->string('upi_id', 191)->nullable()->comment('Optional payment address');

            $table->jsonb('references')->default('[]')->comment('Ordered reference objects with numeric IDs, contact details and nullable verification results');
            $table->timestamps();
            $table->text('received_documents')->nullable();
            $table->smallInteger('is_hidden')->default(0);
            $table->smallInteger('is_probation')->default(0);
            $table->smallInteger('probation_period')->nullable();
            $table->softDeletes();
            $table->bigInteger('sub_manager_id')->nullable();
            $table->bigInteger('reporting_manager_id')->nullable();
            $table->date('appointment_date')->nullable();
            $table->decimal('ctc', 12, 2)->nullable();
            $table->string('guardian_name', 191)->nullable();
            $table->string('duration', 191)->nullable();
            $table->enum('exit_type', ['0', '1'])->nullable()->comment('0 termination, 1 resignation, NULL before an exit is recorded');
            $table->date('resignation_date')->nullable();
            $table->smallInteger('opted_for_buyout')->nullable();
            $table->decimal('buyout_amount', 10, 2)->nullable();
            $table->date('resignation_acceptance_date')->nullable();
            $table->smallInteger('notice_period_duration')->nullable();
            $table->date('fnf_date')->nullable();
            $table->date('deboarding_date')->nullable()->comment('Last working day');
            $table->enum('exit_status', ['0', '1', '2'])->default('0')->comment('0 pending, 1 deboarded, 2 final settlement complete');
            $table->smallInteger('is_wfh')->default(0);
            $table->bigInteger('sub_department_id')->nullable();
            $table->bigInteger('people_manager')->nullable();
            $table->string('personal_email', 191)->nullable();
            $table->bigInteger('pri_hq_id')->nullable();
            $table->bigInteger('sec_hq_id')->nullable();

            // Shared modules will add foreign keys for the remaining relationship IDs.
            $table->unique('user_id', 'employees_user_id_unique');
            $table->index('department_id');
            $table->index('designation_id');
            $table->index('people_manager');
            $table->index('pri_hq_id');
            $table->index('reporting_manager_id');
            $table->index('role_id');
            $table->index('sec_hq_id');
            $table->index('sub_department_id');
            $table->index('sub_manager_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
