<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Empirical Challenger Stress Test Suite for Milestone 2.
 * Focuses on:
 * - NIK Verification Widget (F3) DOM contract, attributes, and deterministic states
 * - Input validation constraints (16 digits, non-numeric handling, required, maxlength)
 * - Simulation state tabs and pre-rendered response panels integrity
 * - FAQ Accordion (F11) interactivity contracts and ARIA states
 * - Mobile Menu (F1) toggle interactivity contracts and navigation completeness
 * - Client-side JS code integrity and Vite build output verification
 */
class ChallengerM2NikWidgetAndInteractivityTest extends TestCase
{
    /**
     * Test 1: NIK Verification Widget Section and Header Structure
     */
    public function test_nik_widget_section_and_typography_contracts(): void
    {
        $this->withoutVite();
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();

        // 1. Root Section
        $this->assertMatchesRegularExpression(
            '/<section[^>]*id="cek-status"[^>]*class="[^"]*w-full[^"]*"/i',
            $content,
            'NIK widget must have section id="cek-status".'
        );

        // 2. Title and privacy note
        $this->assertStringContainsString('Cek status pemilih', $content);
        $this->assertStringContainsString('NIK hanya dipakai untuk mencocokkan data DPT', $content);

        // 3. Idle state before any lookup
        $this->assertStringContainsString('Belum ada pengecekan', $content);
    }

    /**
     * Test 2: NIK Search Form and Input Field Validation Attributes
     */
    public function test_nik_form_and_input_validation_attributes(): void
    {
        $this->withoutVite();
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();

        // Form tag attributes
        $this->assertMatchesRegularExpression(
            '/<form[^>]*id="formCekNik"[^>]*onsubmit="[^"]*window\.simulasiCekNik\(\)[^"]*"[^>]*>/i',
            $content,
            'Form must have id="formCekNik" and call window.simulasiCekNik() on submit.'
        );

        // Input tag exact attributes: id, maxlength 16, inputmode numeric, required, autocomplete off
        $this->assertMatchesRegularExpression(
            '/<input[^>]*id="inputNik"[^>]*maxlength="16"[^>]*inputmode="numeric"[^>]*required[^>]*autocomplete="off"[^>]*>/i',
            $content,
            'NIK input must strictly enforce id="inputNik", maxlength="16", inputmode="numeric", required, and autocomplete="off".'
        );

        // Submit button
        $this->assertMatchesRegularExpression(
            '/<button[^>]*type="submit"[^>]*>[\s\S]*?Lacak Status[\s\S]*?<\/button>/i',
            $content,
            'Form must have a submit button labeled "Lacak Status".'
        );
        $this->assertMatchesRegularExpression(
            '/<button[^>]*id="nikSubmitBtn"[^>]*>/i',
            $content,
            'Submit button must have id="nikSubmitBtn" so the loading state can toggle it.'
        );
        $this->assertStringContainsString('id="nikSubmitLabel"', $content);
        $this->assertStringContainsString('id="nikSubmitSpinner"', $content);

        // Loading panel inside the result container, hidden until a valid submit
        $this->assertMatchesRegularExpression(
            '/<div[^>]*id="statusLoading"[^>]*class="[^"]*hidden[^"]*"[^>]*role="status"[^>]*>/i',
            $content,
            'Loading panel must have id="statusLoading", be hidden initially, and use role="status".'
        );
        $this->assertStringContainsString('Memeriksa data pemilih...', $content);
        $this->assertStringContainsString('Mencocokkan NIK dengan DPT Kabupaten Bogor.', $content);

        // Validation Feedback Box
        $this->assertMatchesRegularExpression(
            '/<div[^>]*id="nikValidationFeedback"[^>]*class="[^"]*hidden[^"]*"[^>]*role="alert"[^>]*>/i',
            $content,
            'Validation feedback must have id="nikValidationFeedback", hidden class, and role="alert".'
        );
        $this->assertStringContainsString('id="nikValidationMessage"', $content);
        $this->assertStringContainsString('Mohon masukkan 16 digit NIK secara lengkap.', $content);
    }

    /**
     * Test 3: Four Simulation State Tabs Deterministic Identifiers and Handlers
     */
    public function test_nik_simulation_tabs_deterministic_attributes(): void
    {
        $this->withoutVite();
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();

        // Status Tabs Container
        $this->assertStringContainsString('id="statusTabs"', $content);

        // Tab 1: Belum Memilih (Active by Default)
        $this->assertMatchesRegularExpression(
            '/<button[^>]*id="tabStatus-belum"[^>]*data-state="belum"[^>]*onclick="[^"]*window\.tampilkanStatus\(\'belum\'\)[^"]*"[^>]*>/i',
            $content,
            'Tab 1 must have id="tabStatus-belum", data-state="belum", and onclick handler for belum.'
        );
        $this->assertStringContainsString('1. Terdaftar - Belum Memilih', $content);

        // Tab 2: Sudah Memilih
        $this->assertMatchesRegularExpression(
            '/<button[^>]*id="tabStatus-sudah"[^>]*data-state="sudah"[^>]*onclick="[^"]*window\.tampilkanStatus\(\'sudah\'\)[^"]*"[^>]*>/i',
            $content,
            'Tab 2 must have id="tabStatus-sudah", data-state="sudah", and onclick handler for sudah.'
        );
        $this->assertStringContainsString('2. Sudah Memilih', $content);

        // Tab 3: NIK Tidak Ditemukan
        $this->assertMatchesRegularExpression(
            '/<button[^>]*id="tabStatus-tidak"[^>]*data-state="tidak"[^>]*onclick="[^"]*window\.tampilkanStatus\(\'tidak\'\)[^"]*"[^>]*>/i',
            $content,
            'Tab 3 must have id="tabStatus-tidak", data-state="tidak", and onclick handler for tidak.'
        );
        $this->assertStringContainsString('3. NIK Tidak Ditemukan', $content);

        // Tab 4: Sedang Berlangsung
        $this->assertMatchesRegularExpression(
            '/<button[^>]*id="tabStatus-proses"[^>]*data-state="proses"[^>]*onclick="[^"]*window\.tampilkanStatus\(\'proses\'\)[^"]*"[^>]*>/i',
            $content,
            'Tab 4 must have id="tabStatus-proses", data-state="proses", and onclick handler for proses.'
        );
        $this->assertStringContainsString('4. Sedang Berlangsung', $content);
    }

    /**
     * Test 4: Four Pre-rendered Simulation Panels and Initial Visibility State
     */
    public function test_nik_simulation_panels_integrity_and_initial_visibility(): void
    {
        $this->withoutVite();
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();

        // Container
        $this->assertStringContainsString('id="statusBoxContainer"', $content);
        $this->assertStringContainsString('id="statusContent"', $content);

        // Panel 1: Belum Memilih — MUST be visible initially (NO hidden class)
        $this->assertMatchesRegularExpression(
            '/<div[^>]*id="status-panel-belum"[^>]*class="(?!.*hidden).*status-state-panel.*"[^>]*>/i',
            $content,
            'Panel 1 (#status-panel-belum) must NOT have hidden class initially.'
        );
        $this->assertStringContainsString('Terdaftar – Hak Suara Aktif', $content);
        $this->assertStringContainsString('BELUM MEMILIH', $content);
        $this->assertStringContainsString('DPT Kecamatan Cibinong, TPS 014', $content);
        $this->assertStringContainsString('Buka Panduan Bilik', $content);

        // Panel 2: Sudah Memilih — MUST be hidden initially
        $this->assertMatchesRegularExpression(
            '/<div[^>]*id="status-panel-sudah"[^>]*class="[^"]*hidden[^"]*"[^>]*>/i',
            $content,
            'Panel 2 (#status-panel-sudah) must have hidden class initially.'
        );
        $this->assertStringContainsString('Sudah Memilih – Suara Sah', $content);
        $this->assertStringContainsString('TERVERIFIKASI', $content);
        $this->assertStringContainsString('Pilihan Terkunci', $content);

        // Panel 3: NIK Tidak Ditemukan — MUST be hidden initially
        $this->assertMatchesRegularExpression(
            '/<div[^>]*id="status-panel-tidak"[^>]*class="[^"]*hidden[^"]*"[^>]*>/i',
            $content,
            'Panel 3 (#status-panel-tidak) must have hidden class initially.'
        );
        $this->assertStringContainsString('NIK Tidak Ditemukan', $content);
        $this->assertStringContainsString('PERIKSA KEMBALI', $content);
        $this->assertStringContainsString('Petunjuk Bantuan', $content);

        // Panel 4: Sedang Berlangsung — MUST be hidden initially
        $this->assertMatchesRegularExpression(
            '/<div[^>]*id="status-panel-proses"[^>]*class="[^"]*hidden[^"]*"[^>]*>/i',
            $content,
            'Panel 4 (#status-panel-proses) must have hidden class initially.'
        );
        $this->assertStringContainsString('Terdaftar – Sedang Berlangsung', $content);
        $this->assertStringContainsString('BILIK DIBUKA', $content);
        $this->assertStringContainsString('Masuk Bilik Digital', $content);
    }

    /**
     * Test 5: FAQ Accordion Structure, ARIA Controls, and Inline Handler
     */
    public function test_faq_accordion_aria_and_toggle_contracts(): void
    {
        $this->withoutVite();
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();

        // FAQ section id
        $this->assertMatchesRegularExpression('/<(section|div)[^>]*id="faq"/i', $content);
        $this->assertStringContainsString('id="accordionFaq"', $content);

        // 4 FAQ items exist
        $itemMatches = preg_match_all('/class="[^"]*faq-item[^"]*accordion-item[^"]*"/i', $content);
        $this->assertSame(4, $itemMatches, 'FAQ must contain exactly 4 accordion items.');

        // Buttons have onclick="window.toggleFaq(this)" and aria-expanded="false" initially
        $buttonMatches = preg_match_all('/onclick="window\.toggleFaq\(this\)"[^>]*aria-expanded="false"/i', $content);
        $this->assertSame(4, $buttonMatches, 'All 4 FAQ buttons must call window.toggleFaq(this) and have aria-expanded="false".');

        // All 4 answer panels have hidden class initially and match aria-controls
        for ($i = 1; $i <= 4; $i++) {
            $this->assertMatchesRegularExpression(
                '/<div[^>]*id="faq-ans-'.$i.'"[^>]*class="[^"]*faq-content[^"]*hidden[^"]*"[^>]*>/i',
                $content,
                "FAQ answer {$i} must have id='faq-ans-{$i}' and class 'faq-content hidden'."
            );
        }

        // Toggle function definition present
        $this->assertStringContainsString('window.toggleFaq = function', $content);
        $this->assertStringContainsString('rotate-180', $content);
    }

    /**
     * Test 6: Mobile Menu Toggle Button and Collapsible Container
     */
    public function test_mobile_menu_button_and_collapsible_drawer(): void
    {
        $this->withoutVite();
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();

        // Mobile menu button
        $this->assertMatchesRegularExpression(
            '/<button[^>]*id="mobileMenuBtn"[^>]*aria-label="Buka Menu Navigasi"[^>]*aria-expanded="false"[^>]*>/i',
            $content,
            'Mobile menu button must have id="mobileMenuBtn", aria-label, and aria-expanded="false".'
        );

        // Mobile menu drawer
        $this->assertMatchesRegularExpression(
            '/<div[^>]*id="mobileMenu"[^>]*class="[^"]*hidden[^"]*lg:hidden[^"]*"[^>]*>/i',
            $content,
            'Mobile menu drawer must have id="mobileMenu" and be hidden by default.'
        );

        // Mobile drawer navigation anchor links
        $requiredAnchors = [
            '#beranda',
            '#cara-memilih',
            '#cek-status',
            '#tahapan',
            '#partisipasi',
            '#sebaran',
            '#faq',
            '#login-petugas',
        ];

        foreach ($requiredAnchors as $anchor) {
            $this->assertMatchesRegularExpression(
                '/<div id="mobileMenu"[\s\S]*?href="'.preg_quote($anchor, '/').'"[\s\S]*?<\/div>/i',
                $content,
                "Mobile drawer must contain anchor link to {$anchor}."
            );
        }
    }

    /**
     * Test 7: NIK Verifier JavaScript Logic & Suffix Determinism Specification
     */
    public function test_nik_verifier_js_file_contains_deterministic_state_mapping(): void
    {
        $jsPath = resource_path('js/components/nik-verifier.js');
        $this->assertFileExists($jsPath);

        $jsContent = File::get($jsPath);

        // Check required method declarations
        $this->assertStringContainsString('window.tampilkanStatus = function', $jsContent);
        $this->assertStringContainsString('window.simulasiCekNik = function', $jsContent);

        // Check state array
        $this->assertStringContainsString("['belum', 'sudah', 'tidak', 'proses']", $jsContent);

        // Check 16 digit length validation
        $this->assertStringContainsString('nikValue.length < 16', $jsContent);
        $this->assertStringContainsString('Mohon masukkan 16 digit NIK secara lengkap.', $jsContent);

        // Check deterministic suffix routing
        $this->assertStringContainsString("nikValue.endsWith('00')", $jsContent);
        $this->assertStringContainsString("nikValue.endsWith('99')", $jsContent);
        $this->assertStringContainsString("nikValue.endsWith('3')", $jsContent);
        $this->assertStringContainsString("nikValue.endsWith('02')", $jsContent);
        $this->assertStringContainsString("nikValue.endsWith('2')", $jsContent);
        $this->assertStringContainsString("nikValue.endsWith('04')", $jsContent);
        $this->assertStringContainsString("nikValue.endsWith('4')", $jsContent);

        // Check input sanitizer
        $this->assertStringContainsString("raw.replace(/\\D/g, '').slice(0, 16)", $jsContent);

        // Check custom event dispatch
        $this->assertStringContainsString("new CustomEvent('nik-status-changed'", $jsContent);
    }

    /**
     * Test 8: App.js Entrypoint and Compiled Vite Bundle Include NIK Verifier Logic
     */
    public function test_compiled_vite_bundle_contains_nik_verifier(): void
    {
        $appJsPath = resource_path('js/app.js');
        $this->assertFileExists($appJsPath);
        $this->assertStringContainsString("import './components/nik-verifier.js'", File::get($appJsPath));

        $manifestPath = public_path('build/manifest.json');
        $this->assertFileExists($manifestPath);

        $manifest = json_decode(File::get($manifestPath), true);
        $this->assertArrayHasKey('resources/js/app.js', $manifest);

        $compiledJsFile = public_path('build/'.$manifest['resources/js/app.js']['file']);
        $this->assertFileExists($compiledJsFile);

        $compiledContent = File::get($compiledJsFile);
        $this->assertStringContainsString('simulasiCekNik', $compiledContent);
        $this->assertStringContainsString('tampilkanStatus', $compiledContent);
        $this->assertStringContainsString('nik-status-changed', $compiledContent);
    }

    /**
     * Test 9: Node.js Interactivity Stress Harness Execution
     * Runs 132 automated assertions verifying NIK sanitizer, validation errors,
     * loading state transitions, suffix routing, fallback handling, FAQ accordion
     * mutual exclusion, and mobile menu toggling.
     */
    public function test_client_side_javascript_harness_passes_all_interactivity_stress_assertions(): void
    {
        $harnessPath = base_path('tests/Unit/ChallengerInteractivityHarness.mjs');
        $this->assertFileExists($harnessPath);

        $output = [];
        $exitCode = 0;
        exec('node '.escapeshellarg($harnessPath).' 2>&1', $output, $exitCode);

        $outputStr = implode("\n", $output);

        $this->assertSame(0, $exitCode, "Node stress harness failed with code {$exitCode}:\n{$outputStr}");
        $this->assertStringContainsString('ALL EMPIRICAL CHALLENGER TESTS PASSED SUCCESSFULLY!', $outputStr);
        $this->assertStringContainsString('Passed: 132', $outputStr);
        $this->assertStringContainsString('Failed: 0', $outputStr);
    }
}
