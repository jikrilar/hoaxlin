<?php

namespace Tests\Feature;

use App\Models\ModelVersion;
use App\Services\Models\ModelReleaseInfo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ModelReleaseInfoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The reader must never touch the BERT service; any HTTP call fails here.
        Http::preventStrayRequests();
    }

    public function test_active_reports_version_and_indonesian_release_date(): void
    {
        ModelVersion::factory()->completed()->create([
            'version_name' => 'v1.0.0',
            'released_at' => '2026-11-02 00:00:00',
            'is_active' => true,
        ]);

        $info = app(ModelReleaseInfo::class)->active();

        $this->assertSame('v1.0.0', $info['version']);
        $this->assertSame('2026-11-02', $info['released_at']->format('Y-m-d'));
        $this->assertSame('2 November 2026', $info['released_at_label']);
    }

    public function test_active_without_a_release_date_returns_a_null_label(): void
    {
        ModelVersion::factory()->completed()->create([
            'version_name' => 'v1.0.0',
            'released_at' => null,
            'is_active' => true,
        ]);

        $info = app(ModelReleaseInfo::class)->active();

        $this->assertSame('v1.0.0', $info['version']);
        $this->assertNull($info['released_at']);
        $this->assertNull($info['released_at_label']);
    }

    public function test_active_returns_null_when_no_version_is_active(): void
    {
        ModelVersion::factory()->completed()->create([
            'version_name' => 'v1.0.0',
            'released_at' => '2026-11-02 00:00:00',
            'is_active' => false,
        ]);

        $this->assertNull(app(ModelReleaseInfo::class)->active());
    }

    public function test_for_version_reads_the_requested_version_not_the_active_one(): void
    {
        ModelVersion::factory()->completed()->create([
            'version_name' => 'v1.0.0',
            'released_at' => '2026-08-21 00:00:00',
            'is_active' => false,
        ]);
        ModelVersion::factory()->completed()->create([
            'version_name' => 'v1.1.0',
            'released_at' => '2026-11-29 00:00:00',
            'is_active' => true,
        ]);

        $service = app(ModelReleaseInfo::class);

        $this->assertSame('2026-08-21', $service->forVersion('v1.0.0')['released_at']->format('Y-m-d'));
        $this->assertSame('21 Agustus 2026', $service->forVersion('v1.0.0')['released_at_label']);
        $this->assertSame('v1.1.0', $service->forVersion('v1.1.0')['version']);
        $this->assertNull($service->forVersion('v9.9.9'));
        $this->assertNull($service->forVersion(''));
    }

    public function test_repeated_lookups_do_not_requery(): void
    {
        ModelVersion::factory()->completed()->create([
            'version_name' => 'v1.0.0',
            'released_at' => '2026-11-02 00:00:00',
            'is_active' => true,
        ]);
        ModelVersion::factory()->completed()->create([
            'version_name' => 'v1.1.0',
            'released_at' => null,
            'is_active' => false,
        ]);

        $queries = 0;
        DB::listen(function () use (&$queries): void {
            $queries++;
        });

        $service = app(ModelReleaseInfo::class);

        $first = $service->active();
        $second = $service->active();
        $service->forVersion('v1.0.0');
        $service->forVersion('v1.0.0');
        $service->forVersion('v1.1.0');
        $service->forVersion('v1.1.0');
        // Unknown versions are cached too, including the empty name.
        $service->forVersion('v9.9.9');
        $service->forVersion('v9.9.9');
        $service->forVersion('');
        $service->forVersion('');

        $this->assertSame($first, $second);
        $this->assertSame(4, $queries, 'active plus three distinct version names, each queried once');
    }

    public function test_the_reader_is_rebuilt_for_each_request_scope(): void
    {
        ModelVersion::factory()->completed()->create([
            'version_name' => 'v1.0.0',
            'released_at' => null,
            'is_active' => true,
        ]);

        $service = app(ModelReleaseInfo::class);
        $this->assertNull($service->active()['released_at']);

        // A later write is visible to a fresh request scope, not the stale cache.
        ModelVersion::query()->where('version_name', 'v1.0.0')->update(['released_at' => '2026-11-02 00:00:00']);

        $this->assertNull($service->active()['released_at']);

        $this->app->forgetScopedInstances();

        $this->assertSame('2026-11-02', app(ModelReleaseInfo::class)->active()['released_at']->format('Y-m-d'));
    }
}
