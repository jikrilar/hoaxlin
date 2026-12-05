<?php

namespace Tests\Feature;

use App\Contracts\CategoryClassifier;
use App\DataObjects\CategoryResult;
use App\Exceptions\AiServiceException;
use App\Models\DetectionResult;
use App\Models\Submission;
use App\Services\Fakes\FakeCategoryClassifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class CategoryBackfillCommandTest extends TestCase
{
    use RefreshDatabase;

    private FakeCategoryClassifier $categorizer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->categorizer = new FakeCategoryClassifier(new CategoryResult('kesehatan', 0.81, 0.22, '1'));
        $this->app->instance(CategoryClassifier::class, $this->categorizer);
    }

    public function test_it_fills_only_uncategorized_results_that_have_analysis_text(): void
    {
        [$fillable, $fillableResult] = $this->record('Teks analisis yang layak untuk dikategorikan.');
        [$noText, $noTextResult] = $this->record('');
        [$already, $alreadyResult] = $this->record('Teks lain yang sudah punya kategori.', [
            'category' => 'pendidikan',
            'category_score' => 0.5,
            'category_version' => '1',
        ]);

        $this->artisan('categories:backfill')
            ->expectsOutputToContain('Diproses: 1')
            ->expectsOutputToContain('Dilewati: 1')
            ->assertSuccessful();

        $fillableResult->refresh();
        $this->assertSame('kesehatan', $fillableResult->category);
        $this->assertSame('0.8100', (string) $fillableResult->category_score);
        $this->assertSame('1', $fillableResult->category_version);

        $this->assertNull($noTextResult->fresh()->category);
        $this->assertSame('pendidikan', $alreadyResult->fresh()->category);
        $this->assertSame(1, $this->categorizer->timesCalled());
    }

    public function test_dry_run_reports_without_writing(): void
    {
        [$submission, $result] = $this->record('Teks analisis yang layak untuk dikategorikan.');

        $this->artisan('categories:backfill', ['--dry-run' => true])
            ->expectsOutputToContain('Diproses: 1')
            ->assertSuccessful();

        $this->assertNull($result->fresh()->category);
        $this->assertSame(0, $this->categorizer->timesCalled());
    }

    public function test_a_second_run_changes_nothing(): void
    {
        [$submission, $result] = $this->record('Teks analisis yang layak untuk dikategorikan.');

        $this->artisan('categories:backfill')->assertSuccessful();
        $this->assertSame('kesehatan', $result->fresh()->category);
        $this->assertSame(1, $this->categorizer->timesCalled());

        $this->categorizer->willReturn(new CategoryResult('bencana-cuaca', 0.4, 0.1, '1'));

        $this->artisan('categories:backfill')
            ->expectsOutputToContain('Diproses: 0')
            ->expectsOutputToContain('Dilewati: 0')
            ->assertSuccessful();

        $this->assertSame('kesehatan', $result->fresh()->category);
        $this->assertSame(1, $this->categorizer->timesCalled());
    }

    public function test_classifier_failures_are_counted_and_do_not_stop_the_run(): void
    {
        [$first, $firstResult] = $this->record('Teks pertama yang gagal dikategorikan.');
        [$second, $secondResult] = $this->record('Teks kedua yang berhasil dikategorikan.');

        $this->categorizer->willThrow(AiServiceException::transient('rag', 'PRIVATE_PROVIDER_TEXT', 503));

        $this->artisan('categories:backfill')
            ->expectsOutputToContain('Gagal: 2')
            ->assertSuccessful();

        // A provider outage leaves both rows untouched and the run still succeeds.
        $this->assertNull($firstResult->fresh()->category);
        $this->assertNull($secondResult->fresh()->category);

        $this->categorizer->willReturn(new CategoryResult('ekonomi-keuangan', 0.7, 0.2, '1'));

        $this->artisan('categories:backfill')
            ->expectsOutputToContain('Diproses: 2')
            ->assertSuccessful();

        $this->assertSame('ekonomi-keuangan', $firstResult->fresh()->category);
        $this->assertSame('ekonomi-keuangan', $secondResult->fresh()->category);
    }

    public function test_limit_and_chunk_options_bound_the_work(): void
    {
        foreach (range(1, 5) as $index) {
            $this->record("Teks analisis nomor {$index} yang layak dikategorikan.");
        }

        $this->artisan('categories:backfill', ['--limit' => 2, '--chunk' => 1])
            ->expectsOutputToContain('Diproses: 2')
            ->assertSuccessful();

        $this->assertSame(2, DetectionResult::whereNotNull('category')->count());
        $this->assertSame(2, $this->categorizer->timesCalled());
    }

    public function test_analysis_text_is_trimmed_and_capped_before_classification(): void
    {
        $long = '  '.str_repeat('é', 4200).'  ';
        [$submission, $result] = $this->record($long);

        $this->artisan('categories:backfill')->assertSuccessful();

        $query = $this->categorizer->queries()[0];
        $this->assertSame(mb_substr(trim($long), 0, 4000), $query);
        $this->assertSame(4000, mb_strlen($query));
    }

    public function test_it_never_prints_or_logs_analysis_text(): void
    {
        Log::spy();
        $secret = 'PRIVATE_ANALYSIS_TEXT_'.str_repeat('x', 20);
        $this->record($secret);

        $this->artisan('categories:backfill')
            ->doesntExpectOutputToContain($secret)
            ->assertSuccessful();

        Log::shouldNotHaveReceived('info');
        Log::shouldNotHaveReceived('error');
        Log::shouldNotHaveReceived('warning');
        Log::shouldNotHaveReceived('debug');
        $this->assertStringNotContainsString($secret, json_encode(DetectionResult::all()->toArray(), JSON_THROW_ON_ERROR));
    }

    public function test_null_results_and_failed_submissions_are_skipped(): void
    {
        // A submission without a detection result cannot be categorized.
        Submission::create([
            'input_type' => 'text',
            'raw_input' => 'Teks tanpa hasil klasifikasi.',
            'status' => 'failed',
        ]);
        [, $result] = $this->record('Teks pada hasil yang sudah ada.');

        $this->artisan('categories:backfill')
            ->expectsOutputToContain('Diproses: 1')
            ->assertSuccessful();

        $this->assertSame('kesehatan', $result->fresh()->category);
    }

    /**
     * @param  array<string, mixed>  $resultOverrides
     * @return array{Submission, DetectionResult}
     */
    private function record(string $analysisText, array $resultOverrides = []): array
    {
        $submission = Submission::create([
            'input_type' => 'text',
            'raw_input' => 'Input asli pemeriksaan.',
            'extracted_text' => $analysisText === '' ? null : $analysisText,
            'status' => 'completed',
        ]);

        $result = DetectionResult::create(array_merge([
            'submission_id' => $submission->id,
            'label' => 'valid',
            'confidence_score' => 0.9,
            'model_version' => 'test-model',
            'explanation_status' => 'ready',
        ], $resultOverrides));

        return [$submission, $result];
    }
}
