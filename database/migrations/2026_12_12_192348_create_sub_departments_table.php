<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Expression;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sub_departments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(new Expression('gen_random_uuid()'));
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->string('name', 191);
            $table->smallInteger('status')->default(1);
            $table->index('department_id');
            $table->unique(['id', 'department_id'], 'sub_departments_id_department_unique');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sub_departments');
    }
};
