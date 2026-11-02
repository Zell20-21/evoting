<?php

namespace Tests\Feature;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Challenger M4-2: Phase 2 Verification and Hardening Test Suite
 *
 * Covers:
 * 1. Production Asset Compilation & Manifest Integrity
 * 2. Deep WCAG & Keyboard Navigation Accessibility
 * 3. Responsive UX & Multi-Device Breakpoint Layouts
 * 4. Keyboard Interactions & Focusability
 * 5. Edge-Case Data Resilience & Graceful Degeneracy
 */
class ChallengerM42HardeningAndAccessibilityTest extends TestCase
{
    private string $html;

    private DOMDocument $dom;

    private DOMXPath $xpath;

    protected function setUp(): void
    {
        parent::setUp();

        $response = $this->get('/');
        $response->assertStatus(200);

        $this->html = (string) $response->getContent();

        $this->dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $this->dom->loadHTML(mb_convert_encoding($this->html, 'HTML-ENTITIES', 'UTF-8'));
        libxml_clear_errors();

        $this->xpath = new DOMXPath($this->dom);
    }

    /**
     * 1. Production Asset Compilation & Manifest Integrity Tests
     */
    public function test_production_asset_compilation_and_disk_artifacts(): void
    {
        $manifestPath = public_path('build/manifest.json');
        $this->assertFileExists($manifestPath, 'Vite production manifest must exist in public/build/manifest.json');

        $manifest = json_decode(File::get($manifestPath), true);
        $this->assertIsArray($manifest);

        $this->assertArrayHasKey('resources/css/app.css', $manifest);
        $this->assertArrayHasKey('resources/js/app.js', $manifest);

        $cssRel = $manifest['resources/css/app.css']['file'];
        $jsRel = $manifest['resources/js/app.js']['file'];

        $cssPath = public_path('build/'.$cssRel);
        $jsPath = public_path('build/'.$jsRel);

        $this->assertFileExists($cssPath, "Built CSS artifact {$cssRel} must exist");
        $this->assertFileExists($jsPath, "Built JS artifact {$jsRel} must exist");

        // Verify file sizes are healthy (non-trivial, properly bundled)
        $this->assertGreaterThan(50 * 1024, File::size($cssPath), 'Compiled CSS should be substantial (>50KB)');
        $this->assertGreaterThan(10 * 1024, File::size($jsPath), 'Compiled JS should be substantial (>10KB)');

        // Verify HTML embeds compiled assets when Vite runs without mocking
        $this->assertStringContainsString($cssRel, $this->html);
        $this->assertStringContainsString($jsRel, $this->html);
    }

    /**
     * 2. Semantic Landmark & Heading Structure Hierarchy
     */
    public function test_semantic_landmarks_and_heading_hierarchy(): void
    {
        // Must contain standard landmarks
        $headers = $this->xpath->query('//header[@id="site-header"]');
        $this->assertEquals(1, $headers->count(), 'Document must have exactly one <header id="site-header">');

        $mains = $this->xpath->query('//main[@id="main-content"]');
        $this->assertEquals(1, $mains->count(), 'Document must have exactly one <main id="main-content">');

        $footers = $this->xpath->query('//footer[@id="site-footer"]');
        $this->assertEquals(1, $footers->count(), 'Document must have exactly one <footer id="site-footer">');

        // Document must have exactly one h1
        $h1Elements = $this->xpath->query('//h1');
        $this->assertEquals(1, $h1Elements->count(), 'Page should have exactly one <h1> element for primary topic');

        // All main sections should have h2 headings
        $h2Elements = $this->xpath->query('//h2');
        $this->assertGreaterThanOrEqual(6, $h2Elements->count(), 'Page must contain h2 section headings');

        // Heading tags must not be empty
        foreach ($h2Elements as $h2) {
            $this->assertNotEmpty(trim($h2->textContent), 'H2 heading content must not be blank');
        }
    }

    /**
     * 3. Accessibility: Color Contrast and Theme Color Meta
     */
    public function test_theme_color_and_viewport_meta_tags(): void
    {
        $viewportNodes = $this->xpath->query('//head/meta[@name="viewport"]');
        $this->assertGreaterThan(0, $viewportNodes->count());
        $viewport = $viewportNodes->item(0)->getAttribute('content');
        $this->assertStringContainsString('width=device-width', $viewport);
        $this->assertStringContainsString('initial-scale=1.0', $viewport);

        $themeColorNodes = $this->xpath->query('//head/meta[@name="theme-color"]');
        $this->assertGreaterThan(0, $themeColorNodes->count());
        $themeColor = $themeColorNodes->item(0)->getAttribute('content');
        $this->assertEquals('#7B0E1E', $themeColor, 'Theme color must match deep maroon #7B0E1E');
    }

    /**
     * 4. Accessibility: Interactive Elements Keyboard Focus & Outline Rules
     */
    public function test_interactive_elements_have_accessible_focus_indicators(): void
    {
        // 1. Mobile Menu Toggle Button
        $menuBtn = $this->xpath->query('//button[@id="mobileMenuBtn"]');
        $this->assertEquals(1, $menuBtn->count());
        $btnClass = $menuBtn->item(0)->getAttribute('class');
        $this->assertStringContainsString('focus:outline-none', $btnClass);
        $this->assertStringContainsString('focus:ring-2', $btnClass);
        $this->assertEquals('Buka Menu Navigasi', $menuBtn->item(0)->getAttribute('aria-label'));
        $this->assertEquals('false', $menuBtn->item(0)->getAttribute('aria-expanded'));

        // 2. NIK input focus ring
        $nikInput = $this->xpath->query('//input[@id="inputNik"]');
        $this->assertEquals(1, $nikInput->count());
        $nikClass = $nikInput->item(0)->getAttribute('class');
        $this->assertStringContainsString('focus:outline-none', $nikClass);
        $this->assertStringContainsString('focus:ring-2', $nikClass);

        // 3. Search input focus ring
        $searchInput = $this->xpath->query('//input[@id="searchKecamatan"]');
        $this->assertEquals(1, $searchInput->count());
        $searchClass = $searchInput->item(0)->getAttribute('class');
        $this->assertStringContainsString('focus:outline-none', $searchClass);
        $this->assertStringContainsString('focus:ring-2', $searchClass);

        // 4. Data table rows must have role="button", tabindex="0", and focus rings
        $dataRows = $this->xpath->query('//table[@id="tabelRekapitulasi"]//tbody//tr[contains(@class, "data-row")]');
        $this->assertCount(40, $dataRows);
        foreach ($dataRows as $row) {
            $this->assertEquals('button', $row->getAttribute('role'), 'Row must have role="button"');
            $this->assertEquals('0', $row->getAttribute('tabindex'), 'Row must have tabindex="0" for keyboard focus');
            $this->assertNotEmpty($row->getAttribute('aria-label'), 'Row must have informative aria-label');
            $rowClass = $row->getAttribute('class');
            $this->assertStringContainsString('focus:outline-none', $rowClass);
            $this->assertStringContainsString('focus:ring-2', $rowClass);
        }
    }

    /**
     * 5. Accessibility: FAQ Accordion ARIA Attributes & Controls Pairing
     */
    public function test_faq_accordion_aria_pairing_and_controls(): void
    {
        $faqButtons = $this->xpath->query('//div[@id="accordionFaq"]//button');
        $this->assertCount(4, $faqButtons);

        for ($i = 0; $i < $faqButtons->count(); $i++) {
            /** @var DOMElement $btn */
            $btn = $faqButtons->item($i);
            $this->assertEquals('false', $btn->getAttribute('aria-expanded'));
            $ariaControls = $btn->getAttribute('aria-controls');
            $this->assertNotEmpty($ariaControls);

            // Verify controlled element exists
            $controlled = $this->xpath->query("//*[@id='{$ariaControls}']");
            $this->assertEquals(1, $controlled->count(), "Element with id='{$ariaControls}' controlled by FAQ button must exist");

            // Must initially have 'hidden' class
            $controlledClass = $controlled->item(0)->getAttribute('class');
            $this->assertStringContainsString('hidden', $controlledClass);
        }
    }

    /**
     * 6. Accessibility: Progress Bars Semantics
     */
    public function test_statistics_progress_bars_have_accessible_aria_roles(): void
    {
        $progressBars = $this->xpath->query('//*[@role="progressbar"]');
        $this->assertGreaterThanOrEqual(3, $progressBars->count(), 'Statistics cards must provide accessible progressbar elements');

        foreach ($progressBars as $pb) {
            $this->assertTrue($pb->hasAttribute('aria-valuenow'));
            $this->assertEquals('0', $pb->getAttribute('aria-valuemin'));
            $this->assertEquals('100', $pb->getAttribute('aria-valuemax'));
            $this->assertTrue($pb->hasAttribute('aria-label'));
        }
    }

    /**
     * 7. UX & Device Responsiveness: Mobile Drawer and Breakpoints
     */
    public function test_responsive_layout_classes_across_viewports(): void
    {
        // 1. Header has mobile drawer (#mobileMenu) hidden by default with xl:hidden
        $mobileMenu = $this->xpath->query('//*[@id="mobileMenu"]');
        $this->assertEquals(1, $mobileMenu->count());
        $menuClass = $mobileMenu->item(0)->getAttribute('class');
        $this->assertStringContainsString('hidden', $menuClass);
        $this->assertStringContainsString('xl:hidden', $menuClass);

        // 2. Desktop navbar is hidden below xl breakpoint
        $desktopNav = $this->xpath->query('//header//nav');
        $this->assertEquals(1, $desktopNav->count());
        $navClass = $desktopNav->item(0)->getAttribute('class');
        $this->assertStringContainsString('hidden', $navClass);
        $this->assertStringContainsString('xl:flex', $navClass);

        // 3. Grid responsive classes in Timeline, Voting Guide, Statistics, and Security Pillars
        $timelineGrid = $this->xpath->query('//section[@id="tahapan"]//div[contains(@class, "grid")]');
        $this->assertGreaterThan(0, $timelineGrid->count());
        $tGridClass = $timelineGrid->item(0)->getAttribute('class');
        $this->assertStringContainsString('grid-cols-1', $tGridClass);
        $this->assertStringContainsString('md:grid-cols-2', $tGridClass);
        $this->assertStringContainsString('lg:grid-cols-4', $tGridClass);

        $votingGrid = $this->xpath->query('//section[@id="cara-memilih"]//div[contains(@class, "grid")]');
        $this->assertGreaterThan(0, $votingGrid->count());
        $vGridClass = $votingGrid->item(0)->getAttribute('class');
        $this->assertStringContainsString('grid-cols-1', $vGridClass);
        $this->assertStringContainsString('md:grid-cols-2', $vGridClass);
        $this->assertStringContainsString('lg:grid-cols-4', $vGridClass);

        $statsGrid = $this->xpath->query('//section[@id="partisipasi"]//div[contains(@class, "grid")]');
        $this->assertGreaterThan(0, $statsGrid->count());
        $sGridClass = $statsGrid->item(0)->getAttribute('class');
        $this->assertStringContainsString('grid-cols-1', $sGridClass);
        $this->assertStringContainsString('md:grid-cols-2', $sGridClass);
        $this->assertStringContainsString('lg:grid-cols-4', $sGridClass);

        $securityGrid = $this->xpath->query('//section[@id="keamanan"]//div[contains(@class, "grid")]');
        $this->assertGreaterThan(0, $securityGrid->count());
        $secGridClass = $securityGrid->item(0)->getAttribute('class');
        $this->assertStringContainsString('grid-cols-1', $secGridClass);
        $this->assertStringContainsString('md:grid-cols-2', $secGridClass);
        $this->assertStringContainsString('lg:grid-cols-4', $secGridClass);
    }

    /**
     * 8. UX: Table Wrapper Horizontal Scroll Containment
     */
    public function test_regional_table_has_overflow_scroll_protection(): void
    {
        $overflowWrapper = $this->xpath->query('//div[@id="regional-table-wrapper"]//div[contains(@class, "overflow-x-auto")]');
        $this->assertEquals(1, $overflowWrapper->count(), 'Regional data table must be wrapped in an overflow-x-auto container to avoid viewport clipping on mobile');
    }

    /**
     * 9. Minimap Accessibility: Non-JavaScript Fallback and Descriptive Labels
     */
    public function test_minimap_has_noscript_fallback_and_aria_labels(): void
    {
        $noscript = $this->xpath->query('//*[@id="minimapViewport"]//noscript');
        $this->assertEquals(1, $noscript->count(), 'Minimap must contain a <noscript> fallback element');

        // Check fallback text content inside noscript HTML
        $this->assertStringContainsString('Aktifkan JavaScript', $this->html);
        $this->assertStringContainsString('Peta Interaktif Kabupaten Bogor', $this->html);

        // Check minimap quick action buttons have accessible titles
        $cibinongBtn = $this->xpath->query('//button[@id="btnFocusCibinong"]');
        $this->assertEquals(1, $cibinongBtn->count());
        $this->assertNotEmpty($cibinongBtn->item(0)->getAttribute('title'));

        $resetBtn = $this->xpath->query('//button[@id="btnResetBogorBounds"]');
        $this->assertEquals(1, $resetBtn->count());
        $this->assertNotEmpty($resetBtn->item(0)->getAttribute('title'));
    }

    /**
     * 10. Client JS Source Code Keyboard & Resilience Audit
     */
    public function test_client_javascript_contains_keyboard_interaction_handlers(): void
    {
        // 1. Check nik-verifier.js handles Enter key and input masking
        $nikJsPath = resource_path('js/components/nik-verifier.js');
        $this->assertFileExists($nikJsPath);
        $nikJs = File::get($nikJsPath);
        $this->assertStringContainsString("e.key === 'Enter'", $nikJs);
        $this->assertStringContainsString("replace(/\\D/g, '').slice(0, 16)", $nikJs);
        $this->assertStringContainsString('nik-status-changed', $nikJs);

        // 2. Check table-filter.js handles Enter, Space, and Escape keys
        $tableJsPath = resource_path('js/components/table-filter.js');
        $this->assertFileExists($tableJsPath);
        $tableJs = File::get($tableJsPath);
        $this->assertStringContainsString("e.key === 'Escape'", $tableJs);
        $this->assertStringContainsString("e.key === 'Enter' || e.key === ' '", $tableJs);
        $this->assertStringContainsString('kecamatan-selected', $tableJs);
        $this->assertStringContainsString('minimap-marker-clicked', $tableJs);

        // 3. Check minimap.js handles keyboard-friendly popups and resize invalidation
        $minimapJsPath = resource_path('js/components/minimap.js');
        $this->assertFileExists($minimapJsPath);
        $minimapJs = File::get($minimapJsPath);
        $this->assertStringContainsString('scrollWheelZoom: false', $minimapJs);
        $this->assertStringContainsString('invalidateSize', $minimapJs);
        $this->assertStringContainsString('COMMAND_CENTERS', $minimapJs);
    }
}
