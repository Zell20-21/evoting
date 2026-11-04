<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\District;
use App\Models\ElectionSetting;
use App\Models\PollingStation;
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
     * Test that the digital voting booth page can be loaded.
     */
    public function test_voting_booth_screen_renders_successfully(): void
    {
        $response = $this->get(route('voting-booth.index'));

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

        $response = $this->get(route('voting-booth.index'));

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

        $response = $this->postJson(route('voting-booth.submit-vote'), [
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

        $response = $this->postJson(route('voting-booth.submit-vote'), [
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

        $response = $this->postJson(route('voting-booth.submit-vote'), [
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
}
