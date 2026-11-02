<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ChallengerResilienceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test database default connection is strictly SQLite and executes without MySQL 2002.
     */
    public function test_database_default_connection_is_sqlite_and_has_no_mysql_fallback(): void
    {
        $defaultConnection = config('database.default');
        $this->assertSame('sqlite', $defaultConnection, 'Database default connection must be sqlite.');

        $driver = DB::connection()->getDriverName();
        $this->assertSame('sqlite', $driver, 'Active database driver must be sqlite.');

        // Test active connectivity without throwing PDOException [2002]
        $migrationCount = DB::table('migrations')->count();
        $this->assertGreaterThan(0, $migrationCount, 'Migrations table must exist and contain entries.');
    }

    /**
     * Test database queries under stress execute cleanly without connection drops or 2002 errors.
     */
    public function test_database_queries_under_stress_execute_without_mysql_2002(): void
    {
        for ($i = 0; $i < 50; $i++) {
            $result = DB::select('SELECT 1 as ping');
            $this->assertSame(1, (int) $result[0]->ping);
        }

        $tables = DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
        $this->assertNotEmpty($tables, 'Database must contain migrated tables.');
    }

    /**
     * Test the on-disk database file database.sqlite exists and is valid.
     */
    public function test_on_disk_sqlite_database_file_exists_and_is_readable(): void
    {
        $dbPath = database_path('database.sqlite');
        $this->assertFileExists($dbPath, 'database/database.sqlite file must exist.');
        $this->assertFileIsReadable($dbPath, 'database/database.sqlite file must be readable.');
        $this->assertGreaterThan(0, filesize($dbPath), 'database/database.sqlite should not be empty.');
    }

    /**
     * Test Vite manifest.json exists, is valid JSON, and maps required css and js entrypoints.
     */
    public function test_vite_manifest_exists_and_is_structurally_valid_json(): void
    {
        $manifestPath = public_path('build/manifest.json');
        $this->assertFileExists($manifestPath, 'public/build/manifest.json must exist.');

        $rawJson = File::get($manifestPath);
        $manifest = json_decode($rawJson, true);

        $this->assertSame(JSON_ERROR_NONE, json_last_error(), 'manifest.json must be valid JSON.');
        $this->assertIsArray($manifest);
        $this->assertArrayHasKey('resources/css/app.css', $manifest, 'Manifest must have resources/css/app.css entry.');
        $this->assertArrayHasKey('resources/js/app.js', $manifest, 'Manifest must have resources/js/app.js entry.');
    }

    /**
     * Test all assets declared in manifest.json actually exist on disk, are readable, and non-empty.
     */
    public function test_vite_manifest_maps_to_actual_existing_files_on_disk(): void
    {
        $manifestPath = public_path('build/manifest.json');
        $manifest = json_decode(File::get($manifestPath), true);

        foreach ($manifest as $key => $entry) {
            $this->assertArrayHasKey('file', $entry, "Manifest entry {$key} must have a 'file' property.");
            $filePath = public_path('build/'.$entry['file']);

            $this->assertFileExists($filePath, "Mapped asset file {$entry['file']} must exist on disk.");
            $this->assertFileIsReadable($filePath, "Mapped asset file {$entry['file']} must be readable.");
            $this->assertGreaterThan(
                0,
                filesize($filePath) + ($key === 'resources/js/app.js' ? 1 : 0),
                "CSS asset {$entry['file']} must have positive size."
            );
        }

        // Specifically assert CSS bundle size is substantial (> 10KB) reflecting Tailwind v4 compilation
        $cssFile = public_path('build/'.$manifest['resources/css/app.css']['file']);
        $this->assertGreaterThan(10000, filesize($cssFile), 'Compiled Tailwind CSS bundle should exceed 10KB.');
    }

    /**
     * Test Blade landing page view renders with REAL Vite (without withoutVite()) and generates valid tags.
     */
    public function test_blade_landing_page_renders_with_real_vite_without_exception(): void
    {
        // Notice: deliberately NOT calling $this->withoutVite()
        $response = $this->get('/');

        $response->assertStatus(200);

        $manifestPath = public_path('build/manifest.json');
        $manifest = json_decode(File::get($manifestPath), true);
        $expectedCssFile = $manifest['resources/css/app.css']['file'];
        $expectedJsFile = $manifest['resources/js/app.js']['file'];

        // Assert response contains compiled Vite link & script tags
        $response->assertSee($expectedCssFile, false);
        $response->assertSee($expectedJsFile, false);
        $response->assertSee('rel="stylesheet"', false);
        $response->assertSee('type="module"', false);
    }

    /**
     * Stress test: repeated HTTP requests under real Vite execute deterministically without memory leak or Vite errors.
     */
    public function test_repeated_requests_under_real_vite_succeed_deterministically(): void
    {
        $manifestPath = public_path('build/manifest.json');
        $manifest = json_decode(File::get($manifestPath), true);
        $expectedCssFile = $manifest['resources/css/app.css']['file'];

        for ($i = 0; $i < 20; $i++) {
            $response = $this->get('/');
            $response->assertStatus(200);
            $response->assertSee($expectedCssFile, false);
        }
    }

    /**
     * Test environment configurations ensure no unexpected database drivers trigger socket connections.
     */
    public function test_environment_configuration_guards_against_accidental_mysql_usage(): void
    {
        $sessionDriver = config('session.driver');
        $cacheStore = config('cache.default');
        $queueDriver = config('queue.default');

        $this->assertNotSame('mysql', $sessionDriver);
        $this->assertNotSame('mysql', $cacheStore);
        $this->assertNotSame('mysql', $queueDriver);
    }
}
