<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->date('termination_date')->nullable();
            $table->jsonb('offboarding_review')->default('{}');
        });

        foreach (['assets', 'salaries'] as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'uuid')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->uuid('uuid')->default(DB::raw('gen_random_uuid()'))->unique();
                });
            }
        }

        Schema::create('employee_settlements', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->foreignId('employee_id')->unique()->constrained()->restrictOnDelete();
            $table->char('currency', 3);
            $table->jsonb('items');
            $table->bigInteger('net_minor');
            $table->foreignId('calculated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('approved_at')->nullable();
            $table->foreignId('payment_recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('payment_reference', 191)->nullable()->unique();
            $table->timestampTz('paid_at')->nullable();
            $table->timestampsTz();
        });

        DB::statement(<<<'SQL'
            ALTER TABLE employee_settlements
            ADD CONSTRAINT employee_settlements_payment_check
                CHECK (paid_at IS NULL OR (approved_at IS NOT NULL AND payment_reference IS NOT NULL)),
            ADD CONSTRAINT employee_settlements_items_check CHECK (jsonb_typeof(items) = 'array')
            SQL);
    }

    public function down(): void
    {
        throw new RuntimeException('Restore from a pre-deployment backup to roll back recorded settlements.');
    }
};
