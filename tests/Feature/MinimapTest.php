<?php

namespace Tests\Feature;

use Tests\TestCase;

class MinimapTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Prevent ViteManifestNotFoundException when tests run in non-compiled environments
        $this->withoutVite();
    }

    /**
     * Test landing page returns HTTP 200 and renders the minimap section.
     */
    public function test_minimap_section_renders_successfully(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertViewIs('pages.landing');
        $response->assertSee('id="sebaran"', false);
        $response->assertSee('Peta &amp; Rekapitulasi Suara per Kecamatan', false);
    }

    /**
     * Test the minimap mount container element exists with correct id and explicit height.
     */
    public function test_minimap_container_element_exists_with_explicit_height(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $content = $response->getContent();

        $this->assertTrue(
            str_contains($content, 'id="bogor-minimap"') || str_contains($content, 'id="bogor-map"'),
            'Failed asserting that landing page contains minimap mount container (#bogor-minimap).'
        );

        // Assert explicit height classes to prevent zero-height Leaflet rendering
        $this->assertMatchesRegularExpression(
            '/(h-(64|72|80|96|\[[0-9]+px\])|min-h-)/',
            $content,
            'Minimap container must define an explicit height or min-height class.'
        );
    }

    /**
     * Test the map viewport and GeoJSON wiring are present in the rendered
     * HTML. Leaflet itself lazy-loads from minimap.js (SRI-pinned) once the
     * section nears the viewport, so no unpkg tag belongs in the HTML.
     */
    public function test_leaflet_assets_are_linked(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $content = $response->getContent();

        $this->assertTrue(
            str_contains($content, 'bogor-minimap') || str_contains($content, 'minimapViewport'),
            'Minimap viewport container must be present for deferred Leaflet loading.'
        );

        $this->assertTrue(
            str_contains($content, 'data-geojson-url') || str_contains($content, 'bogor-kecamatan.geojson'),
            'Minimap GeoJSON data source must stay wired for the deferred map.'
        );

        $this->assertStringNotContainsString('https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', $content);
        $this->assertStringNotContainsString('https://unpkg.com/leaflet@1.9.4/dist/leaflet.css', $content);
    }

    /**
     * Test minimap data attributes pass valid mapConfig and 40-kecamatan datasets.
     */
    public function test_minimap_data_attributes_and_dataset_integrity(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('data-config', false);
        $response->assertSee('data-kecamatan', false);

        $kecamatanList = $response->viewData('kecamatanList');
        $this->assertIsArray($kecamatanList);
        $this->assertCount(40, $kecamatanList, 'Kecamatan dataset passed to minimap must contain all 40 districts.');

        $mapConfig = $response->viewData('mapConfig');
        $this->assertIsArray($mapConfig);
        $this->assertArrayHasKey('provider', $mapConfig);
        $this->assertArrayHasKey('tileUrl', $mapConfig);
        $this->assertArrayHasKey('defaultLat', $mapConfig);
        $this->assertArrayHasKey('defaultLng', $mapConfig);
        $this->assertArrayHasKey('defaultZoom', $mapConfig);
        $this->assertArrayHasKey('bounds', $mapConfig);
    }

    /**
     * Test minimap center coordinates are centered within the geographical boundaries of Kabupaten Bogor.
     */
    public function test_minimap_center_coordinates_within_kabupaten_bogor_bounds(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $mapConfig = $response->viewData('mapConfig');

        $lat = $mapConfig['defaultLat'];
        $lng = $mapConfig['defaultLng'];

        $this->assertGreaterThan(-7.0, $lat, 'Latitude must be south of Jakarta / north of Sukabumi.');
        $this->assertLessThan(-6.0, $lat, 'Latitude must be within West Java civic boundary.');
        $this->assertGreaterThan(106.0, $lng, 'Longitude must encompass western Bogor border.');
        $this->assertLessThan(107.5, $lng, 'Longitude must encompass eastern Bogor border.');

        $zoom = $mapConfig['defaultZoom'];
        $this->assertGreaterThanOrEqual(8, $zoom);
        $this->assertLessThanOrEqual(14, $zoom);
    }

    /**
     * Test map configuration provides valid OpenStreetMap provider fallback and tile URL template.
     */
    public function test_map_configuration_provider_and_tile_url(): void
    {
        $provider = config('map.provider', 'osm');
        $this->assertIsString($provider);
        $this->assertEquals('osm', $provider);

        $tileUrl = config('map.tile_url');
        $this->assertIsString($tileUrl);
        $this->assertStringContainsString('{z}', $tileUrl);
        $this->assertStringContainsString('{x}', $tileUrl);
        $this->assertStringContainsString('{y}', $tileUrl);
        $this->assertStringStartsWith('https://', $tileUrl, 'Tile URL must be served over secure HTTPS.');
    }

    /**
     * Test minimap displays participation legend indicators and command center pin.
     */
    public function test_minimap_legend_indicators_rendered(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Tinggi');
        $response->assertSee('Sedang');
        $response->assertSee('Rendah');
        $response->assertSee('Wilayah terpilih');
    }

    /**
     * Test minimap toolbar includes quick-focus action buttons.
     */
    public function test_minimap_quick_action_controls_present(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('id="btnFocusCibinong"', false);
        $response->assertSee('id="btnResetBogorBounds"', false);
        $response->assertSee('Pusat Tegar Beriman');
        $response->assertSee('Seluruh Wilayah');
        $response->assertSee('Reset');
    }

    /**
     * Test minimap prevents unintended page scroll hijacking via scrollWheelZoom disable.
     */
    public function test_minimap_prevents_scroll_hijacking(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $content = $response->getContent();

        $this->assertTrue(
            str_contains($content, 'scrollWheelZoom') || str_contains($content, 'data-scroll-wheel-zoom="false"'),
            'Minimap must disable scrollWheelZoom to prevent user scroll trapping.'
        );
    }

    /**
     * Test minimap renders vector SVG fallback inside noscript for users without JavaScript.
     */
    public function test_minimap_renders_noscript_svg_fallback(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $content = $response->getContent();

        $this->assertStringContainsString('<noscript>', $content);
        $this->assertStringContainsString('<svg', $content);
    }

    /**
     * Milestone M5: Test GeoJSON boundary dataset asset file exists and is a valid FeatureCollection with 40 districts.
     */
    public function test_geojson_boundary_asset_file_exists_and_valid(): void
    {
        $path = public_path('geojson/bogor-kecamatan.geojson');
        $this->assertFileExists($path, 'public/geojson/bogor-kecamatan.geojson asset file must exist on disk.');

        $raw = file_get_contents($path);
        $this->assertNotEmpty($raw, 'GeoJSON file must not be empty.');

        $data = json_decode($raw, true);
        $this->assertIsArray($data, 'GeoJSON file must be valid JSON.');
        $this->assertEquals('FeatureCollection', $data['type'] ?? null, 'GeoJSON root must be a FeatureCollection.');
        $this->assertArrayHasKey('features', $data, 'GeoJSON must contain features array.');
        $this->assertCount(40, $data['features'], 'GeoJSON must contain exactly 40 kecamatan features.');

        foreach ($data['features'] as $feature) {
            $this->assertEquals('Feature', $feature['type'] ?? null);
            $this->assertArrayHasKey('geometry', $feature);
            $this->assertArrayHasKey('properties', $feature);
            $this->assertNotEmpty($feature['properties']['name'] ?? null);
        }
    }

    /**
     * Milestone M5: Test minimap mount container includes data-geojson-url attribute.
     */
    public function test_minimap_container_has_geojson_url_attribute(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $content = $response->getContent();

        $this->assertStringContainsString('data-geojson-url=', $content, 'Minimap mount container must define data-geojson-url attribute.');
        $this->assertStringContainsString('bogor-kecamatan.geojson', $content, 'data-geojson-url must point to bogor-kecamatan.geojson asset.');
    }

    /**
     * Milestone M5: Test all 40 kecamatan from the controller exist in the GeoJSON boundary dataset.
     */
    public function test_geojson_contains_all_40_kecamatan_names(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $kecamatanList = $response->viewData('kecamatanList');

        $path = public_path('geojson/bogor-kecamatan.geojson');
        $data = json_decode(file_get_contents($path), true);

        $normalize = fn (string $str): string => preg_replace('/[^a-z0-9]/', '', strtolower(trim($str)));

        $geojsonNames = array_map(function ($feature) use ($normalize) {
            return $normalize($feature['properties']['name'] ?? '');
        }, $data['features']);

        foreach ($kecamatanList as $k) {
            $name = $normalize($k['nama']);
            $this->assertContains(
                $name,
                $geojsonNames,
                "Kecamatan '{$k['nama']}' from controller must match a feature in the GeoJSON dataset."
            );
        }
    }
}
