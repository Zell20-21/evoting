<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\District;
use App\Models\ElectionSetting;
use App\Models\PollingStation;
use App\Models\Village;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CitizenReportTest extends TestCase
{
    use RefreshDatabase;

    protected District $district;

    protected Village $village;

    protected PollingStation $pollingStation;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        ElectionSetting::firstOrCreate(
            ['id' => 1],
            [
                'title' => 'Pemilihan Kepala Desa Kabupaten Bogor',
                'current_phase' => ElectionSetting::PHASE_BERLANGSUNG,
                'is_results_published' => false,
                'total_dpt' => 10000,
                'total_tps' => 50,
            ]
        );

        $this->district = District::create([
            'name' => 'Cibinong',
            'dapil' => 'Dapil 1',
            'total_tps' => 10,
            'total_dpt' => 2000,
            'votes_count' => 0,
            'status' => 'Sedang Berlangsung',
            'lat' => -6.4815,
            'lng' => 106.8536,
        ]);

        $this->village = Village::create([
            'district_id' => $this->district->id,
            'name' => 'Ciriung',
            'total_dpt' => 1000,
            'total_tps' => 5,
        ]);

        $this->pollingStation = PollingStation::create([
            'district_id' => $this->district->id,
            'village_id' => $this->village->id,
            'tps_code' => 'CBN-CRU-001',
            'tps_number' => 1,
            'village_name' => 'Ciriung',
            'total_dpt' => 200,
            'votes_count' => 0,
            'status' => 'Buka',
        ]);
    }

    public function test_relocation_report_validates_required_fields(): void
    {
        $response = $this->postJson(route('citizen-reports.store'), []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['nik', 'name', 'address', 'district_id', 'village_id']);
    }

    public function test_relocation_report_rejects_invalid_nik_format(): void
    {
        $response = $this->postJson(route('citizen-reports.store'), [
            'nik' => '12345',
            'name' => 'Ahmad Fauzi',
            'address' => 'Jl. Tegar Beriman No. 10',
            'district_id' => $this->district->id,
            'village_id' => $this->village->id,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['nik']);
    }

    public function test_relocation_report_rejects_mismatched_village_and_district(): void
    {
        $otherDistrict = District::create([
            'name' => 'Babakan Madang',
            'dapil' => 'Dapil 1',
            'total_tps' => 5,
            'total_dpt' => 1000,
            'votes_count' => 0,
            'status' => 'Sedang Berlangsung',
            'lat' => -6.5500,
            'lng' => 106.8700,
        ]);

        $response = $this->postJson(route('citizen-reports.store'), [
            'nik' => '3271012304900001', // Kota Bogor resident moving to Babakan Madang
            'name' => 'Budi Santoso',
            'address' => 'Jl. Sentul Raya No. 45',
            'district_id' => $otherDistrict->id,
            'village_id' => $this->village->id, // belongs to Cibinong, not Babakan Madang
        ]);

        $response->assertStatus(422)
            ->assertJsonFragment([
                'success' => false,
                'message' => 'Desa yang dipilih tidak berada di dalam wilayah Kecamatan tersebut.',
            ]);
    }

    public function test_out_of_region_citizen_can_submit_report_and_gets_registered_as_voter(): void
    {
        // Citizen from Kota Bogor (prefix 3271) moving to Ciriung, Cibinong (Kabupaten Bogor)
        $nik = '3271012304900001';
        $name = 'Rian Hidayat';
        $address = 'Perumahan Puri Nirwana 3 Blok B No. 12, Ciriung';

        $response = $this->postJson(route('citizen-reports.store'), [
            'nik' => $nik,
            'name' => $name,
            'address' => $address,
            'district_id' => $this->district->id,
            'village_id' => $this->village->id,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'nik' => $nik,
                    'name' => $name,
                    'village_name' => 'Ciriung',
                    'district_name' => 'Cibinong',
                ],
            ]);

        // Assert record created in citizen_reports
        $this->assertDatabaseHas('citizen_reports', [
            'nik' => $nik,
            'name' => $name,
            'district_id' => $this->district->id,
            'village_id' => $this->village->id,
            'status' => 'approved',
        ]);

        // Assert registered into voters table for Pilkades
        $this->assertDatabaseHas('voters', [
            'nik' => $nik,
            'name' => $name,
            'district_id' => $this->district->id,
            'village_id' => $this->village->id,
            'has_voted' => false,
        ]);

        // Assert AuditLog was recorded
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'citizen_report.relocated',
        ]);
    }

    public function test_registered_relocated_voter_can_verify_nik_in_voting_booth(): void
    {
        $nik = '3171051508880002'; // DKI Jakarta resident relocated to Kab. Bogor

        // Before reporting/registration, verifyNik should reject non-Kabupaten Bogor NIK
        $preCheck = $this->postJson(route('voting-booth.verify-nik'), [
            'nik' => $nik,
        ]);
        $preCheck->assertStatus(422)
            ->assertJson([
                'success' => false,
                'state' => 'bukan_kabupaten_bogor',
            ]);

        // Now submit relocation report
        $reportResponse = $this->postJson(route('citizen-reports.store'), [
            'nik' => $nik,
            'name' => 'Dewi Lestari',
            'address' => 'Kampung Padurenan RT 02 RW 05, Ciriung',
            'district_id' => $this->district->id,
            'village_id' => $this->village->id,
        ]);
        $reportResponse->assertStatus(200);

        // After registration, verifyNik should succeed and recognize them as eligible
        $postCheck = $this->postJson(route('voting-booth.verify-nik'), [
            'nik' => $nik,
        ]);
        $postCheck->assertStatus(200)
            ->assertJson([
                'success' => true,
                'state' => 'eligible',
                'voter' => [
                    'name' => 'Dewi Lestari',
                    'masked_nik' => '317105******0002',
                    'district' => 'Cibinong',
                    'village' => 'Ciriung',
                ],
            ]);
    }
}
