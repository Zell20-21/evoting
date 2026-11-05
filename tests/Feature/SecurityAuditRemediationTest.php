<?php

namespace Tests\Feature;

use App\Models\ElectionSetting;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityAuditRemediationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    public function test_election_setting_defaults_to_draft_when_missing(): void
    {
        $setting = ElectionSetting::current();

        $this->assertSame(ElectionSetting::PHASE_DRAFT, $setting->current_phase);

        $setting->delete();

        $setting = ElectionSetting::create([
            'title' => 'Pemilihan uji keamanan',
        ]);

        $this->assertSame(ElectionSetting::PHASE_DRAFT, $setting->fresh()->current_phase);
    }

    public function test_successful_admin_login_and_logout_are_audited(): void
    {
        $admin = User::factory()->superAdmin()->create([
            'password' => Hash::make('password'),
        ]);

        $this->post(route('admin.login.submit'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'admin.login',
            'user_id' => $admin->id,
        ]);

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'admin.logout',
            'user_id' => $admin->id,
        ]);
    }

    public function test_failed_and_denied_admin_logins_are_audited(): void
    {
        $admin = User::factory()->superAdmin()->create([
            'password' => Hash::make('password'),
        ]);

        $this->post(route('admin.login.submit'), [
            'email' => $admin->email,
            'password' => 'invalid-password',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'admin.login.failed',
        ]);

        $user = User::factory()->create([
            'password' => Hash::make('password'),
        ]);

        $this->post(route('admin.login.submit'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'admin.login.denied',
            'user_id' => $user->id,
        ]);
    }

    public function test_admin_area_returns_uniform_404_for_guests_and_regular_users(): void
    {
        $this->get('/admin/dashboard')->assertNotFound();
        $this->getJson('/admin/dashboard')->assertNotFound();
        $this->get(route('login'))->assertNotFound();

        $user = User::factory()->create([
            'role' => User::ROLE_USER,
        ]);

        $this->actingAs($user)->get('/admin/dashboard')->assertNotFound();
        $this->actingAs($user)->getJson('/admin/dashboard')->assertNotFound();

        // A logged-in regular user must not learn the admin entry point exists.
        $this->actingAs($user)->get(route('admin.login'))->assertNotFound();
    }
}
