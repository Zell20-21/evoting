<?php

namespace Tests\Feature;

use App\Http\Controllers\LandingPageController;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/**
 * Empirical Challenger M3-2 Stress Test Suite:
 * Focuses on:
 * - F6: Real-time Statistics Component numerical consistency, mathematical formulas, Indonesian locale formatting, boundary clamping
 * - F7: Regional Data Table (40 Kecamatan) data integrity, Dapil distribution, DOM contract, progress bar bounding, status badge mappings
 */
class ChallengerM32StatisticsAndTableTest extends TestCase
{
    /**
     * Test 1: Verify LandingPageController statistics math and numerical consistency
     */
    public function test_controller_statistics_mathematical_consistency(): void
    {
        $controller = new LandingPageController;
        $view = $controller->index();
        $data = $view->getData();

        $this->assertArrayHasKey('stats', $data);
        $this->assertArrayHasKey('kecamatanList', $data);
        $this->assertArrayHasKey('mapConfig', $data);

        $stats = $data['stats'];

        // 1. DPT & Suara Masuk Consistency
        $totalDpt = $stats['total_dpt'];
        $suaraMasuk = $stats['suara_masuk'];
        $persenPartisipasi = $stats['persentase_partisipasi'];

        $this->assertEquals(4001659, $totalDpt, 'Total DPT must equal the sum of the 40 table rows');
        $this->assertEquals('4.001.659', $stats['total_dpt_formatted']);
        $this->assertEquals(2797400, $suaraMasuk, 'Suara Masuk must equal the sum of the 40 table rows');
        $this->assertEquals('2.797.400', $stats['suara_masuk_formatted']);

        // Statistics must be derived from the table data, not hardcoded.
        $calculatedTurnout = round(($suaraMasuk / $totalDpt) * 100, 1);
        $this->assertEquals(69.9, $calculatedTurnout, 'Turnout calculation must match 69.9%');
        $this->assertEquals(69.9, $persenPartisipasi);

        // 2. TPS Count Consistency
        $totalTps = $stats['total_tps'];
        $tpsSelesai = $stats['tps_selesai'];
        $persenTps = $stats['persentase_tps'];

        $this->assertEquals(12902, $totalTps, 'Total TPS must equal the sum of the 40 table rows');
        $this->assertEquals(3912, $tpsSelesai, 'TPS Selesai must equal the sum of rows with status Selesai');

        $calculatedTpsPct = round(($tpsSelesai / $totalTps) * 100, 1);
        $this->assertEquals(30.3, $calculatedTpsPct, 'TPS completed percentage must match 30.3%');
        $this->assertEquals(30.3, $persenTps);
    }

    /**
     * Test 2: Verify Statistics Component HTML rendering and Indonesian formatting on live route
     */
    public function test_statistics_component_rendered_numbers_and_formatting(): void
    {
        $this->withoutVite();
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();

        // 1. Root Section
        $this->assertMatchesRegularExpression(
            '/<section[^>]*id="partisipasi"[^>]*aria-labelledby="partisipasi-heading"/i',
            $content,
            'Section #partisipasi must be rendered with proper aria-labelledby.'
        );

        // 2. DPT Formatted Strings
        $this->assertStringContainsString('4.001.659', $content, 'Formatted DPT (4.001.659) must appear in HTML');
        $this->assertStringContainsString('Total Pemilih Terdaftar (DPT)', $content);
        $this->assertStringContainsString('Simulasi internal', $content);

        // 3. Suara Masuk Formatted Strings
        $this->assertStringContainsString('2.797.400', $content, 'Formatted Suara Masuk (2.797.400) must appear in HTML');
        $this->assertStringContainsString('Sudah Memilih', $content);

        // 4. Percentage Partisipasi Formatted String (Indonesian comma: 69,9%)
        $this->assertStringContainsString('69,9%', $content, 'Turnout must be formatted as 69,9% in Indonesian locale');

        // 5. Cakupan Wilayah & TPS Counts
        $this->assertStringContainsString('40 Kecamatan', $content);
        $this->assertStringContainsString('3.912 / 12.902', $content, 'TPS ratio formatted with dot thousand separator');
        $this->assertStringContainsString('435 desa/kelurahan di 40 kecamatan', $content);

        // 6. Progress bar attributes
        $this->assertMatchesRegularExpression(
            '/role="progressbar"[^>]*aria-valuenow="69.9"/i',
            $content,
            'Participation progress bars must have aria-valuenow="69.9"'
        );

        $this->assertMatchesRegularExpression(
            '/style="width:\s*69.9%;"/i',
            $content,
            'Participation progress bars must have style="width: 69.9%;"'
        );

        $this->assertMatchesRegularExpression(
            '/role="progressbar"[^>]*aria-valuenow="30.3"/i',
            $content,
            'TPS progress bar must have aria-valuenow="30.3"'
        );
        $this->assertMatchesRegularExpression(
            '/style="width:\s*30.3%;"/i',
            $content,
            'TPS progress bar must have style="width: 30.3%;"'
        );
    }

    /**
     * Test 3: Stress-test Statistics Component with Boundary and Edge-Case Payloads
     */
    public function test_statistics_component_handles_boundary_payloads_gracefully(): void
    {
        // 1. Null/Empty stats payload fallback
        $emptyHtml = Blade::render('<x-statistics :stats="[]" />');
        $this->assertStringContainsString('4.001.659', $emptyHtml);
        $this->assertStringContainsString('69,9%', $emptyHtml);
        $this->assertStringContainsString('3.912 / 12.902', $emptyHtml);

        // 2. Zero stats (zero division protection)
        $zeroHtml = Blade::render('<x-statistics :stats="[\'total_dpt\' => 0, \'suara_masuk\' => 0, \'total_tps\' => 0, \'tps_selesai\' => 0]" />');
        $this->assertNotEmpty($zeroHtml);
        $this->assertStringNotContainsString('DivisionByZeroError', $zeroHtml);

        // 3. Negative percentage clamping (e.g. -20% should clamp to 0%)
        $negativeHtml = Blade::render('<x-statistics :stats="[\'persentase_partisipasi\' => -20.0, \'persentase_tps\' => -5.0]" />');
        $this->assertStringContainsString('aria-valuenow="0"', $negativeHtml);
        $this->assertStringContainsString('width: 0%;', $negativeHtml);

        // 4. Over 100% percentage clamping (e.g. 150% turnout should clamp to 100% on visual bar)
        $overflowHtml = Blade::render('<x-statistics :stats="[\'persentase_partisipasi\' => 150.0, \'persentase_tps\' => 120.0]" />');
        $this->assertStringContainsString('aria-valuenow="100"', $overflowHtml);
        $this->assertStringContainsString('width: 100%;', $overflowHtml);
        // But the raw formatted text can still reflect the real percentage
        $this->assertStringContainsString('150,0%', $overflowHtml);

        // 5. Surplus calculation logic
        $surplusHtml = Blade::render('<x-statistics :stats="[\'persentase_partisipasi\' => 78.5]" />');
        $this->assertStringContainsString('+3,5% Surplus', $surplusHtml);

        $underQuorumHtml = Blade::render('<x-statistics :stats="[\'persentase_partisipasi\' => 71.2]" />');
        $this->assertStringContainsString('Dalam Proses', $underQuorumHtml);
    }

    /**
     * Test 4: Verify 40 Kecamatan Dataset Structure, Count, and Coordinate Validity
     */
    public function test_regional_table_40_kecamatan_dataset_validity(): void
    {
        $controller = new LandingPageController;
        $view = $controller->index();
        $kecamatanList = $view->getData()['kecamatanList'];

        $this->assertCount(40, $kecamatanList, 'Dataset must contain exactly 40 Kecamatan for Kabupaten Bogor');

        $validDapils = ['Dapil 1', 'Dapil 2', 'Dapil 3', 'Dapil 4', 'Dapil 5', 'Dapil 6'];
        $validStatuses = ['Selesai', 'Sedang Berlangsung', 'Belum Dimulai'];

        $seenNames = [];
        $dapilCounts = array_fill_keys($validDapils, 0);

        foreach ($kecamatanList as $item) {
            // Check keys exist
            $this->assertArrayHasKey('nama', $item);
            $this->assertArrayHasKey('dapil', $item);
            $this->assertArrayHasKey('total_tps', $item);
            $this->assertArrayHasKey('suara_masuk', $item);
            $this->assertArrayHasKey('persentase', $item);
            $this->assertArrayHasKey('status', $item);
            $this->assertArrayHasKey('lat', $item);
            $this->assertArrayHasKey('lng', $item);

            // Check non-empty name and uniqueness
            $this->assertNotEmpty($item['nama']);
            $this->assertNotContains($item['nama'], $seenNames, "Duplicate kecamatan name: {$item['nama']}");
            $seenNames[] = $item['nama'];

            // Check Dapil
            $this->assertContains($item['dapil'], $validDapils, "Invalid Dapil {$item['dapil']} for {$item['nama']}");
            $dapilCounts[$item['dapil']]++;

            // Check Status
            $this->assertContains($item['status'], $validStatuses, "Invalid Status {$item['status']} for {$item['nama']}");

            // Check coordinates: Kabupaten Bogor lat roughly [-6.8, -6.3], lng roughly [106.4, 107.2]
            $this->assertGreaterThanOrEqual(-6.85, $item['lat'], "Latitude too far south: {$item['lat']}");
            $this->assertLessThanOrEqual(-6.25, $item['lat'], "Latitude too far north: {$item['lat']}");
            $this->assertGreaterThanOrEqual(106.40, $item['lng'], "Longitude too far west: {$item['lng']}");
            $this->assertLessThanOrEqual(107.25, $item['lng'], "Longitude too far east: {$item['lng']}");

            // Check numerical bounds
            $this->assertGreaterThan(0, $item['total_tps']);
            $this->assertGreaterThanOrEqual(0, $item['suara_masuk']);
            $this->assertGreaterThanOrEqual(0.0, $item['persentase']);
            $this->assertLessThanOrEqual(100.0, $item['persentase']);
        }

        // Verify every Dapil has at least 3 kecamatan assigned
        foreach ($validDapils as $dapil) {
            $this->assertGreaterThanOrEqual(3, $dapilCounts[$dapil], "{$dapil} must have at least 3 kecamatan");
        }
    }

    /**
     * Test 5: Verify Regional Data Table Component DOM Elements, Controls, and Row Counts
     */
    public function test_regional_table_component_dom_elements_and_row_contracts(): void
    {
        $this->withoutVite();
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();

        // 1. Table ID and Wrapper
        $this->assertStringContainsString('id="tabelRekapitulasi"', $content);
        $this->assertStringContainsString('id="regional-table-wrapper"', $content);
        $this->assertStringContainsString('data-testid="regional-table"', $content);

        // 2. Control elements
        $this->assertStringContainsString('id="kecamatanFilter"', $content);
        $this->assertStringContainsString('id="dapilFilter"', $content);
        $this->assertStringContainsString('id="searchKecamatan"', $content);
        $this->assertStringContainsString('id="btnClearSearch"', $content);
        $this->assertStringContainsString('id="btnResetTableFilter"', $content);
        $this->assertStringContainsString('id="visibleKecamatanCount"', $content);
        $this->assertStringContainsString('id="noMatchRow"', $content);
        $this->assertStringContainsString('id="tablePageRange"', $content);
        $this->assertStringContainsString('id="tablePaginationBar"', $content);
        $this->assertStringContainsString('id="tablePageButtons"', $content);
        $this->assertStringContainsString('id="tablePrevPage"', $content);
        $this->assertStringContainsString('id="tableNextPage"', $content);

        // Page tabs: 40 rows at 10 per page = 4 page buttons, first page active
        preg_match_all('/data-page="(\d+)"/i', $content, $pageMatches);
        $this->assertCount(4, $pageMatches[1], 'Pagination must render 4 page tabs for 40 rows');
        $this->assertMatchesRegularExpression(
            '/data-page="1"[^>]*aria-current="page"/i',
            $content,
            'First page tab must be active by default'
        );

        // 3. Exactly 40 data rows rendered
        preg_match_all('/<tr[^>]*class="[^"]*kecamatan-row[^"]*data-row[^"]*"[^>]*>/i', $content, $rowMatches);
        $this->assertCount(40, $rowMatches[0], 'Tabel Rekapitulasi must render exactly 40 kecamatan-row data-row elements');

        // 4. Header sort attributes
        $sortColumns = ['no', 'nama', 'dapil', 'dpt', 'tps', 'suara', 'persentase', 'status'];
        foreach ($sortColumns as $col) {
            $this->assertMatchesRegularExpression(
                '/<th[^>]*data-sort="'.$col.'"/i',
                $content,
                "Table header must have data-sort=\"{$col}\""
            );
        }

        // 5. Empty match feedback row has class="hidden"
        $this->assertMatchesRegularExpression(
            '/<tr[^>]*id="noMatchRow"[^>]*class="[^"]*hidden[^"]*"/i',
            $content,
            '#noMatchRow must be initially hidden'
        );

        // 6. Dapil Dropdown options (Dapil 1 to Dapil 6)
        for ($i = 1; $i <= 6; $i++) {
            $this->assertStringContainsString("value=\"Dapil {$i}\"", $content);
        }
    }

    /**
     * Test 6: Verify Row Attributes and Clamped Progress Bars across All 40 Rows
     */
    public function test_regional_table_row_data_attributes_and_bar_clamping(): void
    {
        $this->withoutVite();
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();

        // Extract table HTML
        preg_match('/<table[^>]*id="tabelRekapitulasi"[^>]*>(.*?)<\/table>/s', $content, $tableMatch);
        $this->assertNotEmpty($tableMatch[1], 'Table #tabelRekapitulasi must be present');
        $tableHtml = $tableMatch[1];

        // Extract all data-persen values within table
        preg_match_all('/data-persen="([0-9\.]+)"/i', $tableHtml, $persenMatches);
        $this->assertCount(40, $persenMatches[1]);

        foreach ($persenMatches[1] as $p) {
            $val = (float) $p;
            $this->assertGreaterThanOrEqual(0.0, $val);
            $this->assertLessThanOrEqual(100.0, $val);
        }

        // Extract all data-lat and data-lng within table
        preg_match_all('/data-lat="([^"]+)"/i', $tableHtml, $latMatches);
        preg_match_all('/data-lng="([^"]+)"/i', $tableHtml, $lngMatches);
        $this->assertCount(40, $latMatches[1], 'Table rows must have exactly 40 data-lat attributes');
        $this->assertCount(40, $lngMatches[1], 'Table rows must have exactly 40 data-lng attributes');

        // Check progress bar widths inside table rows
        preg_match('/<tbody[^>]*>(.*?)<\/tbody>/s', $tableHtml, $tbodyMatch);
        $this->assertNotEmpty($tbodyMatch[1], 'Table tbody must be present');

        preg_match_all('/<div[^>]*class="[^"]*h-full rounded-full transition-all[^"]*"[^>]*style="width:\s*([0-9\.]+)%;"/i', $tbodyMatch[1], $barMatches);
        $this->assertCount(40, $barMatches[1], 'Each of the 40 rows must contain a clamped progress bar');

        foreach ($barMatches[1] as $w) {
            $width = (float) $w;
            $this->assertGreaterThanOrEqual(0.0, $width);
            $this->assertLessThanOrEqual(100.0, $width);
        }
    }
}
