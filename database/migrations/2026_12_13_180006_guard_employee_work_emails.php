<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE INDEX employees_work_email_normalized ON employees (lower(work_email)) WHERE work_email IS NOT NULL;
            CREATE INDEX users_email_normalized ON users (lower(email)) WHERE email IS NOT NULL;

            CREATE FUNCTION hrms_guard_work_email() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE normalized_address text;
            BEGIN
                IF TG_TABLE_NAME = 'employees' THEN
                    IF TG_OP = 'UPDATE' AND NEW.work_email IS NOT DISTINCT FROM OLD.work_email THEN
                        RETURN NEW;
                    END IF;
                    normalized_address := lower(btrim(NEW.work_email));
                    IF normalized_address IS NULL THEN
                        RETURN NEW;
                    END IF;
                    PERFORM pg_advisory_xact_lock(hashtextextended('hrms.email:' || normalized_address, 0));
                    IF EXISTS (SELECT 1 FROM employees WHERE lower(work_email) = normalized_address AND id <> NEW.id)
                        OR EXISTS (SELECT 1 FROM users WHERE lower(email) = normalized_address AND id IS DISTINCT FROM NEW.user_id) THEN
                        RAISE unique_violation USING MESSAGE = 'The work email is already in use', CONSTRAINT = 'employees_work_email_guard';
                    END IF;
                    NEW.work_email := normalized_address;
                ELSE
                    IF TG_OP = 'UPDATE' AND NEW.email IS NOT DISTINCT FROM OLD.email THEN
                        RETURN NEW;
                    END IF;
                    normalized_address := lower(btrim(NEW.email));
                    IF normalized_address IS NULL THEN
                        RETURN NEW;
                    END IF;
                    PERFORM pg_advisory_xact_lock(hashtextextended('hrms.email:' || normalized_address, 0));
                    IF EXISTS (SELECT 1 FROM users WHERE lower(email) = normalized_address AND id <> NEW.id)
                        OR EXISTS (SELECT 1 FROM employees WHERE lower(work_email) = normalized_address
                            AND user_id IS DISTINCT FROM NEW.id
                            AND id IS DISTINCT FROM nullif(current_setting('hrms.provision_employee', true), '')::bigint) THEN
                        RAISE unique_violation USING MESSAGE = 'The authentication email is already in use', CONSTRAINT = 'users_email_guard';
                    END IF;
                    NEW.email := normalized_address;
                END IF;
                RETURN NEW;
            END
            $$;
            CREATE TRIGGER employees_guard_work_email BEFORE INSERT OR UPDATE OF work_email ON employees
                FOR EACH ROW EXECUTE FUNCTION hrms_guard_work_email();
            CREATE TRIGGER users_guard_email BEFORE INSERT OR UPDATE OF email ON users
                FOR EACH ROW EXECUTE FUNCTION hrms_guard_work_email();
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER employees_guard_work_email ON employees;
            DROP TRIGGER users_guard_email ON users;
            DROP FUNCTION hrms_guard_work_email();
            DROP INDEX employees_work_email_normalized;
            DROP INDEX users_email_normalized;');
    }
};
