<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Expression;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('designations', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(new Expression('gen_random_uuid()'));
            $table->string('name', 191);
            $table->smallInteger('status')->default(1);
            $table->foreignId('department_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('sub_department_id')->nullable()->constrained()->restrictOnDelete();
            $table->integer('level')->nullable();
            $table->decimal('min_ctc', 12, 2)->nullable()->comment('Minimum cost to company for this designation');
            $table->decimal('max_ctc', 12, 2)->nullable()->comment('Maximum cost to company for this designation');
            $table->integer('min_exp')->nullable()->comment('Minimum experience in whole years');
            $table->integer('max_exp')->nullable()->comment('Maximum experience in whole years');
            $table->bigInteger('order_id')->nullable()->comment('Display order lookup in the dropdowns module');
            $table->index('department_id');
            $table->index('sub_department_id');
            $table->index('order_id');
            $table->unique(['id', 'department_id'], 'designations_id_department_unique');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('designations');
    }
};
