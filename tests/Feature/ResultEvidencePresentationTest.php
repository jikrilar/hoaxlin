<?php

namespace Tests\Feature;

use App\Enums\ProcessingStage;
use App\Models\DetectionResult;
use App\Models\EvidenceReference;
use App\Models\ModelVersion;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResultEvidencePresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_result_page_renders_evidence_in_rank_order_with_provenance_and_model_confidence(): void
    {
        [$user, $submission] = $this->completedSubmission(confidence: 0.63);
        $second = $this->evidence($submission, [
            'document_id' => 'doc-002',
            'title' => 'Rujukan peringkat dua',
            'source_url' => 'https://reference.example/doc-002',
            'published_at' => '2026-09-10',
            'similarity_score' => 0.99,
            'rank' => 2,
            'snippet' => 'Kutipan peringkat dua.',
        ]);
        $first = $this->evidence($submission, [
            'document_id' => 'doc-001',
            'title' => 'Rujukan peringkat satu',
            'source' => 'Sumber resmi pertama',
            'source_url' => 'https://reference.example/doc-001',
            'published_at' => null,
            'similarity_score' => 0.41,
            'rank' => 1,
            'snippet' => 'Kutipan peringkat satu dengan <script>alert(1)</script>.',
        ]);

        $response = $this->actingAs($user)->get(route('hasil', $submission));

        $response->assertOk()
            ->assertSee('Prediksi model: Valid')
            ->assertSee('Skor Keyakinan Model')
            ->assertSee('63%')
            // Evidence similarity is allowed, but only under the relevance label, never as confidence.
            ->assertSee('Kemiripan dengan teks Anda')
            ->assertSee('99%')
            ->assertDontSee('99% keyakinan')
            ->assertDontSee('role="progressbar"', false)
            ->assertSee('Referensi terkait')
            ->assertSee($first->title)
            ->assertSee($first->source)
            ->assertSee($first->source_url)
            ->assertSee('Tanggal publikasi tidak tersedia')
            ->assertSee('Kutipan peringkat satu dengan &lt;script&gt;alert(1)&lt;/script&gt;.', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('Rujukan peringkat dua')
            ->assertSee('10 Sep 2026');

        $body = $response->getContent();
        $firstPosition = strpos($body, 'Rujukan peringkat satu');
        $secondPosition = strpos($body, 'Rujukan peringkat dua');
        $this->assertIsInt($firstPosition);
        $this->assertIsInt($secondPosition);
        $this->assertLessThan($secondPosition, $firstPosition);
        $this->assertMatchesRegularExpression(
            '/<a href="https:\/\/reference\.example\/doc-001" target="_blank" rel="noopener noreferrer">https:\/\/reference\.example\/doc-001<\/a>/',
            $body,
        );
    }

    public function test_empty_evidence_shows_honest_state_and_keeps_classifier_result_and_explanation(): void
    {
        [$user, $submission] = $this->completedSubmission(
            confidence: 0.76,
            explanation: 'Penjelasan classifier tetap tersedia tanpa rujukan.',
        );

        $response = $this->actingAs($user)->get(route('hasil', $submission));

        $response->assertOk()
            ->assertSee('Tidak ditemukan referensi yang cukup relevan pada basis pengetahuan saat ini.')
            ->assertSee('Valid')
            ->assertSee('76%')
            ->assertSee('Penjelasan classifier tetap tersedia tanpa rujukan.')
            ->assertDontSee('Sumber Contoh')
            ->assertDontSee('https://example.invalid');

        $this->assertDatabaseHas('detection_results', [
            'submission_id' => $submission->id,
            'label' => 'valid',
            'confidence_score' => '0.7600',
        ]);
    }

    public function test_meragukan_label_is_only_reworded_for_presentation(): void
    {
        [$user, $submission, $result] = $this->completedSubmission(
            label: 'meragukan',
            confidence: 0.85,
        );
        $displayLabel = 'Informasi belum terverifikasi oleh sumber terpercaya';

        $response = $this->actingAs($user)->get(route('hasil', $submission));

        $response->assertOk()
            ->assertSee($displayLabel)
            ->assertSee('Ini bukan bukti bahwa informasi benar atau palsu.');
        $this->assertStringContainsString('data-result-label data-tone="warning"', $response->getContent());

        $this->assertSame('meragukan', $result->fresh()->label);
        $this->assertSame('0.8500', $result->fresh()->confidence_score);
    }

    public function test_result_page_shows_the_release_date_of_the_version_that_produced_it(): void
    {
        ModelVersion::factory()->completed()->create([
            'version_name' => 'indobert-test-v1',
            'released_at' => '2026-08-21 00:00:00',
            'is_active' => false,
        ]);
        // The active model is a different, newer version with another date.
        ModelVersion::factory()->completed()->create([
            'version_name' => 'v9.9.9',
            'released_at' => '2026-12-31 00:00:00',
            'is_active' => true,
        ]);

        [$user, $submission] = $this->completedSubmission();

        $response = $this->actingAs($user)->get(route('hasil', $submission));

        $response->assertOk()
            ->assertSee('Versi model analisis')
            ->assertSee('indobert-test-v1')
            ->assertSee('21 Agustus 2026');

        // The footer may name the currently active version; the result block must not.
        $previous = libxml_use_internal_errors(true);
        try {
            $dom = new \DOMDocument;
            $dom->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        $xpath = new \DOMXPath($dom);
        $block = $xpath->query('//*[@data-model-release]')->item(0);

        $this->assertNotNull($block, 'the result page states the analysed model version');
        $this->assertStringContainsString('indobert-test-v1', $block->textContent);
        $this->assertStringContainsString('21 Agustus 2026', $block->textContent);
        $this->assertStringNotContainsString('v9.9.9', $block->textContent);
        $this->assertStringNotContainsString('31 Desember 2026', $block->textContent);
    }

    public function test_result_page_shows_only_the_version_when_its_release_date_is_unset(): void
    {
        ModelVersion::factory()->completed()->create([
            'version_name' => 'indobert-test-v1',
            'released_at' => null,
            'is_active' => true,
        ]);

        [$user, $submission] = $this->completedSubmission();

        $response = $this->actingAs($user)->get(route('hasil', $submission));

        $response->assertOk()
            ->assertSee('Versi model analisis')
            ->assertSee('indobert-test-v1')
            ->assertSee('Belum tersedia');
    }

    public function test_result_page_does_not_break_when_the_version_row_is_unknown(): void
    {
        [$user, $submission] = $this->completedSubmission();

        $this->actingAs($user)->get(route('hasil', $submission))
            ->assertOk()
            ->assertSee('indobert-test-v1')
            ->assertSee('Belum tersedia');
    }

    public function test_result_page_shows_an_automatic_category_badge_when_present(): void
    {
        [$user, $submission, $result] = $this->completedSubmission();
        $result->forceFill(['category' => 'kesehatan', 'category_score' => 0.81, 'category_version' => '1'])->save();

        $response = $this->actingAs($user)->get(route('hasil', $submission));

        $response->assertOk()
            ->assertSee('Kategori: Kesehatan')
            ->assertSee('perkiraan otomatis');

        $previous = libxml_use_internal_errors(true);
        try {
            $dom = new \DOMDocument;
            $dom->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        $badge = (new \DOMXPath($dom))->query('//*[@data-result-category]')->item(0);

        $this->assertNotNull($badge, 'the category badge is marked for tests and styles');
        $this->assertStringContainsString('Kesehatan', $badge->textContent);
        $this->assertStringContainsString('perkiraan otomatis', $badge->textContent);
        // The category is an estimate, never a second prediction label.
        $this->assertStringNotContainsString('Prediksi model:', $badge->textContent);
    }

    public function test_result_page_hides_the_category_badge_when_it_is_unset(): void
    {
        [$user, $submission] = $this->completedSubmission();

        $response = $this->actingAs($user)->get(route('hasil', $submission))->assertOk();

        $this->assertStringNotContainsString('Kategori:', $response->getContent());
        $this->assertStringNotContainsString('data-result-category', $response->getContent());
    }

    public function test_untrusted_source_url_is_never_rendered_as_a_link(): void
    {
        [$user, $submission] = $this->completedSubmission();
        $this->evidence($submission, [
            'source_url' => 'javascript:alert(1)',
            'rank' => 1,
        ]);

        $response = $this->actingAs($user)->get(route('hasil', $submission));

        $response->assertOk()
            ->assertSee('Tautan sumber tidak tersedia.')
            ->assertDontSee('javascript:alert(1)', false);
    }

    public function test_result_and_history_pages_only_render_evidence_for_the_authorized_submission(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $otherUser = User::factory()->create();
        [, $ownedSubmission] = $this->completedSubmission(user: $owner);
        [, $otherSubmission] = $this->completedSubmission(user: $otherUser);
        $this->evidence($ownedSubmission, ['title' => 'Rujukan milik submission ini']);
        $this->evidence($otherSubmission, ['title' => 'Rujukan rahasia submission lain']);

        $this->actingAs($owner)
            ->get(route('hasil', $ownedSubmission))
            ->assertOk()
            ->assertSee('Rujukan milik submission ini')
            ->assertDontSee('Rujukan rahasia submission lain');

        $this->get(route('riwayat.show', $ownedSubmission))
            ->assertOk()
            ->assertSee('Rujukan milik submission ini')
            ->assertDontSee('Rujukan rahasia submission lain');

        $forbidden = $this->actingAs($otherUser)->get(route('hasil', $ownedSubmission));
        $forbidden->assertForbidden();
        $this->assertStringNotContainsString('Rujukan milik submission ini', $forbidden->getContent());
    }

    /** @return array{User, Submission, DetectionResult} */
    private function completedSubmission(
        string $label = 'valid',
        float $confidence = 0.82,
        string $explanation = 'Penjelasan netral untuk hasil pengujian.',
        ?User $user = null,
    ): array {
        $user ??= User::factory()->create();
        $submission = Submission::factory()->create([
            'user_id' => $user->id,
            'status' => 'completed',
            'processing_stage' => ProcessingStage::Done->value,
        ]);
        $result = DetectionResult::factory()->create([
            'submission_id' => $submission->id,
            'label' => $label,
            'confidence_score' => $confidence,
            'model_version' => 'indobert-test-v1',
            'explanation' => $explanation,
            'explanation_status' => 'ready',
        ]);

        return [$user, $submission, $result];
    }

    /** @param array<string, mixed> $overrides */
    private function evidence(Submission $submission, array $overrides = []): EvidenceReference
    {
        return EvidenceReference::create(array_merge([
            'submission_id' => $submission->id,
            'document_id' => 'doc-default',
            'title' => 'Judul rujukan bawaan',
            'source' => 'Sumber tepercaya',
            'source_url' => 'https://reference.example/default',
            'published_at' => '2026-09-01',
            'similarity_score' => 0.70,
            'rank' => 1,
            'snippet' => 'Kutipan dari rujukan tersimpan.',
            'knowledge_base_version' => 'knowledge-base-v1',
        ], $overrides));
    }
}
