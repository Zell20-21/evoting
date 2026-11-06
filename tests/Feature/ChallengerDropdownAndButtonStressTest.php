<?php

namespace Tests\Feature;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\File;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

/**
 * Challenger Dropdown and Button Micro-Interactions Stress Test Suite
 *
 * Empirical verification of:
 * 1. Blade Component Rendering & ARIA Contracts
 * 2. Form Data Binding & Dual-Layer Select Integration
 * 3. Button Micro-Interaction Tokens (active:scale, focus-visible:ring-2, motion-reduce)
 * 4. Comprehensive View Button & Select Audit Across Public and Admin Views
 */
class ChallengerDropdownAndButtonStressTest extends TestCase
{
    /**
     * 1. Test resources/views/components/dropdown-select.blade.php rendering with array options
     */
    public function test_dropdown_select_component_renders_array_options_with_full_aria_contracts(): void
    {
        $options = [
            'cibinong' => 'Kecamatan Cibinong',
            'sukaraja' => 'Kecamatan Sukaraja',
            'babakan_madang' => 'Kecamatan Babakan Madang',
        ];

        $html = (string) $this->blade(
            '<x-dropdown-select name="kecamatan" id="kecamatanFilter" label="Pilih Kecamatan" :options="$options" selected="sukaraja" />',
            ['options' => $options]
        );

        $dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'));
        libxml_clear_errors();
        $xpath = new DOMXPath($dom);

        // 1. Wrapper
        $wrappers = $xpath->query('//div[@data-custom-dropdown]');
        $this->assertEquals(1, $wrappers->count(), 'Wrapper must have data-custom-dropdown');

        // 2. Native Select
        $nativeSelects = $xpath->query('//select[@id="kecamatanFilter"][@name="kecamatan"]');
        $this->assertEquals(1, $nativeSelects->count(), 'Native select must preserve exact id and name');
        /** @var DOMElement $nativeSelect */
        $nativeSelect = $nativeSelects->item(0);
        $this->assertEquals('-1', $nativeSelect->getAttribute('tabindex'));
        $this->assertEquals('true', $nativeSelect->getAttribute('aria-hidden'));
        $this->assertStringContainsString('sr-only', $nativeSelect->getAttribute('class'));

        // Native Options
        $nativeOptions = $xpath->query('//select[@id="kecamatanFilter"]/option');
        $this->assertEquals(3, $nativeOptions->count());
        $this->assertEquals('selected', $nativeOptions->item(1)->getAttribute('selected'));

        // 3. Combobox Trigger Button
        $triggers = $xpath->query('//button[@role="combobox"]');
        $this->assertEquals(1, $triggers->count(), 'Must render exactly one combobox trigger button');
        /** @var DOMElement $trigger */
        $trigger = $triggers->item(0);
        $this->assertEquals('kecamatanFilter_trigger', $trigger->getAttribute('id'));
        $this->assertEquals('listbox', $trigger->getAttribute('aria-haspopup'));
        $this->assertEquals('false', $trigger->getAttribute('aria-expanded'));
        $this->assertEquals('kecamatanFilter_listbox', $trigger->getAttribute('aria-controls'));
        $this->assertEquals('Pilih Kecamatan', $trigger->getAttribute('aria-label'));

        // Trigger Label should reflect selected value 'Kecamatan Sukaraja'
        $label = $xpath->query('.//*[@data-dropdown-label]', $trigger);
        $this->assertEquals(1, $label->count());
        $this->assertEquals('Kecamatan Sukaraja', trim($label->item(0)->textContent));

        // 4. Listbox Menu
        $listboxes = $xpath->query('//div[@role="listbox"][@id="kecamatanFilter_listbox"]');
        $this->assertEquals(1, $listboxes->count());
        /** @var DOMElement $listbox */
        $listbox = $listboxes->item(0);
        $this->assertEquals('-1', $listbox->getAttribute('tabindex'));
        $this->assertStringContainsString('hidden', $listbox->getAttribute('class'));
        $this->assertStringContainsString('motion-reduce:transition-none', $listbox->getAttribute('class'));
        $this->assertStringContainsString('motion-reduce:transform-none', $listbox->getAttribute('class'));

        // 5. Options
        $customOptions = $xpath->query('.//div[@role="option"]', $listbox);
        $this->assertEquals(3, $customOptions->count());
        $this->assertEquals('false', $customOptions->item(0)->getAttribute('aria-selected'));
        $this->assertEquals('true', $customOptions->item(1)->getAttribute('aria-selected'));
        $this->assertEquals('false', $customOptions->item(2)->getAttribute('aria-selected'));
    }

    /**
     * 2. Test resources/views/components/dropdown-select.blade.php rendering with slot options and placeholder
     */
    public function test_dropdown_select_component_renders_slot_options_and_placeholder(): void
    {
        $html = (string) $this->blade('
            <x-dropdown-select name="dapil" id="dapilFilter" placeholder="Semua Dapil">
                <option value="dapil1">Dapil 1 (Cibinong, Citeureup)</option>
                <option value="dapil2">Dapil 2 (Gunung Putri, Cileungsi)</option>
            </x-dropdown-select>
        ');

        $dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'));
        libxml_clear_errors();
        $xpath = new DOMXPath($dom);

        $nativeSelect = $xpath->query('//select[@id="dapilFilter"]')->item(0);
        $this->assertNotNull($nativeSelect);

        // Options should include placeholder + 2 slot options
        $options = $xpath->query('.//option', $nativeSelect);
        $this->assertEquals(3, $options->count());
        $this->assertEquals('', $options->item(0)->getAttribute('value'));
        $this->assertEquals('Semua Dapil', trim($options->item(0)->textContent));

        // Trigger should display placeholder initially
        $triggerLabel = $xpath->query('//button[@role="combobox"]//*[@data-dropdown-label]')->item(0);
        $this->assertEquals('Semua Dapil', trim($triggerLabel->textContent));
    }

    /**
     * 3. Test resources/views/components/admin/select.blade.php rendering and error states
     */
    public function test_admin_select_component_renders_with_error_and_disabled_states(): void
    {
        $viewErrors = new ViewErrorBag;
        view()->share('errors', $viewErrors);

        // 1. Normal state
        $html = (string) $this->blade('
            <x-admin.select name="status" id="adminStatus" label="Status Akun" :options="[\'active\' => \'Aktif\', \'inactive\' => \'Nonaktif\']" selected="active" />
        ');

        $this->assertStringContainsString('data-custom-dropdown', $html);
        $this->assertStringContainsString('role="combobox"', $html);
        $this->assertStringContainsString('role="listbox"', $html);
        $this->assertStringContainsString('id="adminStatus"', $html);

        // 2. Disabled state
        $disabledHtml = (string) $this->blade('
            <x-admin.select name="village" id="filterVillage" disabled="true" placeholder="Pilih Desa" />
        ');

        $dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML(mb_convert_encoding($disabledHtml, 'HTML-ENTITIES', 'UTF-8'));
        libxml_clear_errors();
        $xpath = new DOMXPath($dom);

        $select = $xpath->query('//select[@id="filterVillage"]')->item(0);
        $this->assertTrue($select->hasAttribute('disabled'));

        $trigger = $xpath->query('//button[@role="combobox"]')->item(0);
        $this->assertTrue($trigger->hasAttribute('disabled'));
        $this->assertEquals('true', $trigger->getAttribute('aria-disabled'));

        // 3. Error state
        $errorBag = new MessageBag(['status' => ['Status wajib dipilih']]);
        $viewErrorsWithStatus = new ViewErrorBag;
        $viewErrorsWithStatus->put('default', $errorBag);
        view()->share('errors', $viewErrorsWithStatus);

        $errorHtml = (string) $this->blade('
            <x-admin.select name="status" id="adminStatusError" :options="[\'active\' => \'Aktif\']" />
        ');

        $this->assertStringContainsString('border-rose-300', $errorHtml, 'Select trigger must display rose border when error exists on field');
        $this->assertStringContainsString('focus-visible:border-rose-500', $errorHtml);
    }

    /**
     * 4. Test resources/views/components/admin/button.blade.php micro-interaction tokens
     */
    public function test_admin_button_component_has_standardized_micro_interaction_tokens(): void
    {
        // Test primary button
        $html = (string) $this->blade('<x-admin.button type="submit">Simpan Perubahan</x-admin.button>');

        $this->assertStringContainsString('active:scale-[0.98]', $html, 'Button must contain active:scale-[0.98]');
        $this->assertStringContainsString('focus:outline-none', $html, 'Button must contain focus:outline-none');
        $this->assertStringContainsString('focus-visible:ring-2', $html, 'Button must contain focus-visible:ring-2');
        $this->assertStringContainsString('focus-visible:ring-brand-600', $html, 'Button must contain focus-visible:ring-brand-600');
        $this->assertStringContainsString('focus-visible:ring-offset-2', $html, 'Button must contain focus-visible:ring-offset-2');
        $this->assertStringContainsString('motion-reduce:transition-none', $html, 'Button must contain motion-reduce:transition-none');
        $this->assertStringContainsString('motion-reduce:transform-none', $html, 'Button must contain motion-reduce:transform-none');
        $this->assertStringContainsString('transition-all duration-150 ease-out', $html, 'Button must contain smooth transitions');

        // Test link variant
        $linkHtml = (string) $this->blade('<x-admin.button href="/admin/dashboard" variant="secondary">Kembali</x-admin.button>');
        $this->assertStringStartsWith('<a', trim($linkHtml));
        $this->assertStringContainsString('active:scale-[0.98]', $linkHtml);
        $this->assertStringContainsString('motion-reduce:transition-none motion-reduce:transform-none', $linkHtml);
    }

    /**
     * 5. Audit all public and admin views for button and select adherence
     */
    public function test_audit_public_and_admin_views_for_tactile_tokens(): void
    {
        $viewsToInspect = [
            'resources/views/components/header.blade.php',
            'resources/views/components/hero.blade.php',
            'resources/views/components/nik-verifier.blade.php',
            'resources/views/components/regional-table.blade.php',
            'resources/views/components/citizen-report-modal.blade.php',
            'resources/views/components/minimap.blade.php',
            'resources/views/components/faq.blade.php',
            'resources/views/pages/landing.blade.php',
            'resources/views/pages/bilik-suara.blade.php',
            'resources/views/layouts/admin.blade.php',
            'resources/views/admin/dashboard.blade.php',
            'resources/views/admin/auth/login.blade.php',
            'resources/views/admin/candidates/index.blade.php',
            'resources/views/admin/citizen-reports/index.blade.php',
            'resources/views/admin/phases/index.blade.php',
            'resources/views/admin/voters/index.blade.php',
            'resources/views/admin/regions/index.blade.php',
        ];

        $report = [];
        $totalButtonsScanned = 0;
        $totalWithActiveScale = 0;
        $totalWithFocusRing = 0;
        $totalWithMotionReduce = 0;

        foreach ($viewsToInspect as $viewRel) {
            $path = base_path($viewRel);
            $this->assertFileExists($path, "Target view file {$viewRel} must exist");
            $content = File::get($path);

            // Check raw selects
            preg_match_all('/<select\b(?![^>]*data-native-select)[^>]*>/i', $content, $rawSelects);
            $rawSelectCount = count($rawSelects[0]);

            // Check buttons
            preg_match_all('/<button\b[^>]*>/is', $content, $buttonMatches);
            $buttonCount = count($buttonMatches[0]);
            $totalButtonsScanned += $buttonCount;

            $missingActiveScaleList = [];
            $missingFocusRingList = [];
            $missingMotionReduceList = [];

            foreach ($buttonMatches[0] as $btnTag) {
                // Extract id or aria-label for identification
                preg_match('/id=["\']([^"\']+)["\']/i', $btnTag, $idMatch);
                $identifier = $idMatch[1] ?? trim(substr(preg_replace('/\s+/', ' ', strip_tags($btnTag)), 0, 40));

                if (str_contains($btnTag, 'active:scale-') || str_contains($btnTag, 'active:scale-[')) {
                    $totalWithActiveScale++;
                } else {
                    $missingActiveScaleList[] = $identifier;
                }

                if (str_contains($btnTag, 'focus-visible:ring-') || str_contains($btnTag, 'focus:ring-')) {
                    $totalWithFocusRing++;
                } else {
                    $missingFocusRingList[] = $identifier;
                }

                if (str_contains($btnTag, 'motion-reduce:')) {
                    $totalWithMotionReduce++;
                } else {
                    $missingMotionReduceList[] = $identifier;
                }
            }

            $report[$viewRel] = [
                'raw_selects' => $rawSelectCount,
                'buttons' => $buttonCount,
                'missing_active_scale' => $missingActiveScaleList,
                'missing_focus_ring' => $missingFocusRingList,
                'missing_motion_reduce' => $missingMotionReduceList,
            ];
        }

        // Write report summary
        $summary = "Total Buttons Scanned: {$totalButtonsScanned}\n"
            ."With active:scale: {$totalWithActiveScale}\n"
            ."With focus ring: {$totalWithFocusRing}\n"
            ."With motion-reduce: {$totalWithMotionReduce}\n";

        foreach ($report as $file => $data) {
            if (! empty($data['missing_active_scale']) || ! empty($data['missing_focus_ring']) || ! empty($data['missing_motion_reduce'])) {
                $summary .= "\nFile: {$file} (Total buttons: {$data['buttons']})\n";
                if (! empty($data['missing_active_scale'])) {
                    $summary .= '  Missing active:scale: '.implode(', ', $data['missing_active_scale'])."\n";
                }
                if (! empty($data['missing_focus_ring'])) {
                    $summary .= '  Missing focus ring: '.implode(', ', $data['missing_focus_ring'])."\n";
                }
                if (! empty($data['missing_motion_reduce'])) {
                    $summary .= '  Missing motion-reduce: '.implode(', ', $data['missing_motion_reduce'])."\n";
                }
            }
        }

        File::put(base_path('.agents/teamwork/challenger_1/button_audit_raw.txt'), $summary);

        foreach ($report as $file => $stats) {
            $this->assertEquals(0, $stats['raw_selects'], "File {$file} should not have unmigrated raw <select> elements");
        }
    }
}
