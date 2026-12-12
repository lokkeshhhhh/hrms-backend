<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('headquarters', function (Blueprint $table) {
            $table->id();
            $table->string('name', 191);
            $table->integer('capacity');
            $table->string('ipv4', 45)->nullable()->comment('Office IPv4 or IPv6 address');
            $table->string('address_line_1', 191);
            $table->string('address_line_2', 191)->nullable();
            $table->bigInteger('pin');
            $table->string('area', 191);
            $table->string('city', 191);
            $table->string('state', 191);
            $table->string('country', 191);
            $table->string('latitude', 191)->nullable();
            $table->string('longitude', 191)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('headquarters');
    }
};
