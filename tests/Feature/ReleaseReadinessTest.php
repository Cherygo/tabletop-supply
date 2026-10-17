<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ReleaseReadinessTest extends TestCase
{
    use RefreshDatabase;

    private string $assets;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        $this->assets = storage_path('framework/readiness-test-'.bin2hex(random_bytes(8)));
        File::makeDirectory($this->assets);
        File::put($this->assets.'/app.js', '/* built */');
        File::put($this->assets.'/app.css', '/* built */');
        File::put($this->assets.'/manifest.json', json_encode([
            'resources/js/app.js' => ['file' => 'app.js'],
            'resources/css/app.css' => ['file' => 'app.css'],
        ]));
        config(['release.manifest_path' => $this->assets.'/manifest.json']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->assets);
        parent::tearDown();
    }

    public function test_ready_endpoint_and_command_verify_runtime_dependencies_without_a_session(): void
    {
        $this->getJson('/ready')->assertOk()->assertJsonPath('status', 'ready')
            ->assertJsonPath('checks.schema', true)->assertHeader('Cache-Control', 'no-store, private');
        $this->artisan('release:check')->assertSuccessful();
        $this->assertDatabaseCount('sessions', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_missing_compiled_asset_fails_readiness_but_liveness_still_passes(): void
    {
        File::delete($this->assets.'/app.js');
        $this->getJson('/ready')->assertStatus(503)->assertJsonPath('checks.assets', false);
        $this->get('/up')->assertOk();
        $this->artisan('release:check')->assertFailed();
    }

    public function test_database_failure_returns_503_without_exposing_the_connection_error(): void
    {
        DB::shouldReceive('select')->once()->with('SELECT 1')->andThrow(new RuntimeException('secret connection details'));
        $this->getJson('/ready')->assertStatus(503)->assertJsonPath('checks.database', false)
            ->assertJsonPath('checks.schema', false)->assertDontSee('secret connection details');
    }

    public function test_pending_migration_fails_schema_readiness(): void
    {
        DB::table('migrations')->where('id', DB::table('migrations')->max('id'))->delete();
        $this->getJson('/ready')->assertStatus(503)->assertJsonPath('checks.database', true)
            ->assertJsonPath('checks.schema', false);
    }

    public function test_invalid_application_key_fails_readiness_without_session_encryption(): void
    {
        config(['app.key' => 'base64:not-valid-base64!']);
        $this->getJson('/ready')->assertStatus(503)->assertJsonPath('checks.application_key', false);
    }
}
