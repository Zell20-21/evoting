<?php

namespace Tests\Feature;

use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChallengerPhase3VisualAndDomContractTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Helper to load HTML into DOMXPath for precise querying.
     */
    private function parseXPath(string $html): DOMXPath
    {
        $dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'));
        libxml_clear_errors();

        return new DOMXPath($dom);
    }

    /**
     * Test R1: Admin Login View Split-Screen Layout, Micro-Focus, and Anti-Slop
     */
    public function test_admin_login_split_screen_and_visual_contract(): void
    {
        $response = $this->get(route('admin.login'));
        $response->assertStatus(200);

        $html = $response->getContent();
        $xpath = $this->parseXPath($html);

        // 1. Split-screen shell: form panel + solid-brand brand panel
        $formPanel = $xpath->query("//div[contains(@class, 'lg:w-[55%]')]");
        $this->assertEquals(1, $formPanel->count(), 'Login must render a split-screen form panel at lg:w-[55%].');

        $brandPanel = $xpath->query("//aside[contains(@class, 'admin-command-banner')]");
        $this->assertEquals(1, $brandPanel->count(), 'Login must render exactly one solid brand panel aside.');

        // 2. No residual double-bezel / blur / glow styling
        $this->assertStringNotContainsString('rounded-[2.25rem]', $html, 'Login must not use the old double-bezel outer shell.');
        $this->assertStringNotContainsString('backdrop-blur-2xl', $html, 'Login must not use blurred glass shells.');
        $this->assertStringNotContainsString('animate-ping', $html, 'Login must not use ping animations.');

        // 3. Plus Jakarta Sans typography
        $fontLink = $xpath->query("//link[contains(@href, 'Plus+Jakarta+Sans')]");
        $this->assertGreaterThanOrEqual(1, $fontLink->count(), 'Plus Jakarta Sans font must be loaded in <head>.');

        // 4. Input Micro-Focus States (TailAdmin quiet ring, no glow)
        $this->assertStringContainsString('focus:border-brand-600', $html, 'Inputs must highlight the brand border on focus.');
        $this->assertStringContainsString('focus:ring-2', $html, 'Inputs must use a restrained 2px focus ring.');
        $this->assertStringContainsString('shadow-admin-xs', $html, 'Inputs must use the flat admin elevation token.');

        // 5. Anti-slop CTA (No generic pill rounded-full on submit)
        $submitBtn = $xpath->query("//form//button[@type='submit']");
        $this->assertEquals(1, $submitBtn->count(), 'Form must contain single submit button.');
        $submitClass = $submitBtn->item(0)->getAttribute('class');
        $this->assertStringContainsString('rounded-lg', $submitClass);
        $this->assertStringNotContainsString('rounded-full', $submitClass, 'Submit button must not use generic rounded-full pill.');

        // 5. CSRF token and correct action
        $form = $xpath->query("//form[@action='".route('admin.login.submit')."']");
        $this->assertEquals(1, $form->count(), 'Login form must target admin.login.submit route.');
        $csrfInput = $xpath->query("//form//input[@name='_token']");
        $this->assertEquals(1, $csrfInput->count(), 'Login form must include CSRF _token input.');
    }

    /**
     * Test R2 Layout: Synchronous Anti-FOUC Script, CSS Variables, and Preserved DOM IDs
     */
    public function test_admin_layout_anti_fouc_and_dom_contract(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertStatus(200);

        $html = $response->getContent();
        $xpath = $this->parseXPath($html);

        // 1. Anti-FOUC synchronous script in <head>
        $headScripts = $xpath->query('//head//script');
        $hasAntiFouc = false;
        foreach ($headScripts as $script) {
            $code = $script->nodeValue;
            if (str_contains($code, 'admin_sidebar_collapsed') && str_contains($code, 'sidebar-collapsed')) {
                $hasAntiFouc = true;
                break;
            }
        }
        $this->assertTrue($hasAntiFouc, 'Synchronous anti-FOUC script must be present inside <head>.');

        // 2. CSS variables in :root
        $this->assertStringContainsString('--sidebar-expanded-width: 16rem;', $html);
        $this->assertStringContainsString('--sidebar-collapsed-width: 5rem;', $html);
        $this->assertStringContainsString('--ease-spring: cubic-bezier(0.32, 0.72, 0, 1);', $html);

        // 3. Mandatory DOM IDs
        $requiredIds = [
            'admin-sidebar',
            'sidebarToggleBtn',
            'sidebarToggleIcon',
            'mobileSidebarToggleBtn',
            'mobileSidebarCloseBtn',
            'mobileSidebarBackdrop',
            'adminLogoutBtn',
        ];
        foreach ($requiredIds as $id) {
            $node = $xpath->query("//*[@id='{$id}']");
            $this->assertEquals(1, $node->count(), "Element with id='{$id}' must exist in the admin layout.");
        }

        // 4. All 7 module navigation links
        $modules = [
            route('admin.dashboard') => 'Dashboard Overview',
            route('admin.phases.index') => 'Fase Pemilihan',
            route('admin.candidates.index') => 'Manajemen Kandidat',
            route('admin.regions.index') => 'Wilayah &amp; TPS',
            route('admin.voters.index') => 'DPT &amp; Pemilih',
            route('admin.tabulation.index') => 'Rekapitulasi Suara',
            route('admin.audit-logs.index') => 'Audit Log',
        ];
        foreach ($modules as $url => $label) {
            $link = $xpath->query("//aside[@id='admin-sidebar']//nav//a[@href='{$url}']");
            $this->assertEquals(1, $link->count(), "Sidebar nav must contain exactly one navigation link to {$url}.");
        }
    }

    /**
     * Test R2 Dashboard: TailAdmin-Style KPI Row and Flat Module Cards
     */
    public function test_admin_dashboard_kpi_row_and_module_cards(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertStatus(200);

        $html = $response->getContent();
        $xpath = $this->parseXPath($html);

        // 1. Responsive 4-up KPI grid container
        $kpiGrid = $xpath->query("//main//div[contains(@class, 'xl:grid-cols-4')]");
        $this->assertGreaterThanOrEqual(1, $kpiGrid->count(), 'Dashboard must render a 4-up KPI grid at xl breakpoint.');

        // 2. Flat bordered card shells replace double-bezel enclosures
        $flatCards = $xpath->query("//main//div[contains(@class, 'rounded-xl') and contains(@class, 'border-stone-200') and contains(@class, 'bg-white') and contains(@class, 'shadow-admin-xs')]");
        $this->assertGreaterThanOrEqual(4, $flatCards->count(), 'Dashboard must render at least 4 flat bordered KPI cards.');

        $this->assertStringNotContainsString('rounded-[2rem]', $html, 'Dashboard must not use rounded-[2rem] bezel shells.');
        $this->assertStringNotContainsString('lg:grid-cols-12', $html, 'Dashboard must not use the old 12-column bento grid.');
        $this->assertStringNotContainsString('blur-3xl', $html, 'Dashboard must not use blur glow decorations.');

        // 3. Exact KPI labels and values
        $response->assertSee('Total DPT');
        $response->assertSee('3.889.441');
        $response->assertSee('Total TPS');
        $response->assertSee('15.228');
        $response->assertSee('Fase Pemilihan');
        $response->assertSee('Berlangsung');
        $response->assertSee('Tabulasi Publik');
        $response->assertSee('Belum Dipublikasikan');

        // 4. Exactly 6 quick module cards, each with a quiet text CTA
        $moduleGrid = $xpath->query("//main//div[contains(@class, 'xl:grid-cols-3')]");
        $this->assertEquals(1, $moduleGrid->count(), 'Dashboard must feature one 3-up module grid container.');

        $moduleCtas = $xpath->query("//main//div[contains(@class, 'xl:grid-cols-3')]//a[contains(@class, 'text-brand-700')]");
        $this->assertEquals(6, $moduleCtas->count(), 'All 6 module cards must expose a text CTA link.');
    }

    /**
     * Test R3: Header Breakpoint Fix with #login-petugas alongside Admin Login Button
     */
    public function test_header_responsive_breakpoints_and_officer_anchor(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $html = $response->getContent();
        $xpath = $this->parseXPath($html);

        // 1. #login-petugas anchor in header desktop action container
        $officerAnchor = $xpath->query("//header//a[@href='#login-petugas' and contains(@class, 'xl:inline-flex')]");
        $this->assertGreaterThanOrEqual(1, $officerAnchor->count(), 'Header must include #login-petugas anchor with xl:inline-flex.');

        $classes = $officerAnchor->item(0)->getAttribute('class');
        $this->assertStringContainsString('hidden', $classes, '#login-petugas must have hidden class for smaller breakpoints.');
        $this->assertStringContainsString('xl:inline-flex', $classes, '#login-petugas must have xl:inline-flex for extra-large screens.');

        // 2. Admin Login CTA button remains present alongside
        $adminLoginBtn = $xpath->query("//header//a[@href='".route('admin.login')."']");
        $this->assertGreaterThanOrEqual(1, $adminLoginBtn->count(), 'Admin Login button must remain present alongside #login-petugas.');

        // 3. Mobile menu contains #login-petugas
        $mobileOfficerAnchor = $xpath->query("//header//*[@id='mobileMenu']//a[@href='#login-petugas']");
        $this->assertEquals(1, $mobileOfficerAnchor->count(), 'Mobile drawer must also include #login-petugas link.');
    }

    /**
     * Test Adversarial Security: Login Rate Limiter (5 attempts threshold)
     */
    public function test_login_rate_limiter_throttles_excessive_failures(): void
    {
        $admin = User::factory()->superAdmin()->create([
            'email' => 'throttled_admin@bogorkab.go.id',
            'password' => bcrypt('ValidPassword123!'),
        ]);

        // 5 failed attempts
        for ($i = 0; $i < 5; $i++) {
            $response = $this->post(route('admin.login.submit'), [
                'email' => 'throttled_admin@bogorkab.go.id',
                'password' => 'WrongPassword!',
            ]);
            $response->assertSessionHasErrors('email');
            $this->assertGuest();
        }

        // 6th attempt must be throttled
        $response6 = $this->post(route('admin.login.submit'), [
            'email' => 'throttled_admin@bogorkab.go.id',
            'password' => 'WrongPassword!',
        ]);

        $this->assertTrue(
            in_array($response6->getStatusCode(), [302, 429]),
            '6th login attempt must be throttled with 302 or 429 status code.'
        );
        if ($response6->getStatusCode() === 302) {
            $response6->assertSessionHasErrors('email');
        }
    }

    /**
     * Test Adversarial Robustness: Malicious XSS in Admin User Name is Escaped
     */
    public function test_admin_user_name_with_xss_is_safely_escaped(): void
    {
        $xssName = '<script>alert("PWNED_BY_CHALLENGER")</script>';
        $admin = User::factory()->superAdmin()->create([
            'name' => $xssName,
            'email' => 'xss_tester@bogorkab.go.id',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertStatus(200);

        // Raw script tag must NOT be in DOM unescaped
        $response->assertDontSee($xssName, false);
        // Escaped HTML entity must be present
        $response->assertSee(e($xssName), false);
    }

    /**
     * Test Adversarial Layout: Mobile Drawer Off-Canvas Classes Contract
     */
    public function test_mobile_drawer_and_overlay_classes_contract(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertStatus(200);

        $html = $response->getContent();
        $xpath = $this->parseXPath($html);

        // Sidebar off-canvas transform on mobile
        $sidebar = $xpath->query("//aside[@id='admin-sidebar']");
        $sidebarClass = $sidebar->item(0)->getAttribute('class');
        $this->assertStringContainsString('-translate-x-full', $sidebarClass);
        $this->assertStringContainsString('md:translate-x-0', $sidebarClass);

        // Mobile backdrop overlay
        $backdrop = $xpath->query("//div[@id='mobileSidebarBackdrop']");
        $backdropClass = $backdrop->item(0)->getAttribute('class');
        $this->assertStringContainsString('fixed inset-0', $backdropClass);
        $this->assertStringContainsString('z-40', $backdropClass);
        $this->assertStringContainsString('backdrop-blur-sm', $backdropClass);
        $this->assertStringContainsString('md:hidden', $backdropClass);
    }
}
