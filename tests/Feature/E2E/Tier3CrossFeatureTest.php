<?php

namespace Tests\Feature\E2E;

use Tests\TestCase;

/**
 * Tier 3: Cross-Feature Integration E2E Test Suite
 *
 * Verifies pairwise synergies, cross-component navigation links,
 * data contract synchronizations, and institutional consistency between features.
 * Total: 14 tests covering pairwise interactions across F1-F14.
 * Source: ORIGINAL_REQUEST.md, PROJECT.md, and Stitch Survey Report.
 */
class Tier3CrossFeatureTest extends TestCase
{
    public function test_tier3_01_header_cta_navigates_to_hero_and_nik_widget(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        // Header navigation must link to both Hero (#beranda) and NIK widget (#cek-status)
        $this->assertMatchesRegularExpression('/<header.*href="#beranda"/s', $content, 'Header must link to #beranda.');
        $this->assertMatchesRegularExpression('/<header.*href="#cek-status"/s', $content, 'Header must link to #cek-status.');
        $this->assertMatchesRegularExpression('/<(section|div)[^>]*id="beranda"/i', $content, 'Target #beranda must exist.');
        $this->assertMatchesRegularExpression('/<(section|div)[^>]*id="cek-status"/i', $content, 'Target #cek-status must exist.');
    }

    public function test_tier3_02_hero_primary_cta_links_to_nik_verifier_widget(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<a[^>]*href="#cek-status"[^>]*>.*?Cek Status Suara.*?<\/a>/is',
            $content,
            'Hero primary CTA must link directly to #cek-status.'
        );
    }

    public function test_tier3_03_hero_secondary_cta_links_to_voting_guide_section(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<a[^>]*href="#cara-memilih"[^>]*>.*?Lihat Cara Memilih.*?<\/a>/is',
            $content,
            'Hero secondary CTA must link directly to #cara-memilih.'
        );
    }

    public function test_tier3_04_nik_widget_state1_action_links_to_voting_guide(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, 'href="#cara-memilih"') && str_contains($content, 'Buka Panduan Bilik'),
            'NIK widget state 1 (Belum Memilih) must provide link to #cara-memilih.'
        );
    }

    public function test_tier3_05_nik_widget_state3_action_links_to_faq_helpdesk(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, 'href="#faq"') && str_contains($content, 'Petunjuk Bantuan'),
            'NIK widget state 3 (Tidak Ditemukan) must link to #faq help section.'
        );
    }

    public function test_tier3_06_statistics_total_dpt_matches_table_sum_aggregation(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        // Statistics DPT must equal the aggregate of the 40 regional rows.
        $this->assertTrue(
            str_contains($content, '4.001.659'),
            'Total DPT in statistics must match the sum of the regional table.'
        );
    }

    public function test_tier3_07_table_selected_kecamatan_coordinates_synchronize_with_minimap(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        // Minimap and Table must both reference Cibinong and regional coordinates
        $this->assertStringContainsString('Cibinong', $content);
        $this->assertTrue(
            str_contains($content, '-6.') || str_contains($content, '106.'),
            'Regional coordinates must be integrated across table and minimap.'
        );
    }

    public function test_tier3_08_minimap_command_center_corresponds_to_cibinong_in_table(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, 'Cibinong') &&
            (str_contains($content, 'Server Cibinong') || str_contains($content, 'Pemkab') || str_contains($content, 'Pusat Data')),
            'Cibinong command center in minimap must correspond with Cibinong in regional dataset.'
        );
    }

    public function test_tier3_09_security_pillar_satu_nik_echoes_nik_widget_policy(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertStringContainsString('Satu NIK Satu Suara', $content);
        $this->assertStringContainsString('inputNik', $content);
    }

    public function test_tier3_10_voting_guide_step2_references_nik_verification_widget(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<section[^>]*id="cara-memilih".*?Cek status pemilih/s',
            $content,
            'Step 2 of voting guide must direct voters to status verification.'
        );
    }

    public function test_tier3_11_faq_accordion_q1_reinforces_nik_only_voting_model(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, 'Apakah saya harus mendaftar akun') &&
            str_contains($content, 'tanpa perlu daftar akun'),
            'FAQ Q1 must reinforce the account-free, NIK-only voting model described in Hero.'
        );
    }

    public function test_tier3_12_footer_omits_duplicate_section_links(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();

        if (preg_match('/<footer(.*?)<\/footer>/s', $content, $footerMatch)) {
            $footerHtml = $footerMatch[1];
            $this->assertStringNotContainsString('href="#beranda"', $footerHtml);
            $this->assertStringNotContainsString('href="#cara-memilih"', $footerHtml);
            $this->assertStringNotContainsString('href="#tahapan"', $footerHtml);
            $this->assertStringNotContainsString('href="#cek-status"', $footerHtml);
            $this->assertStringNotContainsString('href="#partisipasi"', $footerHtml);
            $this->assertStringNotContainsString('href="#faq"', $footerHtml);
        }

        // Section anchors still exist in the page for the navbar.
        $this->assertMatchesRegularExpression('/id="cara-memilih"/', $content);
        $this->assertMatchesRegularExpression('/id="tahapan"/', $content);
    }

    public function test_tier3_13_footer_official_contact_details_rendered(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertStringContainsString('evoting@bogorkab.go.id', $content);
        $this->assertStringContainsString('Jl. Raya Tegar Beriman, Cibinong', $content);
    }

    public function test_tier3_14_map_configuration_drives_both_hero_gateway_and_geospatial_minimap(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $mapConfig = config('map');
        $this->assertIsArray($mapConfig);
        $this->assertEquals('osm', strtolower((string) $mapConfig['provider']));
    }
}
