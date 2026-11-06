<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\District;
use App\Models\ElectionSetting;
use App\Models\User;
use App\Models\Village;
use App\Models\Voter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\ComponentAttributeBag;
use Tests\TestCase;

class ChallengerFormDataBindingAndObserverTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected District $district;

    protected Village $village;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
        ]);

        $this->district = District::create([
            'name' => 'Cibinong',
            'dapil' => 'Dapil 1',
            'status' => 'Sedang Berlangsung',
            'total_tps' => 100,
            'total_dpt' => 50000,
            'votes_count' => 15000,
            'tps_completed' => 50,
            'persentase' => 30.0,
            'lat' => -6.48,
            'lng' => 106.85,
        ]);

        $this->village = Village::create([
            'district_id' => $this->district->id,
            'name' => 'Pakansari',
            'code' => 'VIL-CBN-001',
        ]);
    }

    /**
     * Test 1: Blade Component Dual-Layer Contract Verification.
     * Asserts that <x-dropdown-select> and <x-admin.select> render:
     * - Layer 1: native <select class="sr-only" tabindex="-1" aria-hidden="true" data-native-select>
     * - Layer 2: accessible combobox trigger & listbox menu with ARIA attributes
     */
    public function test_custom_select_blade_renders_dual_layer_contract(): void
    {
        $options = [
            ['value' => '1', 'label' => 'Kecamatan Cibinong'],
            ['value' => '2', 'label' => 'Kecamatan Babakan Madang'],
        ];

        $rendered = Blade::render(
            '<x-dropdown-select id="test_district" name="district_id" :options="$options" selected="1" placeholder="Pilih..." />',
            ['options' => $options]
        );

        // Native select layer
        $this->assertStringContainsString('name="district_id"', $rendered);
        $this->assertStringContainsString('id="test_district"', $rendered);
        $this->assertStringContainsString('class="sr-only"', $rendered);
        $this->assertStringContainsString('tabindex="-1"', $rendered);
        $this->assertStringContainsString('aria-hidden="true"', $rendered);
        $this->assertStringContainsString('data-native-select', $rendered);

        // Combobox trigger layer
        $this->assertStringContainsString('role="combobox"', $rendered);
        $this->assertStringContainsString('aria-haspopup="listbox"', $rendered);
        $this->assertStringContainsString('aria-expanded="false"', $rendered);
        $this->assertStringContainsString('aria-controls="test_district_listbox"', $rendered);
        $this->assertStringContainsString('data-dropdown-trigger', $rendered);

        // Listbox menu layer
        $this->assertStringContainsString('id="test_district_listbox"', $rendered);
        $this->assertStringContainsString('role="listbox"', $rendered);
        $this->assertStringContainsString('data-dropdown-menu', $rendered);
        $this->assertStringContainsString('role="option"', $rendered);
        $this->assertStringContainsString('aria-selected="true"', $rendered);
    }

    /**
     * Test 2: Validation Error Border & Alert State on <x-admin.select>.
     * Asserts that when a validation error occurs for a field:
     * - Trigger button receives 'border-rose-300' and 'focus-visible:border-rose-500'
     * - <x-admin.field> renders an alert message with role="alert"
     */
    /**
     * Test 2: Validation Error Border & Alert State on <x-admin.select>.
     * Asserts that when a validation error occurs on a field:
     * - The trigger button receives 'border-rose-300' and 'focus-visible:border-rose-500'
     * - Without error, it receives 'border-stone-200' and 'focus-visible:border-brand-600'
     */
    public function test_admin_select_renders_validation_error_borders_and_alerts(): void
    {
        $emptyErrors = new ViewErrorBag;
        $normalHtml = view('components.admin.select', [
            'attributes' => new ComponentAttributeBag(['name' => 'current_phase']),
            'errors' => $emptyErrors,
            'slot' => new HtmlString(''),
        ])->render();

        $this->assertStringContainsString('border-stone-200', $normalHtml);
        $this->assertStringContainsString('focus-visible:border-brand-600', $normalHtml);
        $this->assertStringNotContainsString('border-rose-300', $normalHtml);

        $errorBag = new ViewErrorBag;
        $errorBag->put('default', new MessageBag([
            'current_phase' => 'Transisi fase tidak diizinkan oleh sistem.',
        ]));

        $errorHtml = view('components.admin.select', [
            'attributes' => new ComponentAttributeBag(['name' => 'current_phase']),
            'errors' => $errorBag,
            'slot' => new HtmlString(''),
        ])->render();

        $this->assertStringContainsString('border-rose-300', $errorHtml);
        $this->assertStringContainsString('focus-visible:border-rose-500', $errorHtml);
        $this->assertStringContainsString('focus-visible:ring-rose-500/20', $errorHtml);
    }

    /**
     * Test 3: Form Submission Payload & Filtering on admin.regions.index (GET).
     */
    public function test_admin_regions_form_get_payload(): void
    {
        // Create second district
        District::create([
            'name' => 'Sukamakmur',
            'dapil' => 'Dapil 2',
            'status' => 'Belum Dimulai',
            'total_tps' => 50,
            'total_dpt' => 25000,
            'votes_count' => 0,
            'tps_completed' => 0,
            'persentase' => 0.0,
            'lat' => -6.60,
            'lng' => 107.02,
        ]);

        $this->actingAs($this->admin);

        // Request with dapil filter matching Cibinong
        $response = $this->get(route('admin.regions.index', [
            'dapil' => 'Dapil 1',
            'status' => 'Sedang Berlangsung',
            'q' => 'Cibinong',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Cibinong');
        $response->assertDontSee('Sukamakmur');
    }

    /**
     * Test 4: Form Submission Payload & Filtering on admin.voters.index (GET).
     */
    public function test_admin_voters_form_get_payload(): void
    {
        $voter1 = Voter::create([
            'nik' => '3201010101010001',
            'name' => 'Ahmad Sujana',
            'district_id' => $this->district->id,
            'has_voted' => true,
        ]);

        $voter2 = Voter::create([
            'nik' => '3201010101010002',
            'name' => 'Budi Santoso',
            'district_id' => $this->district->id,
            'has_voted' => false,
        ]);

        $this->actingAs($this->admin);

        // Filter by has_voted = 1
        $response = $this->get(route('admin.voters.index', [
            'district_id' => (string) $this->district->id,
            'has_voted' => '1',
        ]));

        $response->assertStatus(200);
        $response->assertSee($voter1->masked_name);
        $response->assertDontSee($voter2->masked_name);
    }

    /**
     * Test 5: Form Submission Payload on admin.phases.update (PUT).
     */
    public function test_admin_phases_update_put_payload_and_validation(): void
    {
        $this->actingAs($this->admin);

        $setting = ElectionSetting::current();
        $setting->update(['current_phase' => 'Draft']);

        // Case A: Invalid transition (Draft to Hasil Diumumkan skips steps)
        $responseInvalid = $this->put(route('admin.phases.update'), [
            'current_phase' => 'Hasil Diumumkan',
            'transition_reason' => 'Uji lompatan fase tidak sah',
        ]);

        $responseInvalid->assertSessionHasErrors('current_phase');

        // Case B: Valid transition with 2 active candidates
        Candidate::create([
            'ballot_number' => 1,
            'bupati_name' => 'Calon 1',
            'vice_bupati_name' => 'Wakil 1',
            'vision' => 'Visi Calon 1',
            'mission' => 'Misi Calon 1',
            'is_active' => true,
        ]);
        Candidate::create([
            'ballot_number' => 2,
            'bupati_name' => 'Calon 2',
            'vice_bupati_name' => 'Wakil 2',
            'vision' => 'Visi Calon 2',
            'mission' => 'Misi Calon 2',
            'is_active' => true,
        ]);

        $responseValid = $this->put(route('admin.phases.update'), [
            'current_phase' => 'Berlangsung',
            'transition_reason' => 'Pembukaan bilik suara sah',
        ]);

        $responseValid->assertSessionHasNoErrors();
        $responseValid->assertRedirect(route('admin.phases.index'));

        $this->assertEquals('Berlangsung', ElectionSetting::current()->current_phase);
    }

    /**
     * Test 6: Form Submission Payload on citizen-reports (POST).
     */
    public function test_citizen_report_post_payload_and_district_village_integrity(): void
    {
        // Another district and village
        $otherDistrict = District::create([
            'name' => 'Bogor Barat',
            'dapil' => 'Dapil 4',
            'status' => 'Sedang Berlangsung',
            'total_tps' => 80,
            'total_dpt' => 40000,
            'votes_count' => 0,
            'tps_completed' => 0,
            'persentase' => 0.0,
            'lat' => -6.58,
            'lng' => 106.77,
        ]);
        $otherVillage = Village::create([
            'district_id' => $otherDistrict->id,
            'name' => 'Bubulak',
            'code' => 'VIL-BGB-001',
        ]);

        // Case A: Mismatch between district_id and village_id
        $responseMismatch = $this->postJson(route('citizen-reports.store'), [
            'nik' => '3201012304900001',
            'name' => 'Dewi Lestari',
            'address' => 'Jl. Tegar Beriman No. 12',
            'district_id' => $this->district->id, // Cibinong
            'village_id' => $otherVillage->id,     // Bubulak (in Bogor Barat)
        ]);

        $responseMismatch->assertStatus(422);
        $responseMismatch->assertJsonFragment([
            'message' => 'Desa yang dipilih tidak berada di dalam wilayah Kecamatan tersebut.',
        ]);

        // Case B: Correct district_id and village_id matching
        $responseValid = $this->postJson(route('citizen-reports.store'), [
            'nik' => '3201012304900001',
            'name' => 'Dewi Lestari',
            'address' => 'Jl. Tegar Beriman No. 12',
            'district_id' => $this->district->id, // Cibinong
            'village_id' => $this->village->id,    // Pakansari (in Cibinong)
        ]);

        $responseValid->assertStatus(200);
        $this->assertDatabaseHas('citizen_reports', [
            'nik' => '3201012304900001',
            'name' => 'Dewi Lestari',
            'district_id' => $this->district->id,
            'village_id' => $this->village->id,
        ]);
    }
}
