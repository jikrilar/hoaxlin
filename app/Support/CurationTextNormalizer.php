<?php

namespace App\Support;

/**
 * Canonicalizes curated text before hashing (T4.1).
 *
 * Deliberately separate from `TextNormalizer`: that one feeds the classifier
 * cache, and adding Unicode NFKC there would change cache keys for in-flight
 * submissions. Curation needs the compatibility fold (full-width letters, ﬁ
 * ligatures) so a copied claim cannot slip past the duplicate check.
 */
final class CurationTextNormalizer
{
    private const ZERO_WIDTH_PATTERN = '/[\x{200B}-\x{200D}\x{FEFF}\x{00AD}]/u';

    public static function normalize(string $text): string
    {
        $normalized = preg_replace(self::ZERO_WIDTH_PATTERN, '', $text) ?? $text;

        if (class_exists(\Normalizer::class)) {
            $normalized = \Normalizer::normalize($normalized, \Normalizer::FORM_KC) ?: $normalized;
        }

        $normalized = preg_replace('/\s+/u', ' ', $normalized) ?? $normalized;

        return mb_strtolower(trim($normalized));
    }

    public static function hash(string $text): string
    {
        return hash('sha256', self::normalize($text));
    }
}
