<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_policies', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->string('code', 64);
            $table->unsignedInteger('version')->default(1);
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->date('archived_on')->nullable();
            $table->string('state', 12)->default('draft');
            $table->boolean('is_default')->default(false);
            $table->string('calendar', 12)->default('calendar');
            $table->smallInteger('start_month')->default(1);
            $table->smallInteger('start_day')->default(1);
            $table->unique(['code', 'version']);
            $table->index(['state', 'effective_from']);
            $table->timestampsTz();
        });

        DB::unprepared(<<<'SQL'
            CREATE EXTENSION IF NOT EXISTS btree_gist;
            ALTER TABLE leave_policies
                ADD CHECK (state IN ('draft','published','archived') AND version > 0),
                ADD CHECK (effective_until IS NULL OR effective_until >= effective_from),
                ADD CHECK ((state = 'archived') = (archived_on IS NOT NULL)),
                ADD CHECK (calendar IN ('calendar','financial','custom') AND start_month BETWEEN 1 AND 12
                    AND start_day BETWEEN 1 AND EXTRACT(DAY FROM (make_date(2001,start_month,1) + interval '1 month - 1 day'))
                    AND (calendar <> 'calendar' OR (start_month = 1 AND start_day = 1))),
                ADD CONSTRAINT leave_default_policy_dates EXCLUDE USING gist (
                    code WITH <>, daterange(effective_from, CASE
                        WHEN effective_until IS NULL AND archived_on IS NULL THEN NULL
                        ELSE greatest(effective_from, least(effective_until + 1, archived_on))
                    END, '[)') WITH &&
                ) WHERE (is_default AND state IN ('published','archived'));
            CREATE UNIQUE INDEX leave_policy_release_date ON leave_policies (code,effective_from) WHERE state <> 'draft';
            SQL);

    }

    public function down(): void
    {
        Schema::dropIfExists('leave_policies');

    }
};
