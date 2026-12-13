<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('headquarters', function (Blueprint $table) {
            $table->id();
            $table->string('name', 191);
            $table->string('code', 50)->nullable()->unique()->comment('Optional unique office identifier');
            $table->smallInteger('status')->default(1)->comment('0 inactive, 1 active');
            $table->string('timezone', 64)->default('Asia/Kolkata')->comment('IANA time zone for the office');
            $table->integer('capacity')->nullable()->comment('Maximum on-site seats, null when no limit is set');
            $table->ipAddress('ip_address')->nullable()->comment('Office IPv4 or IPv6 address');
            $table->jsonb('address')->comment('Structured postal address with a text postal code');
            $table->decimal('latitude', 10, 7)->nullable()->comment('Latitude in decimal degrees');
            $table->decimal('longitude', 10, 7)->nullable()->comment('Longitude in decimal degrees');
            $table->timestamps();
            $table->softDeletes();
        });

        $this->addConstraints();
    }

    public function addConstraints(): void
    {
        // Blueprint defines the columns above. PostgreSQL enforces their cross-field and JSONB checks.
        DB::statement(<<<'SQL'
            ALTER TABLE headquarters
                ADD CONSTRAINT headquarters_status_check CHECK (status IN (0, 1)),
                ADD CONSTRAINT headquarters_capacity_check CHECK (capacity >= 0),
                ADD CONSTRAINT headquarters_latitude_check CHECK (latitude BETWEEN -90 AND 90),
                ADD CONSTRAINT headquarters_longitude_check CHECK (longitude BETWEEN -180 AND 180),
                ADD CONSTRAINT headquarters_coordinates_pair_check CHECK ((latitude IS NULL) = (longitude IS NULL)),
                ADD CONSTRAINT headquarters_address_shape_check CHECK (
                    CASE WHEN jsonb_typeof(address) = 'object' THEN
                        jsonb_exists_all(address, ARRAY['address_line_1', 'address_line_2', 'postal_code', 'area', 'city', 'state', 'country'])
                        AND address - ARRAY['address_line_1', 'address_line_2', 'postal_code', 'area', 'city', 'state', 'country'] = '{}'::jsonb
                        AND jsonb_typeof(address->'address_line_1') = 'string'
                        AND jsonb_typeof(address->'address_line_2') IN ('string', 'null')
                        AND jsonb_typeof(address->'postal_code') = 'string'
                        AND jsonb_typeof(address->'area') = 'string'
                        AND jsonb_typeof(address->'city') = 'string'
                        AND jsonb_typeof(address->'state') = 'string'
                        AND jsonb_typeof(address->'country') = 'string'
                    ELSE false END
                )
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('headquarters');
    }
};
