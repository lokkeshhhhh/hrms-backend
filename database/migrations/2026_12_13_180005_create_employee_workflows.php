<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflows', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->string('name', 150);
            $table->boolean('enabled')->default(false);
            $table->jsonb('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
            $table->softDeletesTz();
        });
        Schema::create('workflow_versions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->foreignId('workflow_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->string('trigger', 48);
            $table->jsonb('definition');
            $table->foreignId('published_by')->constrained('users')->restrictOnDelete();
            $table->timestampTz('created_at');
            $table->unique(['workflow_id', 'version']);
            $table->index(['trigger', 'workflow_id']);
        });
        Schema::table('workflows', function (Blueprint $table) {
            $table->foreignId('published_version_id')->nullable()->constrained('workflow_versions')->restrictOnDelete();
        });
        Schema::create('workflow_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->uuid('root');
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('trigger', 48);
            $table->string('idempotency_key')->nullable()->unique();
            $table->timestampTz('created_at');
            $table->timestampTz('delivered_at')->nullable();
            $table->index(['employee_id', 'trigger', 'id']);
        });
        DB::statement('CREATE INDEX workflow_events_pending ON workflow_events (id) WHERE delivered_at IS NULL');

        Schema::create('workflow_instances', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->foreignId('workflow_id')->constrained()->restrictOnDelete();
            $table->foreignId('workflow_version_id')->constrained()->restrictOnDelete();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('workflow_event_id')->constrained()->restrictOnDelete();
            $table->uuid('root');
            $table->string('status', 16);
            $table->timestampTz('next_run_at')->nullable();
            $table->timestampTz('finished_at')->nullable();
            $table->timestampsTz();
            $table->unique(['workflow_id', 'root', 'employee_id']);
            $table->index(['status', 'next_run_at']);
        });
        Schema::create('workflow_step_instances', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->foreignId('workflow_instance_id')->constrained()->restrictOnDelete();
            $table->string('step_key', 40);
            $table->string('status', 16);
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestampTz('started_at')->nullable();
            $table->timestampTz('finished_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason', 500)->nullable();
            $table->timestampsTz();
            $table->unique(['workflow_instance_id', 'step_key']);
        });

        DB::unprepared(<<<'SQL'
            CREATE FUNCTION workflow_version_immutable() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                RAISE EXCEPTION 'Published workflow versions are immutable';
            END
            $$;
            CREATE TRIGGER workflow_versions_immutable BEFORE UPDATE OR DELETE ON workflow_versions
            FOR EACH ROW EXECUTE FUNCTION workflow_version_immutable();

            CREATE FUNCTION hrms_workflow_event(employee bigint, event_name text, event_key text DEFAULT NULL)
            RETURNS void LANGUAGE plpgsql AS $$
            DECLARE event_uuid uuid := gen_random_uuid();
            BEGIN
                INSERT INTO workflow_events (uuid, root, employee_id, trigger, idempotency_key, created_at)
                VALUES (event_uuid, coalesce(nullif(current_setting('hrms.workflow_root', true), '')::uuid, event_uuid),
                    employee, event_name, event_key, clock_timestamp())
                ON CONFLICT (idempotency_key) DO NOTHING;
            END
            $$;

            CREATE FUNCTION hrms_employee_workflow_events() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                IF TG_OP = 'INSERT' THEN
                    PERFORM hrms_workflow_event(NEW.id, 'employee_created');
                    IF NEW.status = '2' THEN
                        PERFORM hrms_workflow_event(NEW.id, 'onboarding_started');
                    END IF;
                    RETURN NEW;
                END IF;
                IF NEW.user_id IS NOT NULL AND OLD.user_id IS NULL THEN
                    PERFORM hrms_workflow_event(NEW.id, 'account_provisioned');
                END IF;
                IF (NEW.employee_code, NEW.work_email) IS DISTINCT FROM (OLD.employee_code, OLD.work_email)
                    AND NEW.employee_code IS NOT NULL AND NEW.work_email IS NOT NULL THEN
                    PERFORM hrms_workflow_event(NEW.id, 'identity_assigned');
                END IF;
                IF OLD.status = '2' AND NEW.status IN ('1', '5') THEN
                    PERFORM hrms_workflow_event(NEW.id, 'employment_activated');
                END IF;
                IF OLD.status = '5' AND NEW.status = '1' AND OLD.confirmation_date IS NULL AND NEW.confirmation_date IS NOT NULL THEN
                    PERFORM hrms_workflow_event(NEW.id, 'probation_completed');
                END IF;
                IF OLD.separation_type IS NULL AND NEW.separation_type IS NOT NULL THEN
                    PERFORM hrms_workflow_event(NEW.id, 'separation_recorded');
                END IF;
                IF OLD.deboarding_date IS NULL AND NEW.deboarding_date IS NOT NULL THEN
                    PERFORM hrms_workflow_event(NEW.id, 'employee_deboarded');
                END IF;
                IF OLD.fnf_completed_at IS NULL AND NEW.fnf_completed_at IS NOT NULL THEN
                    PERFORM hrms_workflow_event(NEW.id, 'settlement_completed');
                END IF;
                IF NEW."references" IS DISTINCT FROM OLD."references" AND jsonb_array_length(NEW."references") > 0
                    AND NOT jsonb_path_exists(NEW."references", '$[*] ? (!exists(@.is_verified) || @.is_verified == null)') THEN
                    PERFORM hrms_workflow_event(NEW.id, 'reference_verification_completed');
                END IF;
                RETURN NEW;
            END
            $$;
            CREATE TRIGGER employees_workflow_events AFTER INSERT OR UPDATE ON employees
            FOR EACH ROW EXECUTE FUNCTION hrms_employee_workflow_events();

            CREATE FUNCTION hrms_document_workflow_events() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE employee bigint;
            BEGIN
                IF TG_TABLE_NAME = 'employee_document_requests' THEN
                    PERFORM hrms_workflow_event(NEW.employee_id, 'document_requested');
                    RETURN NEW;
                END IF;
                SELECT employee_id INTO employee FROM employee_document_requests WHERE id = NEW.employee_document_request_id;
                IF TG_OP = 'INSERT' THEN
                    PERFORM hrms_workflow_event(employee, 'document_submitted');
                ELSIF NEW.status IS NOT DISTINCT FROM OLD.status THEN
                    RETURN NEW;
                END IF;
                IF NEW.status = '1' THEN
                    PERFORM hrms_workflow_event(employee, 'document_approved');
                ELSIF NEW.status = '0' THEN
                    PERFORM hrms_workflow_event(employee, 'document_rejected');
                END IF;
                RETURN NEW;
            END
            $$;
            CREATE TRIGGER document_request_workflow_events AFTER INSERT ON employee_document_requests
            FOR EACH ROW EXECUTE FUNCTION hrms_document_workflow_events();
            CREATE TRIGGER document_submission_workflow_events AFTER INSERT OR UPDATE OF status ON employee_documents
            FOR EACH ROW EXECUTE FUNCTION hrms_document_workflow_events();
            SQL);
    }

    public function down(): void
    {
        throw new RuntimeException('Restore from a pre-deployment backup to roll back workflow execution history.');
    }
};
