<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\District;
use App\Models\ElectionSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicLandingPageSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    /**
     * Test: Header CTA displays "Login Admin" button pointing to admin login route.
     */
    public function test_header_cta_displays_login_admin_button(): void
    {
        $response = $this->get(route('landing'));

        $response->assertStatus(200);
        $response->assertSee(route('admin.login'));
        $response->assertSee('Login Admin');
    }

    /**
     * Test: Header CTA displays "Dashboard Admin" when user is authenticated.
     */
    public function test_header_cta_displays_dashboard_when_authenticated(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
        ]);

        $response = $this->actingAs($admin)->get(route('landing'));

        $response->assertStatus(200);
        $response->assertSee(route('admin.dashboard'));
        $response->assertSee('Dashboard Admin');
    }

    /**
     * Test: Public page dynamically reflects election phase from database.
     */
    public function test_landing_page_reflects_election_phase_from_database(): void
    {
        $setting = ElectionSetting::current();
        $setting->update([
            'title' => 'Pemilihan Pilkada Kabupaten Bogor 2026',
            'current_phase' => ElectionSetting::PHASE_BERLANGSUNG,
        ]);

        $response = $this->get(route('landing'));
        $response->assertStatus(200);
        $response->assertSee('Pemilihan Pilkada Kabupaten Bogor 2026');
        $response->assertSee('Fase: Berlangsung');

        // Transition phase to Selesai
        $setting->update([
            'current_phase' => ElectionSetting::PHASE_SELESAI,
        ]);

        $responseAfter = $this->get(route('landing'));
        $responseAfter->assertStatus(200);
        $responseAfter->assertSee('Fase: Selesai');
    }

    /**
     * Test: Public page dynamically renders registered candidates from database.
     */
    public function test_landing_page_renders_registered_candidates(): void
    {
        Candidate::create([
            'ballot_number' => 1,
            'bupati_name' => 'Calon Bupati Pertama',
            'vice_bupati_name' => 'Calon Wakil Pertama',
            'vision' => 'Visi Paslon Satu Bogor Maju',
            'mission' => 'Misi Paslon Satu',
            'party_endorsements' => 'Partai Amanah & Sejahtera',
            'votes_count' => 50000,
            'vote_percentage' => 50.0,
            'is_active' => true,
        ]);

        $response = $this->get(route('landing'));
        $response->assertStatus(200);
        $response->assertSee('Calon Bupati Pertama');
        $response->assertSee('Calon Wakil Pertama');
        $response->assertSee('Visi Paslon Satu Bogor Maju');
        $response->assertSee('Partai Amanah & Sejahtera');
    }

    /**
     * Test: Candidate vote count and percentage are hidden when tabulation is not published.
     */
    public function test_candidate_results_hidden_when_tabulation_not_published(): void
    {
        $setting = ElectionSetting::current();
        $setting->update(['is_results_published' => false]);

        Candidate::create([
            'ballot_number' => 1,
            'bupati_name' => 'Calon Rahasia',
            'vice_bupati_name' => 'Wakil Rahasia',
            'vision' => 'Visi Rahasia',
            'mission' => 'Misi Calon Rahasia',
            'votes_count' => 999999,
            'vote_percentage' => 75.5,
            'is_active' => true,
        ]);

        $response = $this->get(route('landing'));
        $response->assertStatus(200);
        $response->assertSee('Menunggu Publikasi Resmi');
        $response->assertDontSee('999.999 Suara');
    }

    /**
     * Test: Candidate vote count and percentage are revealed when tabulation is published.
     */
    public function test_candidate_results_revealed_when_tabulation_is_published(): void
    {
        $setting = ElectionSetting::current();
        $setting->update(['is_results_published' => true]);

        Candidate::create([
            'ballot_number' => 1,
            'bupati_name' => 'Calon Terpilih',
            'vice_bupati_name' => 'Wakil Terpilih',
            'vision' => 'Visi Terpilih',
            'mission' => 'Misi Calon Terpilih',
            'votes_count' => 850000,
            'vote_percentage' => 62.5,
            'is_active' => true,
        ]);

        $response = $this->get(route('landing'));
        $response->assertStatus(200);
        $response->assertSee('850.000 Suara');
        $response->assertSee('62,5%');
    }

    /**
     * Test: Public page renders data from District database models.
     */
    public function test_landing_page_renders_database_districts(): void
    {
        District::create([
            'name' => 'Kecamatan Uji Coba',
            'dapil' => 'Dapil 1',
            'total_tps' => 100,
            'total_dpt' => 25000,
            'votes_count' => 18000,
            'tps_completed' => 100,
            'persentase' => 72.0,
            'status' => 'Selesai',
            'lat' => -6.5000,
            'lng' => 106.8000,
        ]);

        $response = $this->get(route('landing'));
        $response->assertStatus(200);
        $response->assertSee('Kecamatan Uji Coba');
    }
}
