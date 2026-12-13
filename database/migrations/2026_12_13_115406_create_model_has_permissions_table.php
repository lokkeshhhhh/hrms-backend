<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Expression;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->uuid('uuid')->unique()->default(new Expression('gen_random_uuid()'));
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            // Direct grants are stored separately from role grants.
            $table->morphs('model');
            $table->primary(['permission_id', 'model_id', 'model_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('model_has_permissions');
    }
};
