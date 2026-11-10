<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\CitizenReport;
use App\Models\District;
use App\Models\ElectionSetting;
use App\Models\PollingStation;
use App\Models\User;
use App\Models\Village;
use App\Models\Voter;
use Illuminate\Database\QueryException;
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

    public function test_out_of_region_citizen_submits_report_pending_verification(): void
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
        $this->assertTrue(str_contains((string) $response->json('message'), 'menunggu verifikasi'));

        // Assert report stored as pending (manual approval workflow)
        $this->assertDatabaseHas('citizen_reports', [
            'nik' => $nik,
            'name' => $name,
            'district_id' => $this->district->id,
            'village_id' => $this->village->id,
            'status' => 'pending',
        ]);

        // Assert submitter is NOT registered as voter before officer approval
        $this->assertDatabaseMissing('voters', [
            'nik' => $nik,
        ]);

        // Assert AuditLog was recorded
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'citizen_report.relocated',
        ]);
    }

    public function test_relocated_voter_can_verify_nik_only_after_admin_approval(): void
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

        // Submit relocation report (stored as pending)
        $reportResponse = $this->postJson(route('citizen-reports.store'), [
            'nik' => $nik,
            'name' => 'Dewi Lestari',
            'address' => 'Kampung Padurenan RT 02 RW 05, Ciriung',
            'district_id' => $this->district->id,
            'village_id' => $this->village->id,
        ]);
        $reportResponse->assertStatus(200);

        // Pending report alone does NOT grant voting rights at the booth, but the
        // booth now explains the report is waiting for officer verification.
        $pendingCheck = $this->postJson(route('voting-booth.verify-nik'), [
            'nik' => $nik,
        ]);
        $pendingCheck->assertStatus(422)
            ->assertJson([
                'success' => false,
                'state' => 'menunggu_verifikasi',
            ]);

        // Super admin approves the report -> voter registered
        $admin = User::factory()->superAdmin()->create();
        $report = CitizenReport::where('nik', $nik)->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.citizen-reports.approve', $report))
            ->assertRedirect();

        $this->assertDatabaseHas('citizen_reports', [
            'nik' => $nik,
            'status' => 'approved',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'citizen_report.approved',
        ]);

        // After approval, verifyNik succeeds and recognizes them as eligible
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

    public function test_booth_leaves_region_eligibility_to_the_server_for_relocated_voters(): void
    {
        $nik = '3276101306070002'; // Kota Depok NIK approved for relocation

        $voter = Voter::create([
            'district_id' => $this->district->id,
            'village_id' => $this->village->id,
            'polling_station_id' => $this->pollingStation->id,
            'nik' => $nik,
            'name' => 'Warga Pindah Domisili',
            'has_voted' => false,
        ]);

        $verify = $this->postJson(route('voting-booth.verify-nik'), ['nik' => $nik]);
        $verify->assertStatus(200)
            ->assertJson([
                'success' => true,
                'state' => 'eligible',
            ]);

        $booth = $this->withSession([
            'verified_voter' => [
                'nik' => $nik,
                'voter_id' => $voter->id,
                'district_id' => $this->district->id,
                'village_id' => $this->village->id,
                'verified_at' => now()->timestamp,
                'expires_at' => now()->addMinutes(15)->timestamp,
            ],
        ])->get(route('voting-booth.index'));

        $booth->assertStatus(200);
        $this->assertStringNotContainsString(
            "startsWith('3201')",
            $booth->getContent(),
            'The booth must not reject non-3201 NIKs client-side: approved relocated voters are registered in the DPT and the server owns region eligibility.'
        );
    }

    public function test_same_nik_cannot_submit_while_report_is_pending(): void
    {
        $nik = '3271012304900099';

        $payload = [
            'nik' => $nik,
            'name' => 'Rian Hidayat',
            'address' => 'Perumahan Puri Nirwana 3 Blok B No. 12, Ciriung',
            'district_id' => $this->district->id,
            'village_id' => $this->village->id,
        ];

        $this->postJson(route('citizen-reports.store'), $payload)->assertStatus(200);

        $duplicate = $this->postJson(route('citizen-reports.store'), $payload);

        $duplicate->assertStatus(409)
            ->assertJson([
                'success' => false,
                'state' => 'duplicate_pending',
                'status' => 'pending',
            ]);

        $this->assertTrue(str_contains((string) $duplicate->json('message'), 'menunggu verifikasi'));
        $this->assertSame(1, CitizenReport::where('nik', $nik)->count());
    }

    public function test_same_nik_cannot_submit_after_report_is_approved(): void
    {
        $nik = '3271012304900088';

        CitizenReport::create([
            'nik' => $nik,
            'name' => 'Rian Hidayat',
            'address' => 'Perumahan Puri Nirwana 3 Blok B No. 12, Ciriung',
            'district_id' => $this->district->id,
            'village_id' => $this->village->id,
            'origin_region' => 'Kota Bogor',
            'status' => 'approved',
        ]);

        $this->postJson(route('citizen-reports.store'), [
            'nik' => $nik,
            'name' => 'Rian Hidayat',
            'address' => 'Perumahan Puri Nirwana 3 Blok B No. 12, Ciriung',
            'district_id' => $this->district->id,
            'village_id' => $this->village->id,
        ])->assertStatus(409)
            ->assertJson([
                'success' => false,
                'state' => 'duplicate_approved',
                'status' => 'approved',
            ]);

        $this->assertSame(1, CitizenReport::where('nik', $nik)->count());
    }

    public function test_database_rejects_second_active_report_for_same_nik(): void
    {
        $nik = '3271012304900066';

        CitizenReport::create([
            'nik' => $nik,
            'name' => 'Rian Hidayat',
            'address' => 'Perumahan Puri Nirwana 3 Blok B No. 12, Ciriung',
            'district_id' => $this->district->id,
            'village_id' => $this->village->id,
            'origin_region' => 'Kota Bogor',
            'status' => 'approved',
        ]);

        $this->expectException(QueryException::class);

        CitizenReport::create([
            'nik' => $nik,
            'name' => 'Rian Hidayat',
            'address' => 'Perumahan Puri Nirwana 3 Blok B No. 12, Ciriung',
            'district_id' => $this->district->id,
            'village_id' => $this->village->id,
            'origin_region' => 'Kota Bogor',
            'status' => 'pending',
        ]);
    }

    public function test_rejected_nik_may_submit_again(): void
    {
        $nik = '3271012304900077';

        CitizenReport::create([
            'nik' => $nik,
            'name' => 'Rian Hidayat',
            'address' => 'Alamat lama',
            'district_id' => $this->district->id,
            'village_id' => $this->village->id,
            'origin_region' => 'Kota Bogor',
            'status' => 'rejected',
        ]);

        $this->postJson(route('citizen-reports.store'), [
            'nik' => $nik,
            'name' => 'Rian Hidayat',
            'address' => 'Perumahan Puri Nirwana 3 Blok B No. 12, Ciriung',
            'district_id' => $this->district->id,
            'village_id' => $this->village->id,
        ])->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertSame(2, CitizenReport::where('nik', $nik)->count());
    }

    public function test_admin_revoke_deletes_voter_and_stores_reason(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $nik = '3171051508880077';

        $report = CitizenReport::create([
            'nik' => $nik,
            'name' => 'Dewi Lestari',
            'address' => 'Kampung Padurenan RT 02 RW 05, Ciriung',
            'district_id' => $this->district->id,
            'village_id' => $this->village->id,
            'origin_region' => 'DKI Jakarta',
            'status' => 'approved',
        ]);

        Voter::create([
            'district_id' => $this->district->id,
            'village_id' => $this->village->id,
            'polling_station_id' => $this->pollingStation->id,
            'nik' => $nik,
            'name' => 'Dewi Lestari',
            'has_voted' => false,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.citizen-reports.revoke', $report), [
                'reason' => 'NIK duplikat dengan data pemilih lain.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('citizen_reports', [
            'id' => $report->id,
            'status' => 'revoked',
            'decision_reason' => 'NIK duplikat dengan data pemilih lain.',
            'decided_by' => $admin->id,
        ]);
        $this->assertDatabaseMissing('voters', ['nik' => $nik]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'citizen_report.revoked']);

        $this->actingAs($admin)
            ->get(route('admin.citizen-reports.index', ['tab' => 'acc']))
            ->assertOk()
            ->assertSee('Dihapus')
            ->assertSee('NIK duplikat dengan data pemilih lain.');
    }

    public function test_admin_cannot_revoke_voter_who_already_voted(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $nik = '3171051508880066';

        $report = CitizenReport::create([
            'nik' => $nik,
            'name' => 'Dewi Lestari',
            'address' => 'Kampung Padurenan RT 02 RW 05, Ciriung',
            'district_id' => $this->district->id,
            'village_id' => $this->village->id,
            'origin_region' => 'DKI Jakarta',
            'status' => 'approved',
        ]);

        Voter::create([
            'district_id' => $this->district->id,
            'village_id' => $this->village->id,
            'polling_station_id' => $this->pollingStation->id,
            'nik' => $nik,
            'name' => 'Dewi Lestari',
            'has_voted' => true,
            'voted_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.citizen-reports.revoke', $report), [
                'reason' => 'Data dianggap tidak wajar.',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('citizen_reports', [
            'id' => $report->id,
            'status' => 'approved',
        ]);
        $this->assertDatabaseHas('voters', ['nik' => $nik]);
    }

    public function test_admin_revoke_requires_reason(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $report = CitizenReport::create([
            'nik' => '3171051508880055',
            'name' => 'Dewi Lestari',
            'address' => 'Kampung Padurenan RT 02 RW 05, Ciriung',
            'district_id' => $this->district->id,
            'village_id' => $this->village->id,
            'origin_region' => 'DKI Jakarta',
            'status' => 'approved',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.citizen-reports.revoke', $report), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->assertDatabaseHas('citizen_reports', [
            'id' => $report->id,
            'status' => 'approved',
        ]);
    }
}
