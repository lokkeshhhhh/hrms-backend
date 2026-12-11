<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class CountrySeeder extends Seeder
{
    public function run(): void
    {
        $countries = json_decode(file_get_contents(__DIR__.'/data/countries.json'), true, flags: JSON_THROW_ON_ERROR);

        DB::table('countries')->upsert($countries, ['iso'], ['name', 'iso3', 'numcode', 'phonecode']);
    }
}
