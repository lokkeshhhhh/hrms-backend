<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Baseline of the HRMS tables in the source database.
        Schema::create('activity_log', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('log_name', 191)->nullable();
            $table->text('description');
            $table->string('subject_type', 191)->nullable();
            $table->string('event', 191)->nullable();
            $table->bigInteger('subject_id')->nullable();
            $table->string('causer_type', 191)->nullable();
            $table->bigInteger('causer_id')->nullable();
            $table->json('properties')->nullable();
            $table->char('batch_uuid', 36)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('log_name', 'activity_log_log_name_index');
            $table->index(['causer_type', 'causer_id'], 'causer');
            $table->index(['subject_type', 'subject_id'], 'subject');
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('message', 191);
            $table->string('type', 191);
            $table->bigInteger('sender_id');
            $table->bigInteger('receiver_id');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('receiver_id', 'activity_logs_receiver_id_foreign');
            $table->index('sender_id', 'activity_logs_sender_id_foreign');
        });

        Schema::create('asset_repair_expenses', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('asset_id');
            $table->bigInteger('user_id');
            $table->decimal('amount', 12, 2);
            $table->decimal('employee_share_percent', 8, 2);
            $table->decimal('employee_share_amount', 12, 2);
            $table->text('remarks')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->string('bill', 191)->nullable();
            $table->index('asset_id', 'asset_repair_expenses_asset_id_foreign');
            $table->index('user_id', 'asset_repair_expenses_user_id_foreign');
        });

        Schema::create('asset_stocks', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('asset_type_id');
            $table->string('serial_number', 191);
            $table->string('asset_code', 191)->nullable();
            $table->text('remarks')->nullable();
            $table->smallInteger('is_damaged');
            $table->bigInteger('user_id')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('asset_type_id', 'asset_stocks_asset_type_id_foreign');
            $table->index('user_id', 'asset_stocks_user_id_foreign');
        });

        Schema::create('asset_types', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->smallInteger('status')->default(1);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->decimal('worth', 12, 2)->nullable();
            $table->bigInteger('category_id')->nullable();
            $table->string('brand', 191)->nullable();
            $table->string('model', 191)->nullable();
            $table->text('configuration')->nullable();
            $table->smallInteger('is_consumable')->default(0);
            $table->text('terms_and_condition')->nullable();
            $table->index('category_id', 'asset_types_category_id_foreign');
        });

        Schema::create('assets', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('employee_id');
            $table->smallInteger('status')->default(1);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->smallInteger('is_recovered')->default(0);
            $table->string('condition', 191)->nullable();
            $table->text('remarks')->nullable();
            $table->bigInteger('asset_stock_id')->nullable();
            $table->dateTime('recovered_on')->nullable();
            $table->date('assigned_on')->nullable();
            $table->index('asset_stock_id', 'assets_asset_stock_id_foreign');
            $table->index('employee_id', 'assets_employee_id_foreign');
        });

        Schema::create('assign_kpis', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('assigned_by');
            $table->bigInteger('user_id');
            $table->decimal('average_rating', 8, 2)->nullable();
            $table->date('report_date')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('assigned_by', 'assign_kpis_assigned_by_foreign');
            $table->index('user_id', 'assign_kpis_user_id_foreign');
        });

        Schema::create('assigned_badges', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('employee_id');
            $table->bigInteger('badge_id');
            $table->date('start_date');
            $table->date('end_date');
            $table->smallInteger('is_revoked')->default(0);
            $table->text('remarks')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('badge_id', 'assigned_badges_badge_id_foreign');
            $table->index('employee_id', 'assigned_badges_employee_id_foreign');
        });

        Schema::create('attendace_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('user_id');
            $table->string('total_duration', 191)->nullable();
            $table->timestamp('date')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->smallInteger('leave_type')->nullable();
            $table->smallInteger('is_half')->default(0);
            $table->smallInteger('is_late')->default(0);
            $table->smallInteger('is_auto_clockout')->default(0);
            $table->index('user_id', 'attendace_logs_user_id_foreign');
        });

        Schema::create('attendance_log_remarks', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('attendance_log_id');
            $table->bigInteger('given_by');
            $table->smallInteger('is_half')->nullable();
            $table->smallInteger('is_late')->nullable();
            $table->string('ticket_no', 191)->nullable();
            $table->text('remarks');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('attendance_log_id', 'attendance_log_remarks_attendance_log_id_foreign');
            $table->index('given_by', 'attendance_log_remarks_given_by_foreign');
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('user_id');
            $table->string('clock_in_ip_address', 191);
            $table->string('working_from', 191)->default('office');
            $table->timestamp('clock_in_time')->nullable()->useCurrent();
            $table->timestamp('clock_out_time')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->string('clock_out_ip_address', 191)->nullable();
            $table->text('clock_in_location')->nullable();
            $table->string('clock_out_location', 191)->nullable();
            $table->index('user_id', 'attendances_user_id_foreign');
        });

        Schema::create('badges', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 191);
            $table->string('image', 191);
            $table->text('description')->nullable();
            $table->text('rules')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->integer('validity')->default(30);
            $table->smallInteger('status')->default(1);
        });

        Schema::create('career_histories', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('employee_id');
            $table->date('effective_date');
            $table->bigInteger('dropdown_id');
            $table->string('ctc', 191)->nullable();
            $table->string('monthly_ctc', 191)->nullable();
            $table->string('department_id', 191)->nullable();
            $table->string('sub_department_id', 191)->nullable();
            $table->string('designation_id', 191)->nullable();
            $table->smallInteger('career_transition')->nullable();
            $table->text('employee_remark');
            $table->text('managment_remark');
            $table->string('created_by', 191);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->string('previous_ctc', 191)->nullable();
            $table->string('previous_monthly_ctc', 191)->nullable();
            $table->string('previous_department_id', 191)->nullable();
            $table->string('previous_sub_department_id', 191)->nullable();
            $table->string('previous_designation_id', 191)->nullable();
            $table->smallInteger('has_previous_details')->default(0);
            $table->index('dropdown_id', 'career_histories_dropdown_id_foreign');
            $table->index('employee_id', 'career_histories_employee_id_foreign');
        });

        Schema::create('clients', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('company_id');
            $table->string('first_name', 191);
            $table->string('last_name', 191);
            $table->string('designation', 191);
            $table->string('department', 191)->nullable();
            $table->date('dob')->nullable();
            $table->string('city', 191)->nullable();
            $table->string('state', 191)->nullable();
            $table->string('country', 191);
            $table->string('pri_email_id', 191);
            $table->string('sec_email_id', 191)->nullable();
            $table->integer('pri_country_code');
            $table->string('pri_phone_number', 191);
            $table->integer('sec_country_code')->nullable();
            $table->string('sec_phone_number', 191)->nullable();
            $table->string('zipcode', 191)->nullable();
            $table->string('address_line1', 191)->nullable();
            $table->string('address_line2', 191)->nullable();
            $table->string('address_line3', 191)->nullable();
            $table->string('website_link', 191)->nullable();
            $table->string('time_zone', 191);
            $table->text('other_links')->nullable();
            $table->smallInteger('status')->default(1);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->string('password', 191)->nullable();
            $table->string('remember_token', 100)->nullable();
            $table->text('config')->nullable();
            $table->bigInteger('role_id')->nullable();
            $table->index('company_id', 'clients_company_id_foreign');
            $table->index('role_id', 'clients_role_id_foreign');
        });

        Schema::create('cms', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('key', 191);
            $table->text('value')->nullable();
            $table->string('slug', 191);
            $table->smallInteger('status')->default(1);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->string('department_id', 191)->nullable();
            $table->string('role_id', 191)->nullable();
            $table->text('short_description')->nullable();
            $table->smallInteger('visible_on')->default(0);
            $table->unique('key', 'cms_key_unique');
            $table->unique('slug', 'cms_slug_unique');
        });

        Schema::create('companies', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('company_id', 191);
            $table->string('company_name', 191);
            $table->string('city', 191);
            $table->string('state', 191);
            $table->string('country', 191);
            $table->string('tax_number', 191);
            $table->string('email_id', 191);
            $table->integer('country_code');
            $table->string('phone_number', 191);
            $table->string('zipcode', 191)->nullable();
            $table->string('address_line1', 191)->nullable();
            $table->string('address_line2', 191)->nullable();
            $table->string('address_line3', 191)->nullable();
            $table->string('website_link', 191)->nullable();
            $table->text('other_links')->nullable();
            $table->string('referral_by', 191)->nullable();
            $table->text('references')->nullable();
            $table->date('joining_date');
            $table->text('feedback')->nullable();
            $table->smallInteger('status')->default(1);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->bigInteger('industry_id')->nullable();
            $table->string('currency', 191)->nullable();
            $table->text('support_phone')->nullable();
            $table->text('support_email')->nullable();
            $table->index('industry_id', 'companies_industry_id_foreign');
        });

        Schema::create('countries', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('iso', 2)->nullable();
            $table->string('name', 191)->nullable();
            $table->string('iso3', 11)->nullable();
            $table->integer('numcode')->nullable();
            $table->integer('phonecode')->nullable();
            $table->string('currency', 11)->nullable();
            $table->bigInteger('currency_id')->nullable();
            $table->string('currency_symbol', 11)->nullable();
            $table->string('currency_major_name', 191)->nullable();
            $table->string('currency_minor_name', 191)->nullable();
            $table->integer('currency_code')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('currency_id', 'countries_currency_id_foreign');
            $table->unique('iso', 'countries_iso_unique');
        });

        Schema::create('currencies', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('currency', 191);
            $table->string('currency_symbol', 11)->nullable();
            $table->string('currency_major_name', 191)->nullable();
            $table->string('currency_minor_name', 191)->nullable();
            $table->integer('currency_code')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique('currency', 'currencies_currency_unique');
        });

        Schema::create('currency_rates', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('currency_name', 191);
            $table->decimal('currency_rate', 14, 5);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 191);
            $table->string('code', 191)->nullable();
            $table->smallInteger('status')->default(1);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('designations', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 191);
            $table->smallInteger('status')->default(1);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->bigInteger('department_id')->nullable();
            $table->bigInteger('sub_department_id')->nullable();
            $table->integer('level')->nullable();
            $table->decimal('threshold_high_salary', 12, 2)->nullable();
            $table->decimal('threshold_low_salary', 12, 2)->nullable();
            $table->bigInteger('order_id')->nullable();
            $table->integer('range_start')->nullable();
            $table->integer('range_end')->nullable();
            $table->index('department_id', 'designations_department_id_foreign');
            $table->index('order_id', 'designations_order_id_foreign');
            $table->index('sub_department_id', 'designations_sub_department_id_foreign');
        });

        Schema::create('dropdowns', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('key', 191);
            $table->string('key_sub', 191)->nullable();
            $table->string('value', 191);
            $table->smallInteger('status')->default(1);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('employee_document_remarks', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('employee_document_id');
            $table->bigInteger('action_by')->nullable();
            $table->text('remarks');
            $table->text('changes');
            $table->smallInteger('is_visible')->default(1);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('action_by', 'employee_document_remarks_action_by_foreign');
            $table->index('employee_document_id', 'employee_document_remarks_employee_document_id_foreign');
        });

        Schema::create('employee_document_types', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 191);
            $table->text('description')->nullable();
            $table->smallInteger('status')->default(1);
            $table->smallInteger('is_physically_receivable')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('employee_documents', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('employee_id');
            $table->bigInteger('employee_document_type_id');
            $table->string('document_field', 191)->nullable();
            $table->string('document', 191)->nullable();
            $table->smallInteger('is_physically_received')->default(0);
            $table->smallInteger('document_status')->default(3);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('employee_document_type_id', 'employee_documents_employee_document_type_id_foreign');
            $table->index('employee_id', 'employee_documents_employee_id_foreign');
        });

        Schema::create('employee_kpi_reports', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('assigned_kpi_id');
            $table->bigInteger('user_id');
            $table->bigInteger('kpi_id');
            $table->integer('value')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('assigned_kpi_id', 'employee_kpi_reports_assigned_kpi_id_foreign');
            $table->index('kpi_id', 'employee_kpi_reports_kpi_id_foreign');
            $table->index('user_id', 'employee_kpi_reports_user_id_foreign');
        });

        Schema::create('employee_references', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('employee_id')->nullable();
            $table->string('name', 191);
            $table->string('phone', 191)->nullable();
            $table->string('email', 191);
            $table->string('designation', 191);
            $table->string('organization', 191);
            $table->smallInteger('is_verified')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('employee_id', 'employee_references_employee_id_foreign');
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('user_id')->nullable();
            $table->string('employee_id', 191)->nullable();
            $table->string('fname', 191);
            $table->string('mname', 191)->nullable();
            $table->string('lname', 191);
            $table->bigInteger('department_id')->nullable();
            $table->bigInteger('designation_id')->nullable();
            $table->bigInteger('role_id')->nullable();
            $table->string('image', 191)->nullable();
            $table->date('joining_date');
            $table->date('doc_link_expiry_date')->nullable();
            $table->smallInteger('is_doc_link_expired')->nullable();
            $table->string('email_address', 191)->nullable();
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
            $table->smallInteger('status')->default(1);
            $table->smallInteger('is_suspended')->default(1);
            $table->string('blood_group', 191)->nullable();
            $table->string('emergency_contact_name', 191)->nullable();
            $table->string('emergency_contact_country_code', 191)->nullable();
            $table->string('emergency_contact_number', 191)->nullable();
            $table->string('emergency_contact_relation', 191)->nullable();
            $table->string('bank_name', 191)->nullable();
            $table->string('branch_name', 191)->nullable();
            $table->string('account_number', 191)->nullable();
            $table->string('ifsc_code', 191)->nullable();
            $table->string('upi_id', 191)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->text('received_documents')->nullable();
            $table->smallInteger('is_hidden')->default(0);
            $table->smallInteger('is_probation')->default(0);
            $table->smallInteger('probation_period')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->bigInteger('sub_manager_id')->nullable();
            $table->bigInteger('reporting_manager_id')->nullable();
            $table->date('appointment_date')->nullable();
            $table->decimal('ctc', 12, 2)->nullable();
            $table->string('guardian_name', 191)->nullable();
            $table->string('duration', 191)->nullable();
            $table->smallInteger('exit_type')->nullable();
            $table->date('resignation_date')->nullable();
            $table->smallInteger('opted_for_buyout')->nullable();
            $table->decimal('buyout_amount', 10, 2)->nullable();
            $table->date('resignation_acceptance_date')->nullable();
            $table->smallInteger('notice_period_duration')->nullable();
            $table->date('fnf_date')->nullable();
            $table->date('deboarding_date')->nullable();
            $table->smallInteger('exit_status')->default(0);
            $table->smallInteger('is_wfh')->default(0);
            $table->bigInteger('sub_department_id')->nullable();
            $table->bigInteger('people_manager')->nullable();
            $table->string('personal_email', 191)->nullable();
            $table->bigInteger('pri_hq_id')->nullable();
            $table->bigInteger('sec_hq_id')->nullable();
            $table->unique('user_id', 'employees_user_id_unique');
            $table->index('department_id', 'employees_department_id_foreign');
            $table->index('designation_id', 'employees_designation_id_foreign');
            $table->index('people_manager', 'employees_people_manager_foreign');
            $table->index('pri_hq_id', 'employees_pri_hq_id_foreign');
            $table->index('reporting_manager_id', 'employees_reporting_manager_id_foreign');
            $table->index('role_id', 'employees_role_id_foreign');
            $table->index('sec_hq_id', 'employees_sec_hq_id_foreign');
            $table->index('sub_department_id', 'employees_sub_department_id_foreign');
            $table->index('sub_manager_id', 'employees_sub_manager_id_foreign');
        });

        Schema::create('employees_without_emails', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('employee_id');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('employee_id', 'employees_without_emails_employee_id_foreign');
        });

        Schema::create('exchange_rates', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('currency_id');
            $table->date('currency_exchange_date');
            $table->decimal('exchange_rate', 12, 5);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('currency_exchange_date', 'exchange_rates_currency_exchange_date_index');
            $table->index('currency_id', 'exchange_rates_currency_id_foreign');
        });

        Schema::create('expense_categories', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 191);
            $table->string('abbr', 191);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('expense_types', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 191)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->bigInteger('category_id');
            $table->string('code', 191);
            $table->smallInteger('bill_required')->default(0);
            $table->smallInteger('status')->default(1);
            $table->smallInteger('gst_applicable')->nullable();
            $table->index('category_id', 'expense_types_category_id_foreign');
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('employee_user_id');
            $table->bigInteger('type_id');
            $table->string('bill', 191)->nullable();
            $table->decimal('amount', 12, 2)->nullable();
            $table->date('date')->nullable();
            $table->text('description')->nullable();
            $table->smallInteger('status')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->bigInteger('authorised_by')->nullable();
            $table->date('payment_date')->nullable();
            $table->smallInteger('payment_mode')->nullable();
            $table->decimal('tax_amount', 12, 2)->nullable();
            $table->decimal('total_amount', 12, 2)->nullable();
            $table->text('tags')->nullable();
            $table->bigInteger('po_id')->nullable();
            $table->bigInteger('supplier_id')->nullable();
            $table->smallInteger('only_admin')->nullable();
            $table->smallInteger('not_claimable')->nullable();
            $table->bigInteger('project_id')->nullable();
            $table->integer('tax_percentage')->nullable();
            $table->index('authorised_by', 'expenses_authorised_by_foreign');
            $table->index('employee_user_id', 'expenses_employee_user_id_foreign');
            $table->index('po_id', 'expenses_po_id_foreign');
            $table->index('project_id', 'expenses_project_id_foreign');
            $table->index('supplier_id', 'expenses_supplier_id_foreign');
            $table->index('type_id', 'expenses_type_id_foreign');
        });

        Schema::create('failed_jobs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('uuid', 191);
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
            $table->unique('uuid', 'failed_jobs_uuid_unique');
        });

        Schema::create('flags', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('user_id');
            $table->date('date');
            $table->bigInteger('project_id')->nullable();
            $table->bigInteger('flag_id');
            $table->bigInteger('reason_id')->nullable();
            $table->text('remarks')->nullable();
            $table->bigInteger('assigned_by');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->bigInteger('mission_id')->nullable();
            $table->index('assigned_by', 'flags_assigned_by_foreign');
            $table->index('flag_id', 'flags_flag_id_foreign');
            $table->index('mission_id', 'flags_mission_id_foreign');
            $table->index('project_id', 'flags_project_id_foreign');
            $table->index('reason_id', 'flags_reason_id_foreign');
            $table->index('user_id', 'flags_user_id_foreign');
        });

        Schema::create('fraud_activities', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('user_id');
            $table->text('remarks');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('user_id', 'fraud_activities_user_id_foreign');
        });

        Schema::create('headquarter_key_persons', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('hq_id')->nullable();
            $table->string('name', 191);
            $table->string('email', 191);
            $table->integer('country_code');
            $table->string('phone', 191);
            $table->string('designation', 191);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('hq_id', 'headquarter_key_persons_hq_id_foreign');
        });

        Schema::create('headquarters', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 191);
            $table->integer('capacity');
            $table->string('ipv4', 45)->nullable();
            $table->string('address_line_1', 191);
            $table->string('address_line_2', 191)->nullable();
            $table->bigInteger('pin');
            $table->string('area', 191);
            $table->string('city', 191);
            $table->string('state', 191);
            $table->string('country', 191);
            $table->string('latitude', 191)->nullable();
            $table->string('longitude', 191)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('holidays', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('occasion', 191);
            $table->date('date');
            $table->smallInteger('is_discretionary')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->smallInteger('applicable_to')->nullable();
        });

        Schema::create('hr_responses', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('job_response_id');
            $table->bigInteger('refer_by')->nullable();
            $table->decimal('experience', 12, 2)->nullable();
            $table->string('current_location', 191)->nullable();
            $table->string('home_location', 191)->nullable();
            $table->smallInteger('ready_to_relocate')->default(0);
            $table->string('employment_status', 191)->nullable();
            $table->string('current_company', 191)->nullable();
            $table->string('current_designation', 191)->nullable();
            $table->string('previous_company', 191)->nullable();
            $table->string('offer_in_hand', 191)->nullable();
            $table->bigInteger('job_change_reason_id')->nullable();
            $table->decimal('current_ctc', 12, 2)->nullable();
            $table->decimal('current_in_hand', 12, 2)->nullable();
            $table->decimal('expected_min_in_hand', 12, 2)->nullable();
            $table->decimal('expected_ctc', 15, 2)->nullable();
            $table->decimal('expected_max_in_hand', 12, 2)->nullable();
            $table->bigInteger('lead_status_id')->nullable();
            $table->text('experience_remarks')->nullable();
            $table->string('reason', 191)->nullable();
            $table->string('notice_period', 191)->nullable();
            $table->smallInteger('availability')->nullable();
            $table->string('lead_status', 191)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->text('remarks')->nullable();
            $table->decimal('total_experience', 6, 2)->default(0.00);
            $table->string('communication_skills', 191)->nullable();
            $table->index('job_change_reason_id', 'hr_responses_job_change_reason_id_foreign');
            $table->index('job_response_id', 'hr_responses_job_response_id_foreign');
            $table->index('lead_status_id', 'hr_responses_lead_status_id_foreign');
            $table->index('refer_by', 'hr_responses_refer_by_foreign');
        });

        Schema::create('industry_types', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 191);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('interpersonal_skills', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 191);
            $table->smallInteger('status')->default(1);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('job_approval_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('job_id');
            $table->bigInteger('user_id')->nullable();
            $table->text('activity')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('job_id', 'job_approval_logs_job_id_foreign');
            $table->index('user_id', 'job_approval_logs_user_id_foreign');
        });

        Schema::create('job_vacancies', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('job_id');
            $table->integer('vacancy');
            $table->text('location')->nullable();
            $table->bigInteger('job_engagement_type_id')->nullable();
            $table->text('types')->nullable();
            $table->dateTime('opened_on');
            $table->dateTime('closed_on')->nullable();
            $table->smallInteger('type')->nullable();
            $table->date('deadline');
            $table->smallInteger('is_critical');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->string('min_ctc', 191)->nullable();
            $table->string('max_ctc', 191)->nullable();
            $table->index('job_engagement_type_id', 'job_vacancies_job_engagement_type_id_foreign');
            $table->index('job_id', 'job_vacancies_job_id_foreign');
        });

        Schema::create('job_vacancy_responses', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('response_id');
            $table->bigInteger('vacancy_id');
            $table->string('status', 191);
            $table->smallInteger('round');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('response_id', 'job_vacancy_responses_response_id_foreign');
            $table->index('vacancy_id', 'job_vacancy_responses_vacancy_id_foreign');
        });

        Schema::create('jobs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('department_id')->nullable();
            $table->bigInteger('sub_department_id')->nullable();
            $table->bigInteger('designation_id')->nullable();
            $table->string('type', 191)->nullable();
            $table->string('job_category', 191)->nullable();
            $table->string('job_field', 191)->nullable();
            $table->string('title', 191)->nullable();
            $table->string('slug', 191);
            $table->smallInteger('min_experience')->nullable();
            $table->smallInteger('max_experience')->nullable();
            $table->string('experience', 191)->nullable();
            $table->text('description')->nullable();
            $table->text('responsibilities')->nullable();
            $table->text('must_have_skills')->nullable();
            $table->text('good_to_have_skills')->nullable();
            $table->text('interpersonal_skills')->nullable();
            $table->text('skill_set')->nullable();
            $table->smallInteger('status')->default(1);
            $table->smallInteger('approval_status')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('department_id', 'jobs_department_id_foreign');
            $table->index('designation_id', 'jobs_designation_id_foreign');
            $table->index('sub_department_id', 'jobs_sub_department_id_foreign');
        });

        Schema::create('knowledge_bases', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('department_id');
            $table->bigInteger('category_id');
            $table->string('title', 191);
            $table->string('link', 191)->nullable();
            $table->text('description')->nullable();
            $table->bigInteger('approved_by')->nullable();
            $table->bigInteger('created_by');
            $table->smallInteger('is_outdated')->default(0);
            $table->text('remarks')->nullable();
            $table->smallInteger('status')->default(0);
            $table->timestamp('deleted_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->string('level', 191)->nullable();
            $table->bigInteger('updated_by')->nullable();
            $table->smallInteger('star')->default(0);
            $table->index('approved_by', 'knowledge_bases_approved_by_foreign');
            $table->index('category_id', 'knowledge_bases_category_id_foreign');
            $table->index('created_by', 'knowledge_bases_created_by_foreign');
            $table->index('department_id', 'knowledge_bases_department_id_foreign');
            $table->index('updated_by', 'knowledge_bases_updated_by_foreign');
        });

        Schema::create('kpis', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 191)->nullable();
            $table->bigInteger('department_id');
            $table->smallInteger('weightage')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->bigInteger('role_id')->nullable();
            $table->bigInteger('sub_department_id')->nullable();
            $table->index('department_id', 'kpis_department_id_foreign');
            $table->index('role_id', 'kpis_role_id_foreign');
            $table->index('sub_department_id', 'kpis_sub_department_id_foreign');
        });

        Schema::create('leave_approvals', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('leave_id');
            $table->bigInteger('manager_id');
            $table->smallInteger('status')->default(2);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('leave_id', 'leave_approvals_leave_id_foreign');
            $table->index('manager_id', 'leave_approvals_manager_id_foreign');
        });

        Schema::create('leave_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('assigner_id');
            $table->bigInteger('employee_id');
            $table->bigInteger('leave_type_id');
            $table->decimal('count', 8, 2);
            $table->smallInteger('is_credit')->default(0);
            $table->text('remarks')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->decimal('debit', 8, 2)->nullable()->default(0.00);
            $table->decimal('credit', 8, 2)->nullable()->default(0.00);
            $table->index('assigner_id', 'leave_logs_assigner_id_foreign');
            $table->index('employee_id', 'leave_logs_employee_id_foreign');
            $table->index('leave_type_id', 'leave_logs_leave_type_id_foreign');
        });

        Schema::create('leave_quotas', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('employee_id');
            $table->bigInteger('leave_type_id');
            $table->decimal('credit', 8, 2)->default(0.00);
            $table->decimal('debit', 8, 2)->default(0.00);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('employee_id', 'leave_quotas_employee_id_foreign');
            $table->index('leave_type_id', 'leave_quotas_leave_type_id_foreign');
        });

        Schema::create('leave_remarks', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('leave_id');
            $table->text('remarks')->nullable();
            $table->bigInteger('given_by')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('given_by', 'leave_remarks_given_by_foreign');
            $table->index('leave_id', 'leave_remarks_leave_id_foreign');
        });

        Schema::create('leave_types', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 191);
            $table->smallInteger('is_admin_only')->default(0);
            $table->smallInteger('status')->default(1);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->decimal('employee_monthly_quota', 8, 2)->default(0.00);
            $table->decimal('intern_monthly_quota', 8, 2)->default(0.00);
            $table->decimal('contract_hiree_monthly_quota', 8, 2)->default(0.00);
        });

        Schema::create('leaves', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('employee_id');
            $table->bigInteger('leave_type_id');
            $table->smallInteger('is_sanctioned')->nullable();
            $table->string('duration', 191)->nullable();
            $table->date('date')->nullable();
            $table->text('memo');
            $table->text('remarks')->nullable();
            $table->smallInteger('status')->default(2);
            $table->bigInteger('assigned_to')->nullable();
            $table->smallInteger('is_info_requested')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->string('attachment', 191)->nullable();
            $table->smallInteger('is_emergency')->default(0);
            $table->index('assigned_to', 'leaves_assigned_to_foreign');
            $table->index('employee_id', 'leaves_employee_id_foreign');
            $table->index('leave_type_id', 'leaves_leave_type_id_foreign');
        });

        Schema::create('milestones', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('project_id');
            $table->date('start_date');
            $table->date('end_date');
            $table->text('key_deliverables');
            $table->text('remarks')->nullable();
            $table->smallInteger('order');
            $table->smallInteger('status')->default(0);
            $table->bigInteger('created_by');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('created_by', 'milestones_created_by_foreign');
            $table->index('project_id', 'milestones_project_id_foreign');
        });

        Schema::create('mission_employees', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('mission_id');
            $table->bigInteger('user_id');
            $table->smallInteger('is_reviewer')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('mission_id', 'mission_employees_mission_id_foreign');
            $table->index('user_id', 'mission_employees_user_id_foreign');
        });

        Schema::create('missions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 191);
            $table->date('date');
            $table->time('time');
            $table->bigInteger('project_id');
            $table->bigInteger('mission_type_id');
            $table->text('description')->nullable();
            $table->smallInteger('status')->nullable()->default(2);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->bigInteger('leader_id')->nullable();
            $table->index('leader_id', 'missions_leader_id_foreign');
            $table->index('mission_type_id', 'missions_mission_type_id_foreign');
            $table->index('project_id', 'missions_project_id_foreign');
        });

        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->bigInteger('permission_id');
            $table->string('model_type', 191);
            $table->bigInteger('model_id');
            $table->primary(['permission_id', 'model_id', 'model_type']);
            $table->index(['model_id', 'model_type'], 'model_has_permissions_model_id_model_type_index');
        });

        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->bigInteger('role_id');
            $table->string('model_type', 191);
            $table->bigInteger('model_id');
            $table->primary(['role_id', 'model_id', 'model_type']);
            $table->index(['model_id', 'model_type'], 'model_has_roles_model_id_model_type_index');
        });

        Schema::create('notice_consents', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('user_id');
            $table->bigInteger('notice_id');
            $table->string('status', 191)->default('1');
            $table->dateTime('skip_date')->nullable();
            $table->string('ip', 191)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('notice_id', 'notice_consents_notice_id_foreign');
            $table->index('user_id', 'notice_consents_user_id_foreign');
        });

        Schema::create('notices', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('title', 191);
            $table->text('description');
            $table->string('attachment', 191)->nullable();
            $table->string('url', 191)->nullable();
            $table->smallInteger('status')->default(1);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->smallInteger('is_pinned')->default(0);
            $table->smallInteger('is_consent_required')->nullable();
            $table->smallInteger('is_consent_skippable')->nullable();
            $table->string('role_id', 191)->nullable();
            $table->string('department_id', 191)->nullable();
            $table->date('publish_expiry_date')->nullable();
        });

        Schema::create('observer_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->integer('model_type');
            $table->bigInteger('model_id')->nullable();
            $table->smallInteger('action')->nullable();
            $table->json('changes')->nullable();
            $table->bigInteger('user_id');
            $table->string('ip_address', 191)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('user_id', 'observer_logs_user_id_foreign');
        });

        Schema::create('p_o_a_items', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('poa_id');
            $table->bigInteger('sub_task_id');
            $table->decimal('allocated_hours', 8, 2);
            $table->smallInteger('complete_today')->nullable();
            $table->text('remarks')->nullable();
            $table->smallInteger('status')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('poa_id', 'p_o_a_items_poa_id_foreign');
            $table->index('sub_task_id', 'p_o_a_items_sub_task_id_foreign');
        });

        Schema::create('p_o_a_s', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('project_id')->nullable();
            $table->bigInteger('user_id')->nullable();
            $table->text('description');
            $table->string('week', 191)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('project_id', 'p_o_a_s_project_id_foreign');
            $table->index('user_id', 'p_o_a_s_user_id_foreign');
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email', 191);
            $table->string('token', 191);
            $table->timestamp('created_at')->nullable();
            $table->primary('email');
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 191);
            $table->string('guard_name', 191);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->string('module', 80)->default('users');
            $table->string('label', 191)->nullable();
            $table->text('description')->nullable();
            $table->unique(['name', 'guard_name'], 'permissions_name_guard_name_unique');
        });

        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('tokenable_type', 191);
            $table->bigInteger('tokenable_id');
            $table->string('name', 191);
            $table->string('token', 64);
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique('token', 'personal_access_tokens_token_unique');
            $table->index(['tokenable_type', 'tokenable_id'], 'personal_access_tokens_tokenable_type_tokenable_id_index');
        });

        Schema::create('project_employees', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('employee_id');
            $table->bigInteger('project_id');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('employee_id', 'project_employees_employee_id_foreign');
            $table->index('project_id', 'project_employees_project_id_foreign');
        });

        Schema::create('project_expenses', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('project_id');
            $table->date('date')->nullable();
            $table->decimal('amount', 12, 2)->nullable();
            $table->text('description');
            $table->bigInteger('type_id');
            $table->smallInteger('bill_to_client')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('project_id', 'project_expenses_project_id_foreign');
            $table->index('type_id', 'project_expenses_type_id_foreign');
        });

        Schema::create('project_managers', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('project_id');
            $table->bigInteger('manager_id');
            $table->smallInteger('is_sub_manager')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('manager_id', 'project_managers_manager_id_foreign');
            $table->index('project_id', 'project_managers_project_id_foreign');
        });

        Schema::create('project_reports', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->text('description');
            $table->bigInteger('generated_by');
            $table->bigInteger('project_id');
            $table->date('from_date');
            $table->date('to_date');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->smallInteger('status')->default(0);
            $table->bigInteger('approved_by')->nullable();
            $table->index('approved_by', 'project_reports_approved_by_foreign');
            $table->index('generated_by', 'project_reports_generated_by_foreign');
            $table->index('project_id', 'project_reports_project_id_foreign');
        });

        Schema::create('projects', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 191);
            $table->smallInteger('status')->default(1);
            $table->smallInteger('auto_approve_task_tls')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->text('description')->nullable();
            $table->bigInteger('owner_id')->nullable();
            $table->bigInteger('company_id')->nullable();
            $table->smallInteger('is_completed')->default(0);
            $table->timestamp('deleted_at')->nullable();
            $table->date('deadline')->nullable();
            $table->date('start_date')->nullable();
            $table->smallInteger('domain')->nullable();
            $table->smallInteger('model')->nullable();
            $table->bigInteger('lead')->nullable();
            $table->decimal('estimated_cost', 12, 2)->nullable();
            $table->string('buffer_time', 191)->nullable();
            $table->string('project_id', 191)->nullable();
            $table->string('review_day', 191)->nullable();
            $table->decimal('mf_1', 8, 2)->nullable();
            $table->decimal('mf_2', 8, 2)->nullable();
            $table->index('company_id', 'projects_company_id_foreign');
            $table->index('lead', 'projects_lead_foreign');
            $table->index('owner_id', 'projects_owner_id_foreign');
            $table->unique('project_id', 'projects_project_id_unique');
        });

        Schema::create('queues', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('queue', 191);
            $table->longText('payload');
            $table->smallInteger('attempts');
            $table->integer('reserved_at')->nullable();
            $table->integer('available_at');
            $table->integer('created_at');
            $table->index('queue', 'queues_queue_index');
        });

        Schema::create('referrals', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('referral_by');
            $table->smallInteger('type');
            $table->string('name', 191);
            $table->string('phone', 191);
            $table->string('email', 191);
            $table->text('remarks')->nullable();
            $table->smallInteger('contacted');
            $table->decimal('incentive', 8, 2)->nullable();
            $table->string('resume', 191)->nullable();
            $table->string('linkedin', 191)->nullable();
            $table->integer('relation')->default(0);
            $table->integer('recommendation')->default(0);
            $table->date('date');
            $table->smallInteger('status')->default(0);
            $table->date('approved_date')->nullable();
            $table->smallInteger('incentive_paid')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('referral_by', 'referrals_referral_by_foreign');
        });

        Schema::create('responses', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 191);
            $table->string('email', 191);
            $table->string('phone', 191);
            $table->text('linked_in_url')->nullable();
            $table->text('skills');
            $table->bigInteger('status_id')->nullable();
            $table->text('additional_comment')->nullable();
            $table->bigInteger('source_id')->nullable();
            $table->decimal('current_in_hand', 12, 2)->nullable();
            $table->decimal('expected_in_hand', 12, 2)->nullable();
            $table->string('resume', 191)->nullable();
            $table->string('portfolio', 191)->nullable();
            $table->text('portfolio_links')->nullable();
            $table->string('highest_qualification', 191)->nullable();
            $table->string('graduation_year', 191)->nullable();
            $table->bigInteger('department_id')->nullable();
            $table->bigInteger('sub_department_id')->nullable();
            $table->bigInteger('designation_id')->nullable();
            $table->bigInteger('job_vacancy_id')->nullable();
            $table->smallInteger('employment_type')->nullable();
            $table->string('applied_for', 191)->nullable();
            $table->string('type', 191)->nullable();
            $table->string('source', 191)->nullable();
            $table->bigInteger('special_remarks_id')->nullable();
            $table->string('other_remarks', 191)->nullable();
            $table->bigInteger('portal_name_id')->nullable();
            $table->string('status', 191)->default('pending');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->double('max_expected_in_hand')->nullable();
            $table->string('jd_match', 191)->nullable();
            $table->index('department_id', 'responses_department_id_foreign');
            $table->index('designation_id', 'responses_designation_id_foreign');
            $table->index('job_vacancy_id', 'responses_job_vacancy_id_foreign');
            $table->index('portal_name_id', 'responses_portal_name_id_foreign');
            $table->index('source_id', 'responses_source_id_foreign');
            $table->index('special_remarks_id', 'responses_special_remarks_id_foreign');
            $table->index('status_id', 'responses_status_id_foreign');
            $table->index('sub_department_id', 'responses_sub_department_id_foreign');
        });

        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->bigInteger('permission_id');
            $table->bigInteger('role_id');
            $table->primary(['permission_id', 'role_id']);
            $table->index('role_id', 'role_has_permissions_role_id_foreign');
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 191);
            $table->string('guard_name', 191);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['name', 'guard_name'], 'roles_name_guard_name_unique');
        });

        Schema::create('salaries', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('employee_id');
            $table->double('monthly_deduction')->nullable()->default(0.00);
            $table->double('paid_leaves')->nullable()->default(0);
            $table->double('working_days');
            $table->integer('total_days')->nullable();
            $table->double('other_amount')->nullable()->default(0.00);
            $table->text('remarks')->nullable();
            $table->double('total_salary')->default(0.00);
            $table->decimal('fixed_salary', 8, 2)->nullable();
            $table->decimal('tds', 12, 2)->nullable();
            $table->decimal('basic_salary', 8, 2)->nullable();
            $table->decimal('pf_one', 12, 2)->nullable();
            $table->decimal('pf_two', 12, 2)->nullable();
            $table->double('statutory_fees')->nullable()->default(0.00);
            $table->decimal('cnps', 12, 2)->nullable();
            $table->decimal('esi_employee', 12, 2)->nullable();
            $table->decimal('esi_employer', 12, 2)->nullable();
            $table->decimal('bonus', 12, 2)->nullable();
            $table->decimal('gratuity', 12, 2)->nullable();
            $table->decimal('hra', 8, 2)->nullable();
            $table->decimal('special_allowance', 8, 2)->nullable();
            $table->decimal('cc_allowance', 8, 2)->nullable();
            $table->decimal('incentives', 8, 2)->nullable();
            $table->smallInteger('status')->default(0);
            $table->smallInteger('is_fully_paid')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->decimal('late_count', 8, 2)->default(0.00);
            $table->decimal('unsanction_leave', 8, 2)->default(0.00);
            $table->decimal('casual_leave', 8, 2)->default(0.00);
            $table->dateTime('salary_date')->nullable();
            $table->integer('paid_holidays')->nullable();
            $table->integer('sandwich_leave')->nullable();
            $table->double('leave_deduction')->nullable();
            $table->dateTime('paid_date')->nullable();
            $table->decimal('expense_amount', 12, 2)->nullable();
            $table->index('employee_id', 'salaries_employee_id_foreign');
        });

        Schema::create('salary_bifurcation_masters', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 191);
            $table->integer('employment_type');
            $table->decimal('tds_percentage', 5, 2)->nullable();
            $table->string('tds_section', 191)->nullable();
            $table->decimal('basic_percentage', 5, 2)->nullable();
            $table->integer('pf_type')->nullable();
            $table->smallInteger('is_esic_not_applicable')->default(0);
            $table->decimal('pf_percentage', 5, 2)->nullable();
            $table->decimal('cnps_percentage', 5, 2)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('salary_bifurcations', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('employee_id');
            $table->bigInteger('salary_bifurcation_master_id')->nullable();
            $table->decimal('ctc', 12, 2)->nullable();
            $table->decimal('fixed_salary', 8, 2);
            $table->decimal('gross_salary', 12, 2)->nullable();
            $table->decimal('basic_salary', 8, 2);
            $table->decimal('pf_one_percentage', 5, 2)->nullable();
            $table->decimal('pf_one', 12, 2)->nullable();
            $table->decimal('pf_two_percentage', 5, 2)->nullable();
            $table->decimal('pf_two', 12, 2)->nullable();
            $table->double('statutory_fees')->nullable()->default(0.00);
            $table->decimal('cnps', 12, 2)->nullable();
            $table->decimal('esi_employee', 12, 2)->nullable();
            $table->decimal('esi_employer', 12, 2)->nullable();
            $table->decimal('bonus', 12, 2)->nullable();
            $table->decimal('gratuity', 12, 2)->nullable();
            $table->decimal('hra', 8, 2);
            $table->decimal('special_allowance', 8, 2);
            $table->decimal('cc_allowance', 8, 2);
            $table->decimal('tds_percentage', 5, 2)->nullable();
            $table->date('valid_from');
            $table->date('valid_to')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('employee_id', 'salary_bifurcations_employee_id_foreign');
            $table->index('salary_bifurcation_master_id', 'salary_bifurcations_salary_bifurcation_master_id_foreign');
        });

        Schema::create('salary_payments', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('salary_id')->nullable();
            $table->bigInteger('bank_id')->nullable();
            $table->decimal('paid_amount', 10, 2)->nullable();
            $table->dateTime('payment_date');
            $table->text('remarks')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('bank_id', 'salary_payments_bank_id_foreign');
            $table->index('salary_id', 'salary_payments_salary_id_foreign');
        });

        Schema::create('scheduled_interviews', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('job_response_id');
            $table->bigInteger('employee_id');
            $table->smallInteger('interview_type')->nullable();
            $table->string('type', 191)->default('online');
            $table->date('date')->nullable();
            $table->time('time')->nullable();
            $table->smallInteger('can_fill_additional_input')->nullable();
            $table->text('link')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->smallInteger('status')->default(1);
            $table->text('remarks')->nullable();
            $table->smallInteger('count')->default(0);
            $table->string('round', 191)->nullable();
            $table->string('skill_interviews_status', 191)->nullable();
            $table->bigInteger('reason_id')->nullable();
            $table->index('employee_id', 'scheduled_interviews_employee_id_foreign');
            $table->index('job_response_id', 'scheduled_interviews_job_response_id_foreign');
            $table->index('reason_id', 'scheduled_interviews_reason_id_foreign');
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id', 191);
            $table->bigInteger('user_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->text('payload');
            $table->integer('last_activity');
            $table->primary('id');
            $table->index('last_activity', 'sessions_last_activity_index');
            $table->index('user_id', 'sessions_user_id_index');
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('key', 191);
            $table->text('value');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('skill_responses', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('job_response_id');
            $table->bigInteger('scheduled_interview_id')->nullable();
            $table->smallInteger('skill_level')->nullable();
            $table->smallInteger('communication_level')->nullable();
            $table->text('must_have_skills')->nullable();
            $table->text('good_to_have_skills')->nullable();
            $table->text('interpersonal_skills')->nullable();
            $table->json('projects')->nullable();
            $table->string('old_skill_level', 191)->nullable();
            $table->text('experience')->nullable();
            $table->string('salary_justification', 191)->nullable();
            $table->decimal('demanded_salary', 12, 2)->nullable();
            $table->text('remarks')->nullable();
            $table->string('attitude', 191)->nullable();
            $table->string('status', 191)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->bigInteger('eligible_designation')->nullable();
            $table->double('justified_salary')->nullable();
            $table->index('eligible_designation', 'skill_responses_eligible_designation_foreign');
            $table->index('job_response_id', 'skill_responses_job_response_id_foreign');
            $table->index('scheduled_interview_id', 'skill_responses_scheduled_interview_id_foreign');
        });

        Schema::create('skills', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('department', 191);
            $table->string('name', 191);
            $table->smallInteger('type')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->smallInteger('status')->default(1);
            $table->smallInteger('is_verified')->nullable();
            $table->string('image', 191)->nullable();
            $table->bigInteger('sub_department')->nullable();
            $table->index('sub_department', 'skills_sub_department_foreign');
        });

        Schema::create('staff_augmentation', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 191);
            $table->string('email', 191);
            $table->integer('country_code');
            $table->string('phone', 191);
            $table->string('linkedin', 191)->nullable();
            $table->bigInteger('department_id');
            $table->bigInteger('designation_id');
            $table->string('image', 191)->nullable();
            $table->text('industries');
            $table->text('profile_summary')->nullable();
            $table->integer('total_experience');
            $table->integer('relevant_experience');
            $table->text('address_line1')->nullable();
            $table->text('address_line2')->nullable();
            $table->text('address_line3')->nullable();
            $table->string('city', 191);
            $table->string('state', 191)->nullable();
            $table->string('country', 191);
            $table->string('staff_id', 191);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->text('interpersonal_skills')->nullable();
            $table->index('department_id', 'staff_augmentation_department_id_foreign');
            $table->index('designation_id', 'staff_augmentation_designation_id_foreign');
            $table->unique('staff_id', 'staff_augmentation_staff_id_unique');
        });

        Schema::create('staff_augmentation_projects', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('staff_id');
            $table->string('name', 191);
            $table->double('duration');
            $table->text('responsibility');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->string('role', 191)->nullable();
            $table->index('staff_id', 'staff_augmentation_projects_staff_id_foreign');
        });

        Schema::create('staff_augmentation_skill', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('staff_id');
            $table->bigInteger('skill_id');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('skill_id', 'staff_augmentation_skill_skill_id_foreign');
            $table->index('staff_id', 'staff_augmentation_skill_staff_id_foreign');
        });

        Schema::create('states', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('country_id');
            $table->string('name', 191)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('country_id', 'states_country_id_foreign');
        });

        Schema::create('sub_departments', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('department_id');
            $table->string('name', 191);
            $table->smallInteger('status')->default(1);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('department_id', 'sub_departments_department_id_foreign');
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('supplier_id', 191);
            $table->string('name', 191);
            $table->string('email', 191);
            $table->bigInteger('industry_id');
            $table->integer('pri_country_code');
            $table->string('pri_phone_number', 191);
            $table->integer('sec_country_code')->nullable();
            $table->string('sec_phone_number', 191)->nullable();
            $table->text('address')->nullable();
            $table->string('city', 191)->nullable();
            $table->string('state', 191)->nullable();
            $table->string('country', 191)->nullable();
            $table->string('zip_code', 191)->nullable();
            $table->string('gst_number', 191)->nullable();
            $table->smallInteger('status')->default(1);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->string('remarks', 191)->nullable();
            $table->smallInteger('type')->default(1);
            $table->index('industry_id', 'suppliers_industry_id_foreign');
        });

        Schema::create('task_employees', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('user_id');
            $table->bigInteger('task_id');
            $table->text('details');
            $table->date('deadline');
            $table->float('estimated_hours')->nullable();
            $table->smallInteger('status')->default(0);
            $table->dateTime('task_completion_date')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->dateTime('start_time')->nullable();
            $table->index('task_id', 'task_employees_task_id_foreign');
            $table->index('user_id', 'task_employees_user_id_foreign');
        });

        Schema::create('tasks', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('project_id');
            $table->bigInteger('created_by');
            $table->bigInteger('completed_by')->nullable();
            $table->bigInteger('priority');
            $table->string('name', 191);
            $table->text('description')->nullable();
            $table->dateTime('deadline');
            $table->float('estimated_hours')->nullable();
            $table->bigInteger('status');
            $table->dateTime('task_completion_date')->nullable();
            $table->bigInteger('type');
            $table->smallInteger('reopened_count')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->bigInteger('milestone_id')->nullable();
            $table->integer('recurring_time_value')->nullable();
            $table->string('recurring_time_type', 191)->nullable();
            $table->date('recurring_date')->nullable();
            $table->index('completed_by', 'tasks_completed_by_foreign');
            $table->index('created_by', 'tasks_created_by_foreign');
            $table->index('milestone_id', 'tasks_milestone_id_foreign');
            $table->index('priority', 'tasks_priority_foreign');
            $table->index('project_id', 'tasks_project_id_foreign');
            $table->index('status', 'tasks_status_foreign');
            $table->index('type', 'tasks_type_foreign');
        });

        Schema::create('ticket_categories', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('department_id');
            $table->string('name', 191);
            $table->smallInteger('status')->default(1);
            $table->integer('allowed_window')->default(0);
            $table->smallInteger('is_restricted')->default(0);
            $table->smallInteger('add_reporting_manager')->default(0);
            $table->text('display_notice')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->string('ticket_category_id', 191)->nullable();
            $table->string('permission', 191)->nullable();
            $table->string('emails', 191)->nullable();
            $table->bigInteger('user_id')->nullable();
            $table->index('department_id', 'ticket_categories_department_id_foreign');
            $table->unique('permission', 'ticket_categories_permission_unique');
            $table->unique('ticket_category_id', 'ticket_categories_ticket_category_id_unique');
            $table->index('user_id', 'ticket_categories_user_id_foreign');
        });

        Schema::create('ticket_participant_histories', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('ticket_id');
            $table->bigInteger('user_id')->nullable();
            $table->bigInteger('performed_by_user_id')->nullable();
            $table->string('action', 191);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('performed_by_user_id', 'ticket_participant_histories_performed_by_user_id_foreign');
            $table->index('ticket_id', 'ticket_participant_histories_ticket_id_foreign');
            $table->index('user_id', 'ticket_participant_histories_user_id_foreign');
        });

        Schema::create('ticket_replies', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('reply_by')->nullable();
            $table->bigInteger('ticket_id');
            $table->bigInteger('ticket_participant_history_id')->nullable();
            $table->smallInteger('is_requester_visible')->default(1);
            $table->text('message');
            $table->string('file', 191)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('reply_by', 'ticket_replies_reply_by_foreign');
            $table->index('ticket_id', 'ticket_replies_ticket_id_foreign');
            $table->index('ticket_participant_history_id', 'ticket_replies_ticket_participant_history_id_foreign');
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('ticket_id', 191);
            $table->string('ticket_slug', 191);
            $table->bigInteger('raised_by');
            $table->bigInteger('closed_by')->nullable();
            $table->bigInteger('department_id');
            $table->bigInteger('category_id');
            $table->date('event_date')->nullable();
            $table->string('subject', 191);
            $table->text('description');
            $table->string('file', 191)->nullable();
            $table->smallInteger('status')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->bigInteger('assigned_to')->nullable();
            $table->index('assigned_to', 'tickets_assigned_to_foreign');
            $table->index('category_id', 'tickets_category_id_foreign');
            $table->index('closed_by', 'tickets_closed_by_foreign');
            $table->index('department_id', 'tickets_department_id_foreign');
            $table->index('raised_by', 'tickets_raised_by_foreign');
            $table->unique('ticket_id', 'tickets_ticket_id_unique');
            $table->unique('ticket_slug', 'tickets_ticket_slug_unique');
        });

        Schema::create('timelog_action_remarks', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('timelog_id');
            $table->bigInteger('action_by')->nullable();
            $table->string('remarks', 191)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('action_by', 'approved_timelogs_approved_by_foreign');
            $table->index('timelog_id', 'approved_timelogs_timelog_id_foreign');
        });

        Schema::create('timelog_details', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('user_id');
            $table->string('total_duration', 191)->nullable();
            $table->timestamp('date')->useCurrent();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('user_id', 'timelog_details_user_id_foreign');
        });

        Schema::create('timelog_requests', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('user_id');
            $table->bigInteger('project_id');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('meeting_type', 191)->nullable();
            $table->text('memo');
            $table->text('remarks')->nullable();
            $table->smallInteger('status')->default(2);
            $table->date('date');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->bigInteger('work_status')->nullable();
            $table->bigInteger('task_id')->nullable();
            $table->bigInteger('sub_task_id')->nullable();
            $table->smallInteger('type')->nullable();
            $table->index('project_id', 'timelog_requests_project_id_foreign');
            $table->index('sub_task_id', 'timelog_requests_sub_task_id_foreign');
            $table->index('task_id', 'timelog_requests_task_id_foreign');
            $table->index('user_id', 'timelog_requests_user_id_foreign');
            $table->index('work_status', 'timelog_requests_work_status_foreign');
        });

        Schema::create('timelogs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('user_id');
            $table->bigInteger('project_id');
            $table->time('start_time');
            $table->time('end_time');
            $table->text('memo');
            $table->smallInteger('status')->nullable()->default(2);
            $table->date('date');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->string('meeting_type', 191)->nullable();
            $table->text('remarks')->nullable();
            $table->smallInteger('is_justified')->nullable();
            $table->bigInteger('work_status')->nullable();
            $table->bigInteger('task_id')->nullable();
            $table->bigInteger('sub_task_id')->nullable();
            $table->smallInteger('type')->nullable();
            $table->index('project_id', 'timelogs_project_id_foreign');
            $table->index('sub_task_id', 'timelogs_sub_task_id_foreign');
            $table->index('task_id', 'timelogs_task_id_foreign');
            $table->index('user_id', 'timelogs_user_id_foreign');
            $table->index('work_status', 'timelogs_work_status_foreign');
        });

        Schema::create('timezones', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('country_id');
            $table->string('timezone', 191)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index('country_id', 'timezones_country_id_foreign');
        });

        Schema::create('users', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 191);
            $table->string('email', 191)->nullable();
            $table->smallInteger('status')->default(1);
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password', 191);
            $table->string('remember_token', 100)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->text('config')->nullable();
            $table->unique('email', 'users_email_unique');
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->foreign('receiver_id', 'activity_logs_receiver_id_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('sender_id', 'activity_logs_sender_id_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('asset_repair_expenses', function (Blueprint $table) {
            $table->foreign('asset_id', 'asset_repair_expenses_asset_id_foreign')
                ->references('id')->on('assets')
                ->onUpdate('no action')->onDelete('no action');
            $table->foreign('user_id', 'asset_repair_expenses_user_id_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('no action');
        });

        Schema::table('asset_stocks', function (Blueprint $table) {
            $table->foreign('asset_type_id', 'asset_stocks_asset_type_id_foreign')
                ->references('id')->on('asset_types')
                ->onUpdate('no action')->onDelete('no action');
            $table->foreign('user_id', 'asset_stocks_user_id_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('no action');
        });

        Schema::table('asset_types', function (Blueprint $table) {
            $table->foreign('category_id', 'asset_types_category_id_foreign')
                ->references('id')->on('dropdowns')
                ->onUpdate('no action')->onDelete('no action');
        });

        Schema::table('assets', function (Blueprint $table) {
            $table->foreign('asset_stock_id', 'assets_asset_stock_id_foreign')
                ->references('id')->on('asset_stocks')
                ->onUpdate('no action')->onDelete('no action');
            $table->foreign('employee_id', 'assets_employee_id_foreign')
                ->references('id')->on('employees')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('assign_kpis', function (Blueprint $table) {
            $table->foreign('assigned_by', 'assign_kpis_assigned_by_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('user_id', 'assign_kpis_user_id_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('assigned_badges', function (Blueprint $table) {
            $table->foreign('badge_id', 'assigned_badges_badge_id_foreign')
                ->references('id')->on('badges')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('employee_id', 'assigned_badges_employee_id_foreign')
                ->references('id')->on('employees')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('attendace_logs', function (Blueprint $table) {
            $table->foreign('user_id', 'attendace_logs_user_id_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('attendance_log_remarks', function (Blueprint $table) {
            $table->foreign('attendance_log_id', 'attendance_log_remarks_attendance_log_id_foreign')
                ->references('id')->on('attendace_logs')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('given_by', 'attendance_log_remarks_given_by_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('no action');
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->foreign('user_id', 'attendances_user_id_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('career_histories', function (Blueprint $table) {
            $table->foreign('dropdown_id', 'career_histories_dropdown_id_foreign')
                ->references('id')->on('dropdowns')
                ->onUpdate('no action')->onDelete('no action');
            $table->foreign('employee_id', 'career_histories_employee_id_foreign')
                ->references('id')->on('employees')
                ->onUpdate('no action')->onDelete('no action');
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->foreign('company_id', 'clients_company_id_foreign')
                ->references('id')->on('companies')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('role_id', 'clients_role_id_foreign')
                ->references('id')->on('roles')
                ->onUpdate('no action')->onDelete('no action');
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->foreign('industry_id', 'companies_industry_id_foreign')
                ->references('id')->on('industry_types')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('countries', function (Blueprint $table) {
            $table->foreign('currency_id', 'countries_currency_id_foreign')
                ->references('id')->on('currencies')
                ->onUpdate('no action')->onDelete('no action');
        });

        Schema::table('designations', function (Blueprint $table) {
            $table->foreign('department_id', 'designations_department_id_foreign')
                ->references('id')->on('departments')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('order_id', 'designations_order_id_foreign')
                ->references('id')->on('dropdowns')
                ->onUpdate('no action')->onDelete('set null');
            $table->foreign('sub_department_id', 'designations_sub_department_id_foreign')
                ->references('id')->on('sub_departments')
                ->onUpdate('no action')->onDelete('set null');
        });

        Schema::table('employee_document_remarks', function (Blueprint $table) {
            $table->foreign('action_by', 'employee_document_remarks_action_by_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('set null');
            $table->foreign('employee_document_id', 'employee_document_remarks_employee_document_id_foreign')
                ->references('id')->on('employee_documents')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('employee_documents', function (Blueprint $table) {
            $table->foreign('employee_document_type_id', 'employee_documents_employee_document_type_id_foreign')
                ->references('id')->on('employee_document_types')
                ->onUpdate('no action')->onDelete('no action');
            $table->foreign('employee_id', 'employee_documents_employee_id_foreign')
                ->references('id')->on('employees')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('employee_kpi_reports', function (Blueprint $table) {
            $table->foreign('assigned_kpi_id', 'employee_kpi_reports_assigned_kpi_id_foreign')
                ->references('id')->on('assign_kpis')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('kpi_id', 'employee_kpi_reports_kpi_id_foreign')
                ->references('id')->on('kpis')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('user_id', 'employee_kpi_reports_user_id_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('employee_references', function (Blueprint $table) {
            $table->foreign('employee_id', 'employee_references_employee_id_foreign')
                ->references('id')->on('employees')
                ->onUpdate('no action')->onDelete('set null');
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->foreign('department_id', 'employees_department_id_foreign')
                ->references('id')->on('departments')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('designation_id', 'employees_designation_id_foreign')
                ->references('id')->on('designations')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('people_manager', 'employees_people_manager_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('no action');
            $table->foreign('pri_hq_id', 'employees_pri_hq_id_foreign')
                ->references('id')->on('headquarters')
                ->onUpdate('no action')->onDelete('set null');
            $table->foreign('reporting_manager_id', 'employees_reporting_manager_id_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('role_id', 'employees_role_id_foreign')
                ->references('id')->on('roles')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('sec_hq_id', 'employees_sec_hq_id_foreign')
                ->references('id')->on('headquarters')
                ->onUpdate('no action')->onDelete('set null');
            $table->foreign('sub_department_id', 'employees_sub_department_id_foreign')
                ->references('id')->on('sub_departments')
                ->onUpdate('no action')->onDelete('no action');
            $table->foreign('sub_manager_id', 'employees_sub_manager_id_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('user_id', 'employees_user_id_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('employees_without_emails', function (Blueprint $table) {
            $table->foreign('employee_id', 'employees_without_emails_employee_id_foreign')
                ->references('id')->on('employees')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('exchange_rates', function (Blueprint $table) {
            $table->foreign('currency_id', 'exchange_rates_currency_id_foreign')
                ->references('id')->on('currencies')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('expense_types', function (Blueprint $table) {
            $table->foreign('category_id', 'expense_types_category_id_foreign')
                ->references('id')->on('expense_categories')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->foreign('authorised_by', 'expenses_authorised_by_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('employee_user_id', 'expenses_employee_user_id_foreign')
                ->references('user_id')->on('employees')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('project_id', 'expenses_project_id_foreign')
                ->references('id')->on('projects')
                ->onUpdate('no action')->onDelete('no action');
            $table->foreign('supplier_id', 'expenses_supplier_id_foreign')
                ->references('id')->on('suppliers')
                ->onUpdate('no action')->onDelete('no action');
            $table->foreign('type_id', 'expenses_type_id_foreign')
                ->references('id')->on('expense_types')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('flags', function (Blueprint $table) {
            $table->foreign('assigned_by', 'flags_assigned_by_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('flag_id', 'flags_flag_id_foreign')
                ->references('id')->on('dropdowns')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('mission_id', 'flags_mission_id_foreign')
                ->references('id')->on('missions')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('project_id', 'flags_project_id_foreign')
                ->references('id')->on('projects')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('reason_id', 'flags_reason_id_foreign')
                ->references('id')->on('dropdowns')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('user_id', 'flags_user_id_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('fraud_activities', function (Blueprint $table) {
            $table->foreign('user_id', 'fraud_activities_user_id_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('no action');
        });

        Schema::table('headquarter_key_persons', function (Blueprint $table) {
            $table->foreign('hq_id', 'headquarter_key_persons_hq_id_foreign')
                ->references('id')->on('headquarters')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('hr_responses', function (Blueprint $table) {
            $table->foreign('job_change_reason_id', 'hr_responses_job_change_reason_id_foreign')
                ->references('id')->on('dropdowns')
                ->onUpdate('no action')->onDelete('set null');
            $table->foreign('job_response_id', 'hr_responses_job_response_id_foreign')
                ->references('id')->on('responses')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('lead_status_id', 'hr_responses_lead_status_id_foreign')
                ->references('id')->on('dropdowns')
                ->onUpdate('no action')->onDelete('set null');
            $table->foreign('refer_by', 'hr_responses_refer_by_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('job_approval_logs', function (Blueprint $table) {
            $table->foreign('job_id', 'job_approval_logs_job_id_foreign')
                ->references('id')->on('jobs')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('user_id', 'job_approval_logs_user_id_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('set null');
        });

        Schema::table('job_vacancies', function (Blueprint $table) {
            $table->foreign('job_engagement_type_id', 'job_vacancies_job_engagement_type_id_foreign')
                ->references('id')->on('dropdowns')
                ->onUpdate('no action')->onDelete('set null');
            $table->foreign('job_id', 'job_vacancies_job_id_foreign')
                ->references('id')->on('jobs')
                ->onUpdate('no action')->onDelete('no action');
        });

        Schema::table('job_vacancy_responses', function (Blueprint $table) {
            $table->foreign('response_id', 'job_vacancy_responses_response_id_foreign')
                ->references('id')->on('responses')
                ->onUpdate('no action')->onDelete('no action');
            $table->foreign('vacancy_id', 'job_vacancy_responses_vacancy_id_foreign')
                ->references('id')->on('job_vacancies')
                ->onUpdate('no action')->onDelete('no action');
        });

        Schema::table('jobs', function (Blueprint $table) {
            $table->foreign('department_id', 'jobs_department_id_foreign')
                ->references('id')->on('departments')
                ->onUpdate('no action')->onDelete('set null');
            $table->foreign('designation_id', 'jobs_designation_id_foreign')
                ->references('id')->on('designations')
                ->onUpdate('no action')->onDelete('set null');
            $table->foreign('sub_department_id', 'jobs_sub_department_id_foreign')
                ->references('id')->on('sub_departments')
                ->onUpdate('no action')->onDelete('set null');
        });

        Schema::table('knowledge_bases', function (Blueprint $table) {
            $table->foreign('approved_by', 'knowledge_bases_approved_by_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('category_id', 'knowledge_bases_category_id_foreign')
                ->references('id')->on('skills')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('created_by', 'knowledge_bases_created_by_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('department_id', 'knowledge_bases_department_id_foreign')
                ->references('id')->on('departments')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('updated_by', 'knowledge_bases_updated_by_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('kpis', function (Blueprint $table) {
            $table->foreign('department_id', 'kpis_department_id_foreign')
                ->references('id')->on('departments')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('role_id', 'kpis_role_id_foreign')
                ->references('id')->on('roles')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('sub_department_id', 'kpis_sub_department_id_foreign')
                ->references('id')->on('sub_departments')
                ->onUpdate('no action')->onDelete('no action');
        });

        Schema::table('leave_approvals', function (Blueprint $table) {
            $table->foreign('leave_id', 'leave_approvals_leave_id_foreign')
                ->references('id')->on('leaves')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('manager_id', 'leave_approvals_manager_id_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('leave_logs', function (Blueprint $table) {
            $table->foreign('assigner_id', 'leave_logs_assigner_id_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('employee_id', 'leave_logs_employee_id_foreign')
                ->references('id')->on('employees')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('leave_type_id', 'leave_logs_leave_type_id_foreign')
                ->references('id')->on('leave_types')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('leave_quotas', function (Blueprint $table) {
            $table->foreign('employee_id', 'leave_quotas_employee_id_foreign')
                ->references('id')->on('employees')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('leave_type_id', 'leave_quotas_leave_type_id_foreign')
                ->references('id')->on('leave_types')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('leave_remarks', function (Blueprint $table) {
            $table->foreign('given_by', 'leave_remarks_given_by_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('set null');
            $table->foreign('leave_id', 'leave_remarks_leave_id_foreign')
                ->references('id')->on('leaves')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('leaves', function (Blueprint $table) {
            $table->foreign('assigned_to', 'leaves_assigned_to_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('set null');
            $table->foreign('employee_id', 'leaves_employee_id_foreign')
                ->references('id')->on('employees')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('leave_type_id', 'leaves_leave_type_id_foreign')
                ->references('id')->on('leave_types')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('milestones', function (Blueprint $table) {
            $table->foreign('created_by', 'milestones_created_by_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('project_id', 'milestones_project_id_foreign')
                ->references('id')->on('projects')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('mission_employees', function (Blueprint $table) {
            $table->foreign('mission_id', 'mission_employees_mission_id_foreign')
                ->references('id')->on('missions')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('user_id', 'mission_employees_user_id_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('missions', function (Blueprint $table) {
            $table->foreign('leader_id', 'missions_leader_id_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('mission_type_id', 'missions_mission_type_id_foreign')
                ->references('id')->on('dropdowns')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('project_id', 'missions_project_id_foreign')
                ->references('id')->on('projects')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('model_has_permissions', function (Blueprint $table) {
            $table->foreign('permission_id', 'model_has_permissions_permission_id_foreign')
                ->references('id')->on('permissions')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('model_has_roles', function (Blueprint $table) {
            $table->foreign('role_id', 'model_has_roles_role_id_foreign')
                ->references('id')->on('roles')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('notice_consents', function (Blueprint $table) {
            $table->foreign('notice_id', 'notice_consents_notice_id_foreign')
                ->references('id')->on('notices')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('user_id', 'notice_consents_user_id_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('observer_logs', function (Blueprint $table) {
            $table->foreign('user_id', 'observer_logs_user_id_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('p_o_a_items', function (Blueprint $table) {
            $table->foreign('poa_id', 'p_o_a_items_poa_id_foreign')
                ->references('id')->on('p_o_a_s')
                ->onUpdate('no action')->onDelete('no action');
            $table->foreign('sub_task_id', 'p_o_a_items_sub_task_id_foreign')
                ->references('id')->on('task_employees')
                ->onUpdate('no action')->onDelete('no action');
        });

        Schema::table('p_o_a_s', function (Blueprint $table) {
            $table->foreign('project_id', 'p_o_a_s_project_id_foreign')
                ->references('id')->on('projects')
                ->onUpdate('no action')->onDelete('no action');
            $table->foreign('user_id', 'p_o_a_s_user_id_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('no action');
        });

        Schema::table('project_employees', function (Blueprint $table) {
            $table->foreign('employee_id', 'project_employees_employee_id_foreign')
                ->references('id')->on('employees')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('project_id', 'project_employees_project_id_foreign')
                ->references('id')->on('projects')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('project_expenses', function (Blueprint $table) {
            $table->foreign('project_id', 'project_expenses_project_id_foreign')
                ->references('id')->on('projects')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('type_id', 'project_expenses_type_id_foreign')
                ->references('id')->on('dropdowns')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('project_managers', function (Blueprint $table) {
            $table->foreign('manager_id', 'project_managers_manager_id_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('project_id', 'project_managers_project_id_foreign')
                ->references('id')->on('projects')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('project_reports', function (Blueprint $table) {
            $table->foreign('approved_by', 'project_reports_approved_by_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('no action');
            $table->foreign('generated_by', 'project_reports_generated_by_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('project_id', 'project_reports_project_id_foreign')
                ->references('id')->on('projects')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->foreign('company_id', 'projects_company_id_foreign')
                ->references('id')->on('companies')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('lead', 'projects_lead_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('owner_id', 'projects_owner_id_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('referrals', function (Blueprint $table) {
            $table->foreign('referral_by', 'referrals_referral_by_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('responses', function (Blueprint $table) {
            $table->foreign('department_id', 'responses_department_id_foreign')
                ->references('id')->on('departments')
                ->onUpdate('no action')->onDelete('set null');
            $table->foreign('designation_id', 'responses_designation_id_foreign')
                ->references('id')->on('designations')
                ->onUpdate('no action')->onDelete('set null');
            $table->foreign('job_vacancy_id', 'responses_job_vacancy_id_foreign')
                ->references('id')->on('job_vacancies')
                ->onUpdate('no action')->onDelete('set null');
            $table->foreign('portal_name_id', 'responses_portal_name_id_foreign')
                ->references('id')->on('dropdowns')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('source_id', 'responses_source_id_foreign')
                ->references('id')->on('dropdowns')
                ->onUpdate('no action')->onDelete('set null');
            $table->foreign('special_remarks_id', 'responses_special_remarks_id_foreign')
                ->references('id')->on('dropdowns')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('status_id', 'responses_status_id_foreign')
                ->references('id')->on('dropdowns')
                ->onUpdate('no action')->onDelete('set null');
            $table->foreign('sub_department_id', 'responses_sub_department_id_foreign')
                ->references('id')->on('sub_departments')
                ->onUpdate('no action')->onDelete('set null');
        });

        Schema::table('role_has_permissions', function (Blueprint $table) {
            $table->foreign('permission_id', 'role_has_permissions_permission_id_foreign')
                ->references('id')->on('permissions')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('role_id', 'role_has_permissions_role_id_foreign')
                ->references('id')->on('roles')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('salaries', function (Blueprint $table) {
            $table->foreign('employee_id', 'salaries_employee_id_foreign')
                ->references('id')->on('employees')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('salary_bifurcations', function (Blueprint $table) {
            $table->foreign('employee_id', 'salary_bifurcations_employee_id_foreign')
                ->references('id')->on('employees')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('salary_bifurcation_master_id', 'salary_bifurcations_salary_bifurcation_master_id_foreign')
                ->references('id')->on('salary_bifurcation_masters')
                ->onUpdate('no action')->onDelete('set null');
        });

        Schema::table('salary_payments', function (Blueprint $table) {
            $table->foreign('bank_id', 'salary_payments_bank_id_foreign')
                ->references('id')->on('dropdowns')
                ->onUpdate('no action')->onDelete('no action');
            $table->foreign('salary_id', 'salary_payments_salary_id_foreign')
                ->references('id')->on('salaries')
                ->onUpdate('no action')->onDelete('no action');
        });

        Schema::table('scheduled_interviews', function (Blueprint $table) {
            $table->foreign('employee_id', 'scheduled_interviews_employee_id_foreign')
                ->references('id')->on('employees')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('job_response_id', 'scheduled_interviews_job_response_id_foreign')
                ->references('id')->on('responses')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('reason_id', 'scheduled_interviews_reason_id_foreign')
                ->references('id')->on('dropdowns')
                ->onUpdate('no action')->onDelete('no action');
        });

        Schema::table('skill_responses', function (Blueprint $table) {
            $table->foreign('eligible_designation', 'skill_responses_eligible_designation_foreign')
                ->references('id')->on('designations')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('job_response_id', 'skill_responses_job_response_id_foreign')
                ->references('id')->on('responses')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('scheduled_interview_id', 'skill_responses_scheduled_interview_id_foreign')
                ->references('id')->on('scheduled_interviews')
                ->onUpdate('no action')->onDelete('set null');
        });

        Schema::table('skills', function (Blueprint $table) {
            $table->foreign('sub_department', 'skills_sub_department_foreign')
                ->references('id')->on('sub_departments')
                ->onUpdate('no action')->onDelete('no action');
        });

        Schema::table('staff_augmentation', function (Blueprint $table) {
            $table->foreign('department_id', 'staff_augmentation_department_id_foreign')
                ->references('id')->on('departments')
                ->onUpdate('no action')->onDelete('no action');
            $table->foreign('designation_id', 'staff_augmentation_designation_id_foreign')
                ->references('id')->on('designations')
                ->onUpdate('no action')->onDelete('no action');
        });

        Schema::table('staff_augmentation_projects', function (Blueprint $table) {
            $table->foreign('staff_id', 'staff_augmentation_projects_staff_id_foreign')
                ->references('id')->on('staff_augmentation')
                ->onUpdate('no action')->onDelete('no action');
        });

        Schema::table('staff_augmentation_skill', function (Blueprint $table) {
            $table->foreign('skill_id', 'staff_augmentation_skill_skill_id_foreign')
                ->references('id')->on('skills')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('staff_id', 'staff_augmentation_skill_staff_id_foreign')
                ->references('id')->on('staff_augmentation')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('states', function (Blueprint $table) {
            $table->foreign('country_id', 'states_country_id_foreign')
                ->references('id')->on('countries')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('sub_departments', function (Blueprint $table) {
            $table->foreign('department_id', 'sub_departments_department_id_foreign')
                ->references('id')->on('departments')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('suppliers', function (Blueprint $table) {
            $table->foreign('industry_id', 'suppliers_industry_id_foreign')
                ->references('id')->on('industry_types')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('task_employees', function (Blueprint $table) {
            $table->foreign('task_id', 'task_employees_task_id_foreign')
                ->references('id')->on('tasks')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('user_id', 'task_employees_user_id_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->foreign('completed_by', 'tasks_completed_by_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('created_by', 'tasks_created_by_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('milestone_id', 'tasks_milestone_id_foreign')
                ->references('id')->on('milestones')
                ->onUpdate('no action')->onDelete('no action');
            $table->foreign('priority', 'tasks_priority_foreign')
                ->references('id')->on('dropdowns')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('project_id', 'tasks_project_id_foreign')
                ->references('id')->on('projects')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('status', 'tasks_status_foreign')
                ->references('id')->on('dropdowns')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('type', 'tasks_type_foreign')
                ->references('id')->on('dropdowns')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('ticket_categories', function (Blueprint $table) {
            $table->foreign('department_id', 'ticket_categories_department_id_foreign')
                ->references('id')->on('departments')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('user_id', 'ticket_categories_user_id_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('set null');
        });

        Schema::table('ticket_participant_histories', function (Blueprint $table) {
            $table->foreign('performed_by_user_id', 'ticket_participant_histories_performed_by_user_id_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('set null');
            $table->foreign('ticket_id', 'ticket_participant_histories_ticket_id_foreign')
                ->references('id')->on('tickets')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('user_id', 'ticket_participant_histories_user_id_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('set null');
        });

        Schema::table('ticket_replies', function (Blueprint $table) {
            $table->foreign('reply_by', 'ticket_replies_reply_by_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('ticket_id', 'ticket_replies_ticket_id_foreign')
                ->references('id')->on('tickets')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('ticket_participant_history_id', 'ticket_replies_ticket_participant_history_id_foreign')
                ->references('id')->on('ticket_participant_histories')
                ->onUpdate('no action')->onDelete('set null');
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->foreign('assigned_to', 'tickets_assigned_to_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('no action');
            $table->foreign('category_id', 'tickets_category_id_foreign')
                ->references('id')->on('ticket_categories')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('closed_by', 'tickets_closed_by_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('department_id', 'tickets_department_id_foreign')
                ->references('id')->on('departments')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('raised_by', 'tickets_raised_by_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('timelog_action_remarks', function (Blueprint $table) {
            $table->foreign('action_by', 'approved_timelogs_approved_by_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('set null');
            $table->foreign('timelog_id', 'approved_timelogs_timelog_id_foreign')
                ->references('id')->on('timelogs')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('timelog_details', function (Blueprint $table) {
            $table->foreign('user_id', 'timelog_details_user_id_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('timelog_requests', function (Blueprint $table) {
            $table->foreign('project_id', 'timelog_requests_project_id_foreign')
                ->references('id')->on('projects')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('sub_task_id', 'timelog_requests_sub_task_id_foreign')
                ->references('id')->on('task_employees')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('task_id', 'timelog_requests_task_id_foreign')
                ->references('id')->on('tasks')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('user_id', 'timelog_requests_user_id_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('work_status', 'timelog_requests_work_status_foreign')
                ->references('id')->on('dropdowns')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('timelogs', function (Blueprint $table) {
            $table->foreign('project_id', 'timelogs_project_id_foreign')
                ->references('id')->on('projects')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('sub_task_id', 'timelogs_sub_task_id_foreign')
                ->references('id')->on('task_employees')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('task_id', 'timelogs_task_id_foreign')
                ->references('id')->on('tasks')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('user_id', 'timelogs_user_id_foreign')
                ->references('id')->on('users')
                ->onUpdate('no action')->onDelete('cascade');
            $table->foreign('work_status', 'timelogs_work_status_foreign')
                ->references('id')->on('dropdowns')
                ->onUpdate('no action')->onDelete('cascade');
        });

        Schema::table('timezones', function (Blueprint $table) {
            $table->foreign('country_id', 'timezones_country_id_foreign')
                ->references('id')->on('countries')
                ->onUpdate('no action')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('timezones', function (Blueprint $table) {
            $table->dropForeign('timezones_country_id_foreign');
        });

        Schema::table('timelogs', function (Blueprint $table) {
            $table->dropForeign('timelogs_project_id_foreign');
            $table->dropForeign('timelogs_sub_task_id_foreign');
            $table->dropForeign('timelogs_task_id_foreign');
            $table->dropForeign('timelogs_user_id_foreign');
            $table->dropForeign('timelogs_work_status_foreign');
        });

        Schema::table('timelog_requests', function (Blueprint $table) {
            $table->dropForeign('timelog_requests_project_id_foreign');
            $table->dropForeign('timelog_requests_sub_task_id_foreign');
            $table->dropForeign('timelog_requests_task_id_foreign');
            $table->dropForeign('timelog_requests_user_id_foreign');
            $table->dropForeign('timelog_requests_work_status_foreign');
        });

        Schema::table('timelog_details', function (Blueprint $table) {
            $table->dropForeign('timelog_details_user_id_foreign');
        });

        Schema::table('timelog_action_remarks', function (Blueprint $table) {
            $table->dropForeign('approved_timelogs_approved_by_foreign');
            $table->dropForeign('approved_timelogs_timelog_id_foreign');
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->dropForeign('tickets_assigned_to_foreign');
            $table->dropForeign('tickets_category_id_foreign');
            $table->dropForeign('tickets_closed_by_foreign');
            $table->dropForeign('tickets_department_id_foreign');
            $table->dropForeign('tickets_raised_by_foreign');
        });

        Schema::table('ticket_replies', function (Blueprint $table) {
            $table->dropForeign('ticket_replies_reply_by_foreign');
            $table->dropForeign('ticket_replies_ticket_id_foreign');
            $table->dropForeign('ticket_replies_ticket_participant_history_id_foreign');
        });

        Schema::table('ticket_participant_histories', function (Blueprint $table) {
            $table->dropForeign('ticket_participant_histories_performed_by_user_id_foreign');
            $table->dropForeign('ticket_participant_histories_ticket_id_foreign');
            $table->dropForeign('ticket_participant_histories_user_id_foreign');
        });

        Schema::table('ticket_categories', function (Blueprint $table) {
            $table->dropForeign('ticket_categories_department_id_foreign');
            $table->dropForeign('ticket_categories_user_id_foreign');
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropForeign('tasks_completed_by_foreign');
            $table->dropForeign('tasks_created_by_foreign');
            $table->dropForeign('tasks_milestone_id_foreign');
            $table->dropForeign('tasks_priority_foreign');
            $table->dropForeign('tasks_project_id_foreign');
            $table->dropForeign('tasks_status_foreign');
            $table->dropForeign('tasks_type_foreign');
        });

        Schema::table('task_employees', function (Blueprint $table) {
            $table->dropForeign('task_employees_task_id_foreign');
            $table->dropForeign('task_employees_user_id_foreign');
        });

        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropForeign('suppliers_industry_id_foreign');
        });

        Schema::table('sub_departments', function (Blueprint $table) {
            $table->dropForeign('sub_departments_department_id_foreign');
        });

        Schema::table('states', function (Blueprint $table) {
            $table->dropForeign('states_country_id_foreign');
        });

        Schema::table('staff_augmentation_skill', function (Blueprint $table) {
            $table->dropForeign('staff_augmentation_skill_skill_id_foreign');
            $table->dropForeign('staff_augmentation_skill_staff_id_foreign');
        });

        Schema::table('staff_augmentation_projects', function (Blueprint $table) {
            $table->dropForeign('staff_augmentation_projects_staff_id_foreign');
        });

        Schema::table('staff_augmentation', function (Blueprint $table) {
            $table->dropForeign('staff_augmentation_department_id_foreign');
            $table->dropForeign('staff_augmentation_designation_id_foreign');
        });

        Schema::table('skills', function (Blueprint $table) {
            $table->dropForeign('skills_sub_department_foreign');
        });

        Schema::table('skill_responses', function (Blueprint $table) {
            $table->dropForeign('skill_responses_eligible_designation_foreign');
            $table->dropForeign('skill_responses_job_response_id_foreign');
            $table->dropForeign('skill_responses_scheduled_interview_id_foreign');
        });

        Schema::table('scheduled_interviews', function (Blueprint $table) {
            $table->dropForeign('scheduled_interviews_employee_id_foreign');
            $table->dropForeign('scheduled_interviews_job_response_id_foreign');
            $table->dropForeign('scheduled_interviews_reason_id_foreign');
        });

        Schema::table('salary_payments', function (Blueprint $table) {
            $table->dropForeign('salary_payments_bank_id_foreign');
            $table->dropForeign('salary_payments_salary_id_foreign');
        });

        Schema::table('salary_bifurcations', function (Blueprint $table) {
            $table->dropForeign('salary_bifurcations_employee_id_foreign');
            $table->dropForeign('salary_bifurcations_salary_bifurcation_master_id_foreign');
        });

        Schema::table('salaries', function (Blueprint $table) {
            $table->dropForeign('salaries_employee_id_foreign');
        });

        Schema::table('role_has_permissions', function (Blueprint $table) {
            $table->dropForeign('role_has_permissions_permission_id_foreign');
            $table->dropForeign('role_has_permissions_role_id_foreign');
        });

        Schema::table('responses', function (Blueprint $table) {
            $table->dropForeign('responses_department_id_foreign');
            $table->dropForeign('responses_designation_id_foreign');
            $table->dropForeign('responses_job_vacancy_id_foreign');
            $table->dropForeign('responses_portal_name_id_foreign');
            $table->dropForeign('responses_source_id_foreign');
            $table->dropForeign('responses_special_remarks_id_foreign');
            $table->dropForeign('responses_status_id_foreign');
            $table->dropForeign('responses_sub_department_id_foreign');
        });

        Schema::table('referrals', function (Blueprint $table) {
            $table->dropForeign('referrals_referral_by_foreign');
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->dropForeign('projects_company_id_foreign');
            $table->dropForeign('projects_lead_foreign');
            $table->dropForeign('projects_owner_id_foreign');
        });

        Schema::table('project_reports', function (Blueprint $table) {
            $table->dropForeign('project_reports_approved_by_foreign');
            $table->dropForeign('project_reports_generated_by_foreign');
            $table->dropForeign('project_reports_project_id_foreign');
        });

        Schema::table('project_managers', function (Blueprint $table) {
            $table->dropForeign('project_managers_manager_id_foreign');
            $table->dropForeign('project_managers_project_id_foreign');
        });

        Schema::table('project_expenses', function (Blueprint $table) {
            $table->dropForeign('project_expenses_project_id_foreign');
            $table->dropForeign('project_expenses_type_id_foreign');
        });

        Schema::table('project_employees', function (Blueprint $table) {
            $table->dropForeign('project_employees_employee_id_foreign');
            $table->dropForeign('project_employees_project_id_foreign');
        });

        Schema::table('p_o_a_s', function (Blueprint $table) {
            $table->dropForeign('p_o_a_s_project_id_foreign');
            $table->dropForeign('p_o_a_s_user_id_foreign');
        });

        Schema::table('p_o_a_items', function (Blueprint $table) {
            $table->dropForeign('p_o_a_items_poa_id_foreign');
            $table->dropForeign('p_o_a_items_sub_task_id_foreign');
        });

        Schema::table('observer_logs', function (Blueprint $table) {
            $table->dropForeign('observer_logs_user_id_foreign');
        });

        Schema::table('notice_consents', function (Blueprint $table) {
            $table->dropForeign('notice_consents_notice_id_foreign');
            $table->dropForeign('notice_consents_user_id_foreign');
        });

        Schema::table('model_has_roles', function (Blueprint $table) {
            $table->dropForeign('model_has_roles_role_id_foreign');
        });

        Schema::table('model_has_permissions', function (Blueprint $table) {
            $table->dropForeign('model_has_permissions_permission_id_foreign');
        });

        Schema::table('missions', function (Blueprint $table) {
            $table->dropForeign('missions_leader_id_foreign');
            $table->dropForeign('missions_mission_type_id_foreign');
            $table->dropForeign('missions_project_id_foreign');
        });

        Schema::table('mission_employees', function (Blueprint $table) {
            $table->dropForeign('mission_employees_mission_id_foreign');
            $table->dropForeign('mission_employees_user_id_foreign');
        });

        Schema::table('milestones', function (Blueprint $table) {
            $table->dropForeign('milestones_created_by_foreign');
            $table->dropForeign('milestones_project_id_foreign');
        });

        Schema::table('leaves', function (Blueprint $table) {
            $table->dropForeign('leaves_assigned_to_foreign');
            $table->dropForeign('leaves_employee_id_foreign');
            $table->dropForeign('leaves_leave_type_id_foreign');
        });

        Schema::table('leave_remarks', function (Blueprint $table) {
            $table->dropForeign('leave_remarks_given_by_foreign');
            $table->dropForeign('leave_remarks_leave_id_foreign');
        });

        Schema::table('leave_quotas', function (Blueprint $table) {
            $table->dropForeign('leave_quotas_employee_id_foreign');
            $table->dropForeign('leave_quotas_leave_type_id_foreign');
        });

        Schema::table('leave_logs', function (Blueprint $table) {
            $table->dropForeign('leave_logs_assigner_id_foreign');
            $table->dropForeign('leave_logs_employee_id_foreign');
            $table->dropForeign('leave_logs_leave_type_id_foreign');
        });

        Schema::table('leave_approvals', function (Blueprint $table) {
            $table->dropForeign('leave_approvals_leave_id_foreign');
            $table->dropForeign('leave_approvals_manager_id_foreign');
        });

        Schema::table('kpis', function (Blueprint $table) {
            $table->dropForeign('kpis_department_id_foreign');
            $table->dropForeign('kpis_role_id_foreign');
            $table->dropForeign('kpis_sub_department_id_foreign');
        });

        Schema::table('knowledge_bases', function (Blueprint $table) {
            $table->dropForeign('knowledge_bases_approved_by_foreign');
            $table->dropForeign('knowledge_bases_category_id_foreign');
            $table->dropForeign('knowledge_bases_created_by_foreign');
            $table->dropForeign('knowledge_bases_department_id_foreign');
            $table->dropForeign('knowledge_bases_updated_by_foreign');
        });

        Schema::table('jobs', function (Blueprint $table) {
            $table->dropForeign('jobs_department_id_foreign');
            $table->dropForeign('jobs_designation_id_foreign');
            $table->dropForeign('jobs_sub_department_id_foreign');
        });

        Schema::table('job_vacancy_responses', function (Blueprint $table) {
            $table->dropForeign('job_vacancy_responses_response_id_foreign');
            $table->dropForeign('job_vacancy_responses_vacancy_id_foreign');
        });

        Schema::table('job_vacancies', function (Blueprint $table) {
            $table->dropForeign('job_vacancies_job_engagement_type_id_foreign');
            $table->dropForeign('job_vacancies_job_id_foreign');
        });

        Schema::table('job_approval_logs', function (Blueprint $table) {
            $table->dropForeign('job_approval_logs_job_id_foreign');
            $table->dropForeign('job_approval_logs_user_id_foreign');
        });

        Schema::table('hr_responses', function (Blueprint $table) {
            $table->dropForeign('hr_responses_job_change_reason_id_foreign');
            $table->dropForeign('hr_responses_job_response_id_foreign');
            $table->dropForeign('hr_responses_lead_status_id_foreign');
            $table->dropForeign('hr_responses_refer_by_foreign');
        });

        Schema::table('headquarter_key_persons', function (Blueprint $table) {
            $table->dropForeign('headquarter_key_persons_hq_id_foreign');
        });

        Schema::table('fraud_activities', function (Blueprint $table) {
            $table->dropForeign('fraud_activities_user_id_foreign');
        });

        Schema::table('flags', function (Blueprint $table) {
            $table->dropForeign('flags_assigned_by_foreign');
            $table->dropForeign('flags_flag_id_foreign');
            $table->dropForeign('flags_mission_id_foreign');
            $table->dropForeign('flags_project_id_foreign');
            $table->dropForeign('flags_reason_id_foreign');
            $table->dropForeign('flags_user_id_foreign');
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->dropForeign('expenses_authorised_by_foreign');
            $table->dropForeign('expenses_employee_user_id_foreign');
            $table->dropForeign('expenses_project_id_foreign');
            $table->dropForeign('expenses_supplier_id_foreign');
            $table->dropForeign('expenses_type_id_foreign');
        });

        Schema::table('expense_types', function (Blueprint $table) {
            $table->dropForeign('expense_types_category_id_foreign');
        });

        Schema::table('exchange_rates', function (Blueprint $table) {
            $table->dropForeign('exchange_rates_currency_id_foreign');
        });

        Schema::table('employees_without_emails', function (Blueprint $table) {
            $table->dropForeign('employees_without_emails_employee_id_foreign');
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->dropForeign('employees_department_id_foreign');
            $table->dropForeign('employees_designation_id_foreign');
            $table->dropForeign('employees_people_manager_foreign');
            $table->dropForeign('employees_pri_hq_id_foreign');
            $table->dropForeign('employees_reporting_manager_id_foreign');
            $table->dropForeign('employees_role_id_foreign');
            $table->dropForeign('employees_sec_hq_id_foreign');
            $table->dropForeign('employees_sub_department_id_foreign');
            $table->dropForeign('employees_sub_manager_id_foreign');
            $table->dropForeign('employees_user_id_foreign');
        });

        Schema::table('employee_references', function (Blueprint $table) {
            $table->dropForeign('employee_references_employee_id_foreign');
        });

        Schema::table('employee_kpi_reports', function (Blueprint $table) {
            $table->dropForeign('employee_kpi_reports_assigned_kpi_id_foreign');
            $table->dropForeign('employee_kpi_reports_kpi_id_foreign');
            $table->dropForeign('employee_kpi_reports_user_id_foreign');
        });

        Schema::table('employee_documents', function (Blueprint $table) {
            $table->dropForeign('employee_documents_employee_document_type_id_foreign');
            $table->dropForeign('employee_documents_employee_id_foreign');
        });

        Schema::table('employee_document_remarks', function (Blueprint $table) {
            $table->dropForeign('employee_document_remarks_action_by_foreign');
            $table->dropForeign('employee_document_remarks_employee_document_id_foreign');
        });

        Schema::table('designations', function (Blueprint $table) {
            $table->dropForeign('designations_department_id_foreign');
            $table->dropForeign('designations_order_id_foreign');
            $table->dropForeign('designations_sub_department_id_foreign');
        });

        Schema::table('countries', function (Blueprint $table) {
            $table->dropForeign('countries_currency_id_foreign');
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->dropForeign('companies_industry_id_foreign');
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->dropForeign('clients_company_id_foreign');
            $table->dropForeign('clients_role_id_foreign');
        });

        Schema::table('career_histories', function (Blueprint $table) {
            $table->dropForeign('career_histories_dropdown_id_foreign');
            $table->dropForeign('career_histories_employee_id_foreign');
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->dropForeign('attendances_user_id_foreign');
        });

        Schema::table('attendance_log_remarks', function (Blueprint $table) {
            $table->dropForeign('attendance_log_remarks_attendance_log_id_foreign');
            $table->dropForeign('attendance_log_remarks_given_by_foreign');
        });

        Schema::table('attendace_logs', function (Blueprint $table) {
            $table->dropForeign('attendace_logs_user_id_foreign');
        });

        Schema::table('assigned_badges', function (Blueprint $table) {
            $table->dropForeign('assigned_badges_badge_id_foreign');
            $table->dropForeign('assigned_badges_employee_id_foreign');
        });

        Schema::table('assign_kpis', function (Blueprint $table) {
            $table->dropForeign('assign_kpis_assigned_by_foreign');
            $table->dropForeign('assign_kpis_user_id_foreign');
        });

        Schema::table('assets', function (Blueprint $table) {
            $table->dropForeign('assets_asset_stock_id_foreign');
            $table->dropForeign('assets_employee_id_foreign');
        });

        Schema::table('asset_types', function (Blueprint $table) {
            $table->dropForeign('asset_types_category_id_foreign');
        });

        Schema::table('asset_stocks', function (Blueprint $table) {
            $table->dropForeign('asset_stocks_asset_type_id_foreign');
            $table->dropForeign('asset_stocks_user_id_foreign');
        });

        Schema::table('asset_repair_expenses', function (Blueprint $table) {
            $table->dropForeign('asset_repair_expenses_asset_id_foreign');
            $table->dropForeign('asset_repair_expenses_user_id_foreign');
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropForeign('activity_logs_receiver_id_foreign');
            $table->dropForeign('activity_logs_sender_id_foreign');
        });

        Schema::dropIfExists('users');
        Schema::dropIfExists('timezones');
        Schema::dropIfExists('timelogs');
        Schema::dropIfExists('timelog_requests');
        Schema::dropIfExists('timelog_details');
        Schema::dropIfExists('timelog_action_remarks');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('ticket_replies');
        Schema::dropIfExists('ticket_participant_histories');
        Schema::dropIfExists('ticket_categories');
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('task_employees');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('sub_departments');
        Schema::dropIfExists('states');
        Schema::dropIfExists('staff_augmentation_skill');
        Schema::dropIfExists('staff_augmentation_projects');
        Schema::dropIfExists('staff_augmentation');
        Schema::dropIfExists('skills');
        Schema::dropIfExists('skill_responses');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('scheduled_interviews');
        Schema::dropIfExists('salary_payments');
        Schema::dropIfExists('salary_bifurcations');
        Schema::dropIfExists('salary_bifurcation_masters');
        Schema::dropIfExists('salaries');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('role_has_permissions');
        Schema::dropIfExists('responses');
        Schema::dropIfExists('referrals');
        Schema::dropIfExists('queues');
        Schema::dropIfExists('projects');
        Schema::dropIfExists('project_reports');
        Schema::dropIfExists('project_managers');
        Schema::dropIfExists('project_expenses');
        Schema::dropIfExists('project_employees');
        Schema::dropIfExists('personal_access_tokens');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('p_o_a_s');
        Schema::dropIfExists('p_o_a_items');
        Schema::dropIfExists('observer_logs');
        Schema::dropIfExists('notices');
        Schema::dropIfExists('notice_consents');
        Schema::dropIfExists('model_has_roles');
        Schema::dropIfExists('model_has_permissions');
        Schema::dropIfExists('missions');
        Schema::dropIfExists('mission_employees');
        Schema::dropIfExists('milestones');
        Schema::dropIfExists('leaves');
        Schema::dropIfExists('leave_types');
        Schema::dropIfExists('leave_remarks');
        Schema::dropIfExists('leave_quotas');
        Schema::dropIfExists('leave_logs');
        Schema::dropIfExists('leave_approvals');
        Schema::dropIfExists('kpis');
        Schema::dropIfExists('knowledge_bases');
        Schema::dropIfExists('jobs');
        Schema::dropIfExists('job_vacancy_responses');
        Schema::dropIfExists('job_vacancies');
        Schema::dropIfExists('job_approval_logs');
        Schema::dropIfExists('interpersonal_skills');
        Schema::dropIfExists('industry_types');
        Schema::dropIfExists('hr_responses');
        Schema::dropIfExists('holidays');
        Schema::dropIfExists('headquarters');
        Schema::dropIfExists('headquarter_key_persons');
        Schema::dropIfExists('fraud_activities');
        Schema::dropIfExists('flags');
        Schema::dropIfExists('failed_jobs');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('expense_types');
        Schema::dropIfExists('expense_categories');
        Schema::dropIfExists('exchange_rates');
        Schema::dropIfExists('employees_without_emails');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('employee_references');
        Schema::dropIfExists('employee_kpi_reports');
        Schema::dropIfExists('employee_documents');
        Schema::dropIfExists('employee_document_types');
        Schema::dropIfExists('employee_document_remarks');
        Schema::dropIfExists('dropdowns');
        Schema::dropIfExists('designations');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('currency_rates');
        Schema::dropIfExists('currencies');
        Schema::dropIfExists('countries');
        Schema::dropIfExists('companies');
        Schema::dropIfExists('cms');
        Schema::dropIfExists('clients');
        Schema::dropIfExists('career_histories');
        Schema::dropIfExists('badges');
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('attendance_log_remarks');
        Schema::dropIfExists('attendace_logs');
        Schema::dropIfExists('assigned_badges');
        Schema::dropIfExists('assign_kpis');
        Schema::dropIfExists('assets');
        Schema::dropIfExists('asset_types');
        Schema::dropIfExists('asset_stocks');
        Schema::dropIfExists('asset_repair_expenses');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('activity_log');
    }
};
