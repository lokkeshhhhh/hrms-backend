<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('designations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 191);
            $table->smallInteger('status')->default(1);
            $table->foreignId('department_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('sub_department_id')->nullable()->constrained()->restrictOnDelete();
            $table->integer('level')->nullable();
            $table->decimal('threshold_high_salary', 12, 2)->nullable();
            $table->decimal('threshold_low_salary', 12, 2)->nullable();
            $table->bigInteger('order_id')->nullable()->comment('Display order lookup in the dropdowns module');
            $table->integer('range_start')->nullable();
            $table->integer('range_end')->nullable();
            $table->index('department_id');
            $table->index('sub_department_id');
            $table->index('order_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('designations');
    }
};
