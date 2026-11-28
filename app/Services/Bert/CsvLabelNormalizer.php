<?php

namespace App\Services\Bert;

/**
 * Single source of truth for label aliases in CSV files.
 *
 * Two callers depend on it and they must not drift apart:
 * - `BertCsvValidator` (training export): rejects `meragukan`, because that label
 *   comes from the confidence threshold and is not a training class.
 * - `CurationCsvImporter` (Data Kurasi import): accepts `meragukan`, because the
 *   curation catalog may keep it as a note; only the training export filters it.
 *
 * Normalization is the same in both paths; only the decision about `meragukan`
 * differs, and that decision lives in the caller.
 */
final class CsvLabelNormalizer
{
    public const VALID = 'valid';

    public const HOAX = 'hoax';

    public const ABSTAIN = 'meragukan';

    /**
     * @var list<string>
     */
    private const VALID_ALIASES = [
        'valid',
        '0',
        'true',
        'benar',
        'fakta',
        'fact',
        'info',
    ];

    /**
     * @var list<string>
     */
    private const HOAX_ALIASES = [
        'hoax',
        'hoaks',
        'hoaks:',
        'hoax:',
        '1',
        'false',
        'salah',
        'keliru',
        'misinformasi',
        'disinformasi',
        'penipuan',
    ];

    /**
     * @var list<string>
     */
    private const ABSTAIN_ALIASES = [
        'meragukan',
        'uncertain',
    ];

    /**
     * Canonical domain label for a raw CSV cell, or null when it is not recognized.
     */
    public static function normalize(string $rawLabel): ?string
    {
        $normalized = mb_strtolower(trim($rawLabel));

        if (in_array($normalized, self::VALID_ALIASES, true)) {
            return self::VALID;
        }

        if (in_array($normalized, self::HOAX_ALIASES, true)) {
            return self::HOAX;
        }

        if (in_array($normalized, self::ABSTAIN_ALIASES, true)) {
            return self::ABSTAIN;
        }

        return null;
    }
}
