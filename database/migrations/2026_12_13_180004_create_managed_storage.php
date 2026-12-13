<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('storage_connections', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->string('name', 100);
            $table->string('provider', 12);
            $table->string('bucket', 63)->nullable();
            $table->string('region', 50)->nullable();
            $table->string('prefix', 200)->default('');
            $table->text('credentials')->nullable();
            $table->boolean('active')->default(false);
            $table->timestampTz('tested_at')->nullable();
            $table->boolean('test_passed')->nullable();
            $table->timestampsTz();
        });
        DB::statement('CREATE UNIQUE INDEX storage_one_write_connection ON storage_connections (active) WHERE active');
        DB::statement("ALTER TABLE storage_connections ADD CONSTRAINT storage_valid_provider CHECK
            ((provider = 'local' AND bucket IS NULL AND region IS NULL AND credentials IS NULL)
                OR (provider = 's3' AND bucket IS NOT NULL AND region IS NOT NULL))");
        DB::statement("CREATE UNIQUE INDEX storage_unique_s3_location ON storage_connections (bucket, prefix) WHERE provider = 's3'");
        DB::table('storage_connections')->insert(['provider' => 'local', 'name' => 'Local private storage', 'active' => true, 'created_at' => now(), 'updated_at' => now()]);

        Schema::create('managed_files', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->foreignId('storage_connection_id')->constrained()->restrictOnDelete();
            $table->string('path', 500)->unique();
            $table->string('original_filename', 191);
            $table->string('mime_type', 127);
            $table->bigInteger('size_bytes');
            $table->char('sha256', 64)->nullable();
            $table->string('availability', 16)->default('available');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
            $table->index(['storage_connection_id', 'id']);
        });
        DB::statement("ALTER TABLE managed_files ADD CONSTRAINT managed_file_integrity CHECK (
            size_bytes >= 0 AND availability IN ('available', 'missing', 'deleting')
            AND (availability = 'missing' OR sha256 ~ '^[0-9a-f]{64}$')
            AND (availability = 'missing' OR sha256 IS NOT NULL))");

        Schema::table('employee_documents', function (Blueprint $table) {
            $table->foreignId('managed_file_id')->nullable()->unique()->constrained()->restrictOnDelete();
        });
        DB::statement('ALTER TABLE employee_documents ALTER COLUMN file_name DROP NOT NULL, ALTER COLUMN file_path DROP NOT NULL,
            ALTER COLUMN mime_type DROP NOT NULL, ALTER COLUMN file_size DROP NOT NULL');
        Schema::table('employees', function (Blueprint $table) {
            $table->foreignId('profile_file_id')->nullable()->unique()->constrained('managed_files')->restrictOnDelete();
        });

        Schema::create('storage_migrations', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->foreignId('destination_id')->constrained('storage_connections')->restrictOnDelete();
            $table->foreignId('started_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 16);
            $table->timestampTz('finished_at')->nullable();
            $table->timestampsTz();
        });
        DB::statement("CREATE UNIQUE INDEX storage_one_running_migration ON storage_migrations ((true)) WHERE status IN ('queued','running','blocked')");
        Schema::create('storage_migration_items', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->foreignId('storage_migration_id')->constrained()->restrictOnDelete();
            $table->foreignId('managed_file_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('source_id')->constrained('storage_connections')->restrictOnDelete();
            $table->string('path', 500);
            $table->char('sha256', 64)->nullable();
            $table->bigInteger('size_bytes');
            $table->string('status', 16)->default('pending');
            $table->string('failure', 191)->nullable();
            $table->timestampTz('transferred_at')->nullable();
            $table->timestampTz('cleaned_at')->nullable();
            $table->timestampsTz();
            $table->unique(['storage_migration_id', 'path']);
            $table->index(['storage_migration_id', 'status', 'id']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Managed file locations require a coordinated database and filesystem restore.');
    }
};
