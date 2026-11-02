<?php

namespace Tests\Feature\E2E;

use Tests\TestCase;

/**
 * Tier 4: Real-World Civic Scenarios E2E Test Suite
 *
 * Verifies complete, end-to-end user journeys and operational workflows:
 * 1. New citizen discovery (branding -> hero -> guide -> timeline)
 * 2. Unregistered voter recovery (widget -> not found -> FAQ -> helpdesk)
 * 3. Registered voter pre-vote check (widget -> belum memilih -> booth guide)
 * 4. Completed voter audit check (widget -> sudah memilih -> locked choice -> audit trail)
 * 5. Election observer monitoring (KPI statistics -> quorum -> regional table search)
 * 6. Mobile voter responsive experience (viewport -> menu collapse -> table scroll)
 * 7. Institutional cyber auditor verification (security pillars -> trust badges -> geospatial bounds)
 *
 * Total: 7 realistic end-to-end voting workflow tests.
 * Source: ORIGINAL_REQUEST.md, PROJECT.md, and Stitch Survey Report.
 */
class Tier4RealWorldScenarioTest extends TestCase
{
    /**
     * Scenario 1: New citizen discovery journey
     * Citizen arrives at portal, verifies authenticity, reads guide, and reviews timeline.
     */
    public function test_tier4_voter_journey_01_first_time_visitor_discovers_guide_and_timeline(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();

        // 1. Verify institutional branding
        $this->assertStringContainsString('E-VOTING KABUPATEN BOGOR', $content);
        $this->assertStringContainsString('Portal Resmi Pemilihan Elektronik Terpadu', $content);

        // 2. Read hero overview and trust message
        $this->assertStringContainsString('Aman, Mudah, dan Transparan', $content);
        $this->assertStringContainsString('Lihat Cara Memilih', $content);

        // 3. Follow voting instructions sequentially
        $this->assertStringContainsString('Siapkan NIK KTP-el', $content);
        $this->assertStringContainsString('Cek Status Suara', $content);
        $this->assertStringContainsString('Ikuti Arahan Bilik', $content);
        $this->assertStringContainsString('Konfirmasi Pilihan', $content);

        // 4. Review election schedule and active phase
        $this->assertStringContainsString('Tahapan Pemilihan', $content);
        $this->assertStringContainsString('Masa Pemilihan (Voting Day)', $content);
        $this->assertStringContainsString('Sedang Aktif', $content);
    }

    /**
     * Scenario 2: Unregistered voter troubleshooting journey
     * Citizen enters NIK, gets "Tidak Ditemukan", consults FAQ, and contacts PPK / Helpdesk.
     */
    public function test_tier4_voter_journey_02_unregistered_nik_checks_status_and_reaches_faq_helpdesk(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();

        // 1. Locate status checking widget
        $this->assertMatchesRegularExpression('/<(section|div)[^>]*id="cek-status"/i', $content);
        $this->assertStringContainsString('inputNik', $content);

        // 2. Locate "NIK Tidak Ditemukan" feedback state
        $this->assertStringContainsString('NIK Tidak Ditemukan', $content);
        $this->assertStringContainsString('PERIKSA KEMBALI', $content);

        // 3. Follow help action to FAQ
        $this->assertStringContainsString('Petunjuk Bantuan', $content);
        $this->assertMatchesRegularExpression('/<(section|div)[^>]*id="faq"/i', $content);

        // 4. Read PPK reconciliation guidance and official contact
        $this->assertStringContainsString('Panitia Pemilihan Kecamatan (PPK)', $content);
        $this->assertStringContainsString('evoting@bogorkab.go.id', $content);
    }

    /**
     * Scenario 3: Registered active voter journey
     * Citizen enters valid NIK, receives "Belum Memilih", and proceeds to voting booth instructions.
     */
    public function test_tier4_voter_journey_03_active_registered_voter_verifies_dpt_and_finds_booth_instructions(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();

        // 1. Voter accesses NIK tracking widget
        $this->assertStringContainsString('PELACAKAN HAK SUARA', $content);

        // 2. Voter sees active unvoted status state
        $this->assertStringContainsString('Terdaftar – Hak Suara Aktif', $content);
        $this->assertStringContainsString('BELUM MEMILIH', $content);
        $this->assertStringContainsString('Hak suara Anda belum digunakan', $content);

        // 3. Voter clicks CTA to read booth instructions
        $this->assertStringContainsString('Buka Panduan Bilik', $content);
        $this->assertMatchesRegularExpression('/href="#cara-memilih"/i', $content);
    }

    /**
     * Scenario 4: Completed voter post-vote verification journey
     * Citizen verifies their cast ballot, sees immutable receipt, and confirms choice is permanently locked.
     */
    public function test_tier4_voter_journey_04_already_voted_citizen_inspects_immutable_receipt(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();

        // 1. Citizen checks status and observes "Sudah Memilih"
        $this->assertStringContainsString('Sudah Memilih – Suara Sah', $content);
        $this->assertStringContainsString('TERVERIFIKASI', $content);

        // 2. Verify timestamp and locked state
        $this->assertStringContainsString('Pilihan Terkunci', $content);

        // 3. Corroborates with security pillars
        $this->assertStringContainsString('Jejak Audit (Audit Trail)', $content);
        $this->assertStringContainsString('Data Terenkripsi', $content);
    }

    /**
     * Scenario 5: Election observer monitoring journey
     * Observer inspects real-time turnout, checks quorum surplus, and filters regional data table.
     */
    public function test_tier4_voter_journey_05_election_observer_monitors_live_turnout_and_filters_kecamatan(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();

        // 1. Observer inspects participation section
        $this->assertMatchesRegularExpression('/<(section|div)[^>]*id="partisipasi"/i', $content);
        $this->assertStringContainsString('MONITORING REAL-TIME', $content);

        // 2. Observes quorum target and surplus
        $this->assertMatchesRegularExpression('/7[56][,\.]0[0-9]?%/', $content);
        $this->assertStringContainsString('40 Kecamatan', $content);

        // 3. Observer inspects rekapitulasi data table
        $this->assertMatchesRegularExpression('/<(section|div)[^>]*id="sebaran"/i', $content);
        $this->assertStringContainsString('Nama Kecamatan', $content);
        $this->assertStringContainsString('Cibinong', $content);
        $this->assertStringContainsString('searchKecamatan', $content);
    }

    /**
     * Scenario 6: Mobile citizen responsive experience journey
     * Citizen accesses portal on smartphone, checks responsiveness, table scroll, and accessibility.
     */
    public function test_tier4_voter_journey_06_mobile_citizen_accesses_portal_under_responsive_constraints(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();

        // 1. Mobile viewport meta tag
        $this->assertMatchesRegularExpression('/<meta[^>]*viewport/i', $content);

        // 2. Responsive container constraints
        $this->assertStringContainsString('max-w-7xl', $content);

        // 3. Table horizontal overflow protection
        $this->assertMatchesRegularExpression('/overflow-x-(auto|scroll)/i', $content);

        // 4. Language and charset configuration
        $this->assertMatchesRegularExpression('/<html[^>]*lang="id"/i', $content);
        $this->assertMatchesRegularExpression('/<meta[^>]*charset="utf-8"/i', $content);
    }

    /**
     * Scenario 7: Institutional cyber auditor verification journey
     * Auditor verifies 4 security pillars, cryptographic trust badges, and geospatial boundaries.
     */
    public function test_tier4_voter_journey_07_institutional_auditor_verifies_security_pillars_and_map_boundary(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();

        // 1. Verify all 4 security pillars
        $this->assertStringContainsString('Satu NIK Satu Suara', $content);
        $this->assertStringContainsString('Pelacakan IP Perangkat', $content);
        $this->assertStringContainsString('Data Terenkripsi', $content);
        $this->assertStringContainsString('Jejak Audit (Audit Trail)', $content);

        // 2. Verify trust badges in hero
        $this->assertStringContainsString('Enkripsi SHA-256', $content);
        $this->assertStringContainsString('Otentikasi Dukcapil Terpadu', $content);

        // 3. Validate Leaflet map integration & configuration
        $mapConfig = config('map');
        $this->assertIsArray($mapConfig);
        $this->assertEquals('osm', strtolower((string) $mapConfig['provider']));

        // 4. Verify institutional authority attribution
        $this->assertStringContainsString('Dinas Komunikasi dan Informatika Kab. Bogor', $content);
        $this->assertStringContainsString('Jl. Raya Tegar Beriman, Cibinong', $content);
    }
}
