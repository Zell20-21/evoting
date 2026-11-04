<?php

namespace Database\Seeders;

use App\Models\ElectionSetting;
use Illuminate\Database\Seeder;

class ElectionSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        ElectionSetting::updateOrCreate(
            ['id' => 1],
            [
                'title' => 'Pemilihan Bupati dan Wakil Bupati Kabupaten Bogor 2026',
                'current_phase' => ElectionSetting::PHASE_BERLANGSUNG,
                'is_results_published' => false,
                'published_at' => null,
                'phase_updated_at' => now(),
                'total_dpt' => 3889441,
                'total_tps' => 15288,
            ]
        );
    }
}
