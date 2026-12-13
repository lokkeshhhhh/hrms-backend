<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('failed_jobs')) {
            Schema::create('failed_jobs', function (Blueprint $table) {
                $table->id();
                $table->string('uuid')->unique();
                $table->text('connection');
                $table->text('queue');
                $table->longText('payload');
                $table->longText('exception');
                $table->timestamp('failed_at')->useCurrent();
            });
        }
        DB::unprepared(<<<'SQL'
            ALTER TABLE employees ADD CONSTRAINT employees_lifecycle_review_objects CHECK (
                jsonb_typeof(onboarding_review) = 'object' AND jsonb_typeof(probation_review) = 'object'
                AND jsonb_typeof(offboarding_review) = 'object'
            ) NOT VALID;
            ALTER TABLE employees ADD CONSTRAINT employees_account_setup_pair CHECK (
                (account_setup_token_hash IS NULL) = (account_setup_expires_at IS NULL)
            ) NOT VALID;
            ALTER TABLE storage_migrations ADD CONSTRAINT storage_migration_status_check
                CHECK (status IN ('queued','running','blocked','completed','cancelled'));
            ALTER TABLE storage_migration_items ADD CONSTRAINT storage_item_status_check
                CHECK (status IN ('pending','copying','transferred') AND size_bytes >= 0);
            ALTER TABLE workflows ADD CONSTRAINT workflow_draft_shape CHECK (
                jsonb_typeof(draft) = 'object' AND jsonb_typeof(draft->'steps') = 'array'
                AND jsonb_array_length(draft->'steps') BETWEEN 1 AND 30
            );
            ALTER TABLE workflow_versions ADD CONSTRAINT workflow_definition_shape CHECK (
                jsonb_typeof(definition) = 'object' AND jsonb_typeof(definition->'steps') = 'array'
                AND jsonb_array_length(definition->'steps') BETWEEN 1 AND 30
            );
            ALTER TABLE workflow_instances ADD CONSTRAINT workflow_instance_status_check
                CHECK (status IN ('queued','waiting','failed','completed','rejected','cancelled'));
            ALTER TABLE workflow_step_instances ADD CONSTRAINT workflow_step_status_check
                CHECK (status IN ('pending','waiting','failed','completed','skipped','rejected','cancelled') AND attempts >= 0);

            CREATE FUNCTION hrms_workflow_readiness_changed() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE employee bigint;
            BEGIN
                IF TG_TABLE_NAME = 'employee_documents' THEN
                    SELECT employee_id INTO employee FROM employee_document_requests WHERE id = NEW.employee_document_request_id;
                ELSE
                    employee := NEW.id;
                END IF;
                PERFORM hrms_workflow_event(employee, 'readiness_changed');
                RETURN NEW;
            END
            $$;

            CREATE TRIGGER employee_profile_workflow_readiness
                AFTER UPDATE OF joining_date, employment_type, department_id, sub_department_id, designation_id,
                    primary_hq_id, reporting_manager_id, people_manager_id, appointment_date, ctc,
                    onboarding_review, contact_details, "references" ON employees
                FOR EACH ROW WHEN (NEW.status = '2') EXECUTE FUNCTION hrms_workflow_readiness_changed();

            CREATE TRIGGER employee_document_receipt_workflow_readiness
                AFTER UPDATE OF physically_received_at ON employee_documents
                FOR EACH ROW WHEN (OLD.physically_received_at IS DISTINCT FROM NEW.physically_received_at)
                EXECUTE FUNCTION hrms_workflow_readiness_changed();
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP TRIGGER employee_profile_workflow_readiness ON employees;
            DROP TRIGGER employee_document_receipt_workflow_readiness ON employee_documents;
            DROP FUNCTION hrms_workflow_readiness_changed();
            ALTER TABLE employees DROP CONSTRAINT employees_lifecycle_review_objects, DROP CONSTRAINT employees_account_setup_pair;
            ALTER TABLE storage_migrations DROP CONSTRAINT storage_migration_status_check;
            ALTER TABLE storage_migration_items DROP CONSTRAINT storage_item_status_check;
            ALTER TABLE workflows DROP CONSTRAINT workflow_draft_shape;
            ALTER TABLE workflow_versions DROP CONSTRAINT workflow_definition_shape;
            ALTER TABLE workflow_instances DROP CONSTRAINT workflow_instance_status_check;
            ALTER TABLE workflow_step_instances DROP CONSTRAINT workflow_step_status_check;
            SQL);
    }
};
