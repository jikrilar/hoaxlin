<?php

namespace Tests\Feature;

use App\Contracts\CategoryClassifier;
use App\DataObjects\CategoryResult;
use App\Exceptions\AiServiceException;
use App\Services\Fakes\FakeCategoryClassifier;
use App\Services\Rag\RagCategoryClassifier;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RagCategoryClassifierTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.rag.url' => 'http://rag.test',
            'services.rag.internal_token' => null,
            'services.rag.connect_timeout' => 2,
            'services.rag.timeout' => 8,
        ]);
    }

    public function test_it_posts_trimmed_text_and_maps_the_contract(): void
    {
        Http::fake(['http://rag.test/*' => Http::response($this->payload())]);

        $result = $this->classifier()->classify('  klaim yang diperiksa  ');

        $this->assertInstanceOf(CategoryResult::class, $result);
        $this->assertSame('kesehatan', $result->category);
        $this->assertSame(0.87, $result->score);
        $this->assertSame(0.31, $result->margin);
        $this->assertSame('1', $result->version);
        $this->assertSame('Kesehatan', $result->label());

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === 'http://rag.test/categorize'
            && $request->data() === ['text' => 'klaim yang diperiksa']
            && $request->header('Accept')[0] === 'application/json');
    }

    public function test_it_sends_bearer_token_and_forwards_request_id(): void
    {
        config(['services.rag.internal_token' => 'rag-test-token']);
        $this->app['request']->headers->set('X-Request-Id', 'request-abc');
        Http::fake(['http://rag.test/*' => Http::response($this->payload())]);

        $this->classifier()->classify('query');

        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer rag-test-token')
            && $request->hasHeader('X-Request-Id', 'request-abc'));
    }

    public function test_empty_or_oversized_text_fails_before_http(): void
    {
        Http::fake();

        foreach (['', '   ', str_repeat('a', 4001)] as $text) {
            try {
                $this->classifier()->classify($text);
                $this->fail('Expected invalid input to be rejected.');
            } catch (AiServiceException $exception) {
                $this->assertFalse($exception->retryable);
                $this->assertSame('rag', $exception->service);
            }
        }

        Http::assertNothingSent();
    }

    public function test_connection_failure_is_transient(): void
    {
        Http::fake(function (): never {
            throw new ConnectionException('Connection timed out');
        });

        try {
            $this->classifier()->classify('query');
            $this->fail('Expected a transient failure.');
        } catch (AiServiceException $exception) {
            $this->assertTrue($exception->retryable);
            $this->assertSame('rag', $exception->service);
        }
    }

    public function test_unavailable_categorizer_is_transient(): void
    {
        Http::fake(['http://rag.test/*' => Http::response(['detail' => 'categorization_unavailable'], 503)]);

        try {
            $this->classifier()->classify('query');
            $this->fail('Expected a transient failure.');
        } catch (AiServiceException $exception) {
            $this->assertTrue($exception->retryable);
            $this->assertSame(503, $exception->statusCode);
        }
    }

    #[DataProvider('malformedPayloads')]
    public function test_malformed_responses_are_permanent_and_do_not_leak_details(array $payload): void
    {
        Http::fake(['http://rag.test/*' => Http::response($payload)]);

        try {
            $this->classifier()->classify('query');
            $this->fail('Expected an invalid response error.');
        } catch (AiServiceException $exception) {
            $this->assertFalse($exception->retryable);
            $this->assertStringNotContainsString('private', $exception->getMessage());
        }
    }

    public static function malformedPayloads(): array
    {
        return [
            'missing fields' => [['category' => 'kesehatan']],
            'extra field' => [['category' => 'kesehatan', 'score' => 0.9, 'margin' => 0.2, 'version' => '1', 'debug' => 'private']],
            'score out of range' => [['category' => 'kesehatan', 'score' => 1.4, 'margin' => 0.2, 'version' => '1']],
            'negative margin' => [['category' => 'kesehatan', 'score' => 0.9, 'margin' => -0.1, 'version' => '1']],
            'empty category' => [['category' => ' ', 'score' => 0.9, 'margin' => 0.2, 'version' => '1']],
            'string score' => [['category' => 'kesehatan', 'score' => '0.9', 'margin' => 0.2, 'version' => '1']],
            'list payload' => [[]],
        ];
    }

    public function test_user_text_is_never_written_to_the_log(): void
    {
        Log::spy();
        Http::fake(['http://rag.test/*' => Http::response(['detail' => 'private detail'], 500)]);

        try {
            $this->classifier()->classify('PRIVATE_USER_CLAIM_TEXT');
        } catch (AiServiceException) {
            // Failure handling is the caller's job.
        }

        Log::shouldNotHaveReceived('info');
        Log::shouldNotHaveReceived('error');
        Log::shouldNotHaveReceived('warning');
        Log::shouldNotHaveReceived('debug');
    }

    public function test_container_binds_the_contract_to_the_http_adapter(): void
    {
        $this->assertInstanceOf(RagCategoryClassifier::class, $this->app->make(CategoryClassifier::class));
    }

    public function test_fake_returns_configured_results_and_tracks_calls(): void
    {
        $expected = new CategoryResult('ekonomi-keuangan', 0.8, 0.2, '1');
        $fake = new FakeCategoryClassifier($expected);

        $this->assertSame($expected, $fake->classify('klaim'));
        $this->assertSame(['klaim'], $fake->queries());
        $this->assertSame(1, $fake->timesCalled());

        $failure = AiServiceException::transient('rag', 'temporary');
        $fake->willThrow($failure);
        try {
            $fake->classify('klaim kedua');
            $this->fail('Expected the configured fake exception.');
        } catch (AiServiceException $exception) {
            $this->assertSame($failure, $exception);
        }
        $this->assertSame(['klaim', 'klaim kedua'], $fake->queries());
    }

    public function test_fake_can_return_null_without_throwing(): void
    {
        $fake = new FakeCategoryClassifier(null);

        $this->assertNull($fake->classify('klaim'));
        $this->assertSame(1, $fake->timesCalled());
    }

    /** @return array<string, mixed> */
    private function payload(): array
    {
        return [
            'category' => 'kesehatan',
            'score' => 0.87,
            'margin' => 0.31,
            'version' => '1',
        ];
    }

    private function classifier(): RagCategoryClassifier
    {
        return new RagCategoryClassifier;
    }
}
