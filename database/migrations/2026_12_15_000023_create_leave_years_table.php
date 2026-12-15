<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_years', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->string('calendar', 12);
            $table->smallInteger('start_month');
            $table->smallInteger('start_day');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestampTz('closed_at')->nullable();
            $table->index(['calendar', 'start_month', 'start_day', 'starts_on']);
            $table->timestampsTz();
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE leave_years
                ADD CHECK (calendar IN ('calendar','financial','custom') AND extract(month FROM starts_on) = start_month
                    AND extract(day FROM starts_on) = start_day AND ends_on = (starts_on + interval '1 year - 1 day')::date
                    AND (calendar <> 'calendar' OR (start_month = 1 AND start_day = 1))),
                ADD CONSTRAINT leave_year_calendar_dates EXCLUDE USING gist
                    (calendar WITH =,start_month WITH =,start_day WITH =,daterange(starts_on,ends_on,'[]') WITH &&);
            SQL);

    }

    public function down(): void
    {
        Schema::dropIfExists('leave_years');

    }
};
