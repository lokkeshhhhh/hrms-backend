<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Expression;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(new Expression('gen_random_uuid()'));
            $table->string('iso', 2)->unique()->comment('ISO alpha-2 identifier used by CountrySeeder');
            $table->string('name', 191);
            $table->string('iso3', 11)->nullable();
            $table->integer('numcode')->nullable();
            $table->integer('phonecode')->nullable();
            $table->string('currency', 11)->nullable();
            $table->foreignId('currency_id')->nullable()->index()->comment('Reference for the currency module');
            $table->string('currency_symbol', 11)->nullable();
            $table->string('currency_major_name', 191)->nullable();
            $table->string('currency_minor_name', 191)->nullable();
            $table->integer('currency_code')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('countries');
    }
};
