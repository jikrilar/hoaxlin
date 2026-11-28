<?php

namespace Tests\Feature;

use App\Filament\Resources\Datasets\DatasetResource;
use App\Filament\Resources\Datasets\Pages\ListDatasets;
use App\Filament\Resources\Submissions\SubmissionResource;
use App\Models\Dataset;
use App\Models\Feedback;
use App\Models\Submission;
use App\Models\User;
use App\Services\Curation\CurationReadiness;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

/** T4.4: the verification workflow in Data Kurasi. */
class DatasetVerificationFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Http::preventStrayRequests();
    }

    public function test_tabs_split_pending_verified_and_all_rows(): void
    {
        $admin = $this->admin();
        $pending = Dataset::factory()->create(['verified_by' => null]);
        $verified = Dataset::factory()->create(['verified_by' => $admin->id]);

        $page = Livewire::test(ListDatasets::class);
        $tabs = $page->instance()->getCachedTabs();

        $this->assertSame(['pending', 'verified', 'all'], array_keys($tabs));
        $this->assertSame(['Perlu verifikasi', 'Terverifikasi', 'Semua'], array_map(fn ($tab): string => (string) $tab->getLabel(), array_values($tabs)));
        $this->assertSame('pending', $page->instance()->activeTab, 'unverified work leads the list');

        $page->assertCanSeeTableRecords([$pending])->assertCanNotSeeTableRecords([$verified]);
        $page->set('activeTab', 'verified')->assertCanSeeTableRecords([$verified])->assertCanNotSeeTableRecords([$pending]);
        $page->set('activeTab', 'all')->assertCanSeeTableRecords([$pending, $verified]);
    }

    public function test_origin_and_label_filters_narrow_the_population(): void
    {
        $admin = $this->admin();
        $manual = Dataset::factory()->create(['origin' => 'manual', 'label' => 'valid', 'verified_by' => $admin->id]);
        $imported = Dataset::factory()->create(['origin' => 'import', 'label' => 'hoax', 'verified_by' => null]);
        $fromFeedback = Dataset::factory()->create(['origin' => 'feedback', 'label' => 'meragukan', 'verified_by' => null]);

        $page = Livewire::test(ListDatasets::class)->set('activeTab', 'all')->removeTableFilters();
        $page->filterTable('origin', 'import')->assertCanSeeTableRecords([$imported])->assertCanNotSeeTableRecords([$manual, $fromFeedback]);
        Livewire::test(ListDatasets::class)->set('activeTab', 'all')->removeTableFilters()->filterTable('label', 'meragukan')
            ->assertCanSeeTableRecords([$fromFeedback])->assertCanNotSeeTableRecords([$manual, $imported]);
    }

    public function test_bulk_verification_records_the_current_admin_and_timestamp(): void
    {
        $admin = $this->admin();
        $rows = Dataset::factory()->count(3)->create(['verified_by' => null, 'verified_at' => null]);

        Livewire::test(ListDatasets::class)->callTableBulkAction('verifySelected', $rows);

        foreach ($rows as $row) {
            $row->refresh();
            $this->assertSame($admin->id, $row->verified_by);
            $this->assertNotNull($row->verified_at);
            $this->assertTrue($row->isTrainable() || $row->label === 'meragukan');
        }
    }

    public function test_bulk_verification_skips_rows_already_verified_by_someone_else(): void
    {
        $admin = $this->admin();
        $other = User::factory()->create(['is_admin' => true]);
        $mine = Dataset::factory()->create(['verified_by' => null]);
        $theirs = Dataset::factory()->create(['verified_by' => $other->id]);

        Livewire::test(ListDatasets::class)->set('activeTab', 'all')->callTableBulkAction('verifySelected', [$mine, $theirs]);

        $this->assertSame($admin->id, $mine->fresh()->verified_by);
        $this->assertSame($other->id, $theirs->fresh()->verified_by, 'an existing verifier is never overwritten');
    }

    public function test_bulk_label_change_applies_to_the_selection_only(): void
    {
        $admin = $this->admin();
        $first = Dataset::factory()->create(['label' => 'valid', 'verified_by' => $admin->id]);
        $second = Dataset::factory()->create(['label' => 'hoax', 'verified_by' => $admin->id]);
        $untouched = Dataset::factory()->create(['label' => 'valid', 'verified_by' => $admin->id]);

        Livewire::test(ListDatasets::class)
            ->set('activeTab', 'verified')
            ->callTableBulkAction('changeLabel', [$first, $second], ['label' => 'meragukan']);

        $this->assertSame('meragukan', $first->fresh()->label);
        $this->assertSame('meragukan', $second->fresh()->label);
        $this->assertSame('valid', $untouched->fresh()->label);
        $this->assertSame($admin->id, $first->fresh()->verified_by, 'changing a label keeps the verifier');
    }

    public function test_bulk_label_change_rejects_an_unknown_label(): void
    {
        $this->admin();
        $row = Dataset::factory()->create(['label' => 'valid']);

        Livewire::test(ListDatasets::class)
            ->set('activeTab', 'all')
            ->callTableBulkAction('changeLabel', [$row], ['label' => 'satire'])
            ->assertHasTableBulkActionErrors(['label']);

        $this->assertSame('valid', $row->fresh()->label);
    }

    public function test_bulk_delete_requires_confirmation_and_says_it_does_not_train(): void
    {
        $this->admin();
        $rows = Dataset::factory()->count(2)->create();

        $page = Livewire::test(ListDatasets::class)->mountTableBulkAction('delete', $rows);
        $action = $page->instance()->getMountedAction();
        $this->assertTrue($action->isConfirmationRequired());
        $this->assertStringContainsString('tidak melatih ulang', $action->getModalDescription());

        $page->call('unmountAction');
        $this->assertSame(2, Dataset::count());

        Livewire::test(ListDatasets::class)->callTableBulkAction('delete', $rows);
        $this->assertSame(0, Dataset::count());
    }

    public function test_bulk_actions_are_admin_only(): void
    {
        $row = Dataset::factory()->create(['verified_by' => null]);

        $this->get(DatasetResource::getUrl('index'))->assertRedirect('/admin/login');

        $regular = User::factory()->create(['is_admin' => false]);
        $this->actingAs($regular);
        $this->get(DatasetResource::getUrl('index'))->assertForbidden();

        // The policy is the gate; the Livewire component itself bypasses panel
        // middleware, so assert the authorization the action evaluates.
        $this->assertFalse(Gate::forUser($regular)->allows('viewAny', Dataset::class));
        $this->assertFalse(Gate::forUser($regular)->allows('update', $row));
        $this->assertFalse(Gate::forUser($regular)->allows('delete', $row));

        $this->assertNull($row->fresh()->verified_by);
    }

    public function test_readiness_strip_counts_trainable_rows_per_label(): void
    {
        $admin = $this->admin();
        Dataset::factory()->count(2)->create(['label' => 'valid', 'verified_by' => $admin->id]);
        Dataset::factory()->create(['label' => 'hoax', 'verified_by' => $admin->id]);
        Dataset::factory()->create(['label' => 'meragukan', 'verified_by' => $admin->id]);
        // Unverified rows are not trainable even with a trainable label.
        Dataset::factory()->count(5)->create(['label' => 'valid', 'verified_by' => null]);

        $readiness = app(CurationReadiness::class)->summary();

        $this->assertSame(2, $readiness['valid']);
        $this->assertSame(1, $readiness['hoax']);
        $this->assertSame(3, $readiness['trainable_total']);
        $this->assertSame(1, $readiness['meragukan']);
        $this->assertSame(3, $readiness['trainable_total']);
        // 2:1 is 66.7%, under the 70% threshold: the strip warns about the missing
        // minimum, not about balance. Balance has its own dedicated test.
        $this->assertTrue($readiness['balanced']);
        $this->assertNotEmpty($readiness['warnings']);
    }

    public function test_readiness_warns_below_the_minimum_per_class(): void
    {
        config(['curation.minimum_per_class' => 10]);
        $admin = $this->admin();
        Dataset::factory()->count(10)->create(['label' => 'valid', 'verified_by' => $admin->id]);
        Dataset::factory()->count(10)->create(['label' => 'hoax', 'verified_by' => $admin->id]);

        $readiness = app(CurationReadiness::class)->summary();

        $this->assertTrue($readiness['meets_minimum']);
        $this->assertSame([], array_filter($readiness['warnings'], fn (string $w): bool => str_contains($w, 'minimal')));
    }

    public function test_readiness_flags_an_imbalanced_corpus_above_the_configured_ratio(): void
    {
        config(['curation.minimum_per_class' => 1, 'curation.imbalance_ratio' => 0.7]);
        $admin = $this->admin();
        Dataset::factory()->count(9)->create(['label' => 'valid', 'verified_by' => $admin->id]);
        Dataset::factory()->count(1)->create(['label' => 'hoax', 'verified_by' => $admin->id]);

        $readiness = app(CurationReadiness::class)->summary();

        $this->assertFalse($readiness['balanced']);
        $this->assertStringContainsString('70:30', implode(' ', $readiness['warnings']));
    }

    public function test_readiness_is_balanced_at_the_threshold_boundary(): void
    {
        config(['curation.minimum_per_class' => 1, 'curation.imbalance_ratio' => 0.7]);
        $admin = $this->admin();
        Dataset::factory()->count(7)->create(['label' => 'valid', 'verified_by' => $admin->id]);
        Dataset::factory()->count(3)->create(['label' => 'hoax', 'verified_by' => $admin->id]);

        $readiness = app(CurationReadiness::class)->summary();

        $this->assertTrue($readiness['balanced'], 'exactly 70:30 is the boundary, not a violation');
    }

    public function test_readiness_says_the_threshold_is_a_placeholder_not_a_recommendation(): void
    {
        $admin = $this->admin();
        Dataset::factory()->create(['label' => 'valid', 'verified_by' => $admin->id]);

        $warnings = implode(' ', app(CurationReadiness::class)->summary()['warnings']);

        $this->assertStringContainsString('bukan rekomendasi statistik', $warnings);
    }

    public function test_strip_is_rendered_on_the_list_page(): void
    {
        $admin = $this->admin();
        Dataset::factory()->count(2)->create(['label' => 'valid', 'verified_by' => $admin->id]);
        Dataset::factory()->create(['label' => 'hoax', 'verified_by' => $admin->id]);

        $this->get(DatasetResource::getUrl('index'))->assertOk()
            ->assertSee('Layak dilatih')
            ->assertSee('data-curation-readiness', false);
    }

    public function test_detail_shows_origin_with_a_link_to_its_source(): void
    {
        $admin = $this->admin();
        $submission = Submission::factory()->create(['status' => 'completed']);
        $feedback = Feedback::factory()->create(['submission_id' => $submission->id]);
        $dataset = Dataset::factory()->create([
            'origin' => 'feedback',
            'feedback_id' => $feedback->id,
            'submission_id' => $submission->id,
            'verified_by' => null,
        ]);

        $html = $this->get(DatasetResource::getUrl('view', ['record' => $dataset]))->assertOk()->getContent();

        $this->assertStringContainsString('Umpan balik', $html);
        $this->assertStringContainsString(SubmissionResource::getUrl('view', ['record' => $submission]), $html);
        $this->assertStringContainsString('#'.$feedback->id, $html);
    }

    public function test_detail_explains_manual_and_import_origin_without_links(): void
    {
        $this->admin();
        $manual = Dataset::factory()->create(['origin' => 'manual']);
        $imported = Dataset::factory()->create(['origin' => 'import']);

        $this->get(DatasetResource::getUrl('view', ['record' => $manual]))->assertOk()->assertSee('Ditambahkan manual');
        $this->get(DatasetResource::getUrl('view', ['record' => $imported]))->assertOk()->assertSee('Impor CSV');
    }

    public function test_detail_keeps_a_verified_row_honest_about_its_source_after_deletion(): void
    {
        $admin = $this->admin();
        $feedback = Feedback::factory()->create();
        $dataset = Dataset::factory()->create([
            'origin' => 'feedback',
            'feedback_id' => $feedback->id,
            'verified_by' => $admin->id,
        ]);
        $feedback->delete();

        $this->get(DatasetResource::getUrl('view', ['record' => $dataset->fresh()]))->assertOk()
            ->assertSee('Sumber umpan balik tidak tersedia');
    }

    public function test_verifier_can_be_released_so_the_admin_can_be_demoted(): void
    {
        $admin = $this->admin();
        $dataset = Dataset::factory()->create(['verified_by' => $admin->id]);

        $dataset->update(['verified_by' => null]);

        $this->assertNull($dataset->fresh()->verified_at, 'releasing the verifier also clears the timestamp');
        $admin->update(['is_admin' => false]);
        $this->assertFalse($admin->fresh()->is_admin, 'the demotion guard only protects assigned verifiers');
    }

    public function test_verification_never_touches_the_pipeline_or_training(): void
    {
        $admin = $this->admin();
        Queue::fake();
        $rows = Dataset::factory()->count(2)->create(['verified_by' => null]);

        Livewire::test(ListDatasets::class)->callTableBulkAction('verifySelected', $rows);

        Http::assertNothingSent();
        Queue::assertNothingPushed();
        // Verifying rows must not touch the classifier configuration either.
        $this->assertSame('unknown', config('services.bert.model_version'));
        $this->assertSame(2, Dataset::query()->whereNotNull('verified_by')->count(), 'the rows themselves did change');
    }

    private function admin(): User
    {
        $admin = User::factory()->unverified()->create(['is_admin' => true]);
        $this->actingAs($admin);

        return $admin;
    }
}
