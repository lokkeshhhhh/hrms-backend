<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Expression;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_document_types', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(new Expression('gen_random_uuid()'));
            $table->string('name', 191);
            $table->string('code', 100)->unique()->comment('Stable identifier for integrations');
            $table->enum('category', ['identity_proof', 'address_proof', 'educational', 'previous_employment', 'banking_and_financial', 'legal_and_compliance', 'medical', 'professional_certifications', 'personal', 'other'])->default('other');
            $table->text('description')->nullable();
            $table->text('instructions')->nullable();
            $table->smallInteger('status')->default(1)->comment('1 allows new document requests for this type');
            $table->smallInteger('is_physically_receivable')->default(0)->comment('Allows HR to record an optional physical copy');
            $table->boolean('is_mandatory')->default(false)->comment('Requires an upload for requests of this type');
            $table->boolean('is_physically_required')->default(false)->comment('Requires a physical copy before an open request is fulfilled');
            $table->boolean('requires_verification')->default(true);
            $table->boolean('requires_document_number')->default(false);
            $table->boolean('requires_issue_date')->default(false);
            $table->boolean('requires_expiry_date')->default(false);
            $table->boolean('requires_issuing_authority')->default(false);
            $table->jsonb('allowed_file_types')->default('["pdf"]')->comment('Allowed extensions for detected file content');
            $table->unsignedInteger('max_file_size_kb')->default(2048);
            $table->boolean('is_sensitive')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_document_types');
    }
};
