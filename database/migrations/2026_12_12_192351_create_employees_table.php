<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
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
            $table->date('dob')->nullable();
            $table->string('gender', 191)->nullable();
            $table->string('image', 191)->nullable();
            $table->string('pan', 191)->nullable();
            $table->string('gst', 191)->nullable();

            $table->jsonb('contact_details')->comment('Primary and optional secondary phone with personal email');
            $table->jsonb('address')->default('{}')->comment('Address lines, city, state, country and postal code');
            $table->jsonb('emergency_contact_details')->default('{"contacts":[]}')->comment('Blood group and up to five emergency contacts');
            $table->string('email_address', 191)->nullable();
            $table->boolean('mailbox_pending')->default(false)->comment('Work mailbox provisioning is pending');

            $table->bigInteger('role_id')->nullable();
            $table->enum('status', array_map(strval(...), range(0, 13)))->default('1')->comment('EmployeeStatus covers entry, access, probation and separation stages');
            $table->foreignId('department_id')->index()->constrained('departments')->restrictOnDelete();
            $table->foreignId('sub_department_id')->index()->constrained('sub_departments')->restrictOnDelete();
            $table->foreignId('designation_id')->index()->constrained('designations')->restrictOnDelete();
            $table->foreignId('pri_hq_id')->nullable()->index()->constrained('headquarters')->restrictOnDelete();
            $table->foreignId('sec_hq_id')->nullable()->index()->constrained('headquarters')->restrictOnDelete();
            $table->foreignId('people_manager_id')->nullable()->index()->constrained('users')->restrictOnDelete();
            $table->foreignId('sub_manager_id')->nullable()->index()->constrained('users')->restrictOnDelete();
            $table->foreignId('reporting_manager_id')->nullable()->index()->constrained('users')->restrictOnDelete();
            $table->smallInteger('is_wfh')->default(0);

            $table->date('joining_date');
            $table->boolean('is_probation')->default(false)->comment('Whether probation terms were assigned');
            $table->smallInteger('probation_period')->nullable()->comment('Probation period in working days');
            $table->date('appointment_date')->nullable();
            $table->date('resignation_date')->nullable();
            $table->date('resignation_acceptance_date')->nullable();
            $table->smallInteger('notice_period_duration')->nullable();
            $table->date('deboarding_date')->nullable();
            $table->date('fnf_date')->nullable();
            $table->smallInteger('opted_for_buyout')->nullable();
            $table->decimal('buyout_amount', 10, 2)->nullable();

            $table->decimal('ctc', 12, 2)->nullable()->comment('Annual cost to company');
            $table->string('uan_number', 12)->nullable()->comment('Stored as text to retain leading zeroes');
            $table->string('esic_number', 17)->nullable()->comment('Stored as text to retain leading zeroes');
            $table->jsonb('bank_details')->default('{}')->comment('Bank identifiers stored as text to retain leading zeroes');

            $table->jsonb('document_details')->default('{}')->comment('Upload link expiry, closure flag and received document labels');
            $table->jsonb('references')->default('[]')->comment('Ordered reference objects with numeric IDs, contact details and nullable verification results');
            $table->timestamps();
            $table->softDeletes();

            // Shared modules will add foreign keys for the remaining relationship IDs.
            $table->unique('user_id', 'employees_user_id_unique');
            $table->index('role_id');
        });

        self::createDetailValidators();
        self::constrainDetails();
        self::constrainContacts();
    }

    public static function constrainDetails(?array $only = null): void
    {
        // PostgreSQL CHECK constraints enforce JSON object shape and reject unknown keys.
        $groups = [
            'address' => ['address_line_one', 'address_line_two', 'address_line_three', 'city', 'state', 'country', 'zip_code'],
            'bank_details' => ['bank_name', 'branch_name', 'account_number', 'ifsc_code', 'upi_id'],
            'document_details' => ['doc_link_expiry_date', 'is_doc_link_expired', 'received_documents'],
        ];
        foreach ($groups as $column => $keys) {
            if ($only !== null && ! in_array($column, $only, true)) {
                continue;
            }
            $allowed = implode(', ', array_map(fn ($key) => "'".$key."'", $keys));
            $checks = ["jsonb_typeof($column) = 'object'", "$column - ARRAY[$allowed] = '{}'::jsonb"];
            foreach ($keys as $key) {
                $value = "$column->'$key'";
                $type = match ($key) {
                    'is_doc_link_expired' => 'boolean',
                    'received_documents' => 'array',
                    default => 'string',
                };
                $checks[] = "($value IS NULL OR jsonb_typeof($value) IN ('null', '$type'))";
            }
            if ($column === 'address') {
                $checks[] = "(address = '{}'::jsonb OR (char_length(btrim(address->>'address_line_one')) BETWEEN 1 AND 5000) IS TRUE)";
                foreach (array_slice($keys, 1) as $key) {
                    $max = str_starts_with($key, 'address_line_') ? 5000 : 191;
                    $checks[] = "(address->>'$key' IS NULL OR char_length(address->>'$key') <= $max)";
                }
            }
            if ($column === 'document_details') {
                $checks[] = "(document_details->>'doc_link_expiry_date' IS NULL OR employees_valid_detail_date(document_details->>'doc_link_expiry_date') IS TRUE)";
                $checks[] = "(document_details->>'received_documents' IS NULL OR employees_valid_document_labels(document_details->'received_documents') IS TRUE)";
            }
            DB::statement("ALTER TABLE employees ADD CONSTRAINT employees_{$column}_shape CHECK (".implode(' AND ', $checks).')');
        }
    }

    public static function createDetailValidators(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE FUNCTION employees_valid_detail_date(value text) RETURNS boolean
            LANGUAGE plpgsql IMMUTABLE STRICT AS $$
            BEGIN
                IF value !~ '^[0-9]{4}-[0-9]{2}-[0-9]{2}$' THEN
                    RETURN false;
                END IF;
                RETURN to_char(value::date, 'YYYY-MM-DD') = value;
            EXCEPTION WHEN datetime_field_overflow OR invalid_datetime_format THEN
                RETURN false;
            END
            $$;

            CREATE FUNCTION employees_valid_document_labels(labels jsonb) RETURNS boolean
            LANGUAGE sql IMMUTABLE STRICT AS $$
                SELECT CASE WHEN jsonb_typeof(labels) = 'array' THEN
                    jsonb_array_length(labels) <= 50
                    AND NOT EXISTS (
                        SELECT 1 FROM jsonb_array_elements(labels) AS entry(label)
                        WHERE jsonb_typeof(label) <> 'string'
                            OR char_length(btrim(label #>> '{}')) NOT BETWEEN 1 AND 191
                    )
                ELSE false END
            $$;
        SQL);
    }

    public static function constrainContacts(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE FUNCTION employees_valid_phone(phone jsonb, minimum_digits integer) RETURNS boolean
            LANGUAGE sql IMMUTABLE STRICT AS $$
                SELECT CASE WHEN jsonb_typeof(phone) = 'object' THEN
                    phone - ARRAY['country_code', 'mobile_number'] = '{}'::jsonb
                    AND phone ?& ARRAY['country_code', 'mobile_number']
                    AND jsonb_typeof(phone->'country_code') = 'number'
                    AND phone->>'country_code' ~ '^[1-9][0-9]{0,4}$'
                    AND jsonb_typeof(phone->'mobile_number') = 'string'
                    AND phone->>'mobile_number' ~ ('^[0-9]{' || minimum_digits || ',20}$')
                ELSE false END
            $$;

            ALTER TABLE employees ADD CONSTRAINT employees_contact_details_shape CHECK (
                CASE WHEN jsonb_typeof(contact_details) = 'object' THEN
                    contact_details - ARRAY['primary_phone', 'secondary_phone', 'personal_email'] = '{}'::jsonb
                    AND employees_valid_phone(contact_details->'primary_phone', 10) IS TRUE
                    AND (contact_details->>'secondary_phone' IS NULL
                        OR employees_valid_phone(contact_details->'secondary_phone', 5) IS TRUE)
                    AND (contact_details->>'personal_email' IS NULL OR (
                        jsonb_typeof(contact_details->'personal_email') = 'string'
                        AND char_length(contact_details->>'personal_email') <= 191
                        AND contact_details->>'personal_email' ~ '^[^[:space:]@]+@[^[:space:]@]+$'
                    ))
                ELSE false END
            );

            CREATE FUNCTION employees_valid_emergency_contacts(contacts jsonb) RETURNS boolean
            LANGUAGE sql IMMUTABLE STRICT AS $$
                SELECT CASE WHEN jsonb_typeof(contacts) = 'array' THEN
                    jsonb_array_length(contacts) <= 5
                    AND NOT EXISTS (
                        SELECT 1 FROM jsonb_array_elements(contacts) AS entry(contact)
                        WHERE CASE WHEN jsonb_typeof(contact) = 'object' THEN (
                            contact - ARRAY['name', 'country_code', 'phone_number', 'relation'] = '{}'::jsonb
                            AND contact ?& ARRAY['name', 'country_code', 'phone_number', 'relation']
                            AND jsonb_typeof(contact->'name') = 'string'
                            AND char_length(btrim(contact->>'name')) BETWEEN 1 AND 191
                            AND jsonb_typeof(contact->'country_code') = 'string'
                            AND contact->>'country_code' ~ '^[0-9]{1,5}$'
                            AND jsonb_typeof(contact->'phone_number') = 'string'
                            AND contact->>'phone_number' ~ '^[0-9]{10,20}$'
                            AND jsonb_typeof(contact->'relation') = 'string'
                            AND char_length(btrim(contact->>'relation')) BETWEEN 1 AND 191
                        ) IS NOT TRUE ELSE true END
                    )
                ELSE false END
            $$;

            ALTER TABLE employees ADD CONSTRAINT employees_emergency_contact_details_shape CHECK (
                CASE WHEN jsonb_typeof(emergency_contact_details) = 'object' THEN
                    emergency_contact_details - ARRAY['blood_group', 'contacts'] = '{}'::jsonb
                    AND employees_valid_emergency_contacts(emergency_contact_details->'contacts') IS TRUE
                    AND (emergency_contact_details->>'blood_group' IS NULL OR (
                        jsonb_typeof(emergency_contact_details->'blood_group') = 'string'
                        AND char_length(btrim(emergency_contact_details->>'blood_group')) BETWEEN 1 AND 191
                    ))
                ELSE false END
            );
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
        DB::statement('DROP FUNCTION IF EXISTS employees_valid_detail_date(text)');
        DB::statement('DROP FUNCTION IF EXISTS employees_valid_document_labels(jsonb)');
        DB::statement('DROP FUNCTION IF EXISTS employees_valid_phone(jsonb, integer)');
        DB::statement('DROP FUNCTION IF EXISTS employees_valid_emergency_contacts(jsonb)');
    }
};
