<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('observer_logs')) {
            return;
        }

        Schema::create('observer_logs', function (Blueprint $table) {
            $table->id();
            $table->integer('model_type');
            $table->bigInteger('model_id')->nullable();
            $table->smallInteger('action')->nullable();
            $table->json('changes')->nullable();
            $table->foreignId('user_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->string('ip_address', 191)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // Existing installations may already own this table and its data.
    }
};
