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
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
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

        $this->withoutMiddleware(PreventRequestForgery::class);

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

        // Voting flows need an explicitly active phase since the fail-closed
        // Draft default replaced the silent "Berlangsung" fallback.
        ElectionSetting::create([
            'current_phase' => ElectionSetting::PHASE_BERLANGSUNG,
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
     * Requirement 4: Booth NIK verification workflow.
     */
    public function test_booth_verification_returns_eligible_status_and_binds_session(): void
    {
        $response = $this->postJson(route('voting-booth.verify-nik'), [
            'nik' => $this->voterA->nik,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'state' => 'eligible',
            'voter' => [
                'name' => 'Rian Pratama',
                'quota' => 1,
            ],
        ]);

        // The verified session is bound server-side to the exact NIK verified.
        $this->assertSame($this->voterA->nik, session('verified_voter.nik'));
    }

    public function test_booth_verification_rejects_unknown_nik(): void
    {
        // Bogor-prefix (3201) so the region gate passes and the DPT lookup misses:
        // out-of-region prefixes are rejected earlier by the region gate (422).
        $response = $this->postJson(route('voting-booth.verify-nik'), [
            'nik' => '3201999999999999',
        ]);

        $response->assertStatus(404);
        $response->assertJson([
            'success' => false,
            'state' => 'not_found',
        ]);
    }

    public function test_booth_verification_rejects_already_voted_nik(): void
    {
        $this->voterA->update([
            'has_voted' => true,
            'voted_at' => now()->subHours(2),
        ]);

        $response = $this->postJson(route('voting-booth.verify-nik'), [
            'nik' => $this->voterA->nik,
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'state' => 'already_voted',
        ]);
    }

    /**
     * Requirement 4: Safe vote casting, atomic counter increment, and receipt generation.
     */
    public function test_voter_can_cast_vote_securely_and_anonymously(): void
    {
        // 1. Verify NIK and open the server-bound booth session
        $verifyRes = $this->postJson(route('voting-booth.verify-nik'), ['nik' => $this->voterA->nik]);
        $verifyRes->assertStatus(200);

        // 2. Cast vote through the same session
        $castRes = $this->postJson(route('voting-booth.submit-vote'), [
            'nik' => $this->voterA->nik,
            'candidate_id' => $this->candidateA1->id,
        ]);

        $castRes->assertStatus(200);
        $castRes->assertJson([
            'success' => true,
        ]);

        $this->assertNotEmpty($castRes->json('receipt.code'));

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
        $session = [
            'verified_voter' => [
                'nik' => $this->voterA->nik,
                'verified_at' => now()->timestamp,
                'expires_at' => now()->addMinutes(15)->timestamp,
            ],
        ];

        // First vote
        $this->withSession($session)->postJson(route('voting-booth.submit-vote'), [
            'nik' => $this->voterA->nik,
            'candidate_id' => $this->candidateA1->id,
        ])->assertStatus(200);

        // Second attempt with a freshly restored session for the same NIK:
        // the DPT lock inside the transaction must refuse it.
        $secondAttempt = $this->withSession($session)->postJson(route('voting-booth.submit-vote'), [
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
        $response = $this->withSession([
            'verified_voter' => [
                'nik' => $this->voterA->nik,
                'verified_at' => now()->timestamp,
                'expires_at' => now()->addMinutes(15)->timestamp,
            ],
        ])->postJson(route('voting-booth.submit-vote'), [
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
     * Per-candidate tallies stay sealed until results are officially
     * published; village participation stays public the whole time.
     */
    public function test_village_recapitulation_returns_accurate_breakdown(): void
    {
        // Cast 1 vote for candidate A1
        $this->withSession([
            'verified_voter' => [
                'nik' => $this->voterA->nik,
                'verified_at' => now()->timestamp,
                'expires_at' => now()->addMinutes(15)->timestamp,
            ],
        ])->postJson(route('voting-booth.submit-vote'), [
            'nik' => $this->voterA->nik,
            'candidate_id' => $this->candidateA1->id,
        ])->assertStatus(200);

        // Before publication: participation is public, candidate tallies sealed.
        $response = $this->getJson(route('api.village.rekapitulasi', $this->villageA->id));

        $response->assertStatus(200);
        $response->assertJson([
            'village' => [
                'name' => 'Kelurahan Cibinong',
                'votes_count' => 1,
            ],
            'results_published' => false,
        ]);

        $this->assertNull($response->json('candidates.0.votes_count'));
        $this->assertNull($response->json('candidates.0.votes_count_formatted'));
        $this->assertNull($response->json('candidates.0.vote_percentage'));
        $this->assertNull($response->json('candidates.1.votes_count'));

        // After official publication the per-candidate tallies open up.
        ElectionSetting::current()->update(['is_results_published' => true]);

        $published = $this->getJson(route('api.village.rekapitulasi', $this->villageA->id));

        $published->assertStatus(200);
        $published->assertJson([
            'village' => [
                'votes_count' => 1,
            ],
            'results_published' => true,
        ]);

        $candidates = $published->json('candidates');
        $this->assertEquals(1, $candidates[0]['votes_count']);
        $this->assertEquals(100.0, $candidates[0]['vote_percentage']);
        $this->assertEquals(0, $candidates[1]['votes_count']);
    }

    /**
     * Security regression (village scope bypass): a voter with no registered
     * village must not be able to vote for any village-scoped candidate pair.
     */
    public function test_voter_without_village_cannot_vote_for_village_scoped_candidate(): void
    {
        $floatingVoter = Voter::create([
            'district_id' => $this->district->id,
            'polling_station_id' => $this->voterA->polling_station_id,
            'nik' => '3201010101010003',
            'name' => 'Warga Tanpa Desa',
            'has_voted' => false,
        ]);

        $response = $this->withSession([
            'verified_voter' => [
                'nik' => $floatingVoter->nik,
                'verified_at' => now()->timestamp,
                'expires_at' => now()->addMinutes(15)->timestamp,
            ],
        ])->postJson(route('voting-booth.submit-vote'), [
            'nik' => $floatingVoter->nik,
            'candidate_id' => $this->candidateA1->id,
        ]);

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
        $this->assertFalse($floatingVoter->fresh()->has_voted);
        $this->assertEquals(0, $this->candidateA1->fresh()->votes_count);
        $this->assertEquals(0, Vote::count());
    }

    /**
     * Security regression (stored XSS): candidate names never land in inline
     * event handlers; ballot cards carry data-booth-vote attributes instead.
     */
    public function test_booth_ballot_renders_candidate_names_without_inline_vote_handlers(): void
    {
        $this->candidateA1->update([
            'bupati_name' => 'Andi <img src=x onerror=alert(1)>',
            'vice_bupati_name' => 'Budi " onclick="alert(document.domain)',
        ]);

        $response = $this->withSession([
            'verified_voter' => [
                'nik' => $this->voterA->nik,
                'verified_at' => now()->timestamp,
                'expires_at' => now()->addMinutes(15)->timestamp,
            ],
        ])->get(route('voting-booth.index'));

        $response->assertStatus(200);

        $content = (string) $response->getContent();
        $this->assertStringContainsString('data-booth-vote=', $content);
        $this->assertStringNotContainsString('onclick="window.boothPromptVote', $content);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $content);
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
    public function test_voter_verification_endpoint_is_throttled(): void
    {
        // voting-booth.verify-nik has throttle:30,1
        for ($i = 1; $i <= 30; $i++) {
            $this->postJson(route('voting-booth.verify-nik'), ['nik' => '1111222233334444']);
        }

        // 31st attempt within same minute must be throttled (HTTP 429)
        $response = $this->postJson(route('voting-booth.verify-nik'), ['nik' => '1111222233334444']);
        $response->assertStatus(429);
    }

    /**
     * Security: booth casting and verification are blocked outside the Berlangsung phase.
     */
    public function test_vote_endpoints_are_rejected_when_election_is_closed(): void
    {
        ElectionSetting::current()->update(['current_phase' => ElectionSetting::PHASE_SELESAI]);

        $verify = $this->postJson(route('voting-booth.verify-nik'), ['nik' => $this->voterA->nik]);
        $verify->assertStatus(422);
        $verify->assertJson(['success' => false, 'state' => 'inactive']);

        $cast = $this->withSession([
            'verified_voter' => [
                'nik' => $this->voterA->nik,
                'verified_at' => now()->timestamp,
                'expires_at' => now()->addMinutes(15)->timestamp,
            ],
        ])->postJson(route('voting-booth.submit-vote'), [
            'nik' => $this->voterA->nik,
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

        $response = $this->withSession([
            'verified_voter' => [
                'nik' => $this->voterA->nik,
                'verified_at' => now()->timestamp,
                'expires_at' => now()->addMinutes(15)->timestamp,
            ],
        ])->postJson(route('voting-booth.submit-vote'), [
            'nik' => $this->voterA->nik,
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

    /**
     * Security regression (KRITIS fix): booth ballot submission is bound to the
     * server-side verified session. No session, a mismatched NIK, or an expired
     * session must all be refused before any DPT write happens.
     */
    public function test_submit_vote_is_rejected_without_a_matching_verified_session(): void
    {
        $secondVoter = Voter::create([
            'district_id' => $this->district->id,
            'village_id' => $this->villageA->id,
            'nik' => '3201010101010002',
            'name' => 'Warga Kedua',
            'has_voted' => false,
        ]);

        $session = [
            'verified_voter' => [
                'nik' => $this->voterA->nik,
                'verified_at' => now()->timestamp,
                'expires_at' => now()->addMinutes(15)->timestamp,
            ],
        ];

        // 1. No verified session at all → refused
        $this->postJson(route('voting-booth.submit-vote'), [
            'nik' => $this->voterA->nik,
            'candidate_id' => $this->candidateA1->id,
        ])->assertStatus(422)->assertJson([
            'success' => false,
            'state' => 'session_expired',
        ]);

        // 2. Session verified for voter A, ballot claims voter B's NIK → refused
        $this->withSession($session)->postJson(route('voting-booth.submit-vote'), [
            'nik' => $secondVoter->nik,
            'candidate_id' => $this->candidateA1->id,
        ])->assertStatus(422)->assertJson([
            'success' => false,
            'state' => 'session_expired',
        ]);

        // 3. Expired session → refused
        $this->withSession([
            'verified_voter' => [
                'nik' => $this->voterA->nik,
                'verified_at' => now()->subMinutes(20)->timestamp,
                'expires_at' => now()->subMinutes(5)->timestamp,
            ],
        ])->postJson(route('voting-booth.submit-vote'), [
            'nik' => $this->voterA->nik,
            'candidate_id' => $this->candidateA1->id,
        ])->assertStatus(422)->assertJson([
            'success' => false,
            'state' => 'session_expired',
        ]);

        // No vote was recorded anywhere
        $this->assertFalse($this->voterA->fresh()->has_voted);
        $this->assertFalse($secondVoter->fresh()->has_voted);
        $this->assertEquals(0, $this->candidateA1->fresh()->votes_count);
        $this->assertEquals(0, Vote::count());
    }
}
