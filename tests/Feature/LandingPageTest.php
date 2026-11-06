<?php

namespace Tests\Feature;

use Tests\TestCase;

class LandingPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Prevent ViteManifestNotFoundException when tests run in non-compiled environments
        $this->withoutVite();
    }

    /**
     * Test GET / returns HTTP 200 and loads pages.landing view.
     */
    public function test_landing_page_returns_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertViewIs('pages.landing');
    }

    /**
     * Test landing page view receives valid data payloads for stats, kecamatanList, and mapConfig.
     */
    public function test_landing_page_provides_required_view_data(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertViewHasAll(['stats', 'kecamatanList', 'mapConfig']);

        $stats = $response->viewData('stats');
        $this->assertIsArray($stats);
        $this->assertArrayHasKey('total_dpt', $stats);
        $this->assertArrayHasKey('suara_masuk', $stats);
        $this->assertArrayHasKey('persentase_partisipasi', $stats);
        $this->assertArrayHasKey('tps_selesai', $stats);
        $this->assertArrayHasKey('total_tps', $stats);

        $kecamatanList = $response->viewData('kecamatanList');
        $this->assertIsArray($kecamatanList);
        $this->assertCount(40, $kecamatanList);
        $this->assertArrayHasKey('nama', $kecamatanList[0]);
        $this->assertArrayHasKey('status', $kecamatanList[0]);
        $this->assertArrayHasKey('lat', $kecamatanList[0]);
        $this->assertArrayHasKey('lng', $kecamatanList[0]);

        $mapConfig = $response->viewData('mapConfig');
        $this->assertIsArray($mapConfig);
        $this->assertArrayHasKey('provider', $mapConfig);
        $this->assertArrayHasKey('tileUrl', $mapConfig);
        $this->assertArrayHasKey('defaultLat', $mapConfig);
        $this->assertArrayHasKey('defaultLng', $mapConfig);
        $this->assertArrayHasKey('defaultZoom', $mapConfig);
    }

    /**
     * Test landing page renders core HTML structure, layout landmarks, and branding.
     */
    public function test_landing_page_renders_html_landmarks_and_branding(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        // Meta tags and branding
        $response->assertSee('<meta name="csrf-token"', false);
        $response->assertSee('<meta name="viewport"', false);
        $response->assertSee('E-Voting Kabupaten Bogor');
        $response->assertSee('Portal Resmi Pemilihan Elektronik Terpadu');
        $response->assertSee('Tegar Beriman');

        // Semantic landmarks
        $response->assertSee('<header', false);
        $response->assertSee('<main', false);
        $response->assertSee('<footer', false);
    }

    /**
     * Test landing page contains the Kabupaten Bogor minimap mount container and configuration attributes.
     */
    public function test_landing_page_contains_minimap_container(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('id="bogor-minimap"', false);
        $response->assertSee('data-config', false);
        $response->assertSee('data-kecamatan', false);
    }

    /**
     * Test external typography and curated icon-font subset are linked in head.
     */
    public function test_landing_page_includes_external_assets(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('fonts.googleapis.com', false);
        $response->assertSee('Plus+Jakarta+Sans', false);
        $response->assertSee('Material+Symbols+Outlined', false);
        $response->assertSee('icon_names=', false);
        $response->assertSee('arrow_upward', false);
        $response->assertSee('arrow_downward', false);
    }
}
