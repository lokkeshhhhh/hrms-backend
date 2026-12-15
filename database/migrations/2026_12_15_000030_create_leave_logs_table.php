<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->foreignId('leave_quota_id')->constrained()->restrictOnDelete();
            $table->foreignId('leave_id')->nullable()->index()->constrained()->restrictOnDelete();
            $table->foreignId('leave_cycle_run_id')->nullable()->index()->constrained()->restrictOnDelete();
            $table->foreignId('assigner_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->foreignId('reversal_of_id')->nullable()->index()->constrained('leave_logs')->restrictOnDelete();
            $table->string('transaction_type', 32);
            $table->string('idempotency_key', 128)->unique();
            $table->date('effective_on');
            $table->decimal('quantity', 8, 2);
            $table->decimal('resulting_balance', 8, 2);
            $table->text('remarks')->nullable();
            $table->index(['leave_quota_id', 'id']);
            $table->timestampsTz();
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE leave_logs ADD CHECK (quantity <> 0 AND transaction_type IN
                ('opening','allocation','reservation','consumption','reservation_release','refund','adjustment',
                'carry_forward','annual_expiry','deficit_settlement','encashment','settlement_transfer','proration'));
            CREATE FUNCTION guard_leave_ledger() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                IF TG_OP = 'UPDATE' AND NEW.assigner_id IS NULL AND OLD.assigner_id IS NOT NULL
                    AND (to_jsonb(NEW) - 'assigner_id') = (to_jsonb(OLD) - 'assigner_id') AND pg_trigger_depth() > 1
                THEN RETURN NEW; END IF;
                RAISE EXCEPTION 'Leave ledger entries are immutable' USING ERRCODE = '23514';
            END;
            $$;
            CREATE TRIGGER leave_ledger_immutable BEFORE UPDATE OR DELETE ON leave_logs
                FOR EACH ROW EXECUTE FUNCTION guard_leave_ledger();
            SQL);

    }

    public function down(): void
    {
        Schema::dropIfExists('leave_logs');
        DB::statement('DROP FUNCTION guard_leave_ledger()');
    }
};
