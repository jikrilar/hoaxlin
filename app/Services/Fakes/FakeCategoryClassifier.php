<?php

namespace App\Services\Fakes;

use App\Contracts\CategoryClassifier;
use App\DataObjects\CategoryResult;
use App\Exceptions\AiServiceException;

/** In-memory category classifier for tests that must not make HTTP requests. */
class FakeCategoryClassifier implements CategoryClassifier
{
    /** @var list<string> */
    private array $queries = [];

    public function __construct(
        private ?CategoryResult $result = null,
        private ?AiServiceException $exception = null,
    ) {}

    public function classify(string $text): ?CategoryResult
    {
        $this->queries[] = $text;

        if ($this->exception !== null) {
            throw $this->exception;
        }

        return $this->result;
    }

    public function willReturn(?CategoryResult $result): self
    {
        $this->result = $result;
        $this->exception = null;

        return $this;
    }

    public function willThrow(AiServiceException $exception): self
    {
        $this->exception = $exception;

        return $this;
    }

    /** @return list<string> */
    public function queries(): array
    {
        return $this->queries;
    }

    public function timesCalled(): int
    {
        return count($this->queries);
    }
}
