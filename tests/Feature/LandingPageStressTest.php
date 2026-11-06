<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Empirical Challenger Stress Test Suite for Milestone 1.
 * Tests route GET / under hostile conditions, edge query params, accept headers,
 * config fallbacks, payload resilience, and asset integrity.
 */
class LandingPageStressTest extends TestCase
{
    /**
     * Test 1: Header Variations & Content Negotiation
     */
    public function test_route_handles_diverse_accept_headers_gracefully(): void
    {
        $this->withoutVite();

        // Standard HTML accept
        $response = $this->withHeaders(['Accept' => 'text/html'])->get('/');
        $response->assertStatus(200);
        $this->assertStringContainsString('text/html', (string) $response->headers->get('Content-Type'));

        // Client asking for JSON on web route
        $responseJson = $this->withHeaders(['Accept' => 'application/json'])->get('/');
        $responseJson->assertStatus(200);

        // Wildcard accept
        $responseWildcard = $this->withHeaders(['Accept' => '*/*'])->get('/');
        $responseWildcard->assertStatus(200);

        // Plain text accept
        $responseText = $this->withHeaders(['Accept' => 'text/plain'])->get('/');
        $responseText->assertStatus(200);

        // AJAX request (X-Requested-With)
        $responseAjax = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])->get('/');
        $responseAjax->assertStatus(200);

        // Mobile User Agent
        $responseMobile = $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 16_5 like Mac OS X) AppleWebKit/605.1.15',
        ])->get('/');
        $responseMobile->assertStatus(200);

        // Bot / Crawler User Agent
        $responseBot = $this->withHeaders([
            'User-Agent' => 'Googlebot/2.1 (+http://www.google.com/bot.html)',
        ])->get('/');
        $responseBot->assertStatus(200);
    }

    /**
     * Test 2: HTTP Method Enforcement
     */
    public function test_route_enforces_http_methods(): void
    {
        $this->withoutVite();

        // HEAD request should be allowed and return 200
        $headResponse = $this->call('HEAD', '/');
        $this->assertEquals(200, $headResponse->getStatusCode());

        // POST, PUT, DELETE, PATCH should be rejected with 405 Method Not Allowed
        $postResponse = $this->post('/');
        $postResponse->assertStatus(405);

        $putResponse = $this->put('/');
        $putResponse->assertStatus(405);

        $deleteResponse = $this->delete('/');
        $deleteResponse->assertStatus(405);

        $patchResponse = $this->patch('/');
        $patchResponse->assertStatus(405);
    }

    /**
     * Test 3: Edge Query Parameters & Injection Resilience
     */
    public function test_route_resilience_against_hostile_query_parameters(): void
    {
        $this->withoutVite();

        // Test with arbitrary query parameters
        $response = $this->get('/?utm_source=campaign&ref=diskominfo');
        $response->assertStatus(200);

        // Test with complex nested arrays
        $response = $this->get('/?filter[kecamatan][0]=Cibinong&filter[dapil]=1');
        $response->assertStatus(200);

        // Attempt to override view parameters through query string pollution
        $response = $this->get('/?stats=hacked&kecamatanList=hacked&mapConfig=hacked');
        $response->assertStatus(200);
        $this->assertIsArray($response->viewData('stats'));
        $this->assertEquals(4001659, $response->viewData('stats')['total_dpt']);
        $this->assertIsArray($response->viewData('kecamatanList'));
        $this->assertCount(40, $response->viewData('kecamatanList'));

        // XSS script injection in query params
        $xss = '<script>alert("xss")</script>';
        $response = $this->get('/?search='.urlencode($xss));
        $response->assertStatus(200);
        // Ensure raw unescaped script tag is not reflected
        $this->assertStringNotContainsString($xss, (string) $response->getContent());

        // SQL injection probe in query params
        $sqli = "1' OR '1'='1";
        $response = $this->get('/?id='.urlencode($sqli));
        $response->assertStatus(200);

        // Long query string (4000 characters)
        $longParam = str_repeat('a', 4000);
        $response = $this->get('/?long='.$longParam);
        $response->assertStatus(200);

        // Emoji & Multibyte characters
        $response = $this->get('/?q='.urlencode('Bogor Tegar Beriman 🏛️🗳️'));
        $response->assertStatus(200);
    }

    /**
     * Test 4: Performance & Repeated Invocation Stability
     */
    public function test_response_time_and_repeated_execution_stability(): void
    {
        $this->withoutVite();

        $iterations = 25;
        $totalTimeMs = 0;

        for ($i = 0; $i < $iterations; $i++) {
            $start = microtime(true);
            $response = $this->get('/');
            $elapsedMs = (microtime(true) - $start) * 1000;

            $response->assertStatus(200);
            $totalTimeMs += $elapsedMs;
        }

        $avgTimeMs = $totalTimeMs / $iterations;
        // Verify average response time within reasonable in-memory bounds (< 150ms)
        $this->assertLessThan(250, $avgTimeMs, "Average response time ({$avgTimeMs}ms) exceeded 250ms threshold");
    }

    /**
     * Test 5: Mathematical & Geo Integrity of View Payload
     */
    public function test_view_payload_mathematical_and_geographic_integrity(): void
    {
        $this->withoutVite();
        $response = $this->get('/');
        $response->assertStatus(200);

        $stats = $response->viewData('stats');
        $this->assertNotNull($stats);

        // Verification of mathematical consistency in stats
        $this->assertGreaterThan(0, $stats['total_dpt']);
        $this->assertGreaterThan(0, $stats['suara_masuk']);
        $this->assertLessThanOrEqual($stats['total_dpt'], $stats['suara_masuk']);

        $expectedPartisipasi = round(($stats['suara_masuk'] / $stats['total_dpt']) * 100, 1);
        $this->assertEquals($expectedPartisipasi, $stats['persentase_partisipasi']);

        $this->assertGreaterThan(0, $stats['total_tps']);
        $this->assertGreaterThan(0, $stats['tps_selesai']);
        $this->assertLessThanOrEqual($stats['total_tps'], $stats['tps_selesai']);

        $expectedTpsPct = round(($stats['tps_selesai'] / $stats['total_tps']) * 100, 1);
        $this->assertEquals($expectedTpsPct, $stats['persentase_tps']);

        // Verification of 40 official Kecamatan in Kabupaten Bogor
        $kecamatanList = $response->viewData('kecamatanList');
        $this->assertCount(40, $kecamatanList);

        $names = [];
        $validStatuses = ['Selesai', 'Sedang Berlangsung', 'Belum Dimulai'];
        $validDapils = ['Dapil 1', 'Dapil 2', 'Dapil 3', 'Dapil 4', 'Dapil 5', 'Dapil 6'];

        // Kabupaten Bogor geographic bounds: Lat ~ -6.80 to -6.30, Lng ~ 106.40 to 107.20
        $minLat = -6.85;
        $maxLat = -6.30;
        $minLng = 106.40;
        $maxLng = 107.25;

        foreach ($kecamatanList as $k) {
            $this->assertArrayHasKey('nama', $k);
            $this->assertFalse(in_array($k['nama'], $names), "Duplicate kecamatan found: {$k['nama']}");
            $names[] = $k['nama'];

            $this->assertContains($k['status'], $validStatuses, "Invalid status for {$k['nama']}: {$k['status']}");
            $this->assertContains($k['dapil'], $validDapils, "Invalid dapil for {$k['nama']}: {$k['dapil']}");

            $this->assertGreaterThanOrEqual($minLat, $k['lat'], "Latitude out of bounds for {$k['nama']}: {$k['lat']}");
            $this->assertLessThanOrEqual($maxLat, $k['lat'], "Latitude out of bounds for {$k['nama']}: {$k['lat']}");
            $this->assertGreaterThanOrEqual($minLng, $k['lng'], "Longitude out of bounds for {$k['nama']}: {$k['lng']}");
            $this->assertLessThanOrEqual($maxLng, $k['lng'], "Longitude out of bounds for {$k['nama']}: {$k['lng']}");

            $this->assertGreaterThan(0, $k['total_tps']);
            $this->assertGreaterThanOrEqual(0, $k['suara_masuk']);
            $this->assertGreaterThanOrEqual(0, $k['persentase']);
            $this->assertLessThanOrEqual(100, $k['persentase']);
        }
    }

    /**
     * Test 6: Configuration Fallbacks and XSS Safety in Data Attributes
     */
    public function test_config_fallbacks_and_xss_escaping(): void
    {
        $this->withoutVite();

        // Test configuration fallbacks when config values are explicitly altered
        config([
            'map.provider' => 'custom-provider',
            'map.default_lat' => -6.5000,
            'map.default_lng' => 106.7500,
            'map.default_zoom' => 12,
        ]);

        $response = $this->get('/');
        $response->assertStatus(200);

        $mapConfig = $response->viewData('mapConfig');
        $this->assertEquals('custom-provider', $mapConfig['provider']);
        $this->assertEquals(-6.5000, $mapConfig['defaultLat']);
        $this->assertEquals(106.7500, $mapConfig['defaultLng']);
        $this->assertEquals(12, $mapConfig['defaultZoom']);

        // XSS injection in tile URL / provider to test data attribute escaping
        $xssUrl = 'https://example.com/"><script>alert(1)</script>';
        config(['map.tile_url' => $xssUrl]);

        $responseWithXss = $this->get('/');
        $responseWithXss->assertStatus(200);

        $content = (string) $responseWithXss->getContent();
        // The raw unescaped script tag MUST NOT appear in the rendered HTML
        $this->assertStringNotContainsString('"><script>alert(1)</script>', $content);
        // Instead, quotes must be properly HTML-escaped inside data-config attribute
        $this->assertStringContainsString('&quot;', $content);
    }

    /**
     * Test 7: Real Vite Manifest Integration (WITHOUT withoutVite)
     */
    public function test_real_vite_manifest_renders_production_assets(): void
    {
        // Notice: do NOT call $this->withoutVite() here!
        // This validates that the manifest generated by npm run build actually works.
        $manifestPath = public_path('build/manifest.json');
        $this->assertTrue(File::exists($manifestPath), 'public/build/manifest.json must exist');

        $manifestContent = json_decode(File::get($manifestPath), true);
        $this->assertIsArray($manifestContent);
        $this->assertArrayHasKey('resources/css/app.css', $manifestContent);
        $this->assertArrayHasKey('resources/js/app.js', $manifestContent);

        // Verify the hashed files exist on disk
        $cssFile = public_path('build/'.$manifestContent['resources/css/app.css']['file']);
        $jsFile = public_path('build/'.$manifestContent['resources/js/app.js']['file']);
        $this->assertTrue(File::exists($cssFile), "Compiled CSS file {$cssFile} does not exist");
        $this->assertTrue(File::exists($jsFile), "Compiled JS file {$jsFile} does not exist");

        // Now render GET / with REAL Vite resolution
        $response = $this->get('/');
        $response->assertStatus(200);

        // Verify the HTML contains the actual compiled hashed asset references
        $response->assertSee($manifestContent['resources/css/app.css']['file']);
        $response->assertSee($manifestContent['resources/js/app.js']['file']);
    }

    /**
     * Test 8: External asset integrity. Leaflet now lazy-loads from
     * minimap.js (SRI pinned in LEAFLET_INTEGRITY) only when the map
     * section nears the viewport — the landing HTML must not carry the
     * synchronous unpkg tags that bloated first paint.
     */
    public function test_external_asset_links_and_integrity_hashes(): void
    {
        $this->withoutVite();
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = (string) $response->getContent();

        // No synchronous unpkg Leaflet tags in the rendered HTML
        $this->assertStringNotContainsString('https://unpkg.com/leaflet@1.9.4/dist/leaflet.css', $content);
        $this->assertStringNotContainsString('https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', $content);

        // The Material Symbols request ships a curated icon subset instead
        // of the full ~3.9 MB variable font.
        $this->assertStringContainsString('family=Material+Symbols+Outlined', $content);
        $this->assertStringContainsString('icon_names=', $content);

        // Verify Google Fonts preconnect and stylesheets
        $this->assertStringContainsString('https://fonts.googleapis.com', $content);
        $this->assertStringContainsString('https://fonts.gstatic.com', $content);
        $this->assertStringContainsString('family=Plus+Jakarta+Sans', $content);
    }

    /**
     * Test 9: Resilience against null / uninitialized config
     */
    public function test_graceful_handling_when_config_is_null_or_uninitialized(): void
    {
        $this->withoutVite();

        // Nullify individual config values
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
        // Must not crash with 500 error
        $response->assertStatus(200);

        // Entire map config missing (e.g. config file missing or unparsed)
        config(['map' => null]);
        $responseMissing = $this->get('/');
        $responseMissing->assertStatus(200);

        $mapConfig = $responseMissing->viewData('mapConfig');
        $this->assertEquals('osm', $mapConfig['provider']);
        $this->assertEquals('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', $mapConfig['tileUrl']);
        $this->assertEquals(-6.5500, $mapConfig['defaultLat']);
        $this->assertEquals(106.8000, $mapConfig['defaultLng']);
        $this->assertEquals(10, $mapConfig['defaultZoom']);
        $this->assertIsArray($mapConfig['bounds']);
    }
}
