<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\District;
use App\Models\ElectionSetting;
use App\Models\PollingStation;
use App\Models\User;
use App\Models\Village;
use App\Models\Vote;
use App\Models\Voter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class VotingAndVillageSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected District $district;

    protected Village $villageA;

    protected Village $villageB;

    protected Candidate $candidateA1;

    protected Candidate $candidateA2;

    protected Candidate $candidateB1;

    protected Voter $voterA;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear(sha1('127.0.0.1'));
        RateLimiter::clear('admin@bogorkab.go.id|127.0.0.1');

        $this->district = District::create([
            'name' => 'Cibinong',
            'dapil' => 'Dapil 1',
            'total_tps' => 10,
            'total_dpt' => 2500,
            'votes_count' => 0,
            'persentase' => 0.0,
            'status' => 'Sedang Berlangsung',
            'lat' => -6.4845,
            'lng' => 106.8340,
        ]);

        $this->villageA = Village::create([
            'district_id' => $this->district->id,
            'name' => 'Kelurahan Cibinong',
            'code' => 'VIL-01-001',
            'lat' => -6.4845,
            'lng' => 106.8340,
            'total_dpt' => 1250,
            'votes_count' => 0,
            'persentase' => 0.0,
            'status' => 'Sedang Berlangsung',
        ]);

        $this->villageB = Village::create([
            'district_id' => $this->district->id,
            'name' => 'Kelurahan Cirimekar',
            'code' => 'VIL-01-002',
            'lat' => -6.4820,
            'lng' => 106.8390,
            'total_dpt' => 1250,
            'votes_count' => 0,
            'persentase' => 0.0,
            'status' => 'Sedang Berlangsung',
        ]);

        $this->candidateA1 = Candidate::create([
            'village_id' => $this->villageA->id,
            'ballot_number' => 1,
            'bupati_name' => 'Calon Kades A1',
            'vice_bupati_name' => 'Calon Wakades A1',
            'vision' => 'Visi Desa A1',
            'mission' => 'Misi Desa A1',
            'votes_count' => 0,
            'is_active' => true,
        ]);

        $this->candidateA2 = Candidate::create([
            'village_id' => $this->villageA->id,
            'ballot_number' => 2,
            'bupati_name' => 'Calon Kades A2',
            'vice_bupati_name' => 'Calon Wakades A2',
            'vision' => 'Visi Desa A2',
            'mission' => 'Misi Desa A2',
            'votes_count' => 0,
            'is_active' => true,
        ]);

        // Candidate in village B with ballot_number 1 (Allowed: ballot number unique per village)
        $this->candidateB1 = Candidate::create([
            'village_id' => $this->villageB->id,
            'ballot_number' => 1,
            'bupati_name' => 'Calon Kades B1',
            'vice_bupati_name' => 'Calon Wakades B1',
            'vision' => 'Visi Desa B1',
            'mission' => 'Misi Desa B1',
            'votes_count' => 0,
            'is_active' => true,
        ]);

        $station = PollingStation::create([
            'district_id' => $this->district->id,
            'village_id' => $this->villageA->id,
            'tps_code' => 'TPS-01-001',
            'tps_number' => 1,
            'village_name' => 'Kelurahan Cibinong',
            'total_dpt' => 250,
            'votes_count' => 0,
            'status' => 'Sedang Berlangsung',
        ]);

        $this->voterA = Voter::create([
            'district_id' => $this->district->id,
            'village_id' => $this->villageA->id,
            'polling_station_id' => $station->id,
            'nik' => '3201010101010001',
            'name' => 'Rian Pratama',
            'has_voted' => false,
        ]);
    }

    /**
     * Requirement 1 & 2: Regional foundation and village relations.
     */
    public function test_villages_are_related_to_districts_tps_and_voters(): void
    {
        $this->assertEquals($this->district->id, $this->villageA->district->id);
        $this->assertTrue($this->district->villages->contains($this->villageA));

        $tps = PollingStation::first();
        $this->assertEquals($this->villageA->id, $tps->village->id);
        $this->assertEquals($this->villageA->id, $this->voterA->village->id);
    }

    /**
     * Requirement 3: Candidate ballot numbers are unique within the same village only.
     */
    public function test_candidate_ballot_number_can_be_repeated_in_different_villages(): void
    {
        // Both village A and village B have a candidate with ballot_number = 1
        $this->assertEquals(1, $this->candidateA1->ballot_number);
        $this->assertEquals(1, $this->candidateB1->ballot_number);
        $this->assertNotEquals($this->candidateA1->village_id, $this->candidateB1->village_id);
    }

    public function test_candidate_creation_rejects_duplicate_ballot_number_in_same_village(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $response = $this->actingAs($admin)->post(route('admin.candidates.store'), [
            'village_id' => $this->villageA->id,
            'ballot_number' => 1, // Already exists in village A
            'bupati_name' => 'Calon Duplikat Kades',
            'vice_bupati_name' => 'Calon Duplikat Wakades',
            'vision' => 'Visi Duplikat',
            'mission' => 'Misi Duplikat',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('ballot_number');
    }

    /**
     * Requirement 4: Voter verification workflow.
     */
    public function test_voter_verification_returns_eligible_status_and_village_candidates(): void
    {
        $response = $this->postJson(route('vote.verify'), [
            'nik' => '3201010101010001',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'status' => 'belum_memilih',
            'voter' => [
                'village_name' => 'Kelurahan Cibinong',
                'district_name' => 'Cibinong',
            ],
        ]);

        $this->assertNotEmpty($response->json('voting_token'));
        $candidates = $response->json('candidates');
        $this->assertCount(2, $candidates);
        $this->assertEquals('Calon Kades A1', $candidates[0]['kades_name']);
    }

    public function test_voter_verification_rejects_unknown_nik(): void
    {
        // Bogor-prefix (3201) so the region gate passes and the DPT lookup misses:
        // out-of-region prefixes are now rejected earlier by the region gate (422).
        $response = $this->postJson(route('vote.verify'), [
            'nik' => '3201999999999999',
        ]);

        $response->assertStatus(404);
        $response->assertJson([
            'success' => false,
            'status' => 'tidak_ditemukan',
        ]);
    }

    public function test_voter_verification_rejects_already_voted_nik(): void
    {
        $this->voterA->update([
            'has_voted' => true,
            'voted_at' => now()->subHours(2),
        ]);

        $response = $this->postJson(route('vote.verify'), [
            'nik' => $this->voterA->nik,
        ]);

        $response->assertStatus(400);
        $response->assertJson([
            'success' => false,
            'status' => 'sudah_memilih',
        ]);
    }

    /**
     * Requirement 4: Safe vote casting, atomic counter increment, and receipt generation.
     */
    public function test_voter_can_cast_vote_securely_and_anonymously(): void
    {
        // 1. Verify and obtain token
        $verifyRes = $this->postJson(route('vote.verify'), ['nik' => $this->voterA->nik]);
        $token = $verifyRes->json('voting_token');

        // 2. Cast vote
        $castRes = $this->postJson(route('vote.cast'), [
            'voting_token' => $token,
            'candidate_id' => $this->candidateA1->id,
        ]);

        $castRes->assertStatus(200);
        $castRes->assertJson([
            'success' => true,
        ]);

        $this->assertNotEmpty($castRes->json('receipt.ballot_hash'));

        // 3. Voter marked as voted
        $this->voterA->refresh();
        $this->assertTrue($this->voterA->has_voted);
        $this->assertNotNull($this->voterA->voted_at);

        // 4. Candidate vote incremented
        $this->candidateA1->refresh();
        $this->assertEquals(1, $this->candidateA1->votes_count);

        // 5. Village vote incremented
        $this->villageA->refresh();
        $this->assertEquals(1, $this->villageA->votes_count);

        // 6. District vote incremented
        $this->district->refresh();
        $this->assertEquals(1, $this->district->votes_count);

        // 7. Anonymous vote recorded in DB
        $this->assertDatabaseHas('votes', [
            'candidate_id' => $this->candidateA1->id,
            'village_id' => $this->villageA->id,
            'district_id' => $this->district->id,
        ]);
    }

    /**
     * Requirement 4: Prevention of double voting.
     */
    public function test_double_voting_is_strictly_prevented(): void
    {
        // First vote
        $this->postJson(route('vote.cast'), [
            'nik' => $this->voterA->nik,
            'candidate_id' => $this->candidateA1->id,
        ])->assertStatus(200);

        // Attempting second vote with same NIK
        $secondAttempt = $this->postJson(route('vote.cast'), [
            'nik' => $this->voterA->nik,
            'candidate_id' => $this->candidateA2->id,
        ]);

        $secondAttempt->assertStatus(422);
        $secondAttempt->assertJson([
            'success' => false,
        ]);

        // Assert candidate 2 has 0 votes, candidate 1 has 1 vote
        $this->assertEquals(1, $this->candidateA1->fresh()->votes_count);
        $this->assertEquals(0, $this->candidateA2->fresh()->votes_count);
        $this->assertEquals(1, Vote::count());
    }

    public function test_voter_cannot_vote_for_candidate_from_different_village(): void
    {
        $response = $this->postJson(route('vote.cast'), [
            'nik' => $this->voterA->nik,
            'candidate_id' => $this->candidateB1->id, // Belongs to village B
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
        ]);
        $this->assertFalse($this->voterA->fresh()->has_voted);
    }

    /**
     * Requirement 5: Vote tabulation per village and per candidate.
     */
    public function test_village_recapitulation_returns_accurate_breakdown(): void
    {
        // Cast 1 vote for candidate A1
        $this->postJson(route('vote.cast'), [
            'nik' => $this->voterA->nik,
            'candidate_id' => $this->candidateA1->id,
        ]);

        $response = $this->getJson(route('api.village.rekapitulasi', $this->villageA->id));

        $response->assertStatus(200);
        $response->assertJson([
            'village' => [
                'name' => 'Kelurahan Cibinong',
                'votes_count' => 1,
            ],
        ]);

        $candidates = $response->json('candidates');
        $this->assertEquals(1, $candidates[0]['votes_count']);
        $this->assertEquals(100.0, $candidates[0]['vote_percentage']);
        $this->assertEquals(0, $candidates[1]['votes_count']);
    }

    /**
     * Requirement 6: District villages API for minimap zoom.
     */
    public function test_district_villages_api_returns_all_villages_and_candidates(): void
    {
        $response = $this->getJson(route('api.district.villages', $this->district->id));

        $response->assertStatus(200);
        $response->assertJsonCount(2, 'villages');
        $response->assertJsonStructure([
            'district' => ['id', 'name', 'lat', 'lng', 'total_villages'],
            'villages' => [
                '*' => ['id', 'name', 'lat', 'lng', 'total_dpt', 'votes_count', 'persentase', 'candidates'],
            ],
        ]);
    }

    /**
     * Requirement 7: Rate limiting protection.
     */
    public function test_vote_verification_endpoint_is_throttled(): void
    {
        // Route has throttle:15,1
        for ($i = 1; $i <= 15; $i++) {
            $this->postJson(route('vote.verify'), ['nik' => '1111222233334444']);
        }

        // 16th attempt within same minute must be throttled (HTTP 429)
        $response = $this->postJson(route('vote.verify'), ['nik' => '1111222233334444']);
        $response->assertStatus(429);
    }

    /**
     * Security: vote casting and verification are blocked outside the Berlangsung phase.
     */
    public function test_vote_endpoints_are_rejected_when_election_is_closed(): void
    {
        ElectionSetting::current()->update(['current_phase' => ElectionSetting::PHASE_SELESAI]);

        $verify = $this->postJson(route('vote.verify'), ['nik' => '3201010101010001']);
        $verify->assertStatus(422);
        $verify->assertJson(['success' => false, 'status' => 'tidak_aktif']);

        $cast = $this->postJson(route('vote.cast'), [
            'nik' => '3201010101010001',
            'candidate_id' => $this->candidateA1->id,
        ]);
        $cast->assertStatus(422);
        $cast->assertJson(['success' => false]);

        $this->assertFalse($this->voterA->fresh()->has_voted);
        $this->assertEquals(0, $this->candidateA1->fresh()->votes_count);
        $this->assertEquals(0, Vote::count());
    }

    /**
     * Security: inactive candidate pairs cannot receive votes.
     */
    public function test_vote_cast_rejects_inactive_candidate(): void
    {
        $this->candidateA1->update(['is_active' => false]);

        $response = $this->postJson(route('vote.cast'), [
            'nik' => '3201010101010001',
            'candidate_id' => $this->candidateA1->id,
        ]);

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
        $this->assertFalse($this->voterA->fresh()->has_voted);
        $this->assertEquals(0, $this->candidateA1->fresh()->votes_count);
        $this->assertEquals(0, Vote::count());
    }

    /**
     * Security: responses carry baseline hardening headers.
     */
    public function test_responses_include_security_hardening_headers(): void
    {
        $response = $this->get(route('landing'));

        $response->assertStatus(200);
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertSame('SAMEORIGIN', $response->headers->get('X-Frame-Options'));
        $this->assertSame('strict-origin-when-cross-origin', $response->headers->get('Referrer-Policy'));
        $this->assertSame(
            'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
            $response->headers->get('Permissions-Policy')
        );
    }
}
