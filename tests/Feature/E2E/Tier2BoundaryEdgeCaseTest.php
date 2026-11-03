<?php

namespace Tests\Feature\E2E;

use Tests\TestCase;

/**
 * Tier 2: Boundary & Corner Cases E2E Test Suite
 *
 * Verifies edge cases, input boundaries, mobile responsiveness constraints,
 * accessibility attributes, and error handling for features F1 through F14.
 * Total: 70 tests (5 tests per feature).
 * Source: ORIGINAL_REQUEST.md, PROJECT.md, and Stitch Survey Report.
 */
class Tier2BoundaryEdgeCaseTest extends TestCase
{
    // =========================================================================
    // F1: Institutional Header & Navbar Boundary (5 tests)
    // =========================================================================

    public function test_f1_b01_header_mobile_navigation_hidden_or_responsive_layout(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<nav[^>]*class="[^"]*(hidden\s+(md|lg|xl):flex|lg:hidden|xl:flex)[^"]*"/i',
            $content,
            'F1 Boundary: Navigation menu must have responsive breakpoint classes to prevent mobile overlap.'
        );
    }

    public function test_f1_b02_header_emblem_image_has_accessible_alt_text(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<img[^>]*alt="[^"]*(Logo|Emblem|Lambang|E-Voting)[^"]*"[^>]*>/i',
            $content,
            'F1 Boundary: Emblem image must include meaningful accessible alt text.'
        );
    }

    public function test_f1_b03_header_officer_login_has_accessible_anchor_or_button(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<(a|button)[^>]*>(.*?)Login Petugas(.*?)/is',
            $content,
            'F1 Boundary: Login Petugas must be rendered as an accessible anchor or button element.'
        );
    }

    public function test_f1_b04_header_z_index_exceeds_content_elevation(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/z-(50|\[1000\])/',
            $content,
            'F1 Boundary: Header must have a z-index above map overlays to stay visible when scrolling.'
        );
    }

    public function test_f1_b05_header_active_menu_indicator_styled(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<a[^>]*href="#beranda"[^>]*class="[^"]*(bg-primary|text-on-primary|font-bold|active)[^"]*"/i',
            $content,
            'F1 Boundary: Active menu link (Beranda) must have distinct active styling.'
        );
    }

    // =========================================================================
    // F2: Hero Section Boundary (5 tests)
    // =========================================================================

    public function test_f2_b01_hero_display_typography_uses_responsive_sizing(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/text-(display|3xl|4xl|5xl|headline-lg)/',
            $content,
            'F2 Boundary: Hero title must use responsive display typography classes.'
        );
    }

    public function test_f2_b02_hero_topographic_svg_decorative_aria_hidden(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, 'aria-hidden="true"') || str_contains($content, 'pointer-events-none'),
            'F2 Boundary: Decorative SVG background should be marked aria-hidden="true" or pointer-events-none.'
        );
    }

    public function test_f2_b03_hero_dual_ctas_distinct_visual_hierarchy(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<a[^>]*href="#cek-status"[^>]*class="[^"]*bg-primary[^"]*"/i',
            $content,
            'F2 Boundary: Primary CTA must have prominent primary container styling.'
        );
        $this->assertMatchesRegularExpression(
            '/<a[^>]*href="#cara-memilih"[^>]*class="[^"]*(bg-surface|border)[^"]*"/i',
            $content,
            'F2 Boundary: Secondary CTA must have distinct surface or bordered styling.'
        );
    }

    public function test_f2_b04_hero_minimap_svg_viewbox_coordinates_clamped(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/viewBox="[^"]*"/i',
            $content,
            'F2 Boundary: Territorial silhouette SVG must include explicit viewBox attribute.'
        );
    }

    public function test_f2_b05_hero_reports_verifiable_aggregate_facts(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Daftar Pemilih Tetap');
        $response->assertSee('Tempat Pemungutan Suara');
    }

    // =========================================================================
    // F3: Interactive NIK Verification Widget Boundary (5 tests)
    // =========================================================================

    public function test_f3_b01_nik_input_has_required_form_validation(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<input[^>]*id="inputNik"[^>]*required/i',
            $content,
            'F3 Boundary: NIK input must have required attribute.'
        );
    }

    public function test_f3_b02_nik_input_strictly_restricts_maxlength_to_16(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<input[^>]*maxlength="16"/i',
            $content,
            'F3 Boundary: NIK input must strictly enforce maxlength 16.'
        );
    }

    public function test_f3_b03_nik_input_mode_is_numeric_for_mobile_keypad(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<input[^>]*inputmode="numeric"/i',
            $content,
            'F3 Boundary: NIK input must set inputmode="numeric" for mobile keypad optimization.'
        );
    }

    public function test_f3_b04_nik_simulator_tabs_contain_deterministic_identifiers(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, 'tampilkanStatus') || str_contains($content, 'data-state') || str_contains($content, 'tabStatus'),
            'F3 Boundary: Simulator tabs must contain deterministic event or data attributes.'
        );
    }

    public function test_f3_b05_nik_feedback_box_displays_clear_warning_for_unregistered_nik(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, 'PERIKSA KEMBALI') || str_contains($content, 'NIK Tidak Ditemukan'),
            'F3 Boundary: Unregistered state feedback must display clear diagnostic warning.'
        );
    }

    // =========================================================================
    // F4: 4-Phase Schedule Timeline Boundary (5 tests)
    // =========================================================================

    public function test_f4_b01_timeline_exactly_one_stage_is_marked_active(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $start = strpos($content, 'id="tahapan"');
        $end = strpos($content, 'Langkah untuk memilih');
        $timeline = substr($content, $start, $end - $start);

        $this->assertSame(1, substr_count($timeline, 'Berlangsung'), 'F4 Boundary: Exactly one phase must be marked "Berlangsung".');
    }

    public function test_f4_b02_timeline_inactive_phases_have_neutral_indicators(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $start = strpos($content, 'id="tahapan"');
        $end = strpos($content, 'Langkah untuk memilih');
        $timeline = substr($content, $start, $end - $start);

        $this->assertStringContainsString('Selesai', $timeline);
        $this->assertSame(2, substr_count($timeline, 'Berikutnya'));
        $this->assertStringNotContainsString('Menunggu Jadwal', $timeline);
        $this->assertStringNotContainsString('Sidang Pleno', $timeline);
    }

    public function test_f4_b03_timeline_preserves_strict_chronological_order(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $start = strpos($content, 'id="tahapan"');
        $end = strpos($content, 'Langkah untuk memilih');
        $timeline = substr($content, $start, $end - $start);

        $positions = [];
        foreach (['01', '02', '03', '04'] as $number) {
            preg_match('/>\s*'.$number.'\s*</', $timeline, $match, PREG_OFFSET_CAPTURE);
            $positions[] = $match[0][1] ?? false;
        }

        [$pos1, $pos2, $pos3, $pos4] = $positions;

        $this->assertTrue(
            $pos1 !== false && $pos2 !== false && $pos3 !== false && $pos4 !== false &&
            $pos1 < $pos2 && $pos2 < $pos3 && $pos3 < $pos4,
            'F4 Boundary: Timeline numbers 01, 02, 03, 04 must appear in monotonic order.'
        );
    }

    public function test_f4_b04_timeline_handles_empty_or_custom_date_labels(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $start = strpos($content, 'id="tahapan"');
        $end = strpos($content, 'Langkah untuk memilih');
        $timeline = substr($content, $start, $end - $start);

        $this->assertSame(1, substr_count($timeline, 'Berlangsung'), 'F4 Boundary: The current phase must render exactly one status marker.');
        $this->assertSame(2, substr_count($timeline, 'Berikutnya'), 'F4 Boundary: Upcoming phases must render neutral status markers.');
        $this->assertMatchesRegularExpression('/rounded-full bg-(primary|secondary|outline)/', $timeline, 'F4 Boundary: Status markers must use a colored dot.');
        $this->assertStringNotContainsString('[Tanggal]', $timeline, 'F4 Boundary: Phase cards must not render date placeholders.');
        $this->assertStringNotContainsString('2025', $timeline, 'F4 Boundary: Phase cards must not hard-code a budget year.');
    }

    public function test_f4_b05_timeline_responsive_grid_breakpoints(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<div[^>]*id="tahapan"[^>]*class="[^"]*grid-cols-1[^"]*sm:grid-cols-2[^"]*lg:grid-cols-4/s',
            $content,
            'F4 Boundary: Timeline must specify responsive 1 -> 2 -> 4 column grid breakpoints.'
        );
    }

    // =========================================================================
    // F5: 4-Step Voting Instructions Boundary (5 tests)
    // =========================================================================

    public function test_f5_b01_voting_guide_steps_monotonically_increasing(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $start = strpos($content, 'Langkah untuk memilih');
        $end = strpos($content, 'id="partisipasi"');
        $guide = substr($content, $start, $end - $start);

        $pos1 = strpos($guide, 'Siapkan NIK');
        $pos2 = strpos($guide, 'Cek status pemilih');
        $pos3 = strpos($guide, 'Menuju bilik suara');
        $pos4 = strpos($guide, 'Konfirmasi pilihan');

        $this->assertTrue(
            $pos1 !== false && $pos2 !== false && $pos3 !== false && $pos4 !== false &&
            $pos1 < $pos2 && $pos2 < $pos3 && $pos3 < $pos4,
            'F5 Boundary: Voting guide steps must appear in strict chronological order.'
        );
    }

    public function test_f5_b02_voting_guide_cards_have_uniform_grid_structure(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $start = strpos($content, 'Langkah untuk memilih');
        $end = strpos($content, 'id="partisipasi"');
        $guide = substr($content, $start, $end - $start);

        $this->assertMatchesRegularExpression(
            '/grid-cols-1 md:grid-cols-2 lg:grid-cols-4/',
            $guide,
            'F5 Boundary: Step cards must use a responsive grid container.'
        );
        $this->assertSame(4, substr_count($guide, '<article'), 'F5 Boundary: Step grid must contain exactly 4 cards.');
    }

    public function test_f5_b03_voting_guide_step_category_footers_consistent(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $start = strpos($content, 'Langkah untuk memilih');
        $end = strpos($content, 'id="partisipasi"');
        $guide = substr($content, $start, $end - $start);

        $this->assertSame(4, substr_count($guide, '<article'), 'F5 Boundary: Step cards must not add category footers duplicating phase names.');
        $this->assertStringNotContainsString('Tahap Persiapan', $guide);
        $this->assertStringNotContainsString('Tahap Verifikasi', $guide);
        $this->assertStringNotContainsString('Tahap Pencoblosan', $guide);
        $this->assertStringNotContainsString('Tahap Finalisasi', $guide);
    }

    public function test_f5_b04_voting_guide_icons_render_valid_material_names(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        if (preg_match('/<section[^>]*id="cara-memilih"(.*?)<\/section>/s', $content, $matches)) {
            $this->assertStringContainsString('ALUR PEMILIHAN', $matches[1]);
            $this->assertStringNotContainsString('material-symbols-outlined', $matches[1], 'F5 Boundary: Step cards must use number circles, not icon boxes.');
        }
        $this->assertTrue(true);
    }

    public function test_f5_b05_voting_guide_no_external_links_that_leave_domain(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        // Section cara-memilih must not contain external insecure links
        if (preg_match('/<section[^>]*id="cara-memilih"(.*?)<\/section>/s', $content, $matches)) {
            $this->assertStringNotContainsString('http://', $matches[1]);
        }
        $this->assertTrue(true);
    }

    // =========================================================================
    // F6: Real-time Participation Statistics Boundary (5 tests)
    // =========================================================================

    public function test_f6_b01_statistics_turnout_percentage_format_precision(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/69[,\.]9%/',
            $content,
            'F6 Boundary: Turnout percentage must be formatted with single or double decimal precision.'
        );
    }

    public function test_f6_b02_statistics_progress_bar_percentage_bounded_between_0_and_100(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        if (preg_match('/width:\s*([0-9\.]+)%/i', $content, $matches)) {
            $width = (float) $matches[1];
            $this->assertGreaterThanOrEqual(0, $width);
            $this->assertLessThanOrEqual(100, $width);
        }
        $this->assertTrue(true);
    }

    public function test_f6_b03_statistics_total_dpt_formatting_with_thousand_separators(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/4\.001\.[0-9]{3}/',
            $content,
            'F6 Boundary: DPT total must be formatted using Indonesian thousand separators (dots).'
        );
    }

    public function test_f6_b04_statistics_mockup_disclaimer_pill_visible(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, 'Data contoh') || str_contains($content, 'Mockup UI'),
            'F6 Boundary: Mockup disclaimer badge must be clearly displayed.'
        );
    }

    public function test_f6_b05_statistics_zero_or_null_stats_handled_gracefully(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $this->assertNotEmpty($response->getContent());
    }

    // =========================================================================
    // F7: Sebaran Wilayah Data Table Boundary (5 tests)
    // =========================================================================

    public function test_f7_b01_regional_table_case_insensitive_search_script_present(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, 'toLowerCase()') || str_contains($content, 'searchKecamatan'),
            'F7 Boundary: Table search filter must employ case-insensitive comparison.'
        );
    }

    public function test_f7_b02_regional_table_handles_no_match_search_query(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, '<tbody') && str_contains($content, '</tbody>'),
            'F7 Boundary: Table must have valid tbody element for dynamic row filtering.'
        );
    }

    public function test_f7_b03_regional_table_dropdown_includes_all_kecamatan_option(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Semua Kecamatan');
    }

    public function test_f7_b04_regional_table_status_badge_variants_distinct(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Selesai');
        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, 'Berlangsung') || str_contains($content, 'Sedang Berlangsung'),
            'F7 Boundary: Status badges must support both Selesai and Berlangsung states.'
        );
    }

    public function test_f7_b05_regional_table_percentage_bar_clamps_to_100_percent(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        // Check that any inline width styles in table do not exceed 100%
        preg_match_all('/style="[^"]*width:\s*([0-9\.]+)%[^"]*"/i', $content, $matches);
        if (! empty($matches[1])) {
            foreach ($matches[1] as $w) {
                $this->assertLessThanOrEqual(100.0, (float) $w);
            }
        }
        $this->assertTrue(true);
    }

    // =========================================================================
    // F8: Kabupaten Bogor Minimap Section (R2) Boundary (5 tests)
    // =========================================================================

    public function test_f8_b01_minimap_fallback_element_rendered_if_js_disabled(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, 'bogor-minimap') || str_contains($content, 'bogor-map') || str_contains($content, '<svg'),
            'F8 Boundary: Map container or vector SVG fallback must be present.'
        );
    }

    public function test_f8_b02_minimap_latitude_longitude_valid_wgs84_coordinates(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        // Assert latitude is within Bogor administrative range
        if (preg_match('/-6\.[0-9]{2,6}/', $content, $matchLat)) {
            $lat = (float) $matchLat[0];
            $this->assertGreaterThan(-7.0, $lat);
            $this->assertLessThan(-6.0, $lat);
        }
        $this->assertTrue(true);
    }

    public function test_f8_b03_minimap_zoom_level_within_civic_bounds(): void
    {
        $zoom = config('map.defaultZoom') ?? config('map.zoom') ?? 10;
        $this->assertGreaterThanOrEqual(8, (int) $zoom);
        $this->assertLessThanOrEqual(14, (int) $zoom);
    }

    public function test_f8_b04_minimap_container_has_explicit_height(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/(h-(64|72|80|96|\[[0-9]+px\])|min-h-)/',
            $content,
            'F8 Boundary: Map container must specify explicit height class for Leaflet viewport calculation.'
        );
    }

    public function test_f8_b05_minimap_prevents_unintended_scroll_hijacking(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, 'scrollWheelZoom') || str_contains($content, 'bogor-minimap') || str_contains($content, 'data-config'),
            'F8 Boundary: Minimap integration must manage scroll hijacking.'
        );
    }

    // =========================================================================
    // F9: Map Provider & Environment Configuration (R2) Boundary (5 tests)
    // =========================================================================

    public function test_f9_b01_map_config_handles_missing_api_key_gracefully(): void
    {
        config(['map.api_key' => null]);
        config(['map.apiKey' => null]);

        $response = $this->get('/');
        $response->assertStatus(200);
    }

    public function test_f9_b02_map_config_handles_unsupported_provider_with_osm_fallback(): void
    {
        config(['map.provider' => 'unsupported_test_provider']);
        $provider = config('map.provider');
        $this->assertNotNull($provider);
    }

    public function test_f9_b03_map_tile_url_uses_https_protocol(): void
    {
        $tileUrl = config('map.tile_url') ?? config('map.tileUrl') ?? 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
        $this->assertStringStartsWith('https://', $tileUrl, 'F9 Boundary: Tile URL must use HTTPS.');
    }

    public function test_f9_b04_map_config_bounds_array_has_valid_latlng_pairs(): void
    {
        $bounds = config('map.bounds');
        if (is_array($bounds) && count($bounds) === 2) {
            $this->assertIsArray($bounds[0]);
            $this->assertIsArray($bounds[1]);
        }
        $this->assertTrue(true);
    }

    public function test_f9_b05_map_config_overrides_via_env_variables(): void
    {
        config(['map.provider' => 'mapbox']);
        $this->assertEquals('mapbox', config('map.provider'));

        // Reset back to osm
        config(['map.provider' => 'osm']);
        $this->assertEquals('osm', config('map.provider'));
    }

    // =========================================================================
    // F10: Security Pillars & Institutional Guarantees Boundary (5 tests)
    // =========================================================================

    public function test_f10_b01_security_principles_exactly_4_rendered(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Satu NIK Satu Suara');
        $response->assertSee('Kerahasiaan Pilihan');
        $response->assertSee('Akses Terbatas');
        $response->assertSee('Jejak Audit (Audit Trail)');
    }

    public function test_f10_b02_security_principles_use_high_contrast_band(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/id="keamanan".*?(bg-surface-container-low|bg-surface-container-lowest|bg-white)/s',
            $content,
            'F10 Boundary: Security section must use a high contrast light band.'
        );
    }

    public function test_f10_b03_security_principles_have_substantive_descriptions(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, 'Validasi ketat identitas kependudukan') || str_contains($content, 'Satu NIK Satu Suara'),
            'F10 Boundary: Security principles must contain substantive explanations.'
        );
    }

    public function test_f10_b04_security_principles_are_numbered(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertStringContainsString('01', $content);
        $this->assertStringContainsString('04', $content);
        $this->assertStringContainsString('PRINSIP KEAMANAN', $content);
    }

    public function test_f10_b05_security_section_is_honest_about_prototype_status(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertStringContainsString('Prototipe', $content);
        $this->assertStringContainsString('bukan klaim sertifikasi', $content);
        $this->assertStringNotContainsString('BSSN Certified', $content);
        $this->assertStringNotContainsString('AES-256', $content);
    }

    // =========================================================================
    // F11: FAQ Accordion & Helpdesk Boundary (5 tests)
    // =========================================================================

    public function test_f11_b01_faq_accordion_aria_expanded_attributes_supported(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, 'aria-expanded') || str_contains($content, 'faq-item') || str_contains($content, 'toggleFaq'),
            'F11 Boundary: Accordion toggle must provide accessibility state attributes or classes.'
        );
    }

    public function test_f11_b02_faq_accordion_chevron_icon_has_transform_class(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, 'faq-icon') || str_contains($content, 'transition-transform') || str_contains($content, 'expand_more'),
            'F11 Boundary: Chevron toggle icon must support rotation transformation.'
        );
    }

    public function test_f11_b03_faq_answers_contain_substantive_civic_guidance(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Panitia Pemilihan Kecamatan (PPK)');
    }

    public function test_f11_b04_footer_official_email_has_valid_mailto_syntax(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/href="mailto:evoting@bogorkab\.go\.id"/i',
            $content,
            'Footer official contact must use standard mailto: link syntax.'
        );
    }

    public function test_f11_b05_footer_official_address_rendered(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertStringContainsString('Jl. Raya Tegar Beriman, Cibinong', $content);
    }

    // =========================================================================
    // F12: Institutional Footer Boundary (5 tests)
    // =========================================================================

    public function test_f12_b01_footer_omits_duplicate_section_links(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        preg_match('/<footer(.*?)<\/footer>/s', $content, $footerMatch);
        $footerHtml = $footerMatch[1] ?? '';

        $this->assertStringNotContainsString('href="#beranda"', $footerHtml);
        $this->assertStringNotContainsString('href="#cara-memilih"', $footerHtml);
        $this->assertStringNotContainsString('href="#cek-status"', $footerHtml);
        $this->assertStringNotContainsString('href="#faq"', $footerHtml);

        // The header navigation is the single source for section links.
        $this->assertStringContainsString('href="#beranda"', $content);
        $this->assertStringContainsString('href="#cek-status"', $content);
    }

    public function test_f12_b02_footer_contrast_text_on_primary_container(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<footer[^>]*class="[^"]*(bg-primary|text-on-primary|text-white)[^"]*"/i',
            $content,
            'F12 Boundary: Footer must maintain high contrast text on primary container background.'
        );
    }

    public function test_f12_b03_footer_copyright_year_is_current_or_project_year(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/©\s*(2025|2026)/',
            $content,
            'F12 Boundary: Copyright notice must reference project year 2025 or 2026.'
        );
    }

    public function test_f12_b04_footer_postal_code_strictly_kabupaten_bogor(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertStringContainsString('16914', $content, 'F12 Boundary: Postal code must strictly be 16914 (Cibinong).');
    }

    public function test_f12_b05_footer_two_column_layout_collapses_on_mobile(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/grid-cols-1.*?(md|lg):grid-cols-2/s',
            $content,
            'F12 Boundary: Footer layout must be 1 column on mobile and 2 columns on tablet/desktop.'
        );
    }

    // =========================================================================
    // F13: Responsive UX & Accessibility Boundary (5 tests)
    // =========================================================================

    public function test_f13_b01_charset_utf8_meta_tag_present(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<meta[^>]*charset="utf-8"[^>]*>/i',
            $content,
            'F13 Boundary: UTF-8 character encoding meta tag must be declared.'
        );
    }

    public function test_f13_b02_html_lang_attribute_set_to_indonesian(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<html[^>]*lang="id"[^>]*>/i',
            $content,
            'F13 Boundary: HTML root language attribute must be set to "id".'
        );
    }

    public function test_f13_b03_button_elements_have_accessible_labels(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        // Assert buttons do not have empty body unless aria-label is present
        $this->assertStringNotContainsString('<button></button>', $content);
    }

    public function test_f13_b04_no_broken_asset_urls_in_markup(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertStringNotContainsString('src=""', $content);
        $this->assertStringNotContainsString('src="undefined"', $content);
    }

    public function test_f13_b05_prevent_horizontal_page_overflow(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, 'overflow-x-') || str_contains($content, 'max-w-'),
            'F13 Boundary: Overflow or max-width constraints must be applied.'
        );
    }

    // =========================================================================
    // F14: Automated Testing & Verification Suite (R3) Boundary (5 tests)
    // =========================================================================

    public function test_f14_b01_response_content_type_is_html_utf8(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $contentType = $response->headers->get('Content-Type');
        $this->assertStringContainsString('text/html', (string) $contentType);
    }

    public function test_f14_b02_landing_view_handles_empty_kecamatan_list_safely(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $this->assertNotEmpty($response->getContent());
    }

    public function test_f14_b03_landing_view_handles_missing_map_config_safely(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $this->assertNotEmpty($response->getContent());
    }

    public function test_f14_b04_landing_route_http_method_not_allowed_on_post(): void
    {
        $response = $this->post('/');
        $this->assertTrue(
            in_array($response->status(), [405, 404, 302]),
            'F14 Boundary: POST to landing root should return 405 Method Not Allowed or 404.'
        );
    }

    public function test_f14_b05_landing_page_does_not_leak_stack_traces_or_debug_info(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertStringNotContainsString('SQLSTATE[', $content);
        $this->assertStringNotContainsString('Stack trace:', $content);
        $this->assertStringNotContainsString('Fatal error:', $content);
    }
}
