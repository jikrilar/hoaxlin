<?php

namespace App\Services\Rag;

use App\Contracts\CategoryClassifier;
use App\DataObjects\CategoryResult;
use App\Exceptions\AiServiceException;
use App\Support\RetryAfter;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

/**
 * HTTP adapter for the RAG service's prototype-based category endpoint.
 *
 * The request carries only the analysis text; no model, path, or threshold is
 * accepted from HTTP callers. Failures surface as AiServiceException so the
 * pipeline can treat categorization as non-fatal, and nothing user-authored is
 * ever logged here.
 */
class RagCategoryClassifier implements CategoryClassifier
{
    private const SERVICE = 'rag';

    private const MAX_TEXT_LENGTH = 4000;

    private const FIELDS = ['category', 'score', 'margin', 'version'];

    public function classify(string $text): ?CategoryResult
    {
        /** @var array<string, mixed> $config */
        $config = config('services.rag', []);
        $query = trim($text);

        if ($query === '' || mb_strlen($query) > self::MAX_TEXT_LENGTH) {
            throw AiServiceException::permanent(
                service: self::SERVICE,
                message: 'Teks untuk klasifikasi kategori harus berisi 1 sampai 4000 karakter.',
            );
        }

        $baseUrl = $config['url'] ?? null;
        if (! is_string($baseUrl) || ! filter_var($baseUrl, FILTER_VALIDATE_URL)
            || ! in_array(strtolower((string) parse_url($baseUrl, PHP_URL_SCHEME)), ['http', 'https'], true)) {
            throw AiServiceException::permanent(
                service: self::SERVICE,
                message: 'Konfigurasi URL layanan RAG tidak valid.',
            );
        }

        try {
            $response = Http::baseUrl(rtrim($baseUrl, '/'))
                ->connectTimeout(max(1, (int) ($config['connect_timeout'] ?? 3)))
                ->timeout(max(1, (int) ($config['timeout'] ?? 15)))
                ->withHeaders(array_filter([
                    'X-Request-Id' => request()?->header('X-Request-Id'),
                ]))
                ->when(filled($config['internal_token'] ?? null), fn ($request) => $request->withToken($config['internal_token']))
                ->acceptJson()
                ->post('/categorize', ['text' => $query]);
        } catch (ConnectionException $exception) {
            throw AiServiceException::transient(
                service: self::SERVICE,
                message: 'Layanan klasifikasi kategori tidak dapat dihubungi.',
                previous: $exception,
            );
        }

        $this->guardAgainstFailure($response);

        try {
            return $this->mapResponse($response->json());
        } catch (InvalidArgumentException $exception) {
            throw AiServiceException::permanent(
                service: self::SERVICE,
                message: 'Respons klasifikasi kategori tidak sesuai kontrak.',
                statusCode: $response->status(),
                previous: $exception,
            );
        }
    }

    private function guardAgainstFailure(Response $response): void
    {
        if ($response->successful()) {
            return;
        }

        $status = $response->status();
        $previous = $response->toException();

        throw match (true) {
            $status === 429 => AiServiceException::transient(
                service: self::SERVICE,
                message: 'Layanan RAG sedang membatasi permintaan.',
                statusCode: $status,
                retryAfterSeconds: RetryAfter::seconds($response->header('Retry-After')),
                previous: $previous,
            ),
            $status === 503 => AiServiceException::transient(
                service: self::SERVICE,
                message: 'Klasifikasi kategori belum tersedia.',
                statusCode: $status,
                retryAfterSeconds: RetryAfter::seconds($response->header('Retry-After')),
                previous: $previous,
            ),
            $response->serverError() => AiServiceException::transient(
                service: self::SERVICE,
                message: "Layanan RAG mengembalikan galat server ({$status}).",
                statusCode: $status,
                retryAfterSeconds: RetryAfter::seconds($response->header('Retry-After')),
                previous: $previous,
            ),
            default => AiServiceException::permanent(
                service: self::SERVICE,
                message: "Permintaan klasifikasi kategori ditolak ({$status}).",
                statusCode: $status,
                previous: $previous,
            ),
        };
    }

    private function mapResponse(mixed $payload): CategoryResult
    {
        if (! is_array($payload) || array_is_list($payload)) {
            throw new InvalidArgumentException('Response harus berupa object.');
        }

        $actual = array_keys($payload);
        sort($actual);
        $expected = self::FIELDS;
        sort($expected);

        if ($actual !== $expected) {
            throw new InvalidArgumentException('Response fields do not match the contract.');
        }

        foreach (['category', 'version'] as $field) {
            if (! is_string($payload[$field]) || trim($payload[$field]) === '') {
                throw new InvalidArgumentException("Field [{$field}] must be a nonempty string.");
            }
        }

        foreach (['score', 'margin'] as $field) {
            if ((! is_int($payload[$field]) && ! is_float($payload[$field])) || is_bool($payload[$field])) {
                throw new InvalidArgumentException("Field [{$field}] must be a JSON number.");
            }
        }

        return new CategoryResult(
            category: trim($payload['category']),
            score: (float) $payload['score'],
            margin: (float) $payload['margin'],
            version: trim($payload['version']),
        );
    }
}
