<?php

namespace Tests\Feature\Admin;

use App\Models\ElectionSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ElectionPhaseDirectRollbackTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->superAdmin()->create();
    }

    public function test_can_transition_directly_from_hasil_diumumkan_to_draft(): void
    {
        $setting = ElectionSetting::current();
        $setting->update([
            'current_phase' => ElectionSetting::PHASE_HASIL_DIUMUMKAN,
            'is_results_published' => true,
            'published_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.phases.update'), [
            'current_phase' => 'Draft',
            'transition_reason' => 'Reset siklus pemilu ke persiapan awal.',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('admin.phases.index'));

        $setting->refresh();
        $this->assertSame(ElectionSetting::PHASE_DRAFT, $setting->current_phase);
        $this->assertFalse($setting->is_results_published);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'phase.transition',
            'user_id' => $this->admin->id,
        ]);
    }
}
