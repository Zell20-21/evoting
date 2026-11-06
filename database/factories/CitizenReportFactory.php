<?php

namespace Database\Factories;

use App\Models\CitizenReport;
use App\Models\District;
use App\Models\Village;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CitizenReport>
 */
class CitizenReportFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nik' => '3271'.fake()->numerify('############'),
            'name' => fake()->name(),
            'address' => fake()->address(),
            'district_id' => District::factory(),
            'village_id' => Village::factory(),
            'origin_region' => 'Kota Bogor',
            'status' => 'approved',
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
        ];
    }
}
