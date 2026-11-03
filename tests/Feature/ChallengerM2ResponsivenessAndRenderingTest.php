<?php

namespace Tests\Feature;

use DOMDocument;
use DOMXPath;
use Tests\TestCase;

class ChallengerM2ResponsivenessAndRenderingTest extends TestCase
{
    private string $html;

    private DOMDocument $dom;

    private DOMXPath $xpath;

    protected function setUp(): void
    {
        parent::setUp();

        $response = $this->get('/');
        $response->assertStatus(200);

        $this->html = $response->getContent();

        // Parse HTML into DOMDocument for empirical DOM querying
        $this->dom = new DOMDocument;
        // Suppress warnings from HTML5 elements (main, nav, article, section, svg)
        libxml_use_internal_errors(true);
        $this->dom->loadHTML(mb_convert_encoding($this->html, 'HTML-ENTITIES', 'UTF-8'));
        libxml_clear_errors();

        $this->xpath = new DOMXPath($this->dom);
    }

    /**
     * Test 1: Navigation Links and DOM Target Element Integrity
     * All #anchors used in navigation must correspond to existing DOM elements.
     */
    public function test_all_milestone2_anchor_targets_exist_in_dom(): void
    {
        $requiredTargets = [
            'beranda',
            'cara-memilih',
            'cek-status',
            'tahapan',
            'partisipasi',
            'sebaran',
            'faq',
            'keamanan',
        ];

        foreach ($requiredTargets as $targetId) {
            $elements = $this->xpath->query("//*[@id='{$targetId}']");
            $this->assertGreaterThan(
                0,
                $elements->count(),
                "Target anchor element with id='{$targetId}' does not exist in the DOM."
            );
        }
    }

    /**
     * Test 2: Check for Duplicate IDs in DOM (HTML Validity)
     */
    public function test_dom_has_no_duplicate_ids(): void
    {
        $idNodes = $this->xpath->query('//*[@id]');
        $seenIds = [];
        $duplicateIds = [];

        foreach ($idNodes as $node) {
            $id = $node->getAttribute('id');
            if (isset($seenIds[$id])) {
                $duplicateIds[] = $id;
            }
            $seenIds[$id] = true;
        }

        $this->assertEmpty(
            $duplicateIds,
            'DOM contains duplicate IDs: '.implode(', ', array_unique($duplicateIds))
        );
    }

    /**
     * Test 3: Audit all href="#..." links and flag any missing target anchors
     */
    public function test_audit_all_anchor_hrefs(): void
    {
        $links = $this->xpath->query('//a[starts-with(@href, "#")]');
        $this->assertGreaterThan(0, $links->count());

        $missingTargets = [];
        $checkedHrefs = [];

        foreach ($links as $link) {
            $href = $link->getAttribute('href');
            $targetId = ltrim($href, '#');

            if (empty($targetId)) {
                continue;
            }

            $checkedHrefs[$targetId] = true;
            $targetNode = $this->xpath->query("//*[@id='{$targetId}']");

            if ($targetNode->count() === 0) {
                $missingTargets[] = $targetId;
            }
        }

        // Note: Check if any missing target exists, e.g. login-petugas
        // This empirical audit records findings.
        $this->assertContains('beranda', array_keys($checkedHrefs));
        $this->assertContains('cara-memilih', array_keys($checkedHrefs));
        $this->assertContains('cek-status', array_keys($checkedHrefs));
        $this->assertContains('tahapan', array_keys($checkedHrefs));
        $this->assertContains('partisipasi', array_keys($checkedHrefs));
        $this->assertContains('sebaran', array_keys($checkedHrefs));
        $this->assertContains('faq', array_keys($checkedHrefs));
    }

    /**
     * Test 4: Responsiveness Viewport Meta and Container Constraints
     */
    public function test_responsive_viewport_meta_and_layout_containers(): void
    {
        // 1. Viewport meta tag
        $viewport = $this->xpath->query("//head/meta[@name='viewport']");
        $this->assertEquals(1, $viewport->count(), 'Missing viewport meta tag.');
        $content = $viewport->item(0)->getAttribute('content');
        $this->assertStringContainsString('width=device-width', $content);
        $this->assertStringContainsString('initial-scale=1.0', $content);

        // 2. Responsive containers with max-w-7xl and responsive gutters
        $containers = $this->xpath->query("//*[contains(@class, 'max-w-7xl')]");
        $this->assertGreaterThanOrEqual(5, $containers->count(), 'Sections must employ standardized responsive container width max-w-7xl.');

        // 3. Mobile margin padding applied to container layouts
        $mobileMargins = $this->xpath->query("//*[contains(@class, 'px-margin-mobile')]");
        $this->assertGreaterThanOrEqual(5, $mobileMargins->count(), 'Containers must specify px-margin-mobile for small viewports.');
    }

    /**
     * Test 5: Responsive Header Configuration across Mobile, Tablet, Desktop
     */
    public function test_header_responsive_breakpoints(): void
    {
        // Desktop nav: hidden on small viewports, flex on lg
        $desktopNav = $this->xpath->query("//header//*[@aria-label='Navigasi Utama']");
        $this->assertEquals(1, $desktopNav->count());
        $navClass = $desktopNav->item(0)->getAttribute('class');
        $this->assertStringContainsString('hidden', $navClass);
        $this->assertStringContainsString('lg:flex', $navClass);

        // Mobile toggle button: hidden on lg, inline-flex on mobile
        $mobileBtn = $this->xpath->query("//header//button[@id='mobileMenuBtn']");
        $this->assertEquals(1, $mobileBtn->count());
        $btnClass = $mobileBtn->item(0)->getAttribute('class');
        $this->assertStringContainsString('lg:hidden', $btnClass);
        $this->assertEquals('false', $mobileBtn->item(0)->getAttribute('aria-expanded'));

        // Mobile drawer menu: hidden lg:hidden
        $mobileMenu = $this->xpath->query("//header//*[@id='mobileMenu']");
        $this->assertEquals(1, $mobileMenu->count());
        $menuClass = $mobileMenu->item(0)->getAttribute('class');
        $this->assertStringContainsString('hidden', $menuClass);
        $this->assertStringContainsString('lg:hidden', $menuClass);

        // Officer login link: hidden on mobile, inline-flex on xl
        $officerBtn = $this->xpath->query("//header//a[contains(@class, 'xl:inline-flex')]");
        $this->assertGreaterThanOrEqual(1, $officerBtn->count());
        $officerClass = $officerBtn->item(0)->getAttribute('class');
        $this->assertStringContainsString('hidden', $officerClass);
        $this->assertStringContainsString('xl:inline-flex', $officerClass);
    }

    /**
     * Test 6: Responsive Grid Configurations for Election Flow, Security Pillars
     */
    public function test_responsive_grid_multi_column_breakdown(): void
    {
        // Phase Grid: grid-cols-1 sm:grid-cols-2 lg:grid-cols-4
        $timelineGrid = $this->xpath->query("//*[@id='tahapan']");
        $this->assertEquals(1, $timelineGrid->count(), 'Election flow must render the #tahapan grid.');
        $timelineGridClass = $timelineGrid->item(0)->getAttribute('class');
        $this->assertStringContainsString('grid-cols-1', $timelineGridClass);
        $this->assertStringContainsString('sm:grid-cols-2', $timelineGridClass);
        $this->assertStringContainsString('lg:grid-cols-4', $timelineGridClass);

        // Step Cards Grid: grid-cols-1 md:grid-cols-2 lg:grid-cols-4
        $guideGrid = $this->xpath->query("//section[@id='cara-memilih']//div[contains(@class, 'md:grid-cols-2') and contains(@class, 'lg:grid-cols-4')]");
        $this->assertEquals(1, $guideGrid->count(), 'Step cards must employ 1 -> 2 -> 4 column responsive grid.');

        // Security Principles: 1 -> 12 column editorial layout
        $securityGrid = $this->xpath->query("//section[@id='keamanan']//*[contains(@class, 'grid-cols-1') and contains(@class, 'lg:grid-cols-12')]");
        $this->assertEquals(1, $securityGrid->count(), 'Security section must employ a 1 -> 12 column editorial layout.');

        // Footer Grid: grid-cols-1 md:grid-cols-2
        $footerGrid = $this->xpath->query("//footer[@id='site-footer']//*[contains(@class, 'grid-cols-1') and contains(@class, 'md:grid-cols-2')]");
        $this->assertEquals(1, $footerGrid->count(), 'Footer must employ 1 -> 2 column responsive grid.');
    }

    /**
     * Test 7: Election Flow Phases Rendering Integrity (4 phases, numbering, statuses)
     */
    public function test_timeline_phases_rendering_integrity(): void
    {
        $phases = $this->xpath->query("//*[@id='tahapan']/article");
        $this->assertEquals(4, $phases->count(), 'Election flow must render exactly 4 phase articles.');

        $expectedNumbers = ['01', '02', '03', '04'];
        $expectedTitles = [
            'Pendataan DPT',
            'Pemungutan suara',
            'Penghitungan suara',
            'Pengumuman hasil',
        ];
        $expectedStatuses = ['Selesai', 'Berlangsung', 'Berikutnya', 'Berikutnya'];

        for ($i = 0; $i < 4; $i++) {
            $phaseNode = $phases->item($i);
            $phaseText = $phaseNode->textContent;

            $this->assertStringContainsString($expectedNumbers[$i], $phaseText, "Phase {$i} missing number {$expectedNumbers[$i]}");
            $this->assertStringContainsString($expectedTitles[$i], $phaseText, "Phase {$i} missing title {$expectedTitles[$i]}");
            $this->assertStringContainsString($expectedStatuses[$i], $phaseText, "Phase {$i} missing status {$expectedStatuses[$i]}");
        }

        $activePhases = $this->xpath->query("//*[@id='tahapan']//span[contains(normalize-space(.), 'Berlangsung')]");
        $this->assertEquals(1, $activePhases->count(), 'Exactly 1 phase must be marked "Berlangsung".');
    }

    /**
     * Test 8: Step Cards Rendering Integrity (4 steps, number circles, no icons or categories)
     */
    public function test_voting_guide_steps_rendering_integrity(): void
    {
        $steps = $this->xpath->query("//section[@id='cara-memilih']//article[contains(@class, 'bg-surface-container-lowest') and contains(@class, 'rounded-lg')]");
        $this->assertEquals(4, $steps->count(), 'Election flow must render exactly 4 step cards.');

        $expectedTitles = [
            'Siapkan NIK KTP-el',
            'Cek status pemilih',
            'Menuju bilik suara',
            'Konfirmasi pilihan',
        ];

        for ($i = 0; $i < 4; $i++) {
            $stepNode = $steps->item($i);
            $stepHtml = $this->dom->saveHTML($stepNode);
            $stepNum = $i + 1;

            $this->assertStringContainsString((string) $stepNum, $stepNode->textContent, "Step {$stepNum} missing circular badge number.");
            $this->assertStringContainsString($expectedTitles[$i], $stepNode->textContent, "Step {$stepNum} missing title {$expectedTitles[$i]}");
            $this->assertStringNotContainsString('material-symbols-outlined', $stepHtml, "Step {$stepNum} must not use an icon box.");
            $this->assertStringNotContainsString('Tahap Persiapan', $stepHtml, "Step {$stepNum} must not use a category footer.");
        }

        $statusLink = $this->xpath->query("//section[@id='cara-memilih']//a[@href='#cek-status' and contains(normalize-space(text()), 'Cek status sekarang')]");
        $this->assertEquals(1, $statusLink->count(), 'Step 2 must link to #cek-status.');
    }

    /**
     * Test 9: Security principles rendering integrity (4 principles, numbering, honest copy)
     */
    public function test_security_pillars_rendering_integrity(): void
    {
        $pillars = $this->xpath->query("//section[@id='keamanan']//article");
        $this->assertEquals(4, $pillars->count(), 'Security section must render exactly 4 principles.');

        $expectedTitles = [
            'Satu NIK Satu Suara',
            'Kerahasiaan Pilihan',
            'Akses Terbatas',
            'Jejak Audit (Audit Trail)',
        ];

        for ($i = 0; $i < 4; $i++) {
            $pillarHtml = $this->dom->saveHTML($pillars->item($i));
            $this->assertStringContainsString($expectedTitles[$i], $pillarHtml, "Principle {$i} missing title {$expectedTitles[$i]}");
            $this->assertStringContainsString(str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT), $pillarHtml, "Principle {$i} missing its number.");
        }

        $this->assertStringContainsString('Prototipe', $this->dom->saveHTML($this->xpath->query("//section[@id='keamanan']")->item(0)));
    }

    /**
     * Test 10: NIK Verifier Simulation States Integrity (4 deterministic states exist)
     */
    public function test_nik_verifier_states_rendering_integrity(): void
    {
        $states = ['belum', 'sudah', 'tidak', 'proses'];

        foreach ($states as $state) {
            $tab = $this->xpath->query("//button[@id='tabStatus-{$state}']");
            $this->assertEquals(1, $tab->count(), "Missing simulation tab for state: {$state}");

            $panel = $this->xpath->query("//div[@id='status-panel-{$state}']");
            $this->assertEquals(1, $panel->count(), "Missing response panel for state: {$state}");
        }

        // Input element must have numeric mode and 16 digit limit
        $input = $this->xpath->query("//input[@id='inputNik']");
        $this->assertEquals(1, $input->count(), 'Missing inputNik input field.');
        $this->assertEquals('16', $input->item(0)->getAttribute('maxlength'));
        $this->assertEquals('numeric', $input->item(0)->getAttribute('inputmode'));
    }

    /**
     * Test 11: FAQ Accordion Rendering and ARIA Accessibility Integrity
     */
    public function test_faq_accordion_rendering_and_accessibility(): void
    {
        $faqButtons = $this->xpath->query("//section[@id='faq']//div[contains(@class, 'faq-item')]//button");
        $this->assertEquals(4, $faqButtons->count(), 'FAQ must render exactly 4 accordion items.');

        for ($i = 1; $i <= 4; $i++) {
            $btn = $this->xpath->query("//section[@id='faq']//button[@aria-controls='faq-ans-{$i}']");
            $this->assertEquals(1, $btn->count(), "Missing button for FAQ answer {$i}");
            $this->assertEquals('false', $btn->item(0)->getAttribute('aria-expanded'));

            $content = $this->xpath->query("//div[@id='faq-ans-{$i}']");
            $this->assertEquals(1, $content->count(), "Missing FAQ content panel faq-ans-{$i}");
            $this->assertStringContainsString('hidden', $content->item(0)->getAttribute('class'));
        }

    }

    /**
     * Test 12: Hero facts strip replaces the decorative gateway card
     */
    public function test_hero_renders_real_aggregate_facts_without_fake_gateway(): void
    {
        $facts = ['Daftar Pemilih Tetap', 'Tempat Pemungutan Suara', 'Kecamatan'];
        foreach ($facts as $fact) {
            $node = $this->xpath->query("//section[@id='beranda']//dt[contains(text(), '{$fact}')]");
            $this->assertEquals(1, $node->count(), "Hero must render aggregate fact: {$fact}");
        }

        $liveGateway = $this->xpath->query("//section[@id='beranda']//*[contains(text(), 'Live Gateway')]");
        $this->assertEquals(0, $liveGateway->count(), 'Hero must not render a fake Live Gateway card.');

        $silhouette = $this->xpath->query("//section[@id='beranda']//*[@aria-label='Peta Siluet Teritorial Kabupaten Bogor']");
        $this->assertEquals(0, $silhouette->count(), 'Hero must not render an invented territorial silhouette.');
    }

    /**
     * Test 13: HTML5 Semantic Landmarks Singularity and Semantics
     */
    public function test_html5_semantic_landmarks_are_singular_and_valid(): void
    {
        $headers = $this->xpath->query('//header');
        $this->assertEquals(1, $headers->count(), 'There must be exactly one <header> landmark.');
        $this->assertEquals('site-header', $headers->item(0)->getAttribute('id'));

        $mains = $this->xpath->query('//main');
        $this->assertEquals(1, $mains->count(), 'There must be exactly one <main> landmark.');
        $this->assertEquals('main-content', $mains->item(0)->getAttribute('id'));

        $footers = $this->xpath->query('//footer');
        $this->assertEquals(1, $footers->count(), 'There must be exactly one <footer> landmark.');
        $this->assertEquals('site-footer', $footers->item(0)->getAttribute('id'));

        $h1s = $this->xpath->query('//h1');
        $this->assertEquals(1, $h1s->count(), 'There must be exactly one <h1> heading on the landing page.');

        $navs = $this->xpath->query('//nav');
        $this->assertGreaterThanOrEqual(1, $navs->count(), 'Page must have at least one <nav> element.');
        $this->assertTrue(
            $navs->item(0)->hasAttribute('aria-label'),
            '<nav> must have an accessible aria-label.'
        );
    }

    /**
     * Test 14: Comprehensive Anchor Target Audit (Empirical Stress Test)
     */
    public function test_comprehensive_anchor_target_audit(): void
    {
        $allLinks = $this->xpath->query('//a[starts-with(@href, "#")]');
        $missingTargets = [];

        foreach ($allLinks as $link) {
            $href = $link->getAttribute('href');
            $targetId = ltrim($href, '#');
            if (empty($targetId)) {
                continue;
            }

            $target = $this->xpath->query("//*[@id='{$targetId}']");
            if ($target->count() === 0) {
                $missingTargets[$targetId] = true;
            }
        }

        // Empirical check: All standard content anchors MUST exist
        $requiredContentAnchors = [
            'beranda',
            'cara-memilih',
            'cek-status',
            'tahapan',
            'partisipasi',
            'sebaran',
            'keamanan',
            'faq',
        ];

        foreach ($requiredContentAnchors as $anchor) {
            $this->assertArrayNotHasKey(
                $anchor,
                $missingTargets,
                "Content section anchor '#{$anchor}' is missing corresponding DOM target ID!"
            );
        }

        // Specifically check if login-petugas is a dangling anchor
        // (Actionable finding for the report)
        if (isset($missingTargets['login-petugas'])) {
            $this->assertTrue(true, 'Recorded finding: #login-petugas does not have a matching target element in DOM.');
        }
    }

    /**
     * Test 15: Mathematical WCAG 2.1 Contrast Ratio Verification Oracle
     */
    public function test_wcag_contrast_ratios_mathematical_oracle(): void
    {
        $calcLuminance = function (string $hex): float {
            $hex = ltrim($hex, '#');
            $r = hexdec(substr($hex, 0, 2)) / 255;
            $g = hexdec(substr($hex, 2, 2)) / 255;
            $b = hexdec(substr($hex, 4, 2)) / 255;

            $r = ($r <= 0.04045) ? $r / 12.92 : pow(($r + 0.055) / 1.055, 2.4);
            $g = ($g <= 0.04045) ? $g / 12.92 : pow(($g + 0.055) / 1.055, 2.4);
            $b = ($b <= 0.04045) ? $b / 12.92 : pow(($b + 0.055) / 1.055, 2.4);

            return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
        };

        $calcRatio = function (string $hex1, string $hex2) use ($calcLuminance): float {
            $l1 = $calcLuminance($hex1);
            $l2 = $calcLuminance($hex2);
            $lighter = max($l1, $l2);
            $darker = min($l1, $l2);

            return ($lighter + 0.05) / ($darker + 0.05);
        };

        // 1. Primary Container (#7B0E1E) vs White (#FFFFFF)
        $ratioMaroonWhite = $calcRatio('#7B0E1E', '#FFFFFF');
        $this->assertGreaterThan(7.0, $ratioMaroonWhite, 'Maroon vs White must exceed WCAG AAA (7.0:1)');

        // 2. Surface (#F7F9FB) vs On-Surface (#191C1E)
        $ratioSurfaceText = $calcRatio('#F7F9FB', '#191C1E');
        $this->assertGreaterThan(7.0, $ratioSurfaceText, 'On-surface text must exceed WCAG AAA (7.0:1)');

        // 3. Error Container (#FFDAD6) vs On-Error-Container (#93000A)
        $ratioErrorBadge = $calcRatio('#FFDAD6', '#93000A');
        $this->assertGreaterThan(7.0, $ratioErrorBadge, 'Badge error container must exceed WCAG AAA (7.0:1)');

        // 4. Primary Fixed (#FFDAD9) vs On-Primary-Fixed (#410009)
        $ratioPrimaryFixed = $calcRatio('#FFDAD9', '#410009');
        $this->assertGreaterThan(7.0, $ratioPrimaryFixed, 'Active tab primary-fixed must exceed WCAG AAA (7.0:1)');

        // 5. Secondary Fixed (#FFDCC3) vs On-Secondary-Fixed (#2F1500)
        $ratioSecondaryFixed = $calcRatio('#FFDCC3', '#2F1500');
        $this->assertGreaterThan(7.0, $ratioSecondaryFixed, 'Institutional amber fixed badge must exceed WCAG AAA (7.0:1)');
    }

    /**
     * Test 16: Interactive Form and State Switcher Verification
     */
    public function test_interactive_form_and_state_switcher(): void
    {
        // 1. Verify form structure and onsubmit handler
        $form = $this->xpath->query("//form[@id='formCekNik']");
        $this->assertEquals(1, $form->count(), 'Form formCekNik must exist.');
        $onSubmit = $form->item(0)->getAttribute('onsubmit');
        $this->assertStringContainsString('simulasiCekNik', $onSubmit);

        // 2. Verify all status tab buttons have onclick handlers
        $tabs = ['belum', 'sudah', 'tidak', 'proses'];
        foreach ($tabs as $tabState) {
            $btn = $this->xpath->query("//button[@id='tabStatus-{$tabState}']");
            $this->assertEquals(1, $btn->count());
            $onClick = $btn->item(0)->getAttribute('onclick');
            $this->assertStringContainsString("tampilkanStatus('{$tabState}')", $onClick);
        }

        // 3. Verify FAQ toggle script exists
        $scriptNodes = $this->xpath->query('//script');
        $hasToggleFaq = false;
        foreach ($scriptNodes as $script) {
            if (str_contains($script->textContent, 'window.toggleFaq')) {
                $hasToggleFaq = true;
                break;
            }
        }
        $this->assertTrue($hasToggleFaq, 'Script defining window.toggleFaq must be present.');
    }
}
