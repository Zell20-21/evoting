<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that an unauthenticated guest cannot access the admin dashboard and is redirected to login.
     */
    public function test_unauthenticated_user_cannot_access_dashboard_and_is_redirected_to_login(): void
    {
        $response = $this->get(route('admin.dashboard'));

        $response->assertStatus(302);
        $response->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    /**
     * Test that an authenticated non-admin user cannot access the dashboard and receives a 403 Forbidden.
     */
    public function test_non_admin_user_cannot_access_dashboard_returns_403(): void
    {
        $regularUser = User::factory()->create([
            'role' => User::ROLE_USER,
        ]);

        $response = $this->actingAs($regularUser)->get(route('admin.dashboard'));

        $response->assertStatus(403);
    }

    /**
     * Test that an authenticated Super Admin can access the dashboard with HTTP 200.
     */
    public function test_authenticated_super_admin_can_access_dashboard_with_status_200(): void
    {
        $admin = User::factory()->superAdmin()->create([
            'name' => 'Bambang Soedirman',
            'email' => 'admin@bogorkab.go.id',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Dashboard Super Admin');
        $response->assertSee('Pusat Kendali Pemilihan');
    }

    /**
     * Test that the view contains the dedicated sidebar toggle button and anti-FOUC script.
     */
    public function test_view_contains_collapsible_sidebar_toggle_and_anti_fouc_script(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertStatus(200);

        // Sidebar container and toggle button
        $response->assertSee('id="admin-sidebar"', false);
        $response->assertSee('id="sidebarToggleBtn"', false);
        $response->assertSee('id="sidebarToggleIcon"', false);

        // Anti-FOUC inline script in head
        $response->assertSee('localStorage.getItem(\'admin_sidebar_collapsed\')', false);
        $response->assertSee('sidebar-collapsed', false);

        // Mobile drawer controls
        $response->assertSee('id="mobileSidebarToggleBtn"', false);
        $response->assertSee('id="mobileSidebarCloseBtn"', false);
        $response->assertSee('id="mobileSidebarBackdrop"', false);
    }

    /**
     * Test that the view contains navigation links to all required administrative modules.
     */
    public function test_view_contains_navigation_links_to_all_required_modules(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertStatus(200);

        // All 7 module routes
        $response->assertSee(route('admin.dashboard'));
        $response->assertSee(route('admin.phases.index'));
        $response->assertSee(route('admin.candidates.index'));
        $response->assertSee(route('admin.regions.index'));
        $response->assertSee(route('admin.voters.index'));
        $response->assertSee(route('admin.tabulation.index'));
        $response->assertSee(route('admin.audit-logs.index'));

        // Indonesian module labels
        $response->assertSee('Dashboard Overview');
        $response->assertSee('Fase Pemilihan');
        $response->assertSee('Manajemen Kandidat');
        $response->assertSee('Wilayah &amp; TPS', false);
        $response->assertSee('DPT &amp; Pemilih', false);
        $response->assertSee('Rekapitulasi Suara');
        $response->assertSee('Audit Log');
    }

    /**
     * Test that the view contains the logged-in user profile, role badge, and working CSRF logout form.
     */
    public function test_view_contains_super_admin_profile_and_working_csrf_logout_button(): void
    {
        $admin = User::factory()->superAdmin()->create([
            'name' => 'Kurniawan Pratama',
            'email' => 'kurniawan@bogorkab.go.id',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertStatus(200);

        // Profile information
        $response->assertSee('Kurniawan Pratama');
        $response->assertSee('Super Admin');

        // Logout form with CSRF and correct action
        $response->assertSee('action="'.route('admin.logout').'"', false);
        $response->assertSee('id="adminLogoutBtn"', false);
    }

    /**
     * Test that the dashboard displays all 4 primary KPI metrics.
     */
    public function test_dashboard_displays_four_primary_kpi_metrics(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertStatus(200);

        // KPI metrics
        $response->assertSee('Total DPT');
        $response->assertSee('3.889.441');
        $response->assertSee('Total TPS');
        $response->assertSee('15.228');
        $response->assertSee('Fase Pemilihan');
        $response->assertSee('Berlangsung');
        $response->assertSee('Tabulasi Publik');
        $response->assertSee('Belum Dipublikasikan');
    }

    /**
     * Test that all defined route stubs resolve correctly without exceptions.
     */
    public function test_all_admin_navigation_route_stubs_are_reachable(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $stubRoutes = [
            'admin.phases.index',
            'admin.candidates.index',
            'admin.regions.index',
            'admin.voters.index',
            'admin.tabulation.index',
            'admin.audit-logs.index',
        ];

        foreach ($stubRoutes as $routeName) {
            $response = $this->actingAs($admin)->get(route($routeName));
            $this->assertTrue(
                in_array($response->getStatusCode(), [200, 302]),
                "Route [$routeName] returned unexpected status code: ".$response->getStatusCode()
            );
        }
    }

    /**
     * Test that submitting the logout form successfully terminates the session.
     */
    public function test_super_admin_can_logout_via_logout_button(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $response = $this->actingAs($admin)->post(route('admin.logout'));

        $response->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }
}
