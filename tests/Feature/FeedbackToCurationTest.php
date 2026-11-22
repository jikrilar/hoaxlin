<?php

namespace Tests\Feature;

use App\Filament\Resources\Feedback\Pages\ListFeedback;
use App\Filament\Resources\Feedback\Pages\ViewFeedback;
use App\Models\AdminLog;
use App\Models\Dataset;
use App\Models\DetectionResult;
use App\Models\Feedback;
use App\Models\Submission;
use App\Models\User;
use App\Services\Admin\FeedbackCuration;
use Filament\Facades\Filament;
use Filament\Schemas\Components\Text;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/** T4.3: promoting one piece of feedback into Data Kurasi, by explicit admin action. */
class FeedbackToCurationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Http::preventStrayRequests();
    }

    public function test_source_text_is_the_classifier_input_not_the_raw_input(): void
    {
        $this->admin();
        $submission = Submission::factory()->create([
            'raw_input' => 'Teks mentah yang tidak dibaca model.',
            'extracted_text' => 'Teks hasil ekstraksi.',
            'translated_text' => 'Teks terjemahan yang benar-benar dibaca classifier.',
            'status' => 'completed',
        ]);
        $feedback = Feedback::factory()->create(['submission_id' => $submission->id]);

        $this->assertSame(
            $submission->analysis_text,
            app(FeedbackCuration::class)->sourceText($feedback),
            'the modal must prefill exactly what the classifier read',
        );
        $this->assertSame('Teks terjemahan yang benar-benar dibaca classifier.', app(FeedbackCuration::class)->sourceText($feedback));
    }

    public function test_source_text_falls_back_to_extracted_text_without_a_translation(): void
    {
        $this->admin();
        $submission = Submission::factory()->create([
            'raw_input' => 'Teks mentah.',
            'extracted_text' => 'Teks ekstraksi.',
            'translated_text' => null,
            'status' => 'completed',
        ]);

        $this->assertSame('Teks ekstraksi.', app(FeedbackCuration::class)->sourceText(
            Feedback::factory()->create(['submission_id' => $submission->id]),
        ));
    }

    public function test_source_text_is_truncated_exactly_like_the_classifier_input(): void
    {
        $this->admin();
        config(['services.bert.max_text_length' => 50]);
        $long = str_repeat('é', 80);
        $submission = Submission::factory()->create([
            'extracted_text' => $long,
            'translated_text' => null,
            'status' => 'completed',
        ]);

        $text = app(FeedbackCuration::class)->sourceText(
            Feedback::factory()->create(['submission_id' => $submission->id]),
        );

        $this->assertSame(50, mb_strlen($text), 'the same boundary the job applies');
    }

    public function test_action_persists_an_unverified_feedback_origin_row(): void
    {
        $admin = $this->admin();
        $submission = $this->completedSubmission();
        $feedback = Feedback::factory()->create(['submission_id' => $submission->id]);

        Livewire::test(ListFeedback::class)
            ->callTableAction('addToCuration', $feedback, [
                'text' => 'Teks yang sudah diedit admin.',
                'label' => 'hoax',
            ])
            ->assertHasNoTableActionErrors();

        $dataset = Dataset::sole();
        $this->assertSame('Teks yang sudah diedit admin.', $dataset->text);
        $this->assertSame('hoax', $dataset->label);
        $this->assertSame('feedback', $dataset->origin);
        $this->assertSame($feedback->id, $dataset->feedback_id);
        $this->assertSame($submission->id, $dataset->submission_id);
        $this->assertNull($dataset->verified_by, 'curated feedback still needs verification');
        $this->assertNull($dataset->verified_at);
        $this->assertSame('Umpan balik pengguna #'.$feedback->id, $dataset->source);
        $this->assertSame($admin->id, $feedback->fresh()->reviewed_by, 'promoting feedback also records the review');
    }

    public function test_source_contains_only_the_feedback_id_never_the_user_identity(): void
    {
        $this->admin();
        $user = User::factory()->create(['name' => 'Nama Pengguna Rahasia', 'email' => 'rahasia@example.test']);
        $submission = $this->completedSubmission();
        $feedback = Feedback::factory()->create(['submission_id' => $submission->id, 'user_id' => $user->id]);

        Livewire::test(ListFeedback::class)->callTableAction('addToCuration', $feedback, [
            'text' => 'Teks kurasi tanpa identitas.',
            'label' => 'valid',
        ])->assertHasNoTableActionErrors();

        $source = Dataset::sole()->source;
        $this->assertSame('Umpan balik pengguna #'.$feedback->id, $source);
        $this->assertStringNotContainsString('Nama Pengguna Rahasia', $source);
        $this->assertStringNotContainsString('rahasia@example.test', $source);
    }

    public function test_label_has_no_automatic_default_from_the_prediction_or_the_assessment(): void
    {
        $this->admin();
        $submission = $this->completedSubmission(['label' => 'hoax']);
        $feedback = Feedback::factory()->create(['submission_id' => $submission->id, 'is_correct' => true]);

        Livewire::test(ListFeedback::class)
            ->mountTableAction('addToCuration', $feedback)
            ->assertActionDataSet(fn (array $data): bool => ($data['label'] ?? null) === null)
            ->callMountedAction()
            ->assertHasTableActionErrors(['label' => 'required']);

        $this->assertSame(0, Dataset::count());
    }

    public function test_the_modal_shows_a_neutral_suggestion_and_a_privacy_warning(): void
    {
        $this->admin();
        $submission = $this->completedSubmission(['label' => 'meragukan']);
        $feedback = Feedback::factory()->create(['submission_id' => $submission->id, 'is_correct' => false]);

        $page = Livewire::test(ListFeedback::class)->mountTableAction('addToCuration', $feedback);
        $schema = $page->instance()->{$page->instance()->getMountedActionSchemaName()};
        // The modal body lives in Livewire's modal component, so assert on the
        // resolved schema instead of the page HTML.
        $suggestion = $schema->getComponent(fn ($component): bool => $component instanceof Text);
        $this->assertStringContainsString('Prediksi model: Meragukan', (string) $suggestion->getContent());
        $this->assertStringContainsString('penilaian pengguna: tidak sesuai', (string) $suggestion->getContent());

        $action = $page->instance()->getMountedAction();
        $this->assertStringContainsString('Hapus data pribadi', (string) $action->getModalDescription());
    }

    public function test_action_is_only_offered_for_feedback_on_completed_submissions(): void
    {
        $this->admin();
        $completed = Feedback::factory()->create(['submission_id' => $this->completedSubmission()->id]);
        $processing = Feedback::factory()->create([
            'submission_id' => Submission::factory()->create(['status' => 'processing'])->id,
        ]);
        $failed = Feedback::factory()->create([
            'submission_id' => Submission::factory()->create(['status' => 'failed'])->id,
        ]);

        Livewire::test(ListFeedback::class)
            ->assertTableActionVisible('addToCuration', $completed)
            ->assertTableActionHidden('addToCuration', $processing)
            ->assertTableActionHidden('addToCuration', $failed);
    }

    public function test_action_is_admin_only(): void
    {
        $feedback = Feedback::factory()->create(['submission_id' => $this->completedSubmission()->id]);

        $this->get('/admin/feedback')->assertRedirect('/admin/login');

        $regular = User::factory()->create(['is_admin' => false]);
        $this->actingAs($regular);
        $this->get('/admin/feedback')->assertForbidden();

        // A Livewire component mounts without the panel middleware, so the action
        // itself must refuse: authorize() is what protects the write path.
        $action = Livewire::test(ListFeedback::class)->instance()->getTable()->getAction('addToCuration');
        $this->assertFalse($action->isAuthorized());
        $this->assertFalse($action->isVisible());

        $this->assertSame(0, Dataset::count());
        $this->assertNull($feedback->fresh()->reviewed_at);
    }

    public function test_the_duplicate_hash_is_rejected_and_the_existing_row_is_kept(): void
    {
        $admin = $this->admin();
        $existing = Dataset::factory()->create([
            'text' => 'Teks yang sudah ada di kurasi.',
            'label' => 'valid',
            'verified_by' => $admin->id,
        ]);
        $submission = $this->completedSubmission();
        $feedback = Feedback::factory()->create(['submission_id' => $submission->id]);

        Livewire::test(ListFeedback::class)
            ->callTableAction('addToCuration', $feedback, [
                'text' => '  TEKS   yang sudah ada di kurasi. ',
                'label' => 'hoax',
            ])
            ->assertHasTableActionErrors(['text']);

        $this->assertSame(1, Dataset::count());
        $this->assertSame('valid', $existing->fresh()->label, 'the verified row is never overwritten');
        $this->assertSame($admin->id, $existing->fresh()->verified_by);
    }

    public function test_the_same_feedback_cannot_be_added_twice(): void
    {
        $this->admin();
        $submission = $this->completedSubmission();
        $feedback = Feedback::factory()->create(['submission_id' => $submission->id]);

        Livewire::test(ListFeedback::class)->callTableAction('addToCuration', $feedback, [
            'text' => 'Teks pertama dari umpan balik ini.',
            'label' => 'valid',
        ])->assertHasNoTableActionErrors();

        // The first promotion also marked the feedback reviewed, so it is no
        // longer on the default "Perlu ditinjau" tab: the detail page is stable.
        Livewire::test(ViewFeedback::class, ['record' => $feedback->getRouteKey()])
            ->assertActionHidden('addToCuration');

        // A hidden action is not the guard — the service is. Calling it directly
        // must refuse even though the UI no longer offers it.
        try {
            app(FeedbackCuration::class)->promote($feedback->fresh(), 'Teks kedua yang berbeda sama sekali.', 'hoax');
            $this->fail('A second promotion of the same feedback must be refused.');
        } catch (\InvalidArgumentException $exception) {
            $this->assertStringContainsString('sudah ditambahkan', $exception->getMessage());
        }

        $this->assertSame(1, Dataset::count());
        $this->assertSame($feedback->id, Dataset::sole()->feedback_id);
    }

    public function test_an_already_curated_feedback_hides_the_action(): void
    {
        $this->admin();
        $feedback = Feedback::factory()->create(['submission_id' => $this->completedSubmission()->id]);

        Livewire::test(ListFeedback::class)
            ->callTableAction('addToCuration', $feedback, ['text' => 'Teks kurasi pertama.', 'label' => 'valid'])
            ->assertHasNoTableActionErrors();

        // Promotion also marks the feedback reviewed, so it leaves the default
        // "Perlu ditinjau" tab; the detail page is the stable place to assert.
        Livewire::test(ViewFeedback::class, ['record' => $feedback->getRouteKey()])
            ->assertActionHidden('addToCuration');
    }

    public function test_promoting_feedback_writes_an_allowlisted_audit_row_without_text(): void
    {
        $admin = $this->admin();
        $submission = $this->completedSubmission();
        $feedback = Feedback::factory()->create(['submission_id' => $submission->id, 'comment' => 'PRIVATE_FEEDBACK_COMMENT']);

        Livewire::test(ListFeedback::class)->callTableAction('addToCuration', $feedback, [
            'text' => 'Teks kurasi yang sangat rahasia.',
            'label' => 'hoax',
        ])->assertHasNoTableActionErrors();

        $log = AdminLog::query()->withAction(FeedbackCuration::AUDIT_ACTION)->sole();
        $this->assertSame($admin->id, $log->admin_id);
        $this->assertSame('datasets', $log->target_table);
        $this->assertSame(Dataset::sole()->id, $log->target_id);
        $this->assertSame($feedback->id, $log->metadata['feedback_id']);

        $encoded = json_encode($log->metadata, JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('sangat rahasia', $encoded);
        $this->assertStringNotContainsString('PRIVATE_FEEDBACK_COMMENT', $encoded);
        $this->assertArrayNotHasKey('text', $log->metadata);
    }

    public function test_detail_page_offers_the_same_action(): void
    {
        $this->admin();
        $feedback = Feedback::factory()->create(['submission_id' => $this->completedSubmission()->id]);

        Livewire::test(ViewFeedback::class, ['record' => $feedback->getRouteKey()])
            ->assertActionVisible('addToCuration')
            ->callAction('addToCuration', ['text' => 'Teks kurasi dari halaman detail.', 'label' => 'valid'])
            ->assertHasNoActionErrors();

        $this->assertSame(1, Dataset::count());
    }

    public function test_edited_text_is_stored_verbatim_not_the_original(): void
    {
        $this->admin();
        $submission = $this->completedSubmission();
        $feedback = Feedback::factory()->create(['submission_id' => $submission->id]);
        $edited = 'Teks setelah data pribadi dihapus: [nama] dan [nomor].';

        Livewire::test(ListFeedback::class)->callTableAction('addToCuration', $feedback, [
            'text' => $edited,
            'label' => 'valid',
        ])->assertHasNoTableActionErrors();

        $this->assertSame($edited, Dataset::sole()->text);
        $this->assertNotSame($submission->analysis_text, Dataset::sole()->text);
    }

    public function test_empty_or_too_short_text_is_rejected(): void
    {
        $this->admin();
        $feedback = Feedback::factory()->create(['submission_id' => $this->completedSubmission()->id]);

        Livewire::test(ListFeedback::class)
            ->callTableAction('addToCuration', $feedback, ['text' => '', 'label' => 'valid'])
            ->assertHasTableActionErrors(['text']);

        Livewire::test(ListFeedback::class)
            ->callTableAction('addToCuration', $feedback, ['text' => 'pendek', 'label' => 'valid'])
            ->assertHasTableActionErrors(['text']);

        $this->assertSame(0, Dataset::count());
    }

    public function test_meragukan_is_stored_but_is_not_trainable(): void
    {
        $this->admin();
        $feedback = Feedback::factory()->create(['submission_id' => $this->completedSubmission()->id]);

        Livewire::test(ListFeedback::class)->callTableAction('addToCuration', $feedback, [
            'text' => 'Klaim yang masih belum jelas kebenarannya.',
            'label' => 'meragukan',
        ])->assertHasNoTableActionErrors();

        $dataset = Dataset::sole();
        $this->assertSame('meragukan', $dataset->label);
        $this->assertFalse($dataset->isTrainable());
        $this->assertSame(0, Dataset::query()->trainable()->count());
    }

    public function test_nothing_is_copied_automatically(): void
    {
        $this->admin();

        // Creating feedback and a detection result is not a curation event.
        $submission = $this->completedSubmission();
        Feedback::factory()->count(3)->create(['submission_id' => $submission->id]);

        $this->assertSame(0, Dataset::count(), 'no observer may promote feedback without an admin action');
        $this->assertSame(0, AdminLog::query()->withAction(FeedbackCuration::AUDIT_ACTION)->count());
    }

    public function test_promoting_does_not_touch_the_pipeline_or_the_classifier(): void
    {
        $this->admin();
        $feedback = Feedback::factory()->create(['submission_id' => $this->completedSubmission()->id]);
        $before = [
            'datasets' => Dataset::count(),
            'detection' => DetectionResult::query()->count(),
            'events' => DB::table('submission_processing_events')->count(),
        ];

        Livewire::test(ListFeedback::class)->callTableAction('addToCuration', $feedback, [
            'text' => 'Teks kurasi tanpa menyentuh pipeline.',
            'label' => 'valid',
        ])->assertHasNoTableActionErrors();

        $this->assertSame($before['detection'], DetectionResult::query()->count());
        $this->assertSame($before['events'], DB::table('submission_processing_events')->count());
        Http::assertNothingSent();
    }

    /**
     * @param  array<string, mixed>  $resultAttributes
     */
    private function completedSubmission(array $resultAttributes = []): Submission
    {
        $submission = Submission::factory()->create([
            'extracted_text' => 'Teks pemeriksaan yang dibaca classifier.',
            'status' => 'completed',
            'processing_completed_at' => now(),
        ]);

        DetectionResult::factory()->create([
            'submission_id' => $submission->id,
            'label' => 'valid',
            ...$resultAttributes,
        ]);

        return $submission;
    }

    private function admin(): User
    {
        $admin = User::factory()->unverified()->create(['is_admin' => true]);
        $this->actingAs($admin);

        return $admin;
    }
}
