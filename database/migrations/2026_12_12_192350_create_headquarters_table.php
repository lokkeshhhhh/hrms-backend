<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Expression;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('headquarters', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(new Expression('gen_random_uuid()'));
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
                ADD CONSTRAINT headquarters_coordinates_pair_check CHECK ((latitude IS NULL) = (longitude IS NULL))
            SQL);
        $this->createAddressValidator();
        $this->addAddressConstraint();
    }

    public function createAddressValidator(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE FUNCTION hrms_valid_postal_address(address jsonb) RETURNS boolean
            LANGUAGE sql IMMUTABLE STRICT AS $$
                SELECT
                    CASE WHEN jsonb_typeof(address) = 'object' THEN
                        jsonb_exists_all(address, ARRAY['address_line_1', 'address_line_2', 'address_line_3', 'area', 'city', 'state', 'country', 'postal_code'])
                        AND address - ARRAY['address_line_1', 'address_line_2', 'address_line_3', 'area', 'city', 'state', 'country', 'postal_code'] = '{}'::jsonb
                        AND jsonb_typeof(address->'address_line_1') = 'string'
                        AND jsonb_typeof(address->'address_line_2') IN ('string', 'null')
                        AND jsonb_typeof(address->'address_line_3') IN ('string', 'null')
                        AND jsonb_typeof(address->'area') IN ('string', 'null')
                        AND jsonb_typeof(address->'city') = 'string'
                        AND jsonb_typeof(address->'state') = 'string'
                        AND jsonb_typeof(address->'country') = 'string'
                        AND jsonb_typeof(address->'postal_code') = 'string'
                        AND char_length(address->>'address_line_1') <= 5000
                        AND coalesce(char_length(address->>'address_line_2'), 0) <= 5000
                        AND coalesce(char_length(address->>'address_line_3'), 0) <= 5000
                        AND coalesce(char_length(address->>'area'), 0) <= 191
                        AND char_length(address->>'city') <= 191
                        AND char_length(address->>'state') <= 191
                        AND char_length(address->>'country') <= 191
                        AND char_length(address->>'postal_code') <= 191
                    ELSE false END
            $$;
            SQL);
    }

    public function addAddressConstraint(): void
    {
        DB::statement('ALTER TABLE headquarters ADD CONSTRAINT headquarters_address_shape_check CHECK (hrms_valid_postal_address(address) IS TRUE)');
    }

    public function down(): void
    {
        Schema::dropIfExists('headquarters');
        DB::statement('DROP FUNCTION IF EXISTS hrms_valid_postal_address(jsonb)');
    }
};
