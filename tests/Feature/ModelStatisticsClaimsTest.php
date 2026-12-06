<?php

namespace Tests\Feature;

use App\Filament\Widgets\ModelVersionWidget;
use App\Models\DetectionResult;
use App\Models\ModelVersion;
use App\Models\Submission;
use App\Models\User;
use App\Services\Bert\BertRuntimeMetadata;
use DOMDocument;
use DOMXPath;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Mockery;
use ReflectionMethod;
use Tests\TestCase;

class ModelStatisticsClaimsTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_statistics_preserve_different_populations_without_publishing_private_records(): void
    {
        $this->travelTo('2026-09-15 12:00:00');
        config(['app.timezone' => 'Asia/Jakarta']);
        Http::preventStrayRequests();
        $owner = User::factory()->create(['email' => 'private-owner@example.test']);
        foreach ([['2024-01-01', 'completed', 'hoax'], ['2026-09-02', 'pending', null], ['2026-09-03', 'processing', 'valid'], ['2026-09-04', 'failed', 'meragukan'], ['2026-09-05', 'completed', 'hoax'], ['2026-09-06', 'completed', 'valid']] as [$date, $status, $label]) {
            $submission = Submission::factory()->for($owner)->create(['status' => $status, 'created_at' => $date.' 12:00:00', 'raw_input' => 'PRIVATE_STATISTICS_INPUT']);
            if ($label !== null) {
                DetectionResult::factory()->for($submission)->create(['label' => $label, 'explanation' => 'PRIVATE_STATISTICS_EXPLANATION']);
            }
        }
        $response = $this->get(route('statistik'))->assertOk()->assertViewIs('statistik')
            ->assertSee('Statistik pemeriksaan')->assertSee('5 pemeriksaan')->assertSee('5 hasil dengan label tersimpan')
            ->assertSee('dari semua status')->assertSee('tanpa batas periode 12 bulan dan tanpa filter status')
            ->assertSee('bukan prevalensi hoaks di masyarakat atau akurasi model')->assertSee('menggabungkan versi model')
            ->assertSee('Informasi belum terverifikasi oleh sumber terpercaya')->assertSee('Ini bukan bukti bahwa informasi benar atau palsu.')
            ->assertDontSee('PRIVATE_STATISTICS_INPUT')->assertDontSee('PRIVATE_STATISTICS_EXPLANATION')->assertDontSee('private-owner@example.test')
            ->assertDontSee('95%+')->assertDontSee('cdn.jsdelivr.net');
        $this->assertSame(5, $response->viewData('trend')->sum('total'));
        $this->assertEquals(['valid' => 2, 'hoax' => 2, 'meragukan' => 1], $response->viewData('byLabel'));
        $dom = $this->statisticsDom($response->getContent());
        $this->assertSame(12, $dom->query('//table[@id="statistics-trend-table"]/tbody/tr')->length);
        $row = $dom->query('//tr[@data-statistics-month="2026-09"]/*');
        $this->assertSame(['September 2026', '5', '1', '2'], array_map(fn ($cell) => trim($cell->textContent), iterator_to_array($row)));
        $this->assertSame('2', $dom->evaluate('string(//tr[@data-statistics-label="hoax"]/td)'));
        $this->assertSame(1, $dom->query('//main')->length);
        $this->assertSame(1, $dom->query('//main//h1')->length);
        // T2.9 + RB.6: three progressive-enhancement charts (trend, label distribution,
        // category breakdown), all hidden until JS runs and every one backed by a table.
        $this->assertSame(3, $dom->query('//figure[@hidden]//canvas[@role="img"]')->length);
        $html = $response->getContent();
        // The chart is now primary and the native table follows it inside a disclosure.
        $this->assertLessThan(strpos($html, 'id="statistics-trend-table"'), strpos($html, '<canvas'));
        $this->assertSame(1, $dom->query('//details[contains(@class,"hl-disclosure")]//table[@id="statistics-trend-table"]')->length);
        $chart = json_decode($dom->evaluate('string(//canvas/@data-statistics-trend)'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(['label' => 'September 2026', 'total' => 5, 'hoax' => 1, 'valid' => 2], $chart[11]);
        Http::assertNothingSent();
    }

    public function test_trend_chart_is_primary_and_the_table_stays_available_in_a_disclosure(): void
    {
        $this->travelTo('2026-09-15 12:00:00');
        $submission = Submission::factory()->create(['status' => 'completed', 'created_at' => '2026-09-02 10:00:00']);
        DetectionResult::factory()->for($submission)->create(['label' => 'hoax']);

        $response = $this->get(route('statistik'))->assertOk();
        $dom = $this->statisticsDom($response->getContent());

        // Chart first in reading order, table collapsed but present for assistive tech.
        $details = $dom->query('//details[.//table[@id="statistics-trend-table"]]')->item(0);
        $this->assertNotNull($details);
        $this->assertSame(0, $dom->query('//details[.//table[@id="statistics-trend-table"]]/@open')->length);
        $this->assertStringContainsString('Lihat data tabel', $dom->evaluate('string(//details[.//table[@id="statistics-trend-table"]]/summary)'));
        $this->assertSame(12, $dom->query('//table[@id="statistics-trend-table"]/tbody/tr')->length);
        $this->assertSame(1, $dom->query('//figure[contains(@class,"hl-statistics-chart")]//canvas[@data-statistics-trend]')->length);
    }

    public function test_label_distribution_chart_mirrors_the_table_with_text_labels_and_token_tones(): void
    {
        $this->travelTo('2026-09-15 12:00:00');
        $counts = ['valid' => 3, 'hoax' => 2, 'meragukan' => 1];
        foreach ($counts as $label => $times) {
            foreach (range(1, $times) as $ignored) {
                $submission = Submission::factory()->create(['status' => 'completed', 'created_at' => '2026-09-02 10:00:00']);
                DetectionResult::factory()->for($submission)->create(['label' => $label]);
            }
        }

        $response = $this->get(route('statistik'))->assertOk();
        $dom = $this->statisticsDom($response->getContent());

        $canvas = $dom->query('//canvas[@data-statistics-labels]')->item(0);
        $this->assertNotNull($canvas, 'label distribution renders a chart');
        $data = json_decode($canvas->getAttribute('data-statistics-labels'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame([
            ['label' => 'Prediksi model: Valid', 'count' => 3, 'tone' => 'neutral'],
            ['label' => 'Prediksi model: Hoaks', 'count' => 2, 'tone' => 'danger'],
            ['label' => 'Informasi belum terverifikasi oleh sumber terpercaya', 'count' => 1, 'tone' => 'warning'],
        ], $data);

        // Every category is named in text, so colour is never the only differentiator.
        $this->assertSame(3, $dom->query('//table[@id="statistics-label-table"]/tbody/tr')->length);
        $this->assertSame(1, $dom->query('//figure[@hidden]//canvas[@data-statistics-labels]')->length);
        $this->assertSame(0, $dom->query('//main//*[@style]')->length);
    }

    public function test_methodology_and_model_details_are_collapsed_disclosures_without_accuracy_claims(): void
    {
        $this->travelTo('2026-09-15 12:00:00');
        config(['app.timezone' => 'Asia/Jakarta']);

        $response = $this->get(route('statistik'))->assertOk();
        $dom = $this->statisticsDom($response->getContent());

        $method = $dom->query('//details[.//summary[contains(., "Cara angka ini dihitung")]]')->item(0);
        $this->assertNotNull($method);
        $this->assertFalse($method->hasAttribute('open'), 'methodology starts collapsed');
        $this->assertStringContainsString('Asia/Jakarta', $method->textContent);
        $this->assertStringContainsString('Setiap bulan dihitung sejak awal bulan', $method->textContent);

        $model = $dom->query('//details[.//summary[contains(., "Tentang model")]]')->item(0);
        $this->assertNotNull($model);
        $this->assertStringContainsString('Model aktif', $model->textContent);
        // No product accuracy claim may be published here.
        $this->assertDoesNotMatchRegularExpression('/akurasi\s*[:=]\s*\d/i', $model->textContent);
        $this->assertStringNotContainsString('95%+', $model->textContent);
        $this->assertStringNotContainsString('100% akurat', $model->textContent);
    }

    public function test_category_breakdown_counts_labels_per_category_and_includes_uncategorized(): void
    {
        $this->travelTo('2026-09-15 12:00:00');

        $this->categorized('kesehatan', 'hoax');
        $this->categorized('kesehatan', 'valid');
        $this->categorized('kesehatan', 'meragukan');
        $this->categorized('ekonomi-keuangan', 'hoax');
        // Older results have no category yet.
        $this->categorized(null, 'valid');
        $this->categorized(null, 'hoax');
        // A category no longer present in the config must still be counted.
        $this->categorized('kategori-lama', 'valid');

        $response = $this->get(route('statistik'))->assertOk();
        $byCategory = collect($response->viewData('byCategory'))->keyBy('slug');

        $this->assertSame(['hoax' => 1, 'valid' => 1, 'meragukan' => 1, 'total' => 3], $byCategory['kesehatan']['counts']);
        $this->assertSame('Kesehatan', $byCategory['kesehatan']['label']);
        $this->assertSame(['hoax' => 1, 'valid' => 0, 'meragukan' => 0, 'total' => 1], $byCategory['ekonomi-keuangan']['counts']);
        $this->assertSame(2, $byCategory['']['counts']['total'], 'uncategorized rows are reported under an empty slug');
        $this->assertSame('Belum dikategorikan', $byCategory['']['label']);
        $this->assertSame(1, $byCategory['kategori-lama']['counts']['total'], 'unknown slugs stay visible');

        // Ordered by total descending, so the biggest bucket leads.
        $this->assertSame('kesehatan', $response->viewData('byCategory')[0]['slug']);

        // The page never claims the category is a fact.
        $response->assertSee('Berita menurut kategori')
            ->assertSee('Kategori ditentukan otomatis dan merupakan perkiraan')
            ->assertSee('Belum dikategorikan')
            ->assertSee('pemeriksaan lama dikategorikan ulang secara bertahap');

        $dom = $this->statisticsDom($response->getContent());
        $this->assertSame(1, $dom->query('//table[@id="statistics-category-table"]')->length);
        $this->assertSame(
            ['Kesehatan', '3', '1', '1', '1'],
            array_map(
                fn ($cell) => trim($cell->textContent),
                iterator_to_array($dom->query('//tr[@data-statistics-category="kesehatan"]/*')),
            ),
        );
        $this->assertSame(1, $dom->query('//canvas[@data-statistics-categories]')->length);
        $this->assertSame(0, $dom->query('//main//*[@style]')->length);
    }

    public function test_category_section_shows_an_empty_state_when_there_are_no_results(): void
    {
        $this->travelTo('2026-09-15 12:00:00');

        $response = $this->get(route('statistik'))->assertOk();

        $this->assertSame([], $response->viewData('byCategory'));
        $response->assertSee('Belum ada hasil yang dapat dikelompokkan per kategori.');
        $dom = $this->statisticsDom($response->getContent());
        $this->assertSame(0, $dom->query('//canvas[@data-statistics-categories]')->length);
    }

    public function test_category_totals_match_the_label_distribution(): void
    {
        $this->travelTo('2026-09-15 12:00:00');
        $this->categorized('kesehatan', 'hoax');
        $this->categorized(null, 'valid');

        $response = $this->get(route('statistik'))->assertOk();
        $labelTotal = array_sum($response->viewData('byLabel'));
        $categoryTotal = collect($response->viewData('byCategory'))->sum(fn (array $row): int => $row['counts']['total']);

        $this->assertSame($labelTotal, $categoryTotal);
    }

    public function test_model_disclosure_reports_the_release_date_not_the_updated_at(): void
    {
        $this->travelTo('2026-09-15 12:00:00');
        config(['app.timezone' => 'Asia/Jakarta']);

        $version = ModelVersion::factory()->completed()->create([
            'version_name' => 'v1.0.0',
            'released_at' => '2026-08-21 00:00:00',
            'is_active' => true,
        ]);
        // Row touched much later: this must never be presented as the release date.
        $version->forceFill(['updated_at' => '2026-09-14 08:00:00'])->saveQuietly();

        $response = $this->get(route('statistik'))->assertOk();
        $dom = $this->statisticsDom($response->getContent());
        $model = $dom->query('//details[.//summary[contains(., "Tentang model")]]')->item(0);

        $this->assertNotNull($model);
        $this->assertStringContainsString('Dirilis', $model->textContent);
        $this->assertStringContainsString('21 Agustus 2026', $model->textContent);
        $this->assertStringNotContainsString('Tanggal evaluasi', $model->textContent);
        $this->assertStringNotContainsString('14 Sep 2026', $model->textContent);
        // The product-accuracy disclaimer must survive the change.
        $this->assertStringContainsString('tidak menerbitkan angka akurasi produk', $model->textContent);
    }

    public function test_model_disclosure_without_a_release_date_says_belum_tersedia(): void
    {
        $this->travelTo('2026-09-15 12:00:00');
        ModelVersion::factory()->completed()->create([
            'version_name' => 'v1.0.0',
            'released_at' => null,
            'is_active' => true,
        ]);

        $response = $this->get(route('statistik'))->assertOk();
        $dom = $this->statisticsDom($response->getContent());
        $model = $dom->query('//details[.//summary[contains(., "Tentang model")]]')->item(0);

        $this->assertNotNull($model);
        $this->assertStringContainsString('Dirilis', $model->textContent);
        $this->assertStringContainsString('Belum tersedia', $model->textContent);
        $this->assertStringNotContainsString('Tanggal evaluasi', $model->textContent);
    }

    public function test_empty_statistics_keep_twelve_zero_months_and_native_tables_without_a_chart(): void
    {
        $this->travelTo('2026-09-15 12:00:00');
        $response = $this->get(route('statistik'))->assertOk()->assertSee('Belum ada pemeriksaan dalam periode 12 bulan ini.')
            ->assertSee('Belum ada hasil dengan label tersimpan.')->assertSee('0 pemeriksaan');
        $dom = $this->statisticsDom($response->getContent());
        $this->assertSame(36, $dom->query('//table[@id="statistics-trend-table"]/tbody/tr/td[text()="0"]')->length);
        $this->assertSame(3, $dom->query('//table[@id="statistics-label-table"]/tbody/tr/td[text()="0"]')->length);
        $this->assertSame(0, $dom->query('//canvas')->length);
        $this->assertSame(2, $dom->query('//table/caption')->length);
        $this->assertSame(0, $dom->query('//main//*[@style]')->length);
    }

    public function test_historical_labels_do_not_turn_an_empty_recent_period_into_an_empty_distribution(): void
    {
        $this->travelTo('2026-09-15 12:00:00');
        $submission = Submission::factory()->create(['created_at' => '2020-01-01 00:00:00', 'status' => 'completed']);
        DetectionResult::factory()->for($submission)->create(['label' => 'meragukan']);
        $this->get(route('statistik'))->assertOk()->assertSee('0 pemeriksaan')->assertSee('1 hasil dengan label tersimpan')
            ->assertSee('Belum ada pemeriksaan dalam periode 12 bulan ini.')->assertDontSee('Belum ada hasil dengan label tersimpan.');
    }

    private function categorized(?string $category, string $label): DetectionResult
    {
        $submission = Submission::factory()->create(['status' => 'completed', 'created_at' => '2026-09-02 10:00:00']);

        return DetectionResult::factory()->for($submission)->create([
            'label' => $label,
            'category' => $category,
            'category_version' => $category === null ? null : '1',
        ]);
    }

    private function statisticsDom(string $html): DOMXPath
    {
        $previous = libxml_use_internal_errors(true);
        try {
            $document = new DOMDocument;
            $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET);

            return new DOMXPath($document);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    public function test_information_pages_do_not_turn_runtime_or_corpus_metrics_into_marketing_claims(): void
    {
        $runtime = Mockery::mock(BertRuntimeMetadata::class);
        $runtime->shouldNotReceive('fetch');
        $this->app->instance(BertRuntimeMetadata::class, $runtime);
        Http::preventStrayRequests();

        foreach (['cara-kerja', 'tentang'] as $route) {
            $this->get(route($route))->assertOk()
                ->assertDontSee('95%+')->assertDontSee('100% akurat')->assertDontSee('15s')
                ->assertDontSee('Evaluasi model aktif')->assertDontSee('Jenis Input Didukung')
                ->assertDontSee('akurasi universal')->assertDontSee('Notifikasi Hasil')
                ->assertSee('prediksi model, bukan verifikasi kebenaran yang definitif');
        }

        Http::assertNothingSent();
    }

    public function test_runtime_metadata_is_the_active_model_source(): void
    {
        Http::fake([
            'http://bert.test/version' => Http::response([
                'model_version' => 'v9.9.9',
                'model_status' => 'ready',
                'model_labels' => ['valid', 'hoax'],
                'threshold' => 0.91,
                'temperature' => 0.87,
                'evaluation_model_version' => 'v9.9.9',
                'evaluation_accuracy' => 0.88,
                'evaluation_macro_f1' => 0.86,
                'evaluation_sample_count' => 120,
                'evaluation_dataset_name' => 'fixture-corpus',
                'evaluation_dataset_version' => 'v2',
                'evaluation_split' => 'held-out test',
                'exported_at' => '2026-09-01T00:00:00+00:00',
            ]),
        ]);
        config(['services.bert.url' => 'http://bert.test']);

        $metadata = app(BertRuntimeMetadata::class)->fetch();

        $this->assertTrue($metadata['available']);
        $this->assertSame('v9.9.9', $metadata['model_version']);
        $this->assertSame(0.91, $metadata['threshold']);
        $this->assertSame(0.88, $metadata['evaluation']['accuracy']);
        $this->assertSame('fixture-corpus', $metadata['evaluation']['dataset_name']);
    }

    public function test_runtime_unavailable_returns_n_a_without_throwing(): void
    {
        Http::fake([
            'http://bert.test/version' => Http::response(['model_status' => 'failed'], 503),
        ]);
        config(['services.bert.url' => 'http://bert.test']);

        $metadata = app(BertRuntimeMetadata::class)->fetch();

        $this->assertFalse($metadata['available']);
        $this->assertNull($metadata['model_version']);
        $this->assertNull($metadata['threshold']);
        $this->assertNull($metadata['evaluation']['accuracy']);
    }

    public function test_runtime_timeout_returns_n_a_without_throwing(): void
    {
        Http::fake(fn () => throw new ConnectionException('BERT metadata timeout'));
        config(['services.bert.url' => 'http://bert.test']);

        $metadata = app(BertRuntimeMetadata::class)->fetch();

        $this->assertFalse($metadata['available']);
        $this->assertNull($metadata['model_version']);
        $this->assertNull($metadata['threshold']);
        $this->assertNull($metadata['evaluation']['accuracy']);
    }

    public function test_malformed_runtime_metadata_is_unavailable(): void
    {
        Http::fake([
            'http://bert.test/version' => Http::response('not-json', 200),
        ]);
        config(['services.bert.url' => 'http://bert.test']);

        $metadata = app(BertRuntimeMetadata::class)->fetch();

        $this->assertFalse($metadata['available']);
        $this->assertNull($metadata['model_version']);
        $this->assertNull($metadata['threshold']);
    }

    public function test_mismatched_evaluation_version_is_not_displayed(): void
    {
        Http::fake([
            'http://bert.test/version' => Http::response([
                'model_version' => 'v2.0.0',
                'model_status' => 'ready',
                'threshold' => 0.9,
                'evaluation_model_version' => 'v1.0.0',
                'evaluation_accuracy' => 1.0,
                'evaluation_sample_count' => 781,
            ]),
        ]);
        config(['services.bert.url' => 'http://bert.test']);

        $metadata = app(BertRuntimeMetadata::class)->fetch();

        $this->assertTrue($metadata['available']);
        $this->assertSame('v2.0.0', $metadata['model_version']);
        $this->assertNull($metadata['evaluation']['accuracy']);
        $this->assertNull($metadata['evaluation']['sample_count']);
    }

    public function test_homepage_does_not_call_runtime_metadata_or_render_model_metrics(): void
    {
        $runtime = Mockery::mock(BertRuntimeMetadata::class);
        $runtime->shouldNotReceive('fetch');
        $this->app->instance(BertRuntimeMetadata::class, $runtime);
        Http::preventStrayRequests();

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertDontSee('Informasi model dan evaluasi')
            ->assertDontSee('Median BERT inference')
            ->assertDontSee('Akurasi evaluasi')
            ->assertDontSee('v9.9.9')
            ->assertDontSee('95%+')
            ->assertDontSee('15s');

        Http::assertNothingSent();
    }

    public function test_homepage_and_widget_render_n_a_when_runtime_is_unavailable(): void
    {
        $this->mockRuntime([
            'available' => false,
            'model_status' => 'unavailable',
            'model_version' => null,
            'threshold' => null,
            'temperature' => null,
            'labels' => null,
            'evaluation' => [
                'model_version' => null,
                'accuracy' => null,
                'macro_f1' => null,
                'sample_count' => null,
                'dataset_name' => null,
                'dataset_version' => null,
                'split' => null,
                'exported_at' => null,
            ],
        ]);

        // T1.5: the landing page no longer reads runtime metadata.
        $this->get(route('home'))->assertOk()->assertDontSee('n/a');

        $stats = $this->widgetStats();
        $this->assertSame('Belum tersedia', $stats[0]->getValue());
        $this->assertSame('Belum tersedia', $stats[1]->getValue());
        $this->assertSame('Belum tersedia', $stats[2]->getValue());
    }

    public function test_latency_is_n_a_when_active_model_has_too_few_samples(): void
    {
        $this->mockRuntime([
            'available' => true,
            'model_status' => 'ready',
            'model_version' => 'v9.9.9',
            'threshold' => 0.91,
            'temperature' => 0.87,
            'labels' => ['valid', 'hoax'],
            'evaluation' => [
                'model_version' => null,
                'accuracy' => null,
                'macro_f1' => null,
                'sample_count' => null,
                'dataset_name' => null,
                'dataset_version' => null,
                'split' => null,
                'exported_at' => null,
            ],
        ]);
        $submission = Submission::create([
            'input_type' => 'text',
            'raw_input' => 'Satu sampel saja.',
            'status' => 'completed',
        ]);
        DetectionResult::create([
            'submission_id' => $submission->id,
            'label' => 'valid',
            'confidence_score' => 0.91,
            'model_version' => 'v9.9.9',
            'inference_ms' => 42,
        ]);

        $response = $this->get(route('home'));

        // T1.5: latency telemetry is no longer computed for the landing page.
        $response->assertOk()->assertDontSee('Median BERT inference');
    }

    public function test_widget_does_not_call_most_common_historical_version_active(): void
    {
        $this->mockRuntime([
            'available' => true,
            'model_status' => 'ready',
            'model_version' => 'v9.9.9',
            'threshold' => 0.77,
            'temperature' => 0.87,
            'labels' => ['valid', 'hoax'],
            'evaluation' => [
                'model_version' => null,
                'accuracy' => null,
                'macro_f1' => null,
                'sample_count' => null,
                'dataset_name' => null,
                'dataset_version' => null,
                'split' => null,
                'exported_at' => null,
            ],
        ]);

        $old = DetectionResult::factory()->create(['model_version' => 'v1.0.0']);
        DetectionResult::factory()->create(['model_version' => 'v1.0.0']);
        DetectionResult::factory()->create(['model_version' => 'v9.9.9']);

        $stats = $this->widgetStats();

        $this->assertSame('v9.9.9', $stats[0]->getValue());
        $this->assertSame('0.7700', $stats[1]->getValue());
        $this->assertNotSame($old->model_version, $stats[0]->getValue());
        $this->assertStringContainsString('v1.0.0', (string) $stats[3]->getDescription());
    }

    private function mockRuntime(array $metadata): void
    {
        $mock = Mockery::mock(BertRuntimeMetadata::class);
        $mock->shouldReceive('fetch')->andReturn($metadata);
        $this->app->instance(BertRuntimeMetadata::class, $mock);
    }

    /** @return list<Stat> */
    private function widgetStats(): array
    {
        $method = new ReflectionMethod(ModelVersionWidget::class, 'getStats');
        $method->setAccessible(true);

        return $method->invoke(new ModelVersionWidget);
    }
}
