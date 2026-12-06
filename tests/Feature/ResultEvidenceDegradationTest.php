<?php

namespace Tests\Feature;

use App\Enums\EventOutcome;
use App\Enums\ProcessingStage;
use App\Models\DetectionResult;
use App\Models\Submission;
use App\Models\SubmissionProcessingEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResultEvidenceDegradationTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_relevant_reference_says_so_without_claiming_the_service_failed(): void
    {
        [$user, $submission] = $this->completedSubmission();

        $response = $this->actingAs($user)->get(route('hasil', $submission));

        $response->assertOk()
            ->assertSee('Tidak ditemukan referensi yang cukup relevan pada basis pengetahuan saat ini.')
            ->assertDontSee('Layanan referensi sedang tidak tersedia')
            ->assertDontSee('tidak ada bukti di seluruh internet');
    }

    public function test_unavailable_reference_service_uses_a_distinct_message(): void
    {
        [$user, $submission] = $this->completedSubmission();
        SubmissionProcessingEvent::create([
            'submission_id' => $submission->id,
            'stage' => ProcessingStage::Retrieving->value,
            'outcome' => EventOutcome::Degraded->value,
            'service' => 'rag',
            'attempt' => 1,
            'duration_ms' => 12,
            'error_code' => 'DEPENDENCY_UNAVAILABLE',
            'metadata' => ['error_reference' => 'ref-test'],
        ]);

        $response = $this->actingAs($user)->get(route('hasil', $submission));

        $response->assertOk()
            ->assertSee('Layanan referensi sedang tidak tersedia')
            ->assertDontSee('Tidak ditemukan referensi yang cukup relevan pada basis pengetahuan saat ini.');
    }

    public function test_degraded_event_for_another_stage_does_not_change_the_evidence_message(): void
    {
        [$user, $submission] = $this->completedSubmission();
        SubmissionProcessingEvent::create([
            'submission_id' => $submission->id,
            'stage' => ProcessingStage::Classifying->value,
            'outcome' => EventOutcome::Degraded->value,
            'service' => 'openai',
            'attempt' => 1,
            'duration_ms' => 5,
            'error_code' => 'DEPENDENCY_UNAVAILABLE',
            'metadata' => [],
        ]);

        $response = $this->actingAs($user)->get(route('hasil', $submission));

        $response->assertOk()
            ->assertSee('Tidak ditemukan referensi yang cukup relevan pada basis pengetahuan saat ini.')
            ->assertDontSee('Layanan referensi sedang tidak tersedia');
    }

    public function test_the_scope_sentence_appears_once(): void
    {
        [$user, $submission] = $this->completedSubmission();

        $response = $this->actingAs($user)->get(route('hasil', $submission));

        $body = $response->getContent();
        $this->assertSame(1, substr_count($body, 'seluruh internet'));
    }

    public function test_evidence_similarity_has_no_high_medium_low_band(): void
    {
        [$user, $submission] = $this->completedSubmission();
        $submission->evidenceReferences()->create([
            'document_id' => 'doc-001',
            'title' => 'Rujukan uji',
            'source' => 'Sumber uji',
            'source_url' => 'https://reference.example/doc-001',
            'published_at' => null,
            'similarity_score' => 0.93,
            'rank' => 1,
            'snippet' => 'Kutipan uji.',
        ]);

        $response = $this->actingAs($user)->get(route('hasil', $submission));

        $response->assertOk()->assertSee('Kemiripan dengan teks Anda');
        $body = $response->getContent();
        foreach (['kemiripan tinggi', 'kemiripan sedang', 'kemiripan rendah'] as $band) {
            $this->assertStringNotContainsStringIgnoringCase($band, $body);
        }
    }

    private function completedSubmission(): array
    {
        $user = User::factory()->create();
        $submission = Submission::factory()->create([
            'user_id' => $user->id,
            'status' => 'completed',
            'processing_stage' => ProcessingStage::Done->value,
        ]);
        $result = DetectionResult::factory()->create([
            'submission_id' => $submission->id,
            'label' => 'valid',
            'confidence_score' => 0.8,
            'model_version' => 'indobert-test-v1',
            'explanation' => 'Penjelasan uji.',
            'explanation_status' => 'ready',
        ]);

        return [$user, $submission, $result];
    }
}
