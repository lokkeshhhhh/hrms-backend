<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->string('occasion', 191);
            $table->date('date');
            $table->boolean('is_discretionary')->default(false);
            $table->smallInteger('applicable_to');
            $table->unique(['date', 'applicable_to']);
            $table->timestampsTz();
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE holidays ADD CHECK (applicable_to IN (1, 2));
            SQL);

    }

    public function down(): void
    {
        Schema::dropIfExists('holidays');

    }
};
