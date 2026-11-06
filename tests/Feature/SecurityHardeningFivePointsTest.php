<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Candidate;
use App\Models\District;
use App\Models\ElectionSetting;
use App\Models\PollingStation;
use App\Models\User;
use App\Models\Voter;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SecurityHardeningFivePointsTest extends TestCase
{
    use RefreshDatabase;

    protected District $district;

    protected PollingStation $pollingStation;

    protected Candidate $candidate;

    protected Voter $voter;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->withoutMiddleware(PreventRequestForgery::class);

        ElectionSetting::firstOrCreate(
            ['id' => 1],
            [
                'title' => 'Pemilihan Bupati dan Wakil Bupati Kabupaten Bogor',
                'current_phase' => ElectionSetting::PHASE_BERLANGSUNG,
                'is_results_published' => false,
                'total_dpt' => 1000,
                'total_tps' => 10,
            ]
        );

        $this->district = District::create([
            'name' => 'Cibinong',
            'dapil' => 'Dapil 1',
            'total_tps' => 5,
            'total_dpt' => 1000,
            'votes_count' => 0,
            'status' => 'Sedang Berlangsung',
            'lat' => -6.4845,
            'lng' => 106.8340,
        ]);

        $this->pollingStation = PollingStation::create([
            'district_id' => $this->district->id,
            'tps_code' => 'TPS-01-001',
            'tps_number' => 1,
            'village_name' => 'Kelurahan Cibinong',
            'total_dpt' => 200,
            'votes_count' => 0,
            'status' => 'Buka',
        ]);

        $this->candidate = Candidate::create([
            'ballot_number' => 1,
            'bupati_name' => 'H. Rudy Susmanto, S.Si.',
            'vice_bupati_name' => 'Ade Ruhandi, S.E.',
            'vision' => 'Visi A',
            'mission' => 'Misi A',
            'votes_count' => 0,
            'is_active' => true,
        ]);

        $this->voter = Voter::create([
            'district_id' => $this->district->id,
            'polling_station_id' => $this->pollingStation->id,
            'nik' => '3201010101010001',
            'name' => 'Budi Santoso',
            'has_voted' => false,
        ]);

        $this->superAdmin = User::create([
            'name' => 'Super Administrator',
            'email' => 'admin@bogorkab.go.id',
            'password' => bcrypt('AdminBogor2026!'),
            'role' => User::ROLE_SUPER_ADMIN,
        ]);
    }

    // =========================================================================
    // TITIK 1: Gerbang Akses Halaman Bilik Suara Server-Side Check
    // =========================================================================

    public function test_titik_1_direct_url_access_to_voting_booth_is_redirected_to_landing(): void
    {
        $response = $this->get(route('voting-booth.index'));

        $response->assertRedirect(route('landing'));
        $response->assertSessionHas('warning');
    }

    public function test_titik_1_expired_session_redirects_to_landing(): void
    {
        $response = $this->withSession([
            'verified_voter' => [
                'nik' => $this->voter->nik,
                'verified_at' => now()->subMinutes(20)->timestamp,
                'expires_at' => now()->subMinutes(5)->timestamp,
            ],
        ])->get(route('voting-booth.index'));

        $response->assertRedirect(route('landing'));
    }

    public function test_titik_1_valid_verified_session_allows_voting_booth_access(): void
    {
        $response = $this->withSession([
            'verified_voter' => [
                'nik' => $this->voter->nik,
                'verified_at' => now()->timestamp,
                'expires_at' => now()->addMinutes(15)->timestamp,
            ],
        ])->get(route('voting-booth.index'));

        $response->assertStatus(200);
        $response->assertSee('SURAT SUARA ELEKTRONIK');
    }

    public function test_titik_1_verifynik_endpoint_provisions_verified_session(): void
    {
        $response = $this->postJson(route('voting-booth.verify-nik'), [
            'nik' => $this->voter->nik,
        ]);

        $response->assertStatus(200);
        $response->assertSessionHas('verified_voter');
        $this->assertSame($this->voter->nik, session('verified_voter.nik'));
    }

    public function test_titik_1_submitvote_clears_verified_session_and_locks_quota(): void
    {
        $response = $this->withSession([
            'verified_voter' => [
                'nik' => $this->voter->nik,
                'verified_at' => now()->timestamp,
                'expires_at' => now()->addMinutes(15)->timestamp,
            ],
        ])->postJson(route('voting-booth.submit-vote'), [
            'nik' => $this->voter->nik,
            'candidate_id' => $this->candidate->id,
        ]);

        $response->assertStatus(200);
        $response->assertSessionMissing('verified_voter');
        $this->assertTrue($this->voter->fresh()->has_voted);
    }

    // =========================================================================
    // TITIK 2: Penghapusan Bypass Parameter ?demo=1
    // =========================================================================

    public function test_titik_2_landing_url_with_demo_query_does_not_unhide_verified_panels(): void
    {
        $response = $this->get('/?demo=1');

        $response->assertStatus(200);
        $html = $response->getContent();

        // Ensure the initial idle state is still displayed
        $this->assertStringContainsString('Belum ada pengecekan', $html);
        $this->assertStringContainsString('id="demoControls"', $html);
        $this->assertStringContainsString('class="hidden mt-4', $html);
    }

    public function test_titik_2_javascript_does_not_read_demo_query_param(): void
    {
        $jsContent = file_get_contents(resource_path('js/components/nik-verifier.js'));

        $this->assertStringNotContainsString("params.get('demo')", $jsContent, 'JS must not parse demo query parameter');
        $this->assertStringNotContainsString('demo=1', $jsContent, 'JS must not reference demo=1 bypass');
    }

    // =========================================================================
    // TITIK 3: Validasi Ketat Parameter API Kecamatan
    // =========================================================================

    public function test_titik_3_valid_district_id_returns_villages(): void
    {
        $response = $this->getJson(route('api.district.villages', $this->district->id));

        $response->assertStatus(200);
        $response->assertJsonStructure(['district' => ['id', 'name'], 'villages']);
    }

    public function test_titik_3_valid_district_name_returns_villages(): void
    {
        $response = $this->getJson(route('api.district.villages', 'Cibinong'));

        $response->assertStatus(200);
        $response->assertJsonStructure(['district' => ['id', 'name'], 'villages']);
    }

    public function test_titik_3_non_existent_district_returns_404(): void
    {
        $response = $this->getJson(route('api.district.villages', 'KecamatanFiktif'));

        $response->assertStatus(404);
    }

    public function test_titik_3_sql_injection_payload_in_district_parameter_returns_404(): void
    {
        $payloads = [
            "' OR '1'='1",
            '1; DROP TABLE districts; --',
            "Cibinong' UNION SELECT 1,2,3--",
            '<script>alert(1)</script>',
        ];

        foreach ($payloads as $payload) {
            $response = $this->getJson('/api/districts/'.urlencode($payload).'/villages');
            $response->assertStatus(404);
        }
    }

    public function test_titik_3_oversized_district_parameter_returns_404(): void
    {
        $oversized = str_repeat('A', 100);
        $response = $this->getJson('/api/districts/'.$oversized.'/villages');

        $response->assertStatus(404);
    }

    // =========================================================================
    // TITIK 4: Whitelist Filter Halaman Admin
    // =========================================================================

    public function test_titik_4_admin_audit_logs_safely_ignores_invalid_action_filter(): void
    {
        if (! Route::has('admin.audit-logs.index')) {
            $this->markTestSkipped('Audit log route has been deprecated/removed upstream.');
        }

        AuditLog::create([
            'user_id' => $this->superAdmin->id,
            'user_name' => $this->superAdmin->name,
            'user_role' => 'superadmin',
            'action' => 'candidate.created',
            'description' => 'Test candidate creation log',
            'ip_address' => '127.0.0.1',
        ]);

        // Malicious or unwhitelisted action filter
        $response = $this->actingAs($this->superAdmin)->get(route('admin.audit-logs.index', [
            'action' => "' OR '1'='1",
        ]));

        $response->assertStatus(200);
        // The unwhitelisted action must be ignored, returning regular logs without crashing
        $response->assertSee('Test candidate creation log');
    }

    public function test_titik_4_admin_regions_safely_ignores_invalid_dapil_and_status(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.regions.index', [
            'dapil' => "' OR 1=1; --",
            'status' => 'StatusNgawurBukanEnum',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Cibinong');
    }

    public function test_titik_4_admin_voters_safely_ignores_invalid_district_id_and_has_voted(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.voters.index', [
            'district_id' => 'bukan_angka_sql_injection',
            'has_voted' => 'malicious_boolean_injection',
        ]));

        $response->assertStatus(200);
        $response->assertSee($this->voter->masked_name);
        $response->assertSee('TPS-01-001');
    }

    // =========================================================================
    // TITIK 5: Penguncian Jalur Demo di Lingkungan Production
    // =========================================================================

    public function test_titik_5_demo_provisioning_is_disabled_in_production_environment(): void
    {
        $this->withoutMiddleware();

        // Simulate production environment
        $this->app->detectEnvironment(fn () => 'production');
        config(['app.demo_mode' => true]);

        // Query with unseeded dummy NIK in production must return 404
        $response = $this->postJson(route('voting-booth.verify-nik'), [
            'nik' => '3201999988887777',
        ]);

        $response->assertStatus(404);
        $this->assertDatabaseMissing('voters', ['nik' => '3201999988887777']);
    }

    public function test_titik_5_javascript_contains_no_client_side_dummy_records(): void
    {
        $jsContent = file_get_contents(resource_path('js/components/nik-verifier.js'));

        $this->assertStringNotContainsString('DUMMY_RECORDS', $jsContent, 'Client-side JS must not hold hardcoded voter records.');
    }
}
