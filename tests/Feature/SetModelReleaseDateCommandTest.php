<?php

namespace Tests\Feature;

use App\Models\AdminLog;
use App\Models\ModelVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class SetModelReleaseDateCommandTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    public function test_sets_the_release_date_on_an_unset_version(): void
    {
        $version = ModelVersion::factory()->completed()->create([
            'version_name' => 'v1.8.0',
            'released_at' => null,
        ]);

        $this->artisan('model-versions:set-release-date', [
            'version' => 'v1.8.0',
            'date' => '2026-11-29',
            '--admin' => $this->admin()->id,
        ])->assertSuccessful();

        $this->assertSame('2026-11-29', $version->fresh()->released_at?->format('Y-m-d'));
    }

    public function test_refuses_to_overwrite_an_existing_release_date_without_force(): void
    {
        $version = ModelVersion::factory()->completed()->create([
            'version_name' => 'v1.9.0',
            'released_at' => '2026-11-29 00:00:00',
        ]);

        $this->artisan('model-versions:set-release-date', [
            'version' => 'v1.9.0',
            'date' => '2026-12-01',
        ])->assertFailed();

        $this->assertSame('2026-11-29', $version->fresh()->released_at?->format('Y-m-d'));
    }

    public function test_force_overwrites_an_existing_release_date(): void
    {
        $version = ModelVersion::factory()->completed()->create([
            'version_name' => 'v1.9.1',
            'released_at' => '2026-11-29 00:00:00',
        ]);

        $this->artisan('model-versions:set-release-date', [
            'version' => 'v1.9.1',
            'date' => '2026-12-01',
            '--force' => true,
            '--admin' => $this->admin()->id,
        ])->assertSuccessful();

        $this->assertSame('2026-12-01', $version->fresh()->released_at?->format('Y-m-d'));
    }

    public function test_refuses_to_write_without_an_attributable_admin(): void
    {
        $version = ModelVersion::factory()->completed()->create([
            'version_name' => 'v1.9.3',
            'released_at' => null,
        ]);

        $this->artisan('model-versions:set-release-date', [
            'version' => 'v1.9.3',
            'date' => '2026-11-29',
        ])->assertFailed();

        $this->assertNull($version->fresh()->released_at);
        $this->assertSame(0, AdminLog::count());
    }

    public function test_dry_run_reports_without_writing(): void
    {
        $version = ModelVersion::factory()->completed()->create([
            'version_name' => 'v1.9.2',
            'released_at' => null,
        ]);

        $this->artisan('model-versions:set-release-date', [
            'version' => 'v1.9.2',
            'date' => '2026-11-29',
            '--dry-run' => true,
        ])->assertSuccessful();

        $this->assertNull($version->fresh()->released_at);
        $this->assertSame(0, AdminLog::count());
    }

    public function test_rejects_an_invalid_date_and_an_unknown_version(): void
    {
        ModelVersion::factory()->completed()->create(['version_name' => 'v2.0.0']);

        $this->artisan('model-versions:set-release-date', [
            'version' => 'v2.0.0',
            'date' => '2026-13-45',
        ])->assertFailed();

        $this->artisan('model-versions:set-release-date', [
            'version' => 'v9.9.9',
            'date' => '2026-11-29',
        ])->assertFailed();

        $this->assertSame(0, AdminLog::count());
    }

    public function test_writes_an_allowlisted_admin_log_when_an_admin_runs_it(): void
    {
        $admin = $this->admin();
        $version = ModelVersion::factory()->completed()->create([
            'version_name' => 'v2.1.0',
            'released_at' => null,
        ]);

        Auth::login($admin);

        $this->artisan('model-versions:set-release-date', [
            'version' => 'v2.1.0',
            'date' => '2026-11-29',
        ])->assertSuccessful();

        $log = AdminLog::query()->sole();

        $this->assertSame($admin->id, $log->admin_id);
        $this->assertSame('model-versions.set-release-date', $log->action);
        $this->assertSame('model_versions', $log->target_table);
        $this->assertSame($version->id, $log->target_id);
        $this->assertSame([
            'version_name' => 'v2.1.0',
            'released_at' => '2026-11-29',
        ], $log->metadata);
    }
}
