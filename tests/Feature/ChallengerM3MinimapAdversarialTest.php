<?php

namespace Tests\Feature;

use Tests\TestCase;

class ChallengerM3MinimapAdversarialTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    /**
     * 1. EMPIRICAL AUDIT: All 40 Kecamatan Coordinate Boundaries
     * Verify that all 40 kecamatan have unique names, valid lat/lng coordinates,
     * and strictly fall within the official geographical bounding box of Kabupaten Bogor:
     * South: -6.80, North: -6.30, West: 106.45, East: 107.15.
     */
    public function test_all_40_kecamatan_coordinates_strictly_within_kabupaten_bogor_bounds(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $kecamatanList = $response->viewData('kecamatanList');
        $this->assertIsArray($kecamatanList);
        $this->assertCount(40, $kecamatanList, 'Must contain exactly 40 kecamatan.');

        $names = [];
        $southBound = -6.80;
        $northBound = -6.30;
        $westBound = 106.45;
        $eastBound = 107.15;

        $sumLat = 0.0;
        $sumLng = 0.0;

        foreach ($kecamatanList as $idx => $k) {
            $this->assertArrayHasKey('nama', $k, "Kecamatan at index {$idx} must have 'nama'");
            $this->assertArrayHasKey('lat', $k, "Kecamatan {$k['nama']} must have 'lat'");
            $this->assertArrayHasKey('lng', $k, "Kecamatan {$k['nama']} must have 'lng'");
            $this->assertArrayHasKey('dapil', $k, "Kecamatan {$k['nama']} must have 'dapil'");
            $this->assertArrayHasKey('status', $k, "Kecamatan {$k['nama']} must have 'status'");

            $nama = $k['nama'];
            $lat = (float) $k['lat'];
            $lng = (float) $k['lng'];

            $this->assertNotContains($nama, $names, "Duplicate kecamatan detected: {$nama}");
            $names[] = $nama;

            // Assert Latitude within official Kab Bogor limits
            $this->assertGreaterThanOrEqual(
                $southBound,
                $lat,
                "Kecamatan {$nama} lat {$lat} is south of the southern boundary {$southBound}."
            );
            $this->assertLessThanOrEqual(
                $northBound,
                $lat,
                "Kecamatan {$nama} lat {$lat} is north of the northern boundary {$northBound}."
            );

            // Assert Longitude within official Kab Bogor limits
            $this->assertGreaterThanOrEqual(
                $westBound,
                $lng,
                "Kecamatan {$nama} lng {$lng} is west of the western boundary {$westBound}."
            );
            $this->assertLessThanOrEqual(
                $eastBound,
                $lng,
                "Kecamatan {$nama} lng {$lng} is east of the eastern boundary {$eastBound}."
            );

            $sumLat += $lat;
            $sumLng += $lng;
        }

        // Verify that centroid of all 40 kecamatan aligns closely with configured defaultLat/defaultLng (-6.55, 106.80)
        $avgLat = $sumLat / 40.0;
        $avgLng = $sumLng / 40.0;

        $mapConfig = $response->viewData('mapConfig');
        $this->assertEqualsWithDelta(-6.55, $mapConfig['defaultLat'], 0.01, 'Default lat must match -6.55.');
        $this->assertEqualsWithDelta(106.80, $mapConfig['defaultLng'], 0.01, 'Default lng must match 106.80.');

        // The centroid should be within 0.15 degrees of the geometric center
        $this->assertEqualsWithDelta(-6.55, $avgLat, 0.15, 'Average kecamatan latitude aligns with map center.');
        $this->assertEqualsWithDelta(106.80, $avgLng, 0.15, 'Average kecamatan longitude aligns with map center.');
    }

    /**
     * 2. EMPIRICAL AUDIT: Bounding Box and Cibinong Administrative Center
     */
    public function test_cibinong_administrative_center_coordinates(): void
    {
        $response = $this->get('/');
        $kecamatanList = $response->viewData('kecamatanList');

        $cibinong = collect($kecamatanList)->firstWhere('nama', 'Cibinong');
        $this->assertNotNull($cibinong, 'Cibinong must be present in the kecamatan list.');

        // Cibinong coordinates: approx -6.4845, 106.8340
        $this->assertEqualsWithDelta(-6.4845, (float) $cibinong['lat'], 0.01);
        $this->assertEqualsWithDelta(106.8340, (float) $cibinong['lng'], 0.01);
    }

    /**
     * 3. ADVERSARIAL STRESS: Config Provider Mutation & Missing Keys
     */
    public function test_map_config_with_null_and_missing_env_values(): void
    {
        config([
            'map.provider' => null,
            'map.tile_url' => null,
            'map.api_key' => null,
            'map.default_lat' => null,
            'map.default_lng' => null,
            'map.default_zoom' => null,
            'map.bounds' => null,
        ]);

        $response = $this->get('/');
        $response->assertStatus(200);

        $mapConfig = $response->viewData('mapConfig');
        $this->assertIsArray($mapConfig);
        $this->assertArrayHasKey('provider', $mapConfig);
        $this->assertArrayHasKey('tileUrl', $mapConfig);

        // Blade template fallback checks
        $content = $response->getContent();
        $this->assertStringContainsString('id="bogor-minimap"', $content);
        $this->assertStringContainsString('data-config', $content);
    }

    /**
     * 4. ADVERSARIAL STRESS: Mapbox Provider Without Key and Custom Provider
     */
    public function test_map_provider_variations_render_cleanly(): void
    {
        // Case A: Mapbox without key
        config([
            'map.provider' => 'mapbox',
            'map.api_key' => null,
            'map.tile_url' => 'https://api.mapbox.com/styles/v1/{id}/tiles/{z}/{x}/{y}?access_token={accessToken}',
        ]);

        $response = $this->get('/');
        $response->assertStatus(200);
        $content = $response->getContent();
        $this->assertStringContainsString('data-config', $content);

        // Case B: Arbitrary unknown provider
        config([
            'map.provider' => 'stadia-alidade-smooth',
            'map.api_key' => 'secret-test-key-12345',
            'map.tile_url' => 'https://tiles.stadiamaps.com/tiles/alidade_smooth/{z}/{x}/{y}{r}.png',
        ]);

        $response = $this->get('/');
        $response->assertStatus(200);
        $this->assertStringContainsString('stadia-alidade-smooth', $response->getContent());
    }

    /**
     * 5. ADVERSARIAL STRESS: HTML/JSON Injection Resilience in Minimap Data Attributes
     */
    public function test_minimap_blade_escapes_xss_in_data_attributes(): void
    {
        $maliciousConfig = [
            'provider' => '"><script>alert("xss-provider")</script><div id="hack',
            'tileUrl' => 'https://example.com/tiles/{z}/{x}/{y}.png?q="><script>alert("xss")</script>',
            'apiKey' => '"><img src=x onerror=alert(1)>',
            'defaultLat' => -6.55,
            'defaultLng' => 106.8,
            'defaultZoom' => 10,
            'bounds' => [[-6.80, 106.45], [-6.30, 107.15]],
        ];

        $maliciousKecamatan = [
            [
                'nama' => 'Kecamatan <script>alert("evil")</script>',
                'dapil' => 'Dapil "><svg onload=alert(2)>',
                'total_tps' => 100,
                'suara_masuk' => 5000,
                'persentase' => 50.0,
                'status' => 'Selesai',
                'lat' => -6.5,
                'lng' => 106.8,
            ],
        ];

        $view = $this->view('components.minimap', [
            'mapConfig' => $maliciousConfig,
            'kecamatanList' => $maliciousKecamatan,
        ]);

        $rendered = (string) $view;

        // Ensure no unescaped script tag can break out of data-config or data-kecamatan attributes
        $this->assertStringNotContainsString('<script>alert("xss-provider")</script><div id="hack', $rendered);
        $this->assertStringNotContainsString('<script>alert("evil")</script>', $rendered);
        $this->assertStringNotContainsString('<svg onload=alert(2)>', $rendered);

        // Verify valid HTML structure is preserved
        $this->assertStringContainsString('id="bogor-minimap"', $rendered);
        $this->assertStringContainsString('data-config="', $rendered);
    }

    /**
     * 6. EMPIRICAL PARITY: Regional Table and Minimap 1-to-1 Correspondence
     * Verify that all 40 kecamatan in the minimap dataset have exact matching rows in the table.
     */
    public function test_table_rows_match_all_40_minimap_kecamatan(): void
    {
        $response = $this->get('/');
        $content = $response->getContent();
        $kecamatanList = $response->viewData('kecamatanList');

        foreach ($kecamatanList as $k) {
            $nama = $k['nama'];
            // Check that row has data-nama and data-kecamatan matching the name
            $this->assertTrue(
                str_contains($content, 'data-nama="'.$nama.'"') || str_contains($content, 'data-kecamatan="'.$nama.'"'),
                "Table missing matching row for kecamatan '{$nama}'"
            );

            // Check that Dapil is present in the row
            $this->assertStringContainsString($k['dapil'], $content);
        }
    }

    /**
     * 7. ACCESSIBILITY & SCROLL WHEEL ZOOM PROTECTION
     */
    public function test_scroll_wheel_zoom_attribute_disabled(): void
    {
        $response = $this->get('/');
        $content = $response->getContent();

        $this->assertStringContainsString('data-scroll-wheel-zoom="false"', $content);
        $this->assertStringContainsString('id="btnFocusCibinong"', $content);
        $this->assertStringContainsString('id="btnResetBogorBounds"', $content);
    }
}
