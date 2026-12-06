<?php

namespace App\Support;

/**
 * Read-only view over `config/news_categories.php`.
 *
 * The config file is the single source of category slugs, labels, knowledge-base
 * topic mappings, and prototype sentences. Unknown or missing values always
 * resolve to the `lainnya` fallback instead of throwing, because category data
 * is an automatic estimate that must never break a page or the pipeline.
 */
final class NewsCategory
{
    public const FALLBACK = 'lainnya';

    /** @var array{version: string, categories: list<array<string, mixed>>}|null */
    private static ?array $definitions = null;

    /**
     * Test seam: replace the loaded definitions, or pass null to reload config.
     *
     * @param  array{version?: mixed, categories?: mixed}|null  $definitions
     */
    public static function useDefinitions(?array $definitions): void
    {
        self::$definitions = $definitions === null ? null : self::normalize($definitions);
    }

    public static function version(): string
    {
        return self::definitions()['version'];
    }

    /**
     * @return list<array{slug: string, label: string, description: string, kb_topics: list<string>, prototypes: list<string>}>
     */
    public static function all(): array
    {
        return self::definitions()['categories'];
    }

    /** Display label for a slug; unknown slugs read as the fallback label. */
    public static function label(?string $slug): string
    {
        foreach (self::all() as $category) {
            if ($category['slug'] === $slug) {
                return $category['label'];
            }
        }

        return self::fallback()['label'];
    }

    /** Category slug for a knowledge-base topic; unknown or null topics use the fallback. */
    public static function fromKbTopic(?string $topic): string
    {
        $topic = is_string($topic) ? trim($topic) : '';

        if ($topic === '') {
            return self::FALLBACK;
        }

        foreach (self::all() as $category) {
            if (in_array($topic, $category['kb_topics'], true)) {
                return $category['slug'];
            }
        }

        return self::FALLBACK;
    }

    /**
     * @return array{slug: string, label: string, description: string, kb_topics: list<string>, prototypes: list<string>}
     */
    private static function fallback(): array
    {
        foreach (self::all() as $category) {
            if ($category['slug'] === self::FALLBACK) {
                return $category;
            }
        }

        // Defensive: a config without the fallback still must not throw.
        return [
            'slug' => self::FALLBACK,
            'label' => 'Lainnya',
            'description' => 'Kategori cadangan bila informasi tidak cocok dengan kategori lain.',
            'kb_topics' => [],
            'prototypes' => [],
        ];
    }

    /**
     * @return array{version: string, categories: list<array{slug: string, label: string, description: string, kb_topics: list<string>, prototypes: list<string>}>}
     */
    private static function definitions(): array
    {
        if (self::$definitions === null) {
            /** @var array{version?: mixed, categories?: mixed} $raw */
            $raw = config('news_categories', []);
            self::$definitions = self::normalize(is_array($raw) ? $raw : []);
        }

        return self::$definitions;
    }

    /**
     * @param  array{version?: mixed, categories?: mixed}  $raw
     * @return array{version: string, categories: list<array{slug: string, label: string, description: string, kb_topics: list<string>, prototypes: list<string>}>}
     */
    private static function normalize(array $raw): array
    {
        $categories = [];

        foreach (is_array($raw['categories'] ?? null) ? $raw['categories'] : [] as $entry) {
            if (! is_array($entry) || ! is_string($entry['slug'] ?? null) || trim($entry['slug']) === '') {
                continue;
            }

            $categories[] = [
                'slug' => trim($entry['slug']),
                'label' => is_string($entry['label'] ?? null) ? trim($entry['label']) : '',
                'description' => is_string($entry['description'] ?? null) ? trim($entry['description']) : '',
                'kb_topics' => self::stringList($entry['kb_topics'] ?? []),
                'prototypes' => self::stringList($entry['prototypes'] ?? []),
            ];
        }

        return [
            'version' => is_string($raw['version'] ?? null) && trim($raw['version']) !== ''
                ? trim($raw['version'])
                : '1',
            'categories' => $categories,
        ];
    }

    /**
     * @return list<string>
     */
    private static function stringList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $items = [];

        foreach ($value as $item) {
            if (is_string($item) && trim($item) !== '') {
                $items[] = trim($item);
            }
        }

        return $items;
    }
}
