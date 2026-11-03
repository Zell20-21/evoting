<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Candidate;
use App\Models\ElectionSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChallengerM3ElectionStressTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->superAdmin()->create([
            'email' => 'challenger.admin@bogorkab.go.id',
            'name' => 'Challenger Super Admin',
        ]);
    }

    /* =========================================================================
     * SECTION 1: CANDIDATE CRUD EMPIRICAL STRESS TESTS
     * ========================================================================= */

    /**
     * Stress-Test 1.1: Create valid candidate pair with image upload.
     * Verifies HTTP 302, DB record creation, public disk file storage, and audit log generation.
     */
    public function test_candidate_creation_with_valid_image_stores_file_and_audit_log(): void
    {
        Storage::fake('public');

        $photo = UploadedFile::fake()->image('paslon_resmi.jpg', 800, 800)->size(1500); // 1.5MB valid image

        $response = $this->actingAs($this->admin)->post(route('admin.candidates.store'), [
            'ballot_number' => 1,
            'bupati_name' => 'Dr. H. Rudy Susmanto, S.Si.',
            'vice_bupati_name' => 'Ade Ruhandi, S.E. (Jaro Ade)',
            'photo' => $photo,
            'vision' => 'Mewujudkan Kabupaten Bogor yang Maju, Sejahtera, dan Berkeadaban.',
            'mission' => "1. Pembangunan infrastruktur terpadu.\n2. Pendidikan dan kesehatan merata.",
            'party_endorsements' => 'Gerindra, Golkar, PPP, PAN, Demokrat',
            'is_active' => '1',
        ]);

        $response->assertStatus(302);
        $response->assertRedirect(route('admin.candidates.index'));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('candidates', [
            'ballot_number' => 1,
            'bupati_name' => 'Dr. H. Rudy Susmanto, S.Si.',
            'vice_bupati_name' => 'Ade Ruhandi, S.E. (Jaro Ade)',
            'party_endorsements' => 'Gerindra, Golkar, PPP, PAN, Demokrat',
            'is_active' => 1,
        ]);

        $candidate = Candidate::where('ballot_number', 1)->firstOrFail();
        $this->assertNotNull($candidate->photo_path);
        Storage::disk('public')->assertExists($candidate->photo_path);

        // Verify Audit Log
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'candidate.create',
            'user_id' => $this->admin->id,
            'target_type' => Candidate::class,
            'target_id' => $candidate->id,
        ]);

        $audit = AuditLog::where('action', 'candidate.create')->firstOrFail();
        $this->assertEquals(1, $audit->details['ballot_number']);
        $this->assertStringContainsString('Rudy Susmanto', $audit->description);
    }

    /**
     * Stress-Test 1.2: Duplicate ballot number rejection.
     * Verifies HTTP 302, validation error on 'ballot_number', and no duplicate record in DB.
     */
    public function test_candidate_creation_rejects_duplicate_ballot_number(): void
    {
        Candidate::create([
            'ballot_number' => 1,
            'bupati_name' => 'Paslon Satu Bupati',
            'vice_bupati_name' => 'Paslon Satu Wakil',
            'vision' => 'Visi Paslon Satu',
            'mission' => 'Misi Paslon Satu',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.candidates.store'), [
            'ballot_number' => 1,
            'bupati_name' => 'Paslon Penyerobot Bupati',
            'vice_bupati_name' => 'Paslon Penyerobot Wakil',
            'vision' => 'Visi Penyerobot',
            'mission' => 'Misi Penyerobot',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('ballot_number');
        $this->assertCount(1, Candidate::all());
        $this->assertDatabaseMissing('candidates', [
            'bupati_name' => 'Paslon Penyerobot Bupati',
        ]);
    }

    /**
     * Stress-Test 1.3: Candidate photo upload exceeding 2048 KB is rejected.
     * Verifies validation error on 'photo' and no orphaned file stored.
     */
    public function test_candidate_creation_rejects_photo_exceeding_2mb(): void
    {
        Storage::fake('public');

        // Create an image of 3000 KB (> 2048 KB limit)
        $oversizedPhoto = UploadedFile::fake()->image('huge_photo.jpg')->size(3000);

        $response = $this->actingAs($this->admin)->post(route('admin.candidates.store'), [
            'ballot_number' => 2,
            'bupati_name' => 'Calon Oversize',
            'vice_bupati_name' => 'Wakil Oversize',
            'photo' => $oversizedPhoto,
            'vision' => 'Visi',
            'mission' => 'Misi',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('photo');
        $this->assertDatabaseMissing('candidates', ['ballot_number' => 2]);
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    /**
     * Stress-Test 1.4: Non-image file upload is rejected.
     * Verifies validation failure on 'photo' when uploading PDF or text executable.
     */
    public function test_candidate_creation_rejects_non_image_file(): void
    {
        Storage::fake('public');

        $fakeDocument = UploadedFile::fake()->create('malicious_payload.pdf', 500, 'application/pdf');

        $response = $this->actingAs($this->admin)->post(route('admin.candidates.store'), [
            'ballot_number' => 2,
            'bupati_name' => 'Calon Fake Doc',
            'vice_bupati_name' => 'Wakil Fake Doc',
            'photo' => $fakeDocument,
            'vision' => 'Visi',
            'mission' => 'Misi',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('photo');
        $this->assertDatabaseMissing('candidates', ['ballot_number' => 2]);
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    /**
     * Stress-Test 1.5: Updating candidate with a new photo unlinks old photo and saves new photo.
     * Verifies old photo deletion, new photo persistence, and audit log tracking diffs.
     */
    public function test_candidate_update_with_new_photo_unlinks_old_photo_and_persists_new(): void
    {
        Storage::fake('public');

        // Step 1: Initial creation with initial photo
        $initialPhoto = UploadedFile::fake()->image('initial_photo.jpg', 400, 400)->size(500);
        $initialPath = $initialPhoto->store('candidates', 'public');

        $candidate = Candidate::create([
            'ballot_number' => 2,
            'bupati_name' => 'H. R. Bayu Syahjohan',
            'vice_bupati_name' => 'Musyafaur Rahman',
            'photo_path' => $initialPath,
            'vision' => 'Bogor Berkeadilan Sosial',
            'mission' => 'Misi Berkeadilan',
            'is_active' => true,
        ]);

        Storage::disk('public')->assertExists($initialPath);

        // Step 2: Update with replacement photo
        $newPhoto = UploadedFile::fake()->image('updated_photo.png', 600, 600)->size(800);

        $response = $this->actingAs($this->admin)->put(route('admin.candidates.update', $candidate), [
            'ballot_number' => 2,
            'bupati_name' => 'H. R. Bayu Syahjohan, S.E.',
            'vice_bupati_name' => 'Musyafaur Rahman (Kang Mus)',
            'photo' => $newPhoto,
            'vision' => 'Bogor Berkeadilan Sosial dan Bermartabat',
            'mission' => 'Misi Berkeadilan Terpadu',
            'is_active' => '1',
        ]);

        $response->assertStatus(302);
        $response->assertRedirect(route('admin.candidates.index'));

        $candidate->refresh();

        // Step 3: Verify old photo is unlinked and new photo exists
        Storage::disk('public')->assertMissing($initialPath);
        $this->assertNotNull($candidate->photo_path);
        $this->assertNotEquals($initialPath, $candidate->photo_path);
        Storage::disk('public')->assertExists($candidate->photo_path);

        // Step 4: Verify audit log recorded diff
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'candidate.update',
            'user_id' => $this->admin->id,
            'target_type' => Candidate::class,
            'target_id' => $candidate->id,
        ]);

        $audit = AuditLog::where('action', 'candidate.update')->latest()->firstOrFail();
        $this->assertEquals($initialPath, $audit->old_values['photo_path']);
        $this->assertEquals($candidate->photo_path, $audit->new_values['photo_path']);
    }

    /**
     * Stress-Test 1.6: Updating candidate without new photo preserves current photo.
     */
    public function test_candidate_update_without_new_photo_preserves_existing_photo(): void
    {
        Storage::fake('public');

        $photo = UploadedFile::fake()->image('keep_photo.jpg', 300, 300)->size(300);
        $existingPath = $photo->store('candidates', 'public');

        $candidate = Candidate::create([
            'ballot_number' => 3,
            'bupati_name' => 'Nama Lama',
            'vice_bupati_name' => 'Wakil Lama',
            'photo_path' => $existingPath,
            'vision' => 'Visi',
            'mission' => 'Misi',
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.candidates.update', $candidate), [
            'ballot_number' => 3,
            'bupati_name' => 'Nama Baru Diperbaiki',
            'vice_bupati_name' => 'Wakil Baru Diperbaiki',
            'vision' => 'Visi Baru',
            'mission' => 'Misi Baru',
            'is_active' => '1',
        ]);

        $response->assertStatus(302);
        $candidate->refresh();

        // Photo path must not be cleared or deleted
        $this->assertEquals($existingPath, $candidate->photo_path);
        Storage::disk('public')->assertExists($existingPath);
    }

    /**
     * Stress-Test 1.7: Updating candidate to conflict with another candidate's ballot number is rejected.
     */
    public function test_candidate_update_rejects_conflicting_ballot_number_with_other_candidate(): void
    {
        $candidate1 = Candidate::create([
            'ballot_number' => 1,
            'bupati_name' => 'Paslon 1',
            'vice_bupati_name' => 'Wakil 1',
            'vision' => 'Visi 1',
            'mission' => 'Misi 1',
        ]);

        $candidate2 = Candidate::create([
            'ballot_number' => 2,
            'bupati_name' => 'Paslon 2',
            'vice_bupati_name' => 'Wakil 2',
            'vision' => 'Visi 2',
            'mission' => 'Misi 2',
        ]);

        // Attempting to update candidate2 to ballot_number 1 (occupied by candidate1)
        $response = $this->actingAs($this->admin)->put(route('admin.candidates.update', $candidate2), [
            'ballot_number' => 1,
            'bupati_name' => 'Paslon 2 Hijack',
            'vice_bupati_name' => 'Wakil 2 Hijack',
            'vision' => 'Visi',
            'mission' => 'Misi',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('ballot_number');
        $this->assertEquals(2, $candidate2->fresh()->ballot_number);
    }

    /**
     * Stress-Test 1.8: Delete candidate unlinks photo and removes database record.
     * Verifies record deletion, storage cleanup, and audit log generation.
     */
    public function test_candidate_deletion_removes_record_and_unlinks_photo_and_logs_audit(): void
    {
        Storage::fake('public');

        $photo = UploadedFile::fake()->image('candidate_to_delete.jpg', 500, 500)->size(400);
        $storedPath = $photo->store('candidates', 'public');

        $candidate = Candidate::create([
            'ballot_number' => 4,
            'bupati_name' => 'Calon Dihapus',
            'vice_bupati_name' => 'Wakil Dihapus',
            'photo_path' => $storedPath,
            'vision' => 'Visi Dihapus',
            'mission' => 'Misi Dihapus',
        ]);

        Storage::disk('public')->assertExists($storedPath);

        $response = $this->actingAs($this->admin)->delete(route('admin.candidates.destroy', $candidate));

        $response->assertStatus(302);
        $response->assertRedirect(route('admin.candidates.index'));

        // DB record removed
        $this->assertDatabaseMissing('candidates', ['id' => $candidate->id]);

        // Storage file unlinked
        Storage::disk('public')->assertMissing($storedPath);

        // Audit log created
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'candidate.delete',
            'user_id' => $this->admin->id,
        ]);

        $audit = AuditLog::where('action', 'candidate.delete')->latest()->firstOrFail();
        $this->assertEquals(4, $audit->details['deleted_ballot_number']);
        $this->assertStringContainsString('Calon Dihapus', $audit->description);
    }

    /* =========================================================================
     * SECTION 2: ELECTION PHASE CONTROL EMPIRICAL STRESS TESTS
     * ========================================================================= */

    /**
     * Stress-Test 2.1: Transition sequentially through all allowed phases:
     * Draft -> Berlangsung -> Selesai -> Hasil Diumumkan.
     * Also tests reverse/alternate transitions:
     * Hasil Diumumkan -> Selesai -> Berlangsung -> Draft.
     */
    public function test_election_phase_transitions_through_all_allowed_states(): void
    {
        // Setup at least 2 candidates for Draft -> Berlangsung prerequisite
        Candidate::create([
            'ballot_number' => 1,
            'bupati_name' => 'Calon 1',
            'vice_bupati_name' => 'Wakil 1',
            'vision' => 'Visi 1',
            'mission' => 'Misi 1',
        ]);
        Candidate::create([
            'ballot_number' => 2,
            'bupati_name' => 'Calon 2',
            'vice_bupati_name' => 'Wakil 2',
            'vision' => 'Visi 2',
            'mission' => 'Misi 2',
        ]);

        $setting = ElectionSetting::current();
        $setting->update([
            'current_phase' => ElectionSetting::PHASE_DRAFT,
            'is_results_published' => false,
        ]);

        // --- Transition 1: Draft -> Berlangsung ---
        $res1 = $this->actingAs($this->admin)->put(route('admin.phases.update'), [
            'current_phase' => 'Berlangsung',
            'transition_reason' => 'Pemungutan suara serentak resmi dibuka di 15.288 TPS.',
        ]);
        $res1->assertStatus(302);
        $res1->assertSessionHasNoErrors();
        $this->assertEquals(ElectionSetting::PHASE_BERLANGSUNG, $setting->fresh()->current_phase);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'phase.transition',
            'user_id' => $this->admin->id,
        ]);

        // --- Transition 2: Berlangsung -> Selesai ---
        $res2 = $this->actingAs($this->admin)->put(route('admin.phases.update'), [
            'current_phase' => 'Selesai',
            'transition_reason' => 'Pemungutan suara ditutup pukul 13.00 WIB.',
        ]);
        $res2->assertStatus(302);
        $res2->assertSessionHasNoErrors();
        $this->assertEquals(ElectionSetting::PHASE_SELESAI, $setting->fresh()->current_phase);

        // --- Transition 3: Selesai -> Hasil Diumumkan ---
        $res3 = $this->actingAs($this->admin)->put(route('admin.phases.update'), [
            'current_phase' => 'Hasil Diumumkan',
            'transition_reason' => 'Pleno penetapan KPU selesai, hasil resmi dipublikasikan.',
        ]);
        $res3->assertStatus(302);
        $res3->assertSessionHasNoErrors();
        $this->assertEquals(ElectionSetting::PHASE_HASIL_DIUMUMKAN, $setting->fresh()->current_phase);
        // Verify automatic tabulation publication
        $this->assertTrue($setting->fresh()->is_results_published);
        $this->assertNotNull($setting->fresh()->published_at);

        // --- Allowed Reverse Transitions ---
        // Hasil Diumumkan -> Selesai
        $resRev1 = $this->actingAs($this->admin)->put(route('admin.phases.update'), [
            'current_phase' => 'Selesai',
            'transition_reason' => 'Peninjauan kembali hasil pleno.',
        ]);
        $resRev1->assertStatus(302);
        $resRev1->assertSessionHasNoErrors();
        $this->assertEquals(ElectionSetting::PHASE_SELESAI, $setting->fresh()->current_phase);

        // Selesai -> Berlangsung
        $resRev2 = $this->actingAs($this->admin)->put(route('admin.phases.update'), [
            'current_phase' => 'Berlangsung',
            'transition_reason' => 'Perpanjangan waktu pemungutan suara.',
        ]);
        $resRev2->assertStatus(302);
        $resRev2->assertSessionHasNoErrors();
        $this->assertEquals(ElectionSetting::PHASE_BERLANGSUNG, $setting->fresh()->current_phase);

        // Berlangsung -> Draft
        $resRev3 = $this->actingAs($this->admin)->put(route('admin.phases.update'), [
            'current_phase' => 'Draft',
            'transition_reason' => 'Reset ke tahap persiapan verifikasi ulang.',
        ]);
        $resRev3->assertStatus(302);
        $resRev3->assertSessionHasNoErrors();
        $this->assertEquals(ElectionSetting::PHASE_DRAFT, $setting->fresh()->current_phase);
    }

    /**
     * Stress-Test 2.2: Draft -> Berlangsung blocked if fewer than 2 candidates are registered.
     */
    public function test_draft_to_berlangsung_transition_blocked_when_candidates_fewer_than_two(): void
    {
        // Only 1 candidate registered
        Candidate::create([
            'ballot_number' => 1,
            'bupati_name' => 'Calon Tunggal',
            'vice_bupati_name' => 'Wakil Tunggal',
            'vision' => 'Visi',
            'mission' => 'Misi',
        ]);

        $setting = ElectionSetting::current();
        $setting->update(['current_phase' => ElectionSetting::PHASE_DRAFT]);

        $response = $this->actingAs($this->admin)->put(route('admin.phases.update'), [
            'current_phase' => 'Berlangsung',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('current_phase');
        $this->assertEquals(ElectionSetting::PHASE_DRAFT, $setting->fresh()->current_phase);
    }

    /**
     * Stress-Test 2.3: Invalid phase names (non-existent or malformed) rejected with validation error.
     */
    public function test_invalid_phase_name_rejected_by_validation(): void
    {
        $setting = ElectionSetting::current();
        $originalPhase = $setting->current_phase;

        $invalidPhases = [
            'InvalidPhaseName',
            'ArbitraryString',
            'HackedState',
            '12345',
            '',
        ];

        foreach ($invalidPhases as $invalidPhase) {
            $response = $this->actingAs($this->admin)->put(route('admin.phases.update'), [
                'current_phase' => $invalidPhase,
            ]);

            $response->assertStatus(302);
            $response->assertSessionHasErrors('current_phase');
            $this->assertEquals($originalPhase, $setting->fresh()->current_phase);
        }
    }

    /**
     * Stress-Test 2.4: Disallowed phase transitions rejected by business state machine.
     * Direct jumps that violate election integrity must be denied.
     */
    public function test_disallowed_state_machine_jumps_are_rejected(): void
    {
        $setting = ElectionSetting::current();

        // 1. Cannot jump Draft -> Selesai
        $setting->update(['current_phase' => ElectionSetting::PHASE_DRAFT]);
        $res1 = $this->actingAs($this->admin)->put(route('admin.phases.update'), [
            'current_phase' => 'Selesai',
        ]);
        $res1->assertStatus(302);
        $res1->assertSessionHasErrors('current_phase');
        $this->assertEquals(ElectionSetting::PHASE_DRAFT, $setting->fresh()->current_phase);

        // 2. Cannot jump Draft -> Hasil Diumumkan
        $res2 = $this->actingAs($this->admin)->put(route('admin.phases.update'), [
            'current_phase' => 'Hasil Diumumkan',
        ]);
        $res2->assertStatus(302);
        $res2->assertSessionHasErrors('current_phase');
        $this->assertEquals(ElectionSetting::PHASE_DRAFT, $setting->fresh()->current_phase);

        // 3. Cannot jump Berlangsung -> Hasil Diumumkan
        $setting->update(['current_phase' => ElectionSetting::PHASE_BERLANGSUNG]);
        $res3 = $this->actingAs($this->admin)->put(route('admin.phases.update'), [
            'current_phase' => 'Hasil Diumumkan',
        ]);
        $res3->assertStatus(302);
        $res3->assertSessionHasErrors('current_phase');
        $this->assertEquals(ElectionSetting::PHASE_BERLANGSUNG, $setting->fresh()->current_phase);
    }

    /**
     * Stress-Test 2.5: AuditLog captures all phase transitions with user identity and timestamps.
     */
    public function test_audit_log_captures_complete_phase_transition_metadata(): void
    {
        $setting = ElectionSetting::current();
        $setting->update(['current_phase' => ElectionSetting::PHASE_BERLANGSUNG]);

        $reason = 'Pleno penghitungan suara dimulai.';
        $this->actingAs($this->admin)->put(route('admin.phases.update'), [
            'current_phase' => 'Selesai',
            'transition_reason' => $reason,
        ]);

        $audit = AuditLog::where('action', 'phase.transition')->latest()->firstOrFail();

        $this->assertEquals($this->admin->id, $audit->user_id);
        $this->assertEquals($this->admin->name, $audit->user_name);
        $this->assertEquals(ElectionSetting::class, $audit->target_type);
        $this->assertEquals($setting->id, $audit->target_id);
        $this->assertEquals(ElectionSetting::PHASE_BERLANGSUNG, $audit->old_values['current_phase']);
        $this->assertEquals(ElectionSetting::PHASE_SELESAI, $audit->new_values['current_phase']);
        $this->assertEquals($reason, $audit->details['reason']);
        $this->assertNotNull($audit->created_at);
    }

    /* =========================================================================
     * SECTION 3: ACCESS CONTROL & UNAUTHORIZED MUTATION STRESS TESTS
     * ========================================================================= */

    /**
     * Stress-Test 3.1: Guest (unauthenticated) cannot store, update, or delete candidates.
     */
    public function test_guest_cannot_mutate_candidates(): void
    {
        $candidate = Candidate::create([
            'ballot_number' => 10,
            'bupati_name' => 'Target Guest',
            'vice_bupati_name' => 'Wakil Guest',
            'vision' => 'Visi',
            'mission' => 'Misi',
        ]);

        // Store attempt
        $resStore = $this->post(route('admin.candidates.store'), [
            'ballot_number' => 11,
            'bupati_name' => 'Hacker',
            'vice_bupati_name' => 'Hacker 2',
            'vision' => 'Visi',
            'mission' => 'Misi',
        ]);
        $resStore->assertStatus(302);
        $resStore->assertRedirect(route('admin.login'));
        $this->assertDatabaseMissing('candidates', ['ballot_number' => 11]);

        // Update attempt
        $resUpdate = $this->put(route('admin.candidates.update', $candidate), [
            'ballot_number' => 10,
            'bupati_name' => 'Hacked Name',
            'vice_bupati_name' => 'Hacked Vice',
            'vision' => 'Visi',
            'mission' => 'Misi',
        ]);
        $resUpdate->assertStatus(302);
        $resUpdate->assertRedirect(route('admin.login'));
        $this->assertEquals('Target Guest', $candidate->fresh()->bupati_name);

        // Delete attempt
        $resDelete = $this->delete(route('admin.candidates.destroy', $candidate));
        $resDelete->assertStatus(302);
        $resDelete->assertRedirect(route('admin.login'));
        $this->assertDatabaseHas('candidates', ['id' => $candidate->id]);
    }

    /**
     * Stress-Test 3.2: Non-admin regular user receives 403 Forbidden on candidate/phase mutations.
     */
    public function test_regular_user_cannot_mutate_candidates_or_phases(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        $candidate = Candidate::create([
            'ballot_number' => 12,
            'bupati_name' => 'Protected Candidate',
            'vice_bupati_name' => 'Protected Vice',
            'vision' => 'Visi',
            'mission' => 'Misi',
        ]);

        // Store candidate -> 403
        $this->actingAs($user)->post(route('admin.candidates.store'), [
            'ballot_number' => 13,
            'bupati_name' => 'Forbidden Store',
            'vice_bupati_name' => 'Forbidden Vice',
            'vision' => 'Visi',
            'mission' => 'Misi',
        ])->assertStatus(403);

        // Update candidate -> 403
        $this->actingAs($user)->put(route('admin.candidates.update', $candidate), [
            'ballot_number' => 12,
            'bupati_name' => 'Forbidden Update',
            'vice_bupati_name' => 'Forbidden Vice',
            'vision' => 'Visi',
            'mission' => 'Misi',
        ])->assertStatus(403);

        // Delete candidate -> 403
        $this->actingAs($user)->delete(route('admin.candidates.destroy', $candidate))
            ->assertStatus(403);

        // Update phase -> 403
        $this->actingAs($user)->put(route('admin.phases.update'), [
            'current_phase' => 'Selesai',
        ])->assertStatus(403);
    }
}
