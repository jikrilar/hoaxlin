<?php

namespace Tests\Unit;

use App\Support\NewsCategory;
use PHPUnit\Framework\TestCase;

class NewsCategoryTest extends TestCase
{
    private const EXPECTED_SLUGS = [
        'kesehatan',
        'bencana-cuaca',
        'politik-pemerintahan',
        'ekonomi-keuangan',
        'penipuan-keamanan-digital',
        'bantuan-layanan-publik',
        'pendidikan',
        'lingkungan-energi',
        'hiburan-olahraga-gaya-hidup',
        'agama-sosial-budaya',
        'lainnya',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $config = require dirname(__DIR__, 2).'/config/news_categories.php';
        $this->assertIsArray($config);
        NewsCategory::useDefinitions($config);
    }

    protected function tearDown(): void
    {
        NewsCategory::useDefinitions(null);
        parent::tearDown();
    }

    public function test_config_declares_the_plan_categories_in_order(): void
    {
        $this->assertSame(self::EXPECTED_SLUGS, array_column(NewsCategory::all(), 'slug'));
        $this->assertSame('1', NewsCategory::version());
    }

    public function test_every_category_has_the_required_shape(): void
    {
        foreach (NewsCategory::all() as $category) {
            $this->assertSame(
                ['slug', 'label', 'description', 'kb_topics', 'prototypes'],
                array_keys($category),
                $category['slug'].' keeps a stable shape',
            );
            $this->assertNotSame('', trim($category['label']));
            $this->assertNotSame('', trim($category['description']));
            $this->assertSame(1, preg_match('/[.!?]$/u', trim($category['description'])), $category['slug'].' description is one sentence');
            $this->assertLessThanOrEqual(160, mb_strlen($category['description']), $category['slug'].' description stays short');
            $this->assertIsArray($category['kb_topics']);
            $this->assertIsArray($category['prototypes']);
            $this->assertGreaterThanOrEqual(3, count($category['prototypes']), $category['slug'].' has at least three prototypes');
            $this->assertLessThanOrEqual(6, count($category['prototypes']), $category['slug'].' has at most six prototypes');

            foreach ($category['prototypes'] as $prototype) {
                $this->assertIsString($prototype);
                $this->assertGreaterThanOrEqual(20, mb_strlen(trim($prototype)), 'prototype is a usable sentence');
            }
        }
    }

    public function test_kb_topic_mapping_is_explicit_and_has_no_duplicates(): void
    {
        $seen = [];
        foreach (NewsCategory::all() as $category) {
            foreach ($category['kb_topics'] as $topic) {
                $this->assertArrayNotHasKey($topic, $seen, $topic.' is mapped exactly once');
                $seen[$topic] = $category['slug'];
            }
        }

        // The fallback category claims no topic.
        $this->assertSame([], NewsCategory::all()[10]['kb_topics']);
    }

    public function test_every_runtime_kb_topic_maps_to_a_real_category(): void
    {
        $slugs = array_column(NewsCategory::all(), 'slug');
        $topics = [];

        $corpus = dirname(__DIR__, 2).'/datasets/rag/knowledge-base-v1.2.0/documents.jsonl';
        if (! is_file($corpus)) {
            // The Laravel test image bundles only sample datasets; CI checks the
            // real corpus from a full checkout.
            $this->markTestSkipped('runtime knowledge base is not available in this environment');
        }

        foreach (file($corpus, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $document = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
            if (is_string($document['topic'] ?? null)) {
                $topics[$document['topic']] = true;
            }
        }

        $this->assertCount(15, $topics, 'the runtime snapshot carries the fifteen mapped topics');

        foreach (array_keys($topics) as $topic) {
            $slug = NewsCategory::fromKbTopic($topic);
            $this->assertContains($slug, $slugs, $topic.' resolves to a declared category');
            $this->assertNotSame('lainnya', $slug, $topic.' is mapped explicitly, not by fallback');
            $this->assertContains($topic, NewsCategory::all()[array_search($slug, $slugs, true)]['kb_topics']);
        }
    }

    public function test_unknown_or_missing_topics_fall_back_to_lainnya(): void
    {
        foreach ([null, '', 'topik-yang-belum-ada'] as $topic) {
            $this->assertSame('lainnya', NewsCategory::fromKbTopic($topic), var_export($topic, true).' falls back');
        }
    }

    public function test_label_resolves_known_slugs_and_falls_back_for_unknown_ones(): void
    {
        $this->assertSame('Kesehatan', NewsCategory::label('kesehatan'));
        $this->assertSame('Bencana & Cuaca', NewsCategory::label('bencana-cuaca'));
        $this->assertSame('Penipuan & Keamanan Digital', NewsCategory::label('penipuan-keamanan-digital'));
        $this->assertSame('Lainnya', NewsCategory::label('lainnya'));
        $this->assertSame('Lainnya', NewsCategory::label('tidak-dikenal'));
        $this->assertSame('Lainnya', NewsCategory::label(''));
        $this->assertSame('Lainnya', NewsCategory::label(null));

        // v1.2.0-only topic slugs are declared now, so they already resolve.
        $this->assertSame('ekonomi-keuangan', NewsCategory::fromKbTopic('pajak'));
        $this->assertSame('penipuan-keamanan-digital', NewsCategory::fromKbTopic('penipuan'));
        $this->assertSame('hiburan-olahraga-gaya-hidup', NewsCategory::fromKbTopic('gaya-hidup'));
        $this->assertSame('agama-sosial-budaya', NewsCategory::fromKbTopic('agama'));
    }

    public function test_rag_prototype_snapshot_matches_this_config(): void
    {
        $path = dirname(__DIR__, 2).'/rag-service/app/category_prototypes.json';
        $this->assertFileExists($path, 'run scripts/export_category_prototypes.py');

        $payload = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('1.0.0', $payload['schema_version']);
        $this->assertSame(NewsCategory::version(), $payload['version']);
        $this->assertSame(
            array_map(
                fn (array $category): array => [
                    'slug' => $category['slug'],
                    'label' => $category['label'],
                    'prototypes' => $category['prototypes'],
                ],
                NewsCategory::all(),
            ),
            $payload['categories'],
            'the RAG snapshot is stale; run scripts/export_category_prototypes.py',
        );
    }

    public function test_prototypes_are_not_copied_from_the_frozen_challenge_or_user_data(): void
    {
        $challengePath = dirname(__DIR__, 2).'/datasets/challenge_set.json';
        if (! is_file($challengePath)) {
            $this->markTestSkipped('the frozen challenge set is not available in this environment');
        }

        $challenge = file_get_contents($challengePath);
        $this->assertIsString($challenge);
        $challengeText = mb_strtolower($challenge);

        foreach (NewsCategory::all() as $category) {
            foreach ($category['prototypes'] as $prototype) {
                $needle = mb_strtolower(trim($prototype));
                $this->assertStringNotContainsString($needle, $challengeText, 'prototype must be original, not challenge text');
            }
        }
    }
}
