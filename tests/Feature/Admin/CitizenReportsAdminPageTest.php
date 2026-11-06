<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\CitizenReport;
use App\Models\District;
use App\Models\User;
use App\Models\Village;
use App\Models\Voter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CitizenReportsAdminPageTest extends TestCase
{
    use RefreshDatabase;

    protected District $district;

    protected Village $village;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->district = District::create([
            'name' => 'Cibinong',
            'dapil' => 'Dapil 1',
            'total_tps' => 10,
            'total_dpt' => 2000,
            'votes_count' => 0,
            'status' => 'Sedang Berlangsung',
            'lat' => -6.4815,
            'lng' => 106.8536,
        ]);

        $this->village = Village::create([
            'district_id' => $this->district->id,
            'name' => 'Ciriung',
            'total_dpt' => 1000,
            'total_tps' => 5,
        ]);
    }

    /**
     * Create a report bound to the shared district/village.
     *
     * Defaults to "pending" (new manual-verification contract):
     * CitizenReportFactory references District/Village factories that do not
     * exist in this project, so reports are created directly instead.
     */
    private function makeReport(array $attributes = []): CitizenReport
    {
        return CitizenReport::create(array_merge([
            'nik' => fake()->numerify('3271############'),
            'name' => 'Warga Pindahan',
            'address' => 'Jl. Contoh No. 1, Kab. Bogor',
            'district_id' => $this->district->id,
            'village_id' => $this->village->id,
            'origin_region' => 'Kota Bogor',
            'status' => 'pending',
        ], $attributes));
    }

    /**
     * Guest gets the uniform 404 (no admin route leak via 302/401).
     */
    public function test_guest_gets_uniform_404(): void
    {
        $this->get(route('admin.citizen-reports.index'))->assertNotFound();
    }

    /**
     * Authenticated non-superadmin gets the same uniform 404.
     */
    public function test_non_superadmin_gets_uniform_404(): void
    {
        $regularUser = User::factory()->create([
            'role' => User::ROLE_USER,
        ]);

        $this->actingAs($regularUser)
            ->get(route('admin.citizen-reports.index'))
            ->assertNotFound();
    }

    /**
     * Guest/non-superadmin cannot trigger moderation actions.
     */
    public function test_guest_and_non_superadmin_cannot_approve_report(): void
    {
        $report = $this->makeReport();
        $regularUser = User::factory()->create(['role' => User::ROLE_USER]);

        $this->post(route('admin.citizen-reports.approve', $report))
            ->assertNotFound();
        $this->actingAs($regularUser)
            ->post(route('admin.citizen-reports.approve', $report))
            ->assertNotFound();

        $this->assertDatabaseHas('citizen_reports', [
            'id' => $report->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseMissing('voters', ['nik' => $report->nik]);
    }

    /**
     * Superadmin sees the approved reports with masked NIK and sidebar entry.
     */
    public function test_superadmin_sees_reports_with_masked_nik(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $report = $this->makeReport([
            'name' => 'Siti Aminah',
            'status' => 'approved',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.citizen-reports.index'));

        $response->assertStatus(200);
        $response->assertSee('Tambah Pengguna');
        $response->assertSee('Siti Aminah');
        $response->assertSee($report->masked_nik);
        $response->assertDontSee($report->nik);
    }

    /**
     * Search filters reports by name (matched) and hides unmatched ones.
     */
    public function test_search_filters_reports_by_name(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $this->makeReport(['name' => 'Rahmat Hidayat', 'status' => 'approved']);
        $this->makeReport(['name' => 'Zulaikha Putri', 'status' => 'approved']);

        $response = $this->actingAs($admin)
            ->get(route('admin.citizen-reports.index', ['q' => 'Rahmat Hidayat']));

        $response->assertStatus(200);
        $response->assertSee('Rahmat Hidayat');
        $response->assertDontSee('Zulaikha Putri');
    }

    /**
     * Tab "acc" only lists approved reports.
     */
    public function test_acc_tab_lists_only_approved_reports(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $this->makeReport([
            'name' => 'Warga Disetujui',
            'status' => 'approved',
        ]);
        $this->makeReport([
            'name' => 'Warga Tertunda',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.citizen-reports.index', ['tab' => 'acc']));

        $response->assertStatus(200);
        $response->assertSee('Warga Disetujui');
        $response->assertDontSee('Warga Tertunda');
    }

    /**
     * Older reports for the same NIK do not stack in the officer queue.
     */
    public function test_admin_lists_only_latest_report_per_nik(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $nik = '3271010101010777';

        $this->makeReport([
            'nik' => $nik,
            'name' => 'Laporan Lama',
            'status' => 'revoked',
        ]);
        $this->makeReport([
            'nik' => $nik,
            'name' => 'Laporan Terbaru',
            'status' => 'approved',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.citizen-reports.index', ['tab' => 'acc']));

        $response->assertStatus(200);
        $response->assertSee('Laporan Terbaru');
        $response->assertDontSee('Laporan Lama');
    }

    /**
     * Tab "baru" only lists pending reports awaiting verification.
     */
    public function test_baru_tab_lists_only_pending_reports(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $this->makeReport([
            'name' => 'Menunggu Verifikasi',
            'status' => 'pending',
        ]);
        $this->makeReport([
            'name' => 'Sudah Disetujui',
            'status' => 'approved',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.citizen-reports.index', ['tab' => 'baru']));

        $response->assertStatus(200);
        $response->assertSee('Menunggu Verifikasi');
        $response->assertDontSee('Sudah Disetujui');
    }

    /**
     * Approving a pending report registers the submitter as a voter.
     */
    public function test_superadmin_can_approve_pending_report(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $report = $this->makeReport([
            'name' => 'Ahmad Approvable',
            'nik' => '3171021508880002',
        ]);

        $response = $this->actingAs($admin)
            ->post(route('admin.citizen-reports.approve', $report));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('citizen_reports', [
            'id' => $report->id,
            'status' => 'approved',
        ]);
        $this->assertDatabaseHas('voters', [
            'nik' => '3171021508880002',
            'name' => 'Ahmad Approvable',
            'district_id' => $this->district->id,
            'village_id' => $this->village->id,
            'has_voted' => false,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'citizen_report.approved',
        ]);
    }

    /**
     * Rejecting a pending report keeps the submitter out of the voters table.
     */
    public function test_superadmin_can_reject_pending_report(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $report = $this->makeReport([
            'name' => 'Bogus Claimant',
            'nik' => '9999999999999999',
        ]);

        $response = $this->actingAs($admin)
            ->post(route('admin.citizen-reports.reject', $report));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('citizen_reports', [
            'id' => $report->id,
            'status' => 'rejected',
        ]);
        $this->assertDatabaseMissing('voters', [
            'nik' => '9999999999999999',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'citizen_report.rejected',
        ]);
    }

    /**
     * Finalized reports are immutable: re-approve / reject fails with a flash
     * error and writes no duplicate audit trail.
     */
    public function test_already_processed_report_cannot_be_processed_again(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $report = $this->makeReport(['status' => 'approved']);

        $this->actingAs($admin)
            ->post(route('admin.citizen-reports.approve', $report))
            ->assertSessionHas('error');
        $this->actingAs($admin)
            ->post(route('admin.citizen-reports.reject', $report))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('citizen_reports', [
            'id' => $report->id,
            'status' => 'approved',
        ]);
        $this->assertSame(0, AuditLog::where('action', 'citizen_report.approved')->count());
        $this->assertSame(0, AuditLog::where('action', 'citizen_report.rejected')->count());
    }

    /**
     * Approving a report for a NIK that is already a voter updates (not
     * duplicates) the existing voter record.
     */
    public function test_approve_relocates_existing_voter_without_duplicating(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $report = $this->makeReport([
            'name' => 'Nama Baru Sesuai KTP',
            'nik' => '3171031508880003',
        ]);
        Voter::create([
            'district_id' => $this->district->id,
            'village_id' => $this->village->id,
            'nik' => '3171031508880003',
            'name' => 'Nama Lama',
            'has_voted' => false,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.citizen-reports.approve', $report));

        $this->assertSame(1, Voter::where('nik', '3171031508880003')->count());
        $this->assertDatabaseHas('voters', [
            'nik' => '3171031508880003',
            'name' => 'Nama Baru Sesuai KTP',
        ]);
    }
}
