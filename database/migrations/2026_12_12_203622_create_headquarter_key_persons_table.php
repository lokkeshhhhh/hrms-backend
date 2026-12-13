<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Expression;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('headquarter_key_persons', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(new Expression('gen_random_uuid()'));
            $table->foreignId('hq_id')->index()->constrained('headquarters')->cascadeOnDelete();
            $table->string('name', 191);
            $table->string('email', 191);
            $table->integer('country_code');
            $table->string('phone', 191)->comment('Stored as text to retain leading zeroes');
            $table->string('designation', 191);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('headquarter_key_persons');
    }
};
