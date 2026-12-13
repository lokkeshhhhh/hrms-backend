<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sub_departments', function (Blueprint $table) {
            $table->string('code', 24)->nullable();
        });

        Schema::create('employee_code_sequences', function (Blueprint $table) {
            $table->string('scope_key')->primary();
            $table->unsignedBigInteger('last_number');
            $table->char('format_hash', 64);
        });

        Schema::create('issued_employee_codes', function (Blueprint $table) {
            $table->string('normalized_code', 191)->primary();
        });

        DB::unprepared(<<<'SQL'
            INSERT INTO issued_employee_codes (normalized_code)
            SELECT DISTINCT upper(btrim(employee_code)) FROM employees WHERE employee_code IS NOT NULL;

            CREATE FUNCTION hrms_reserve_employee_code() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                IF NEW.employee_code IS NULL THEN
                    RETURN NEW;
                END IF;
                IF TG_OP = 'UPDATE' AND NEW.employee_code IS NOT DISTINCT FROM OLD.employee_code THEN
                    RETURN NEW;
                END IF;

                NEW.employee_code := upper(btrim(NEW.employee_code));
                INSERT INTO issued_employee_codes(normalized_code) VALUES (NEW.employee_code);
                RETURN NEW;
            END
            $$;

            CREATE TRIGGER employees_reserve_code
                BEFORE INSERT OR UPDATE OF employee_code ON employees
                FOR EACH ROW EXECUTE FUNCTION hrms_reserve_employee_code();
            SQL);
    }

    public function down(): void
    {
        throw new RuntimeException('The issued employee code registry preserves identifiers that may no longer exist on employee records.');
    }
};
