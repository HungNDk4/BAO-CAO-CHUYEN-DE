<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Webkul\Installer\Database\Seeders\DatabaseSeeder as BagistoDatabaseSeeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        $this->call(BagistoDatabaseSeeder::class);
        $this->call(MaisonLoyaltySeeder::class);
        $this->call(MaisonMoodSeeder::class);
        $this->call(MaisonCatalogPhotoSeeder::class);
        $this->call(MaisonWrapSeeder::class);
    }
}
