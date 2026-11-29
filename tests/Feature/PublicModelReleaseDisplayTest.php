<?php

namespace Tests\Feature;

use App\Models\ModelVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PublicModelReleaseDisplayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Public pages read the database only; no BERT /version call is allowed.
        Http::preventStrayRequests();
    }

    public function test_footer_names_the_active_version_and_its_release_date(): void
    {
        ModelVersion::factory()->completed()->create([
            'version_name' => 'v1.0.0',
            'released_at' => '2026-08-21 00:00:00',
            'is_active' => true,
        ]);

        $this->get(route('home'))->assertOk()
            ->assertSee('Model IndoBERT v1.0.0')
            ->assertSee('dirilis 21 Agustus 2026');

        Http::assertNothingSent();
    }

    public function test_footer_shows_only_the_version_when_the_release_date_is_unset(): void
    {
        ModelVersion::factory()->completed()->create([
            'version_name' => 'v1.0.0',
            'released_at' => null,
            'is_active' => true,
        ]);

        $response = $this->get(route('home'))->assertOk()
            ->assertSee('Model IndoBERT v1.0.0')
            ->assertDontSee('dirilis');

        $this->assertStringNotContainsString('dirilis', $response->getContent());
    }

    public function test_footer_omits_the_model_line_when_no_version_is_active(): void
    {
        ModelVersion::factory()->completed()->create([
            'version_name' => 'v1.0.0',
            'released_at' => '2026-08-21 00:00:00',
            'is_active' => false,
        ]);

        $response = $this->get(route('home'))->assertOk();

        $this->assertStringNotContainsString('Model IndoBERT', $response->getContent());
        Http::assertNothingSent();
    }

    public function test_statistics_page_never_calls_the_bert_service(): void
    {
        ModelVersion::factory()->completed()->create([
            'version_name' => 'v1.0.0',
            'released_at' => '2026-08-21 00:00:00',
            'is_active' => true,
        ]);

        $this->get(route('statistik'))->assertOk()->assertSee('21 Agustus 2026');

        Http::assertNothingSent();
    }
}
