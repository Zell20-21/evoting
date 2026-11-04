<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            SuperAdminSeeder::class,
            ElectionSettingSeeder::class,
        ]);

        // Demo/master-data seeders are development-only: they contain fake vote
        // counts and demo DPT voters that must never leak into a live election
        // database. In production, the official DPT and candidate master data
        // are entered via the admin panel, not seeders.
        if (! app()->environment('production')) {
            $this->call([
                DistrictSeeder::class,
                CandidateSeeder::class,
                VillageSeeder::class,
            ]);
        }
    }
}
