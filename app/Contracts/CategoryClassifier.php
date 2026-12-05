<?php

namespace App\Contracts;

use App\DataObjects\CategoryResult;
use App\Exceptions\AiServiceException;

/**
 * Estimates a news category for analysed text.
 *
 * Categories are an automatic approximation, never a fact and never a
 * classifier label. `null` means "no category available" (service disabled or
 * the text could not be categorized); temporary and permanent provider failures
 * are reported through AiServiceException so callers can degrade safely.
 */
interface CategoryClassifier
{
    /**
     * @throws AiServiceException
     */
    public function classify(string $text): ?CategoryResult;
}
