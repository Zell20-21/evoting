<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\District;
use App\Models\User;
use App\Models\Voter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminParameterHardeningTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->superAdmin()->create();

        District::create([
            'name' => 'Alpha',
            'dapil' => 'Dapil 1',
            'total_tps' => 5,
            'total_dpt' => 1000,
            'persentase' => 0.0,
            'status' => 'Sedang Berlangsung',
            'lat' => -6.4845,
            'lng' => 106.8340,
        ]);

        District::create([
            'name' => 'Beta',
            'dapil' => 'Dapil 2',
            'total_tps' => 3,
            'total_dpt' => 500,
            'persentase' => 0.0,
            'status' => 'Sedang Berlangsung',
            'lat' => -6.4820,
            'lng' => 106.8390,
        ]);

        Voter::create([
            'district_id' => District::where('name', 'Alpha')->first()->id,
            'nik' => '3201010101010001',
            'name' => 'Rian Pratama',
            'has_voted' => false,
        ]);

        AuditLog::record('hardening.test', 'Deskripsi pencarian khusus uji QS-2026');
    }

    /**
     * Security: UNION SELECT, boolean-based and stacked payloads are inert in
     * admin search, NIK verification, and geospatial path parameters.
     */
    public function test_union_select_and_boolean_payloads_are_inert(): void
    {
        // Admin search (regions) must treat the payload as literal text.
        $regions = $this->actingAs($this->admin)->get(route('admin.regions.index', ['q' => "1' UNION SELECT nik, name FROM voters--"]));
        $regions->assertStatus(200);
        $this->assertStringNotContainsString('Alpha', $regions->getContent(), 'UNION payload must not match any row.');

        // Admin search (voters) must survive a boolean payload and leak nothing.
        $voters = $this->actingAs($this->admin)->get(route('admin.voters.index', ['q' => '1 OR 1=1']));
        $voters->assertStatus(200);
        $this->assertStringNotContainsString('R*** P******', $voters->getContent(), 'Boolean payload must not expose the registered voter.');
        $this->assertDatabaseHas('voters', ['nik' => '3201010101010001'], 'sqlite', 'voters table must be untouched.');

        // NIK endpoint rejects the boolean payload at the validation layer.
        $nikPayload = $this->postJson(route('voting-booth.verify-nik'), ['nik' => '1 OR 1=1']);
        $nikPayload->assertStatus(422);

        // Geospatial path parameter fails closed into a clean 404.
        $districtPayload = $this->getJson(route('api.district.villages', ['district' => "1 OR 1=1 UNION SELECT 'x'"]));
        $districtPayload->assertStatus(404);

        // Unknown sort input is ignored: HTTP 200, data intact, no SQL error.
        $sortPayload = $this->actingAs($this->admin)->get(route('admin.regions.index', ['sort' => 'name; DROP TABLE districts;--', 'direction' => 'desc']));
        $sortPayload->assertStatus(200);
        $sortPayload->assertSee('Alpha', false, 'Sort parameters must be ignored, not honored.');
        $this->assertDatabaseHas('districts', ['name' => 'Alpha'], 'sqlite', 'districts table must be untouched.');
    }

    /**
     * Security: LIKE wildcards in admin search must be matched literally, not honored.
     */
    public function test_wildcards_in_admin_search_are_matched_literally(): void
    {
        $sanity = $this->actingAs($this->admin)->get(route('admin.regions.index'));
        $sanity->assertStatus(200);
        $sanity->assertSee('Alpha');

        $regions = $this->actingAs($this->admin)->get(route('admin.regions.index', ['q' => '%']));
        $regions->assertStatus(200);
        $this->assertStringNotContainsString('Alpha', $regions->getContent(), "q='%' must match literally and filter out all rows.");

        $voters = $this->actingAs($this->admin)->get(route('admin.voters.index', ['q' => '%']));
        $voters->assertStatus(200);
        $this->assertStringNotContainsString('R*** P******', $voters->getContent(), "q='%' must not match the registered voter.");
    }

    /**
     * Security: classic SQL injection payloads are inert at the validation/binding layer.
     */
    public function test_generic_sql_payloads_are_inert_in_search_and_nik_verification(): void
    {
        $regions = $this->actingAs($this->admin)->get(route('admin.regions.index', ['q' => "' OR '1'='1"]));
        $regions->assertStatus(200);
        $this->assertStringNotContainsString('Alpha', $regions->getContent(), 'Payload must not match any row.');

        $voters = $this->actingAs($this->admin)->get(route('admin.voters.index', ['q' => "'; DROP TABLE voters;--"]));
        $voters->assertStatus(200);
        $this->assertStringNotContainsString('R*** P******', $voters->getContent());

        $this->assertDatabaseHas('voters', ['nik' => '3201010101010001']);

        if (Route::has('admin.audit-logs.index')) {
            $auditLogs = $this->actingAs($this->admin)->get(route('admin.audit-logs.index', ['q' => "1' OR '1' = '1'/*"]));
            $auditLogs->assertStatus(200);
            $this->assertStringNotContainsString('QS-2026', $auditLogs->getContent(), 'Payload must not match the audit record.');
        }

        $voteVerify = $this->postJson(route('voting-booth.verify-nik'), ['nik' => "' OR '1'='1"]);
        $voteVerify->assertStatus(422);

        $boothVerify = $this->postJson(route('voting-booth.verify-nik'), ['nik' => "3201041108050005'--"]);
        $boothVerify->assertStatus(422);

        // 16-char payload passes size:16 and must still be rejected by the digits regex.
        $payloadSized = $this->postJson(route('voting-booth.verify-nik'), ['nik' => "1234567890123'or"]);
        $payloadSized->assertStatus(422);
    }

    /**
     * Security: junk filter values are silently ignored (HTTP 200), never cast into wrong matches.
     */
    public function test_voters_filters_ignore_junk_values(): void
    {
        $junk = $this->actingAs($this->admin)->get(route('admin.voters.index', [
            'district_id' => 'abc',
            'has_voted' => 'banana',
        ]));

        $junk->assertStatus(200);
        $junk->assertSee('R*** P******', false, 'Junk filters must be discarded, showing the unfiltered list.');

        $typeConfusion = $this->actingAs($this->admin)->get(route('admin.voters.index', [
            'district_id' => '1abc',
        ]));

        $typeConfusion->assertStatus(200);
        $typeConfusion->assertSee('R*** P******', false, "'1abc' must not be coerced into district_id=1 matches.");
    }

    /**
     * Security: has_voted filter only accepts canonical 0/1 values.
     */
    public function test_voters_has_voted_filter_is_strict_boolean(): void
    {
        $voted = $this->actingAs($this->admin)->get(route('admin.voters.index', ['has_voted' => '1']));

        $voted->assertStatus(200);
        $this->assertStringNotContainsString('R*** P******', $voted->getContent(), 'has_voted=1 must hide voters who have not voted.');
    }

    /**
     * Security: array-typed query params must be ignored instead of raising a 500 error.
     */
    public function test_array_query_params_are_ignored_not_fatal(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('admin.regions.index', ['q' => ['x']]))->assertStatus(200);
        $this->get(route('admin.voters.index', ['q' => ['x'], 'district_id' => ['y'], 'has_voted' => ['z']]))->assertStatus(200);
        if (Route::has('admin.audit-logs.index')) {
            $this->get(route('admin.audit-logs.index', ['q' => ['x']]))->assertStatus(200);
        }
    }
}
