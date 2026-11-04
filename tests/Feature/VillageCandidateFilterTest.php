<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\District;
use App\Models\User;
use App\Models\Village;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VillageCandidateFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private District $district;

    private Village $village;

    private Candidate $bupatiCandidate;

    private Candidate $kadesCandidate;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
        ]);

        $this->district = District::create([
            'name' => 'Sukaraja',
            'dapil' => 'Dapil 1',
            'total_tps' => 100,
            'total_dpt' => 20000,
            'votes_count' => 15000,
            'tps_completed' => 50,
            'persentase' => 75.0,
            'status' => 'Berlangsung',
            'lat' => -6.55,
            'lng' => 106.85,
        ]);

        $this->village = Village::create([
            'district_id' => $this->district->id,
            'name' => 'Desa Sukaraja',
            'code' => 'VIL-SKR-001',
            'lat' => -6.551,
            'lng' => 106.852,
            'total_dpt' => 5000,
            'votes_count' => 3800,
            'persentase' => 76.0,
            'status' => 'Berlangsung',
        ]);

        // Bupati candidate (village_id is null)
        $this->bupatiCandidate = Candidate::create([
            'village_id' => null,
            'ballot_number' => 1,
            'bupati_name' => 'H. Rudy Susmanto, S.Si.',
            'vice_bupati_name' => 'Ade Ruhandi, S.E. (Jaro Ade)',
            'photo_path' => 'candidates/paslon-1.webp',
            'vision' => 'Visi Kabupaten Bogor Maju',
            'mission' => 'Misi Kabupaten Bogor',
            'party_endorsements' => 'Gerindra, Golkar, PPP',
            'votes_count' => 10000,
            'vote_percentage' => 55.0,
            'is_active' => true,
        ]);

        // Village candidate (village_id is set)
        $this->kadesCandidate = Candidate::create([
            'village_id' => $this->village->id,
            'ballot_number' => 1,
            'bupati_name' => 'Ahmad Fauzi (Desa Sukaraja)',
            'vice_bupati_name' => 'Budi Santoso',
            'photo_path' => 'candidates/paslon-1.webp',
            'vision' => 'Mewujudkan Desa Sukaraja Mandiri dan Sejahtera',
            'mission' => 'Peningkatan infrastruktur jalan desa dan pelayanan digital warga',
            'party_endorsements' => 'Partai Contoh',
            'votes_count' => 1200,
            'vote_percentage' => 60.0,
            'is_active' => true,
        ]);
    }

    public function test_admin_candidates_page_renders_bupati_and_kades_filter_section(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.candidates.index'));

        $response->assertStatus(200);

        // Header and page title
        $response->assertSee('Manajemen Pasangan Calon');

        // Bupati card is removed per user request
        $response->assertDontSee('H. Rudy Susmanto, S.Si.');
        $response->assertDontSee('Koalisi Partai Pengusung');

        // Section for Kades filtering
        $response->assertSee('Lihat Pasangan Calon Kepala Desa');
        $response->assertSee('filterDistrict', false);
        $response->assertSee('filterVillage', false);
        $response->assertSee('btnLihatPaslonKades', false);
        $response->assertSee('Kecamatan Sukaraja');
    }

    public function test_village_candidates_endpoint_returns_json_candidates(): void
    {
        $response = $this->actingAs($this->admin)->getJson(route('admin.candidates.village', $this->village));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'village' => [
                'id' => $this->village->id,
                'name' => 'Desa Sukaraja',
                'district_name' => 'Sukaraja',
            ],
        ]);

        $candidates = $response->json('candidates');
        $this->assertCount(1, $candidates);
        $this->assertEquals(1, $candidates[0]['ballot_number']);
        $this->assertEquals('Ahmad Fauzi (Desa Sukaraja)', $candidates[0]['kades_name']);
        $this->assertEquals('Budi Santoso', $candidates[0]['wakades_name']);
        $this->assertArrayNotHasKey('party_endorsements', $candidates[0]);
    }

    public function test_admin_candidates_page_renders_village_candidates_when_filtered_by_query_params(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.candidates.index', [
            'district_id' => $this->district->id,
            'village_id' => $this->village->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Desa Sukaraja');
        $response->assertSee('Ahmad Fauzi (Desa Sukaraja)');
        $response->assertSee('Budi Santoso');
        $response->assertSee('Calon Kepala Desa');
        $response->assertSee('Calon Wakil Kepala Desa');
    }

    public function test_sukaraja_district_includes_desa_cijujung(): void
    {
        $cijujung = Village::create([
            'district_id' => $this->district->id,
            'name' => 'Desa Cijujung',
            'code' => 'VIL-SKR-002',
            'lat' => -6.552,
            'lng' => 106.853,
            'total_dpt' => 4500,
            'votes_count' => 3200,
            'persentase' => 71.0,
            'status' => 'Berlangsung',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.candidates.index', [
            'district_id' => $this->district->id,
            'village_id' => $cijujung->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Desa Cijujung');
    }
}
