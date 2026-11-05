<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\District;
use App\Models\ElectionSetting;
use App\Models\PollingStation;
use App\Models\Village;
use App\Models\Voter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VotingBoothTest extends TestCase
{
    use RefreshDatabase;

    protected District $district;

    protected PollingStation $pollingStation;

    protected Candidate $candidate1;

    protected Candidate $candidate2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        ElectionSetting::firstOrCreate(
            ['id' => 1],
            [
                'title' => 'Pemilihan Bupati dan Wakil Bupati Kabupaten Bogor',
                'current_phase' => ElectionSetting::PHASE_BERLANGSUNG,
                'is_results_published' => false,
                'total_dpt' => 3889441,
                'total_tps' => 15288,
            ]
        );

        $this->district = District::create([
            'name' => 'Cibinong',
            'dapil' => 'Dapil 1',
            'total_tps' => 380,
            'total_dpt' => 95000,
            'votes_count' => 0,
            'status' => 'Sedang Berlangsung',
            'lat' => -6.4815,
            'lng' => 106.8536,
        ]);

        $this->pollingStation = PollingStation::create([
            'district_id' => $this->district->id,
            'tps_code' => 'CBN-001',
            'tps_number' => 1,
            'village_name' => 'Ciriung',
            'total_dpt' => 300,
            'votes_count' => 0,
            'status' => 'Buka',
        ]);

        $this->candidate1 = Candidate::create([
            'ballot_number' => 1,
            'bupati_name' => 'H. Rudy Susmanto, S.Si.',
            'vice_bupati_name' => 'Ade Ruhandi, S.E. (Jaro Ade)',
            'vision' => 'Bogor Maju dan Berkeadaban',
            'mission' => 'Meningkatkan kualitas SDM dan ekonomi',
            'party_endorsements' => 'Gerindra, Golkar, PPP, PAN',
            'votes_count' => 100,
            'vote_percentage' => 50.0,
            'is_active' => true,
        ]);

        $this->candidate2 = Candidate::create([
            'ballot_number' => 2,
            'bupati_name' => 'H. R. Bayu Syahjohan',
            'vice_bupati_name' => 'Musyafaur Rahman (Kang Mus)',
            'vision' => 'Bogor Bangkit Berintegritas',
            'mission' => 'Birokrasi melayani dan peningkatan kesejahteraan',
            'party_endorsements' => 'PDI Perjuangan',
            'votes_count' => 100,
            'vote_percentage' => 50.0,
            'is_active' => true,
        ]);
    }

    /**
     * Test that direct URL access without NIK verification redirects to landing.
     */
    public function test_voting_booth_screen_redirects_to_landing_when_unverified(): void
    {
        $response = $this->get(route('voting-booth.index'));

        $response->assertRedirect(route('landing'));
    }

    /**
     * Test that the digital voting booth page can be loaded after valid NIK verification.
     */
    public function test_voting_booth_screen_renders_successfully(): void
    {
        $response = $this->withSession([
            'verified_voter' => [
                'nik' => '3201010101010001',
                'verified_at' => now()->timestamp,
                'expires_at' => now()->addMinutes(15)->timestamp,
            ],
        ])->get(route('voting-booth.index'));

        $response->assertStatus(200);
        $response->assertSee('SURAT SUARA ELEKTRONIK');
        $response->assertSee('TAHAP 1: VERIFIKASI HAK PILIH');
        $response->assertSee('H. Rudy Susmanto, S.Si.');
        $response->assertSee('H. R. Bayu Syahjohan');
    }

    /**
     * Test that inactive election phase warns user on voting booth screen.
     */
    public function test_voting_booth_screen_shows_inactive_warning_when_phase_is_not_berlangsung(): void
    {
        ElectionSetting::current()->update(['current_phase' => ElectionSetting::PHASE_DRAFT]);

        $response = $this->withSession([
            'verified_voter' => [
                'nik' => '3201010101010001',
                'verified_at' => now()->timestamp,
                'expires_at' => now()->addMinutes(15)->timestamp,
            ],
        ])->get(route('voting-booth.index'));

        $response->assertStatus(200);
        $response->assertSee('Bilik Pemungutan Suara Sedang Ditutup');
        $response->assertSee('Draft');
    }

    /**
     * Test that NIK validation rejects empty or malformed input.
     */
    public function test_verify_nik_rejects_empty_or_malformed_nik(): void
    {
        $response = $this->postJson(route('voting-booth.verify-nik'), [
            'nik' => '12345',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['nik']);
    }

    /**
     * Test that NIK verification returns 404 for unregistered NIK.
     */
    public function test_verify_nik_returns_404_when_nik_is_not_registered_in_dpt(): void
    {
        $response = $this->postJson(route('voting-booth.verify-nik'), [
            'nik' => '3201010101019999',
        ]);

        $response->assertStatus(404);
        $response->assertJson([
            'success' => false,
            'state' => 'not_found',
        ]);
    }

    /**
     * Test that NIK verification returns 422 if citizen has already voted.
     */
    public function test_verify_nik_returns_422_when_citizen_has_already_voted(): void
    {
        Voter::create([
            'district_id' => $this->district->id,
            'polling_station_id' => $this->pollingStation->id,
            'nik' => '3201010101010001',
            'name' => 'Warga Sudah Nyoblos',
            'has_voted' => true,
            'voted_at' => now()->subHours(2),
        ]);

        $response = $this->postJson(route('voting-booth.verify-nik'), [
            'nik' => '3201010101010001',
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'state' => 'already_voted',
        ]);
    }

    /**
     * Test that NIK verification succeeds with 1 voting quota for eligible citizen.
     */
    public function test_verify_nik_succeeds_with_quota_1_for_eligible_citizen(): void
    {
        Voter::create([
            'district_id' => $this->district->id,
            'polling_station_id' => $this->pollingStation->id,
            'nik' => '3201010101010002',
            'name' => 'Ahmad Syarif',
            'has_voted' => false,
        ]);

        $response = $this->postJson(route('voting-booth.verify-nik'), [
            'nik' => '3201010101010002',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'state' => 'eligible',
            'voter' => [
                'name' => 'Ahmad Syarif',
                'quota' => 1,
            ],
        ]);
    }

    /**
     * Test that submit vote increments candidate vote count, marks voter as voted, and locks quota.
     */
    public function test_submit_vote_increments_candidate_count_and_locks_voter_quota(): void
    {
        $voter = Voter::create([
            'district_id' => $this->district->id,
            'polling_station_id' => $this->pollingStation->id,
            'nik' => '3201010101010003',
            'name' => 'Rahmat Hidayat',
            'has_voted' => false,
        ]);

        $initialCandidateVotes = $this->candidate1->votes_count;

        $response = $this->withSession([
            'verified_voter' => [
                'nik' => '3201010101010003',
                'voter_id' => $voter->id,
                'verified_at' => now()->timestamp,
                'expires_at' => now()->addMinutes(15)->timestamp,
            ],
        ])->postJson(route('voting-booth.submit-vote'), [
            'nik' => '3201010101010003',
            'candidate_id' => $this->candidate1->id,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);
        $response->assertJsonStructure([
            'success',
            'message',
            'receipt' => ['code', 'timestamp', 'district', 'tps'],
        ]);

        // Voter quota locked
        $voter->refresh();
        $this->assertTrue($voter->has_voted);
        $this->assertNotNull($voter->voted_at);

        // Candidate count incremented
        $this->candidate1->refresh();
        $this->assertSame($initialCandidateVotes + 1, $this->candidate1->votes_count);
    }

    /**
     * Test that double voting attempt is blocked.
     */
    public function test_submit_vote_prevents_duplicate_voting(): void
    {
        Voter::create([
            'district_id' => $this->district->id,
            'polling_station_id' => $this->pollingStation->id,
            'nik' => '3201010101010004',
            'name' => 'Siti Nurhaliza',
            'has_voted' => true,
            'voted_at' => now()->subHour(),
        ]);

        $initialCandidateVotes = $this->candidate1->votes_count;

        $response = $this->withSession([
            'verified_voter' => [
                'nik' => '3201010101010004',
                'verified_at' => now()->timestamp,
                'expires_at' => now()->addMinutes(15)->timestamp,
            ],
        ])->postJson(route('voting-booth.submit-vote'), [
            'nik' => '3201010101010004',
            'candidate_id' => $this->candidate1->id,
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
        ]);

        // Candidate votes count must not change
        $this->candidate1->refresh();
        $this->assertSame($initialCandidateVotes, $this->candidate1->votes_count);
    }

    /**
     * Test that voting is rejected when election phase is inactive.
     */
    public function test_submit_vote_rejected_when_election_is_inactive(): void
    {
        ElectionSetting::current()->update(['current_phase' => ElectionSetting::PHASE_SELESAI]);

        Voter::create([
            'district_id' => $this->district->id,
            'polling_station_id' => $this->pollingStation->id,
            'nik' => '3201010101010005',
            'name' => 'Warga Fase Selesai',
            'has_voted' => false,
        ]);

        $response = $this->withSession([
            'verified_voter' => [
                'nik' => '3201010101010005',
                'verified_at' => now()->timestamp,
                'expires_at' => now()->addMinutes(15)->timestamp,
            ],
        ])->postJson(route('voting-booth.submit-vote'), [
            'nik' => '3201010101010005',
            'candidate_id' => $this->candidate1->id,
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
        ]);
    }

    /**
     * Test that landing page hero has the charge-animated Bilik Suara button without checkmark
     * and that the header does not render a duplicate Bilik Suara button.
     */
    public function test_landing_page_bilik_suara_button_and_header_contract(): void
    {
        $response = $this->get(route('landing'));
        $response->assertStatus(200);

        $html = $response->getContent();

        // 1. Header must NOT have Bilik Suara button
        preg_match('#<header id="site-header"[^>]*>(.*?)</header>#s', $html, $matches);
        $headerHtml = $matches[1] ?? '';
        $this->assertStringNotContainsString('Bilik Suara', $headerHtml, 'Site header must not contain the Bilik Suara button.');

        // 2. Hero button must use btn-charge-vote class and link to voting-booth.index
        $this->assertStringContainsString('btn-charge-vote', $html);
        $this->assertStringContainsString(route('voting-booth.index'), $html);
        $this->assertStringContainsString('Masuk ke Bilik Suara', $html);

        // 3. Hero button must NOT contain checkmark icon
        $this->assertStringNotContainsString('M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z', $html);
    }

    /**
     * Security: NIK (PII/UU PDP) must never be read from or reflected into the URL query string.
     */
    public function test_booth_page_never_prefills_nik_from_url(): void
    {
        $response = $this->withSession([
            'verified_voter' => [
                'nik' => '3201041108050005',
                'verified_at' => now()->timestamp,
                'expires_at' => now()->addMinutes(15)->timestamp,
            ],
        ])->get(route('voting-booth.index', ['nik' => '3201041108050005']));

        $response->assertStatus(200);

        $html = $response->getContent();
        $this->assertStringNotContainsString('value="3201041108050005"', $html, 'Booth input must not be prefilled from URL query.');
        $this->assertStringNotContainsString('?nik=', $html, 'Booth page must not propagate NIK via query string.');
    }

    /**
     * Security contract: NIK hand-off happens via sessionStorage, never via URL.
     */
    public function test_booth_prefill_handoff_contract(): void
    {
        $verifierJs = file_get_contents(base_path('resources/js/components/nik-verifier.js'));
        $this->assertStringContainsString("sessionStorage.setItem('booth_prefill_nik'", $verifierJs, 'Landing verifier must hand off NIK via sessionStorage.');
        $this->assertStringNotContainsString("'/bilik-suara?nik='", $verifierJs, 'Landing verifier must not append NIK to the booth URL.');

        $boothBlade = file_get_contents(base_path('resources/views/pages/bilik-suara.blade.php'));
        $this->assertStringContainsString("sessionStorage.getItem('booth_prefill_nik'", $boothBlade, 'Booth must read the sessionStorage hand-off.');
        $this->assertStringContainsString("sessionStorage.removeItem('booth_prefill_nik'", $boothBlade, 'Booth must clear the hand-off after reading it.');

        $verifierBlade = file_get_contents(base_path('resources/views/components/nik-verifier.blade.php'));
        $this->assertStringNotContainsString('?nik=', $verifierBlade, 'Landing verifier markup must not carry NIK in hrefs.');
    }

    /**
     * Test that NIK from outside Kabupaten Bogor (e.g. Kota Bogor 3271) is rejected with 422 and status bukan_kabupaten_bogor.
     */
    public function test_verify_nik_rejects_non_kabupaten_bogor_nik(): void
    {
        // 1. Kota Bogor (3271)
        $responseKotaBogor = $this->postJson(route('voting-booth.verify-nik'), [
            'nik' => '3271010101010001',
        ]);

        $responseKotaBogor->assertStatus(422);
        $responseKotaBogor->assertJson([
            'success' => false,
            'state' => 'bukan_kabupaten_bogor',
            'region' => 'Kota Bogor',
            'region_code' => '3271',
        ]);
        $responseKotaBogor->assertJsonFragment([
            'region' => 'Kota Bogor',
        ]);

        // 2. Kota Depok (3276)
        $responseDepok = $this->postJson(route('voting-booth.verify-nik'), [
            'nik' => '3276010101010001',
        ]);
        $responseDepok->assertStatus(422);
        $responseDepok->assertJson([
            'success' => false,
            'state' => 'bukan_kabupaten_bogor',
            'region_code' => '3276',
        ]);

        // 3. DKI Jakarta (3171)
        $responseJakarta = $this->postJson(route('voting-booth.verify-nik'), [
            'nik' => '3171010101010001',
        ]);
        $responseJakarta->assertStatus(422);
        $responseJakarta->assertJson([
            'success' => false,
            'state' => 'bukan_kabupaten_bogor',
            'region_code' => '3171',
        ]);
    }

    /**
     * Regression: while voting is inactive (phase Draft), the region and DPT checks
     * must still run instead of masking everything with "pemungutan belum dibuka".
     *
     * 1. Depok NIK must be rejected as bukan_kabupaten_bogor even during Draft.
     * 2. Unregistered Bogor NIK must still answer not_found.
     * 3. Registered Bogor NIK must be reported as inactive-registered WITHOUT
     *    storing the booth session (which previously caused the verify loop).
     */
    public function test_verify_nik_region_and_dpt_checks_precede_inactive_phase(): void
    {
        ElectionSetting::current()->update(['current_phase' => ElectionSetting::PHASE_DRAFT]);

        // 1. Kota Depok NIK: region rejection wins over phase gate
        $responseDepok = $this->postJson(route('voting-booth.verify-nik'), [
            'nik' => '3276010101010001',
        ]);

        $responseDepok->assertStatus(422);
        $responseDepok->assertJson([
            'success' => false,
            'state' => 'bukan_kabupaten_bogor',
            'region_code' => '3276',
        ]);

        // 2. Bogor-prefix NIK but not in DPT: honest not_found
        $responseUnregistered = $this->postJson(route('voting-booth.verify-nik'), [
            'nik' => '3201072311050007',
        ]);

        $responseUnregistered->assertStatus(404);
        $responseUnregistered->assertJson([
            'success' => false,
            'state' => 'not_found',
        ]);

        // 3. Registered Bogor NIK during Draft: inactive-registered status, no booth session
        Voter::create([
            'district_id' => $this->district->id,
            'polling_station_id' => $this->pollingStation->id,
            'nik' => '3201010101010006',
            'name' => 'Warga Fase Draft',
            'has_voted' => false,
        ]);

        $responseInactive = $this->postJson(route('voting-booth.verify-nik'), [
            'nik' => '3201010101010006',
        ]);

        $responseInactive->assertStatus(422);
        $responseInactive->assertJson([
            'success' => false,
            'state' => 'inactive',
        ]);
        $responseInactive->assertJsonFragment([
            'name' => 'Warga Fase Draft',
            'quota' => 1,
        ]);

        $this->assertNull(session('verified_voter'), 'Booth session must not be stored while voting is inactive.');
    }

    /**
     * Security regression: a ballot may only be cast from a server-verified
     * booth session; direct POSTs without verification must be refused.
     */
    public function test_submit_vote_rejects_requests_without_verified_session(): void
    {
        Voter::create([
            'district_id' => $this->district->id,
            'polling_station_id' => $this->pollingStation->id,
            'nik' => '3201010101010007',
            'name' => 'Warga Tanpa Sesi',
            'has_voted' => false,
        ]);

        $response = $this->postJson(route('voting-booth.submit-vote'), [
            'nik' => '3201010101010007',
            'candidate_id' => $this->candidate1->id,
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'state' => 'session_expired',
        ]);
        $this->assertDatabaseHas('voters', [
            'nik' => '3201010101010007',
            'has_voted' => false,
        ]);
    }

    /**
     * Security regression: a session verified for one NIK must not be reusable
     * to cast a ballot for a different NIK.
     */
    public function test_submit_vote_rejects_session_bound_to_a_different_nik(): void
    {
        $verifiedVoter = Voter::create([
            'district_id' => $this->district->id,
            'polling_station_id' => $this->pollingStation->id,
            'nik' => '3201010101010008',
            'name' => 'Warga Terverifikasi',
            'has_voted' => false,
        ]);

        $victim = Voter::create([
            'district_id' => $this->district->id,
            'polling_station_id' => $this->pollingStation->id,
            'nik' => '3201010101010009',
            'name' => 'Warga Korban',
            'has_voted' => false,
        ]);

        $response = $this->withSession([
            'verified_voter' => [
                'nik' => $verifiedVoter->nik,
                'voter_id' => $verifiedVoter->id,
                'verified_at' => now()->timestamp,
                'expires_at' => now()->addMinutes(15)->timestamp,
            ],
        ])->postJson(route('voting-booth.submit-vote'), [
            'nik' => $victim->nik,
            'candidate_id' => $this->candidate1->id,
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'state' => 'session_expired',
        ]);
        $this->assertFalse($victim->fresh()->has_voted);
        $this->assertFalse($verifiedVoter->fresh()->has_voted);
    }

    /**
     * Security regression: an expired verification session must not accept a ballot.
     */
    public function test_submit_vote_rejects_expired_verified_session(): void
    {
        $voter = Voter::create([
            'district_id' => $this->district->id,
            'polling_station_id' => $this->pollingStation->id,
            'nik' => '3201010101010010',
            'name' => 'Warga Sesi Kedaluwarsa',
            'has_voted' => false,
        ]);

        $response = $this->withSession([
            'verified_voter' => [
                'nik' => $voter->nik,
                'voter_id' => $voter->id,
                'verified_at' => now()->subMinutes(20)->timestamp,
                'expires_at' => now()->subMinutes(5)->timestamp,
            ],
        ])->postJson(route('voting-booth.submit-vote'), [
            'nik' => $voter->nik,
            'candidate_id' => $this->candidate1->id,
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'state' => 'session_expired',
        ]);
        $this->assertFalse($voter->fresh()->has_voted);
    }

    /**
     * Test that voting booth only presents candidates matching the verified citizen's village.
     */
    public function test_voting_booth_scopes_candidates_to_voters_registered_village(): void
    {
        $villageSitusari = Village::create([
            'district_id' => $this->district->id,
            'name' => 'Desa Situsari',
            'code' => 'VIL-CLS-001',
            'lat' => -6.40,
            'lng' => 106.98,
            'total_dpt' => 5000,
            'votes_count' => 0,
            'persentase' => 0.0,
            'status' => 'Sedang Berlangsung',
        ]);

        $villageDayeuh = Village::create([
            'district_id' => $this->district->id,
            'name' => 'Desa Dayeuh',
            'code' => 'VIL-CLS-002',
            'lat' => -6.41,
            'lng' => 106.99,
            'total_dpt' => 4000,
            'votes_count' => 0,
            'persentase' => 0.0,
            'status' => 'Sedang Berlangsung',
        ]);

        // Candidates for Desa Situsari
        $candidateSitusari1 = Candidate::create([
            'village_id' => $villageSitusari->id,
            'ballot_number' => 1,
            'bupati_name' => 'H. Suherman Sasmita (Desa Situsari)',
            'vice_bupati_name' => 'Drs. Mulyadi Saputra',
            'vision' => 'Visi Situsari',
            'mission' => 'Misi Situsari',
            'party_endorsements' => 'Koalisi Warga Guyub',
            'votes_count' => 0,
            'is_active' => true,
        ]);

        $candidateSitusari2 = Candidate::create([
            'village_id' => $villageSitusari->id,
            'ballot_number' => 2,
            'bupati_name' => 'Agus Hendrawan, S.P. (Desa Situsari)',
            'vice_bupati_name' => 'Rahmat Hidayat, M.Si.',
            'vision' => 'Visi Situsari 2',
            'mission' => 'Misi Situsari 2',
            'party_endorsements' => 'Aspirasi Desa Berdaulat',
            'votes_count' => 0,
            'is_active' => true,
        ]);

        // Candidate for Desa Dayeuh
        $candidateDayeuh = Candidate::create([
            'village_id' => $villageDayeuh->id,
            'ballot_number' => 1,
            'bupati_name' => 'Calon Kepala Desa Dayeuh',
            'vice_bupati_name' => 'Calon Wakil Desa Dayeuh',
            'vision' => 'Visi Dayeuh',
            'mission' => 'Misi Dayeuh',
            'party_endorsements' => 'Partai Dayeuh Bersatu',
            'votes_count' => 0,
            'is_active' => true,
        ]);

        // Voter registered in Desa Situsari
        $voterSitusari = Voter::create([
            'district_id' => $this->district->id,
            'village_id' => $villageSitusari->id,
            'polling_station_id' => $this->pollingStation->id,
            'nik' => '3201071205980002',
            'name' => 'Budi Santoso (Situsari)',
            'has_voted' => false,
        ]);

        // 1. Verify NIK: JSON response must contain ONLY candidates for Desa Situsari
        $responseVerify = $this->postJson(route('voting-booth.verify-nik'), [
            'nik' => '3201071205980002',
        ]);

        $responseVerify->assertStatus(200);
        $responseVerify->assertJson([
            'success' => true,
            'state' => 'eligible',
            'voter' => [
                'village' => 'Desa Situsari',
            ],
        ]);

        $candidatesPayload = $responseVerify->json('candidates');
        $this->assertCount(2, $candidatesPayload);
        $candidateNames = array_column($candidatesPayload, 'bupati_name');
        $this->assertContains('H. Suherman Sasmita (Desa Situsari)', $candidateNames);
        $this->assertContains('Agus Hendrawan, S.P. (Desa Situsari)', $candidateNames);
        $this->assertNotContains('Calon Kepala Desa Dayeuh', $candidateNames);
        $this->assertNotContains('H. Rudy Susmanto, S.Si.', $candidateNames);

        // 2. Load Booth Page with session: Blade HTML must render ONLY Desa Situsari candidates
        $responseBooth = $this->withSession([
            'verified_voter' => [
                'nik' => '3201071205980002',
                'voter_id' => $voterSitusari->id,
                'village_id' => $villageSitusari->id,
                'verified_at' => now()->timestamp,
                'expires_at' => now()->addMinutes(15)->timestamp,
            ],
        ])->get(route('voting-booth.index'));

        $responseBooth->assertStatus(200);
        $responseBooth->assertSee('Desa Situsari');
        $responseBooth->assertSee('H. Suherman Sasmita (Desa Situsari)');
        $responseBooth->assertSee('Agus Hendrawan, S.P. (Desa Situsari)');
        $responseBooth->assertDontSee('Calon Kepala Desa Dayeuh');
        $responseBooth->assertDontSee('H. Rudy Susmanto, S.Si.');
    }

    /**
     * Test that citizen cannot submit vote for candidate from a different village.
     */
    public function test_submit_vote_blocks_candidate_from_different_village(): void
    {
        $villageSitusari = Village::create([
            'district_id' => $this->district->id,
            'name' => 'Desa Situsari',
            'code' => 'VIL-CLS-001',
            'lat' => -6.40,
            'lng' => 106.98,
            'total_dpt' => 5000,
            'votes_count' => 0,
            'persentase' => 0.0,
            'status' => 'Sedang Berlangsung',
        ]);

        $villageDayeuh = Village::create([
            'district_id' => $this->district->id,
            'name' => 'Desa Dayeuh',
            'code' => 'VIL-CLS-002',
            'lat' => -6.41,
            'lng' => 106.99,
            'total_dpt' => 4000,
            'votes_count' => 0,
            'persentase' => 0.0,
            'status' => 'Sedang Berlangsung',
        ]);

        $candidateDayeuh = Candidate::create([
            'village_id' => $villageDayeuh->id,
            'ballot_number' => 1,
            'bupati_name' => 'Calon Kepala Desa Dayeuh',
            'vice_bupati_name' => 'Calon Wakil Desa Dayeuh',
            'vision' => 'Visi Dayeuh',
            'mission' => 'Misi Dayeuh',
            'votes_count' => 0,
            'is_active' => true,
        ]);

        $voterSitusari = Voter::create([
            'district_id' => $this->district->id,
            'village_id' => $villageSitusari->id,
            'polling_station_id' => $this->pollingStation->id,
            'nik' => '3201071205980003',
            'name' => 'Ahmad (Situsari)',
            'has_voted' => false,
        ]);

        $response = $this->withSession([
            'verified_voter' => [
                'nik' => '3201071205980003',
                'voter_id' => $voterSitusari->id,
                'village_id' => $villageSitusari->id,
                'verified_at' => now()->timestamp,
                'expires_at' => now()->addMinutes(15)->timestamp,
            ],
        ])->postJson(route('voting-booth.submit-vote'), [
            'nik' => '3201071205980003',
            'candidate_id' => $candidateDayeuh->id,
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'message' => 'Pasangan calon tidak sesuai dengan desa tempat Anda terdaftar.',
        ]);

        // Voter quota must NOT be used
        $voterSitusari->refresh();
        $this->assertFalse($voterSitusari->has_voted);

        // Candidate votes count must NOT be incremented
        $candidateDayeuh->refresh();
        $this->assertSame(0, $candidateDayeuh->votes_count);
    }
}
