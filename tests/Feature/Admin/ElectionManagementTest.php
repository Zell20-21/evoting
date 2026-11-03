<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Candidate;
use App\Models\District;
use App\Models\ElectionSetting;
use App\Models\PollingStation;
use App\Models\User;
use App\Models\Voter;
use Database\Seeders\CandidateSeeder;
use Database\Seeders\DistrictSeeder;
use Database\Seeders\ElectionSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ElectionManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->superAdmin()->create([
            'email' => 'admin@bogorkab.go.id',
            'name' => 'Super Administrator',
        ]);
    }

    /**
     * Test that unauthenticated users are redirected from all M3 admin modules.
     */
    public function test_unauthenticated_users_are_redirected_from_all_m3_modules(): void
    {
        $routes = [
            route('admin.phases.index'),
            route('admin.candidates.index'),
            route('admin.candidates.create'),
            route('admin.regions.index'),
            route('admin.voters.index'),
            route('admin.tabulation.index'),
            route('admin.audit-logs.index'),
        ];

        foreach ($routes as $url) {
            $response = $this->get($url);
            $response->assertStatus(302);
            $response->assertRedirect(route('admin.login'));
        }
    }

    /**
     * Test that non-admin users receive 403 Forbidden.
     */
    public function test_non_admin_users_receive_403_on_m3_modules(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        $routes = [
            route('admin.phases.index'),
            route('admin.candidates.index'),
            route('admin.regions.index'),
            route('admin.voters.index'),
            route('admin.tabulation.index'),
            route('admin.audit-logs.index'),
        ];

        foreach ($routes as $url) {
            $response = $this->actingAs($user)->get($url);
            $response->assertStatus(403);
        }
    }

    /**
     * Test Super Admin can view election phases index.
     */
    public function test_super_admin_can_view_election_phases_index(): void
    {
        $this->seed(ElectionSettingSeeder::class);

        $response = $this->actingAs($this->admin)->get(route('admin.phases.index'));

        $response->assertStatus(200);
        $response->assertSee('Kontrol &amp; Transisi Fase Pemilihan', false);
        $response->assertSee('Fase 1: Persiapan');
        $response->assertSee('Fase 2: Pemungutan Suara Aktif');
        $response->assertSee('Fase 3: Pemungutan Suara Selesai');
        $response->assertSee('Fase 4: Hasil Resmi Diumumkan');
    }

    /**
     * Test Super Admin can update election phase to valid next phase with audit log.
     */
    public function test_super_admin_can_update_election_phase_to_valid_next_phase(): void
    {
        $setting = ElectionSetting::current();
        $setting->update(['current_phase' => ElectionSetting::PHASE_BERLANGSUNG]);

        $response = $this->actingAs($this->admin)->put(route('admin.phases.update'), [
            'current_phase' => 'Selesai',
            'transition_reason' => 'Pemungutan suara 15.288 TPS telah ditutup pukul 13.00 WIB.',
        ]);

        $response->assertStatus(302);
        $response->assertRedirect(route('admin.phases.index'));
        $response->assertSessionHas('status');

        $this->assertEquals(ElectionSetting::PHASE_SELESAI, $setting->fresh()->current_phase);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'phase.transition',
            'user_id' => $this->admin->id,
        ]);
    }

    /**
     * Test invalid phase transition is rejected with validation error.
     */
    public function test_invalid_phase_transition_is_rejected_with_validation_error(): void
    {
        $setting = ElectionSetting::current();
        $setting->update(['current_phase' => ElectionSetting::PHASE_DRAFT]);

        // Transitioning directly from Draft to Selesai is disallowed
        $response = $this->actingAs($this->admin)->put(route('admin.phases.update'), [
            'current_phase' => 'Selesai',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('current_phase');
        $this->assertEquals(ElectionSetting::PHASE_DRAFT, $setting->fresh()->current_phase);
    }

    /**
     * Test Super Admin can view candidate management list.
     */
    public function test_super_admin_can_view_candidates_list(): void
    {
        $this->seed(CandidateSeeder::class);

        $response = $this->actingAs($this->admin)->get(route('admin.candidates.index'));

        $response->assertStatus(200);
        $response->assertSee('H. Rudy Susmanto, S.Si.');
        $response->assertSee('Ade Ruhandi, S.E. (Jaro Ade)');
        $response->assertSee('H. R. Bayu Syahjohan');
        $response->assertSee('Musyafaur Rahman (Kang Mus)');
    }

    /**
     * Test Super Admin can view candidate create form.
     */
    public function test_super_admin_can_view_candidate_create_form(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.candidates.create'));

        $response->assertStatus(200);
        $response->assertSee('Daftarkan Pasangan Calon Baru');
        $response->assertSee('Nomor Urut Paslon');
        $response->assertSee('Nama Calon Bupati');
    }

    /**
     * Test Super Admin can store new candidate pair with audit log.
     */
    public function test_super_admin_can_store_new_candidate_pair_with_audit_log(): void
    {
        Storage::fake('public');

        $photo = UploadedFile::fake()->image('paslon-test.jpg', 600, 600);

        $response = $this->actingAs($this->admin)->post(route('admin.candidates.store'), [
            'ballot_number' => 3,
            'bupati_name' => 'Dr. H. Ahmad Fauzi',
            'vice_bupati_name' => 'Ir. Hj. Siti Nurhaliza',
            'photo' => $photo,
            'vision' => 'Bogor Cerdas dan Berkeadaban.',
            'mission' => "1. Pendidikan gratis berkualitas.\n2. Infrastruktur ramah lingkungan.",
            'party_endorsements' => 'Koalisi Independen',
            'is_active' => '1',
        ]);

        $response->assertStatus(302);
        $response->assertRedirect(route('admin.candidates.index'));

        $this->assertDatabaseHas('candidates', [
            'ballot_number' => 3,
            'bupati_name' => 'Dr. H. Ahmad Fauzi',
            'vice_bupati_name' => 'Ir. Hj. Siti Nurhaliza',
        ]);

        $candidate = Candidate::where('ballot_number', 3)->first();
        $this->assertNotNull($candidate->photo_path);
        Storage::disk('public')->assertExists($candidate->photo_path);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'candidate.create',
            'user_id' => $this->admin->id,
        ]);
    }

    /**
     * Test store candidate rejects duplicate ballot number.
     */
    public function test_store_candidate_rejects_duplicate_ballot_number(): void
    {
        Candidate::create([
            'ballot_number' => 1,
            'bupati_name' => 'Calon 1',
            'vice_bupati_name' => 'Wakil 1',
            'vision' => 'Visi 1',
            'mission' => 'Misi 1',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.candidates.store'), [
            'ballot_number' => 1,
            'bupati_name' => 'Calon Duplikat',
            'vice_bupati_name' => 'Wakil Duplikat',
            'vision' => 'Visi',
            'mission' => 'Misi',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('ballot_number');
    }

    /**
     * Test Super Admin can edit and update candidate pair.
     */
    public function test_super_admin_can_update_candidate_pair(): void
    {
        $candidate = Candidate::create([
            'ballot_number' => 5,
            'bupati_name' => 'Nama Lama',
            'vice_bupati_name' => 'Wakil Lama',
            'vision' => 'Visi Lama',
            'mission' => 'Misi Lama',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.candidates.edit', $candidate));
        $response->assertStatus(200);
        $response->assertSee('Edit Paslon No. 5');

        $updateResponse = $this->actingAs($this->admin)->put(route('admin.candidates.update', $candidate), [
            'ballot_number' => 5,
            'bupati_name' => 'Nama Baru Diperbarui',
            'vice_bupati_name' => 'Wakil Baru Diperbarui',
            'vision' => 'Visi Baru',
            'mission' => 'Misi Baru',
            'party_endorsements' => 'Partai Baru',
            'is_active' => '1',
        ]);

        $updateResponse->assertStatus(302);
        $updateResponse->assertRedirect(route('admin.candidates.index'));

        $this->assertDatabaseHas('candidates', [
            'id' => $candidate->id,
            'bupati_name' => 'Nama Baru Diperbarui',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'candidate.update',
            'user_id' => $this->admin->id,
        ]);
    }

    /**
     * Test Super Admin can delete candidate pair with audit log.
     */
    public function test_super_admin_can_delete_candidate_pair(): void
    {
        $candidate = Candidate::create([
            'ballot_number' => 9,
            'bupati_name' => 'Calon Dihapus',
            'vice_bupati_name' => 'Wakil Dihapus',
            'vision' => 'Visi',
            'mission' => 'Misi',
        ]);

        $response = $this->actingAs($this->admin)->delete(route('admin.candidates.destroy', $candidate));

        $response->assertStatus(302);
        $response->assertRedirect(route('admin.candidates.index'));

        $this->assertDatabaseMissing('candidates', ['id' => $candidate->id]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'candidate.delete',
            'user_id' => $this->admin->id,
        ]);
    }

    /**
     * Test Super Admin can view regions and filter by dapil and status.
     */
    public function test_super_admin_can_view_regions_and_filter(): void
    {
        $this->seed(DistrictSeeder::class);

        $response = $this->actingAs($this->admin)->get(route('admin.regions.index'));

        $response->assertStatus(200);
        $response->assertSee('Tata Kelola Wilayah &amp; TPS', false);
        $response->assertSee('Cibinong');
        $response->assertSee('Gunung Putri');

        // Test filter by dapil
        $filterResponse = $this->actingAs($this->admin)->get(route('admin.regions.index', ['dapil' => 'Dapil 1']));
        $filterResponse->assertStatus(200);
        $filterResponse->assertSee('Cibinong');

        // Test search by query
        $searchResponse = $this->actingAs($this->admin)->get(route('admin.regions.index', ['q' => 'Jonggol']));
        $searchResponse->assertStatus(200);
        $searchResponse->assertSee('Jonggol');
    }

    /**
     * Test Super Admin can view voters list and search by NIK.
     */
    public function test_super_admin_can_view_voters_list_and_search(): void
    {
        $district = District::create([
            'name' => 'Kecamatan Uji',
            'dapil' => 'Dapil 1',
            'total_tps' => 10,
            'total_dpt' => 2500,
            'lat' => -6.5,
            'lng' => 106.8,
        ]);

        $station = PollingStation::create([
            'district_id' => $district->id,
            'tps_code' => 'TPS-UJI-001',
            'tps_number' => 1,
            'total_dpt' => 250,
            'votes_count' => 100,
        ]);

        $voter = Voter::create([
            'district_id' => $district->id,
            'polling_station_id' => $station->id,
            'nik' => '3201999988880001',
            'name' => 'Budi Santoso',
            'has_voted' => true,
            'voted_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.voters.index'));

        $response->assertStatus(200);
        $response->assertSee('Verifikasi DPT &amp; Status Pemilih', false);
        // Assert masked NIK and masked name are rendered
        $response->assertSee($voter->masked_nik);
        $response->assertSee($voter->masked_name);

        // Search by NIK
        $searchResponse = $this->actingAs($this->admin)->get(route('admin.voters.index', ['q' => '3201999988880001']));
        $searchResponse->assertStatus(200);
        $searchResponse->assertSee($voter->masked_nik);
    }

    /**
     * Test Super Admin can view tabulation overview and toggle publication.
     */
    public function test_super_admin_can_view_tabulation_and_toggle_publication(): void
    {
        $setting = ElectionSetting::current();
        $setting->update(['is_results_published' => false]);

        $response = $this->actingAs($this->admin)->get(route('admin.tabulation.index'));
        $response->assertStatus(200);
        $response->assertSee('Rekapitulasi &amp; Publikasi Tabulasi', false);
        $response->assertSee('Terkunci (Internal Admin)');

        // Toggle publication
        $toggleResponse = $this->actingAs($this->admin)->post(route('admin.tabulation.toggle'));
        $toggleResponse->assertStatus(302);
        $toggleResponse->assertRedirect(route('admin.tabulation.index'));

        $this->assertTrue($setting->fresh()->is_results_published);
        $this->assertNotNull($setting->fresh()->published_at);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'tabulation.publish',
            'user_id' => $this->admin->id,
        ]);

        // Toggle back to unpublish
        $toggleBackResponse = $this->actingAs($this->admin)->post(route('admin.tabulation.toggle'));
        $toggleBackResponse->assertStatus(302);

        $this->assertFalse($setting->fresh()->is_results_published);
        $this->assertNull($setting->fresh()->published_at);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'tabulation.unpublish',
            'user_id' => $this->admin->id,
        ]);
    }

    /**
     * Test Super Admin can view audit logs trail and filter.
     */
    public function test_super_admin_can_view_audit_logs_trail_and_filter(): void
    {
        AuditLog::record(
            action: 'test.action',
            description: 'Uji coba aksi audit logging khusus.',
            target: null,
            userId: $this->admin->id
        );

        $response = $this->actingAs($this->admin)->get(route('admin.audit-logs.index'));

        $response->assertStatus(200);
        $response->assertSee('Log Audit &amp; Jejak Aktivitas Admin', false);
        $response->assertSee('test.action');
        $response->assertSee('Uji coba aksi audit logging khusus.');

        // Test filter by action
        $filterResponse = $this->actingAs($this->admin)->get(route('admin.audit-logs.index', ['action' => 'test.action']));
        $filterResponse->assertStatus(200);
        $filterResponse->assertSee('test.action');
    }
}
