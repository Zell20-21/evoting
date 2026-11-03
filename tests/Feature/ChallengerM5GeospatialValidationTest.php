<?php

namespace Tests\Feature;

use Tests\TestCase;

class ChallengerM5GeospatialValidationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    /**
     * Test 1: GeoJSON dataset integrity and RFC 7946 specifications.
     */
    public function test_geojson_dataset_structure_and_feature_count(): void
    {
        $path = public_path('geojson/bogor-kecamatan.geojson');
        $this->assertFileExists($path);

        $content = file_get_contents($path);
        $this->assertNotEmpty($content);

        $json = json_decode($content, true);
        $this->assertIsArray($json, 'GeoJSON must be valid JSON');
        $this->assertEquals('FeatureCollection', $json['type'] ?? null);
        $this->assertCount(40, $json['features'] ?? [], 'GeoJSON must contain exactly 40 features');
    }

    /**
     * Test 2: GeoJSON geometry validity and coordinate bounds for Kabupaten Bogor.
     */
    public function test_geojson_geometries_rings_and_bounding_box(): void
    {
        $path = public_path('geojson/bogor-kecamatan.geojson');
        $json = json_decode(file_get_contents($path), true);

        // Approximate Bogor Regency bounds
        $minExpectedLng = 106.35;
        $maxExpectedLng = 107.25;
        $minExpectedLat = -6.85;
        $maxExpectedLat = -6.20;

        $totalVertices = 0;

        foreach ($json['features'] as $idx => $feature) {
            $this->assertEquals('Feature', $feature['type'] ?? null);
            $this->assertArrayHasKey('geometry', $feature);
            $this->assertArrayHasKey('properties', $feature);

            $props = $feature['properties'];
            $name = $props['name'] ?? null;
            $this->assertNotEmpty($name, "Feature {$idx} must have non-empty name property");

            $geom = $feature['geometry'];
            $this->assertContains($geom['type'], ['Polygon', 'MultiPolygon'], "Feature '{$name}' must be Polygon or MultiPolygon");

            $polygons = $geom['type'] === 'Polygon' ? [$geom['coordinates']] : $geom['coordinates'];

            foreach ($polygons as $polyIdx => $rings) {
                $this->assertIsArray($rings, "Polygon {$polyIdx} in '{$name}' must be array of rings");
                $this->assertNotEmpty($rings, "Polygon {$polyIdx} in '{$name}' must have at least exterior ring");

                foreach ($rings as $ringIdx => $ring) {
                    $this->assertGreaterThanOrEqual(4, count($ring), "Linear ring {$ringIdx} of '{$name}' must have at least 4 coordinates per RFC 7946");

                    $first = $ring[0];
                    $last = $ring[count($ring) - 1];

                    // Ring closure assertion
                    $this->assertEqualsWithDelta($first[0], $last[0], 1e-7, "Linear ring {$ringIdx} of '{$name}' must be closed (longitude)");
                    $this->assertEqualsWithDelta($first[1], $last[1], 1e-7, "Linear ring {$ringIdx} of '{$name}' must be closed (latitude)");

                    foreach ($ring as $ptIdx => $pt) {
                        $totalVertices++;
                        $this->assertCount(2, $pt, "Point {$ptIdx} in ring {$ringIdx} of '{$name}' must be [lng, lat]");

                        $lng = $pt[0];
                        $lat = $pt[1];

                        $this->assertIsFloat((float) $lng);
                        $this->assertIsFloat((float) $lat);
                        $this->assertFalse(is_nan($lng), "Point {$ptIdx} in '{$name}' longitude is NaN");
                        $this->assertFalse(is_nan($lat), "Point {$ptIdx} in '{$name}' latitude is NaN");
                        $this->assertTrue(is_finite($lng), "Point {$ptIdx} in '{$name}' longitude is infinite");
                        $this->assertTrue(is_finite($lat), "Point {$ptIdx} in '{$name}' latitude is infinite");

                        // Coordinates must be [longitude, latitude]
                        $this->assertGreaterThan($lat, $lng, "Point in '{$name}' has inverted coordinates [{$lng}, {$lat}]");

                        // Bounding box assertion
                        $this->assertGreaterThanOrEqual($minExpectedLng, $lng, "Longitude {$lng} in '{$name}' outside Bogor western boundary");
                        $this->assertLessThanOrEqual($maxExpectedLng, $lng, "Longitude {$lng} in '{$name}' outside Bogor eastern boundary");
                        $this->assertGreaterThanOrEqual($minExpectedLat, $lat, "Latitude {$lat} in '{$name}' outside Bogor southern boundary");
                        $this->assertLessThanOrEqual($maxExpectedLat, $lat, "Latitude {$lat} in '{$name}' outside Bogor northern boundary");
                    }
                }
            }
        }

        $this->assertGreaterThan(10000, $totalVertices, 'GeoJSON boundary resolution must stay detailed enough for zoom 13 while remaining lightweight');
    }

    /**
     * Test 3: Bijective 1-to-1 matching between controller kecamatan list and GeoJSON dataset.
     */
    public function test_bijective_matching_between_controller_and_geojson(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $kecamatanList = $response->viewData('kecamatanList');
        $this->assertCount(40, $kecamatanList);

        $path = public_path('geojson/bogor-kecamatan.geojson');
        $geojson = json_decode(file_get_contents($path), true);

        $normalize = function (?string $str): string {
            if (! $str) {
                return '';
            }
            $s = strtolower(trim($str));
            $s = preg_replace('/^kecamatan\s+/i', '', $s);

            return preg_replace('/[\s\-_]+/', '', $s);
        };

        $controllerKeys = array_map(fn ($k) => $normalize($k['nama']), $kecamatanList);
        $geojsonKeys = array_map(fn ($f) => $normalize($f['properties']['name'] ?? ''), $geojson['features']);

        // Check for duplicates
        $this->assertCount(40, array_unique($controllerKeys), 'Controller kecamatan names must be unique');
        $this->assertCount(40, array_unique($geojsonKeys), 'GeoJSON kecamatan names must be unique');

        // Check 1:1 match
        foreach ($controllerKeys as $cKey) {
            $this->assertContains($cKey, $geojsonKeys, "Controller key '{$cKey}' not found in GeoJSON");
        }

        foreach ($geojsonKeys as $gKey) {
            $this->assertContains($gKey, $controllerKeys, "GeoJSON key '{$gKey}' not found in controller");
        }
    }

    /**
     * Test 4: Visual and CSS styling compliance for dark badge tooltip and polygons.
     */
    public function test_dark_tooltip_and_polygon_css_styling_definitions(): void
    {
        $cssPath = resource_path('css/app.css');
        $this->assertFileExists($cssPath);
        $css = file_get_contents($cssPath);

        // Dark tooltip styling checks
        $this->assertStringContainsString('.leaflet-tooltip.kecamatan-tooltip', $css);
        $this->assertStringContainsString('background-color: rgba(15, 23, 42', $css, 'Tooltip background must be dark slate (#0F172A)');
        $this->assertStringContainsString('color: #ffffff', $css, 'Tooltip text must be pure white for contrast');
        $this->assertStringContainsString('text-transform: uppercase', $css, 'Tooltip text must be uppercase');
        $this->assertStringContainsString('letter-spacing:', $css);
        $this->assertStringContainsString('border: 1px solid rgba(255, 255, 255', $css);
        $this->assertStringContainsString('border-radius: 6px', $css);

        // Caret pointer checks
        $this->assertStringContainsString('.leaflet-tooltip-top.kecamatan-tooltip::before', $css);
        $this->assertStringContainsString('border-top-color:', $css);

        // Interactive polygon boundary class
        $this->assertStringContainsString('.kecamatan-polygon-interactive', $css);
        $this->assertStringContainsString('cursor: pointer', $css);
    }

    /**
     * Test 5: Minimap component rendered HTML and data-geojson-url asset link.
     */
    public function test_minimap_rendered_view_contains_geojson_attribute(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertStringContainsString('data-geojson-url=', $content);
        $this->assertStringContainsString('geojson/bogor-kecamatan.geojson', $content);
    }

    /**
     * Test 6: Minimap JavaScript component defines required polygon color tokens and methods.
     */
    public function test_minimap_js_defines_blue_polygon_styles_and_methods(): void
    {
        $jsPath = resource_path('js/components/minimap.js');
        $this->assertFileExists($jsPath);
        $js = file_get_contents($jsPath);

        // Polygon styling tokens per R2
        $this->assertStringContainsString('#1D4ED8', $js, 'Selected/default stroke color blue');
        $this->assertStringContainsString('#2563EB', $js, 'Selected/default fill color light blue');
        $this->assertStringContainsString('selected:', $js);
        $this->assertStringContainsString('default:', $js);
        $this->assertStringContainsString('hover:', $js);
        $this->assertStringContainsString('dimmed:', $js);

        // Method definitions
        $this->assertStringContainsString('normalizeKecamatanKey', $js);
        $this->assertStringContainsString('loadGeoJsonBoundaries', $js);
        $this->assertStringContainsString('renderGeoJsonBoundaries', $js);
        $this->assertStringContainsString('highlightPolygon', $js);
        $this->assertStringContainsString('resetPolygonStyles', $js);
    }
}
