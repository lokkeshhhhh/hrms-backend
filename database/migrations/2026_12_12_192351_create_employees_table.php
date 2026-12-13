<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Expression;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(new Expression('gen_random_uuid()'));
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('employee_code', 191)->nullable()->unique()->comment('Issued employee identifier retained after soft deletion');

            $table->string('fname', 191);
            $table->string('mname', 191)->nullable();
            $table->string('lname', 191);
            $table->date('dob')->nullable();
            $table->string('gender', 191)->nullable();
            $table->string('blood_group', 5)->nullable();
            $table->smallInteger('marital_status')->nullable()->comment('Employee marital status');
            $table->string('nationality', 100)->nullable();
            $table->string('profile_image', 191)->nullable();
            $table->string('pan_number', 10)->nullable();
            $table->string('gst_number', 15)->nullable();

            $table->jsonb('contact_details')->comment('Primary and optional secondary phone with personal email');
            $table->jsonb('address')->default('{"address_line_1":"","address_line_2":null,"address_line_3":null,"area":null,"city":"","state":"","country":"","postal_code":""}')->comment('Structured postal address with a text postal code');
            $table->jsonb('emergency_contact_details')->default('{"contacts":[]}')->comment('Up to five emergency contacts');
            $table->string('work_email', 191)->nullable();
            $table->boolean('mailbox_pending')->default(false)->comment('Work mailbox provisioning is pending');

            $table->bigInteger('role_id')->nullable();
            $table->enum('status', array_map(strval(...), range(0, 13)))->default('1')->comment('EmployeeStatus covers entry, access, probation and separation stages');
            $table->foreignId('department_id')->index()->constrained('departments')->restrictOnDelete();
            $table->foreignId('sub_department_id')->index()->constrained('sub_departments')->restrictOnDelete();
            $table->foreignId('designation_id')->index()->constrained('designations')->restrictOnDelete();
            $table->foreignId('primary_hq_id')->nullable()->index()->constrained('headquarters')->restrictOnDelete();
            $table->foreignId('secondary_hq_id')->nullable()->index()->constrained('headquarters')->restrictOnDelete();
            $table->foreignId('people_manager_id')->nullable()->index()->constrained('users')->restrictOnDelete();
            $table->foreignId('sub_manager_id')->nullable()->index()->constrained('users')->restrictOnDelete();
            $table->foreignId('reporting_manager_id')->nullable()->index()->constrained('users')->restrictOnDelete();
            $table->boolean('is_wfh')->default(false);

            $table->smallInteger('employment_type')->default(1)->comment('1 full-time, 2 contract, 3 professional, 4 stipend');
            $table->date('joining_date');
            $table->boolean('is_probation')->default(false)->comment('Whether probation terms were assigned');
            $table->smallInteger('probation_period_days')->nullable()->comment('Configured probation duration in days');
            $table->date('probation_end_date')->nullable();
            $table->date('confirmation_date')->nullable()->comment('Date probation was confirmed');
            $table->date('appointment_date')->nullable();
            $table->date('last_working_date')->nullable();
            $table->smallInteger('separation_type')->nullable()->comment('0 termination, 1 resignation');
            $table->text('separation_reason')->nullable();
            $table->date('resignation_date')->nullable();
            $table->date('resignation_acceptance_date')->nullable();
            $table->smallInteger('notice_period_days')->nullable();
            $table->date('deboarding_date')->nullable();
            $table->date('fnf_date')->nullable();
            $table->boolean('opted_for_buyout')->nullable();
            $table->decimal('buyout_amount', 12, 2)->nullable();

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
        self::constrainLifecycle();
        self::constrainReferences();
        self::constrainOrganization();
    }

    public static function constrainDetails(?array $only = null): void
    {
        // PostgreSQL CHECK constraints enforce JSON object shape and reject unknown keys.
        $groups = [
            'bank_details' => ['bank_name', 'branch_name', 'account_number', 'ifsc_code', 'upi_id', 'account_holder_name'],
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
            CREATE FUNCTION employees_valid_phone_parts(code jsonb, number jsonb) RETURNS boolean
            LANGUAGE sql IMMUTABLE STRICT AS $$
                SELECT jsonb_typeof(code) = 'string'
                    AND jsonb_typeof(number) = 'string'
                    AND code #>> '{}' ~ '^\+[1-9][0-9]{0,2}$'
                    AND number #>> '{}' ~ '^[0-9]+$'
                    AND char_length(code #>> '{}') + char_length(number #>> '{}') <= 16
            $$;

            CREATE FUNCTION employees_valid_phone(phone jsonb) RETURNS boolean
            LANGUAGE sql IMMUTABLE STRICT AS $$
                SELECT CASE WHEN jsonb_typeof(phone) = 'object' THEN
                    phone - ARRAY['country_code', 'phone_number'] = '{}'::jsonb
                    AND employees_valid_phone_parts(phone->'country_code', phone->'phone_number') IS TRUE
                ELSE false END
            $$;

            ALTER TABLE employees ADD CONSTRAINT employees_contact_details_shape CHECK (
                CASE WHEN jsonb_typeof(contact_details) = 'object' THEN
                    contact_details - ARRAY['primary_phone', 'secondary_phone', 'personal_email'] = '{}'::jsonb
                    AND contact_details ?& ARRAY['primary_phone', 'secondary_phone', 'personal_email']
                    AND employees_valid_phone(contact_details->'primary_phone') IS TRUE
                    AND (contact_details->>'secondary_phone' IS NULL
                        OR employees_valid_phone(contact_details->'secondary_phone') IS TRUE)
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
                            AND employees_valid_phone_parts(contact->'country_code', contact->'phone_number') IS TRUE
                            AND jsonb_typeof(contact->'name') = 'string'
                            AND char_length(btrim(contact->>'name')) BETWEEN 1 AND 191
                            AND jsonb_typeof(contact->'relation') = 'string'
                            AND char_length(btrim(contact->>'relation')) BETWEEN 1 AND 191
                        ) IS NOT TRUE ELSE true END
                    )
                ELSE false END
            $$;

            ALTER TABLE employees ADD CONSTRAINT employees_emergency_contact_details_shape CHECK (
                CASE WHEN jsonb_typeof(emergency_contact_details) = 'object' THEN
                    emergency_contact_details - 'contacts' = '{}'::jsonb
                    AND employees_valid_emergency_contacts(emergency_contact_details->'contacts') IS TRUE
                ELSE false END
            );
        SQL);
    }

    public static function constrainReferences(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE FUNCTION employees_valid_references(items jsonb) RETURNS boolean
            LANGUAGE sql IMMUTABLE STRICT AS $$
                SELECT CASE WHEN jsonb_typeof(items) = 'array' THEN NOT EXISTS (
                    SELECT 1 FROM jsonb_array_elements(items) AS entry(item)
                    WHERE (jsonb_typeof(item) = 'object'
                        AND jsonb_typeof(item->'id') = 'string'
                        AND item->>'id' ~ '^[0-9a-f]{8}-([0-9a-f]{4}-){3}[0-9a-f]{12}$'
                        AND (item->>'is_verified' IS NULL OR
                            (jsonb_typeof(item->'is_verified') = 'number' AND item->>'is_verified' IN ('0', '1')))
                    ) IS NOT TRUE
                ) ELSE false END
            $$;

            ALTER TABLE employees ADD CONSTRAINT employees_references_shape
                CHECK (employees_valid_references("references") IS TRUE);
            CREATE INDEX employees_references_gin ON employees USING gin ("references" jsonb_path_ops);
        SQL);
    }

    public static function constrainLifecycle(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE employees
                ADD CONSTRAINT employees_address_shape CHECK (hrms_valid_postal_address(address) IS TRUE),
                ADD CONSTRAINT employees_amounts_check CHECK (
                    ctc >= 0 AND ctc <> 'NaN'::numeric AND buyout_amount >= 0 AND buyout_amount <> 'NaN'::numeric
                ),
                ADD CONSTRAINT employees_durations_check CHECK (probation_period_days >= 0 AND notice_period_days >= 0),
                ADD CONSTRAINT employees_lifecycle_dates_check CHECK (
                    probation_end_date >= joining_date AND last_working_date >= joining_date
                    AND resignation_acceptance_date >= resignation_date
                ),
                ADD CONSTRAINT employees_distinct_headquarters_check CHECK (primary_hq_id <> secondary_hq_id),
                ADD CONSTRAINT employees_employment_type_check CHECK (employment_type IN (1, 2, 3, 4)),
                ADD CONSTRAINT employees_separation_type_check CHECK (separation_type IN (0, 1)),
                ADD CONSTRAINT employees_marital_status_check CHECK (marital_status IN (1, 2, 3, 4, 5, 6));
        SQL);
    }

    public static function constrainOrganization(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->foreign(['sub_department_id', 'department_id'], 'employees_team_department_foreign')
                ->references(['id', 'department_id'])->on('sub_departments')->restrictOnDelete();
            $table->foreign(['designation_id', 'department_id'], 'employees_title_department_foreign')
                ->references(['id', 'department_id'])->on('designations')->restrictOnDelete();
        });

        // A department-level designation can be used by any of that department's teams.
        DB::unprepared(<<<'SQL'
            CREATE FUNCTION employees_check_designation_team() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE
                designation_team bigint;
            BEGIN
                SELECT sub_department_id INTO designation_team FROM designations
                WHERE id = NEW.designation_id FOR SHARE;
                IF designation_team IS NOT NULL AND designation_team <> NEW.sub_department_id THEN
                    RAISE check_violation USING MESSAGE = 'The employee must belong to the designation team.',
                        CONSTRAINT = 'employees_designation_team_check';
                END IF;
                RETURN NEW;
            END
            $$;

            CREATE FUNCTION designations_check_employee_teams() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                IF NEW.sub_department_id IS NOT NULL AND EXISTS (
                    SELECT 1 FROM employees WHERE designation_id = NEW.id AND sub_department_id <> NEW.sub_department_id
                ) THEN
                    RAISE check_violation USING MESSAGE = 'The designation is assigned to employees in a different team.',
                        CONSTRAINT = 'employees_designation_team_check';
                END IF;
                RETURN NEW;
            END
            $$;

            CREATE TRIGGER employees_designation_team_check
                BEFORE INSERT OR UPDATE OF designation_id, sub_department_id ON employees
                FOR EACH ROW EXECUTE FUNCTION employees_check_designation_team();

            CREATE TRIGGER designations_employee_teams_check
                BEFORE UPDATE OF sub_department_id ON designations
                FOR EACH ROW WHEN (OLD.sub_department_id IS DISTINCT FROM NEW.sub_department_id)
                EXECUTE FUNCTION designations_check_employee_teams();
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS designations_employee_teams_check ON designations');
        Schema::dropIfExists('employees');
        DB::statement('DROP FUNCTION IF EXISTS designations_check_employee_teams()');
        DB::statement('DROP FUNCTION IF EXISTS employees_check_designation_team()');
        DB::statement('DROP FUNCTION IF EXISTS employees_valid_references(jsonb)');
        DB::statement('DROP FUNCTION IF EXISTS employees_valid_detail_date(text)');
        DB::statement('DROP FUNCTION IF EXISTS employees_valid_document_labels(jsonb)');
        DB::statement('DROP FUNCTION IF EXISTS employees_valid_phone(jsonb)');
        DB::statement('DROP FUNCTION IF EXISTS employees_valid_emergency_contacts(jsonb)');
        DB::statement('DROP FUNCTION IF EXISTS employees_valid_phone_parts(jsonb, jsonb)');
    }
};
