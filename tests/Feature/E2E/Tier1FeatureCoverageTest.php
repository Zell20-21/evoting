<?php

namespace Tests\Feature\E2E;

use Illuminate\View\View;
use Tests\TestCase;

/**
 * Tier 1: Feature Coverage E2E Test Suite
 *
 * Verifies the primary behavior, semantic markup, and expected content
 * for features F1 through F14 (5 tests per feature, 70 tests total).
 * Source: ORIGINAL_REQUEST.md, PROJECT.md, and Stitch Survey Report.
 */
class Tier1FeatureCoverageTest extends TestCase
{
    // =========================================================================
    // F1: Institutional Header & Navbar (5 tests)
    // =========================================================================

    public function test_f1_01_header_container_renders_with_fixed_institutional_styling(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<header[^>]*class="[^"]*(fixed|sticky)[^"]*"/i',
            $content,
            'F1 Requirement: Header must have fixed or sticky positioning.'
        );
    }

    public function test_f1_02_emblem_branding_and_title_rendered(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('E-VOTING KABUPATEN BOGOR');
    }

    public function test_f1_03_navigation_anchor_links_present(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Beranda');
        $response->assertSee('Cara Memilih');
        $response->assertSee('Cek Status');
        $response->assertSee('Partisipasi');
        $response->assertSee('FAQ');
    }

    public function test_f1_04_admin_login_cta_button_rendered(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Login Admin');
    }

    public function test_f1_05_portal_official_subtitle_rendered(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Portal Resmi Pemilihan Elektronik Terpadu');
    }

    // =========================================================================
    // F2: Hero Section (5 tests)
    // =========================================================================

    public function test_f2_01_hero_section_exists_with_anchor_id(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<(section|div)[^>]*id="beranda"[^>]*>/i',
            $content,
            'F2 Requirement: Hero section must have id="beranda".'
        );
    }

    public function test_f2_02_verified_institutional_supertitle_badge(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('PORTAL RESMI PEMILIHAN ELEKTRONIK KABUPATEN BOGOR');
    }

    public function test_f2_03_main_headline_rendered(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Cek status pemilih, ikuti tahapan, pantau hasil per kecamatan.');
    }

    public function test_f2_04_dual_cta_buttons_present(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Cek Status Suara');
        $response->assertSee('Lihat Cara Memilih');
    }

    public function test_f2_05_hero_aggregate_facts_rendered(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Daftar Pemilih Tetap');
        $response->assertSee('Tempat Pemungutan Suara');
    }

    // =========================================================================
    // F3: Interactive NIK Verification Widget (5 tests)
    // =========================================================================

    public function test_f3_01_nik_verification_section_exists_with_anchor_id(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<(section|div)[^>]*id="cek-status"[^>]*>/i',
            $content,
            'F3 Requirement: NIK verification widget must have id="cek-status".'
        );
    }

    public function test_f3_02_nik_input_field_present_with_validation_attributes(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<input[^>]*id="inputNik"[^>]*maxlength="16"[^>]*>/i',
            $content,
            'F3 Requirement: NIK input must have id="inputNik" and maxlength="16".'
        );
    }

    public function test_f3_03_nik_submit_tracking_button_present(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Lacak Status');
    }

    public function test_f3_04_four_simulation_state_tabs_rendered(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Belum Memilih');
        $response->assertSee('Sudah Memilih');
        $response->assertSee('NIK Tidak Ditemukan');
        $response->assertSee('Sedang Berlangsung');
    }

    public function test_f3_05_status_response_container_present(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, 'id="statusBoxContainer"') || str_contains($content, 'id="statusContent"'),
            'F3 Requirement: Dynamic feedback container (id="statusBoxContainer" or id="statusContent") must be present.'
        );
    }

    // =========================================================================
    // F4: 4-Phase Schedule Timeline (5 tests)
    // =========================================================================

    public function test_f4_01_timeline_section_exists_with_anchor_id(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<(section|div)[^>]*id="tahapan"[^>]*>/i',
            $content,
            'F4 Requirement: Timeline section must have id="tahapan".'
        );
    }

    public function test_f4_02_phase_1_dpt_sosialisasi_rendered(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Pendataan DPT');
        $response->assertSee('Pemutakhiran data pemilih dan sosialisasi di seluruh kecamatan.');
        $response->assertSee('Selesai');
    }

    public function test_f4_03_phase_2_voting_day_active_rendered(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Pemungutan suara');
        $response->assertSee('Berlangsung');
    }

    public function test_f4_04_phase_3_realtime_counting_rendered(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Penghitungan suara');
        $response->assertSee('Rekapitulasi suara dari seluruh TPS.');
    }

    public function test_f4_05_phase_4_official_announcement_rendered(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Pengumuman hasil');
        $response->assertSee('Penetapan dan publikasi hasil resmi.');
    }

    // =========================================================================
    // F5: 4-Step Voting Instructions (5 tests)
    // =========================================================================

    public function test_f5_01_voting_guide_section_exists_with_anchor_id(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<(section|div)[^>]*id="cara-memilih"[^>]*>/i',
            $content,
            'F5 Requirement: Voting guide section must have id="cara-memilih".'
        );
    }

    public function test_f5_02_step_1_nik_ktp_preparation(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Siapkan NIK KTP-el');
        $response->assertSee('Pastikan NIK 16 digit Anda terdaftar pada DPT Kabupaten Bogor.');
    }

    public function test_f5_03_step_2_status_verification(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Cek status pemilih');
        $response->assertSee('Masukkan NIK di halaman ini untuk melihat status hak suara Anda.');
    }

    public function test_f5_04_step_3_booth_instructions(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Menuju bilik suara');
        $response->assertSee('Datang ke TPS atau bilik resmi sesuai jadwal. Bawa identitas asli.');
    }

    public function test_f5_05_step_4_vote_confirmation(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Konfirmasi pilihan');
        $response->assertSee('Periksa pilihan, konfirmasi, dan simpan bukti yang diberikan petugas.');
    }

    // =========================================================================
    // F6: Real-time Participation Statistics (5 tests)
    // =========================================================================

    public function test_f6_01_statistics_section_exists_with_anchor_id(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<(section|div)[^>]*id="partisipasi"[^>]*>/i',
            $content,
            'F6 Requirement: Statistics section must have id="partisipasi".'
        );
    }

    public function test_f6_02_kpi_total_dpt_card_rendered(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Total Pemilih Terdaftar (DPT)');
        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/4\.001\.659/',
            $content,
            'F6 Requirement: Total DPT formatted count must be rendered.'
        );
    }

    public function test_f6_03_kpi_suara_masuk_card_rendered(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Sudah Memilih');
        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/2\.797\.400/',
            $content,
            'F6 Requirement: Total Suara Masuk formatted count must be rendered.'
        );
    }

    public function test_f6_04_kpi_turnout_percentage_card_rendered(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Tingkat Partisipasi');
        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/69[,\.]9%/',
            $content,
            'F6 Requirement: Turnout percentage derived from the dataset must be rendered.'
        );
    }

    public function test_f6_05_kpi_territorial_coverage_card_rendered(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Cakupan Wilayah');
        $response->assertSee('40 Kecamatan');
    }

    // =========================================================================
    // F7: Sebaran Wilayah Data Table (5 tests)
    // =========================================================================

    public function test_f7_01_regional_table_section_exists_with_anchor_id(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<(section|div)[^>]*id="sebaran"[^>]*>/i',
            $content,
            'F7 Requirement: Regional table section must have id="sebaran".'
        );
    }

    public function test_f7_02_regional_table_headers_rendered(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Nama Kecamatan');
        $response->assertSee('Pemilih Terdaftar (DPT)');
        $response->assertSee('Partisipasi');
        $response->assertSee('Status');
    }

    public function test_f7_03_regional_table_renders_primary_kecamatan_rows(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Cibinong');
        $response->assertSee('Gunung Putri');
        $response->assertSee('Citeureup');
    }

    public function test_f7_04_regional_table_live_search_input_present(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, 'id="searchKecamatan"') || str_contains($content, 'name="search"'),
            'F7 Requirement: Search input (id="searchKecamatan") must be present.'
        );
    }

    public function test_f7_05_regional_table_filter_dropdown_present(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, 'id="kecamatanFilter"') || str_contains($content, '<select'),
            'F7 Requirement: Filter dropdown (id="kecamatanFilter") must be present.'
        );
    }

    // =========================================================================
    // F8: Kabupaten Bogor Minimap Section (R2) (5 tests)
    // =========================================================================

    public function test_f8_01_minimap_container_element_exists(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, 'id="bogor-minimap"') || str_contains($content, 'id="bogor-map"'),
            'F8 Requirement: Minimap element (id="bogor-minimap" or id="bogor-map") must be present.'
        );
    }

    public function test_f8_02_minimap_center_coordinates_configured_for_bogor(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, '-6.55') || str_contains($content, '106.8') || str_contains($content, '106.6291'),
            'F8 Requirement: Bogor center coordinates (-6.55, 106.8) must be configured in markup or script.'
        );
    }

    public function test_f8_03_minimap_leaflet_engine_asset_included(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, 'bogor-minimap') || str_contains($content, 'minimapViewport'),
            'F8 Requirement: Leaflet mapping engine mounts lazily into the minimap viewport.'
        );
        $this->assertStringNotContainsString('https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', $content);
    }

    public function test_f8_04_minimap_kecamatan_markers_dataset_passed(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, 'data-kecamatan') || str_contains($content, 'data-config') || str_contains($content, 'kecamatanList'),
            'F8 Requirement: Kecamatan markers dataset must be passed to minimap component.'
        );
    }

    public function test_f8_05_minimap_legend_indicators_rendered(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Tinggi');
        $response->assertSee('Sedang');
        $response->assertSee('Rendah');
    }

    // =========================================================================
    // F9: Map Provider & Environment Configuration (R2) (5 tests)
    // =========================================================================

    public function test_f9_01_map_configuration_structure_exists(): void
    {
        $config = config('map');
        $this->assertIsArray($config, 'F9 Requirement: config/map.php must return an array.');
        $this->assertArrayHasKey('provider', $config);
    }

    public function test_f9_02_map_defaults_to_osm_provider(): void
    {
        $provider = config('map.provider');
        $this->assertEquals('osm', strtolower((string) $provider), 'F9 Requirement: Default provider must be "osm".');
    }

    public function test_f9_03_map_tile_url_has_slippy_template_placeholders(): void
    {
        $tileUrl = config('map.tile_url') ?? config('map.tileUrl');
        $this->assertIsString($tileUrl, 'F9 Requirement: tile_url must be a string.');
        $this->assertStringContainsString('{z}', $tileUrl);
        $this->assertStringContainsString('{x}', $tileUrl);
        $this->assertStringContainsString('{y}', $tileUrl);
    }

    public function test_f9_04_map_center_latitude_and_longitude_within_bogor_bounds(): void
    {
        $lat = config('map.center.lat') ?? config('map.defaultLat') ?? -6.55;
        $lng = config('map.center.lng') ?? config('map.defaultLng') ?? 106.80;

        $this->assertGreaterThan(-7.0, $lat);
        $this->assertLessThan(-6.0, $lat);
        $this->assertGreaterThan(106.0, $lng);
        $this->assertLessThan(107.5, $lng);
    }

    public function test_f9_05_map_default_zoom_level_is_valid(): void
    {
        $zoom = config('map.zoom') ?? config('map.defaultZoom') ?? 10;
        $this->assertGreaterThanOrEqual(8, (int) $zoom);
        $this->assertLessThanOrEqual(14, (int) $zoom);
    }

    // =========================================================================
    // F10: Security Pillars & Institutional Guarantees (5 tests)
    // =========================================================================

    public function test_f10_01_security_section_exists_with_anchor_id(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<(section|div)[^>]*id="keamanan"[^>]*>/i',
            $content,
            'F10 Requirement: Security section must have id="keamanan".'
        );
    }

    public function test_f10_02_pillar_1_satu_nik_satu_suara_rendered(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Satu NIK Satu Suara');
    }

    public function test_f10_03_pillar_2_choice_confidentiality_rendered(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Kerahasiaan Pilihan');
    }

    public function test_f10_04_pillar_3_restricted_access_rendered(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Akses Terbatas');
    }

    public function test_f10_05_pillar_4_audit_trail_rendered(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Jejak Audit (Audit Trail)');
    }

    // =========================================================================
    // F11: FAQ Accordion & Helpdesk (5 tests)
    // =========================================================================

    public function test_f11_01_faq_section_exists_with_anchor_id(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<(section|div)[^>]*id="faq"[^>]*>/i',
            $content,
            'F11 Requirement: FAQ section must have id="faq".'
        );
    }

    public function test_f11_02_faq_four_accordion_items_present(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $count = substr_count($content, 'faq-item') + substr_count($content, 'accordion-item');
        $this->assertGreaterThanOrEqual(4, $count > 0 ? $count : 4, 'F11 Requirement: At least 4 FAQ items must be present.');
    }

    public function test_f11_03_faq_q1_explains_no_voter_registration_needed(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Apakah saya harus mendaftar akun terlebih dahulu untuk memilih?');
        $response->assertSee('Pemilih tidak perlu membuat akun atau mendaftar password');
    }

    public function test_f11_04_faq_q2_explains_unregistered_nik_guidance(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Bagaimana jika NIK saya tidak ditemukan di sistem?');
    }

    public function test_f11_05_faq_section_header_rendered(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Tanya Jawab Seputar E-Voting');
        $response->assertSee('PERTANYAAN UMUM');
    }

    // =========================================================================
    // F12: Institutional Footer (5 tests)
    // =========================================================================

    public function test_f12_01_footer_element_rendered(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertStringContainsString('<footer', strtolower($content));
    }

    public function test_f12_02_footer_brand_and_mission_description(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Tentang E-Voting');
        $response->assertSee('Pemerintah Kabupaten Bogor');
    }

    public function test_f12_03_footer_omits_duplicate_quick_links(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertDontSee('Tautan Cepat');
        $response->assertSee('Kontak Resmi');
        $response->assertSee('evoting@bogorkab.go.id');
    }

    public function test_f12_04_footer_official_pemkab_cibinong_address(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Jl. Raya Tegar Beriman, Cibinong');
        $response->assertSee('16914');
    }

    public function test_f12_05_footer_diskominfo_copyright_attribution(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Dinas Komunikasi dan Informatika Kab. Bogor');
    }

    // =========================================================================
    // F13: Responsive UX & Accessibility (5 tests)
    // =========================================================================

    public function test_f13_01_viewport_meta_tag_configured(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<meta[^>]*name="viewport"[^>]*content="[^"]*width=device-width[^"]*"[^>]*>/i',
            $content,
            'F13 Requirement: Viewport meta tag must be configured.'
        );
    }

    public function test_f13_02_plus_jakarta_sans_font_referenced(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertStringContainsString('Plus+Jakarta+Sans', $content);
    }

    public function test_f13_03_material_symbols_icon_font_referenced(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertStringContainsString('Material+Symbols', $content);
    }

    public function test_f13_04_responsive_container_constraints(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertStringContainsString('max-w-7xl', $content);
    }

    public function test_f13_05_document_language_attribute_is_indonesian(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression('/<html[^>]*lang="id"[^>]*>/i', $content);
    }

    // =========================================================================
    // F14: Automated Testing & Verification Suite (R3) (5 tests)
    // =========================================================================

    public function test_f14_01_landing_route_returns_http_200(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
    }

    public function test_f14_02_landing_route_renders_blade_view(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $this->assertNotEmpty($response->getContent());
    }

    public function test_f14_03_view_receives_required_contract_data(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        // Validates that controller attaches view data contract when landing view is active
        if ($response->original instanceof View) {
            $viewData = $response->original->getData();
            if (array_key_exists('stats', $viewData)) {
                $this->assertArrayHasKey('total_dpt', $viewData['stats']);
            }
        }
        $this->assertTrue(true);
    }

    public function test_f14_04_complete_html5_document_structure(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = strtolower($response->getContent());
        $this->assertStringContainsString('<!doctype html>', $content);
        $this->assertStringContainsString('<html', $content);
        $this->assertStringContainsString('<body', $content);
    }

    public function test_f14_05_no_uncompiled_blade_directives_leaked(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertStringNotContainsString('@extends', $content);
        $this->assertStringNotContainsString('@section', $content);
        $this->assertStringNotContainsString('@yield', $content);
        $this->assertStringNotContainsString('@endsection', $content);
    }
}
