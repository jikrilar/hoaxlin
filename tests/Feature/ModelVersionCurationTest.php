<?php

namespace Tests\Feature;

use App\Filament\Resources\Datasets\DatasetResource;
use App\Filament\Resources\ModelVersions\ModelVersionResource;
use App\Filament\Resources\ModelVersions\Pages\CreateModelVersion;
use App\Jobs\StartBertTrainingJob;
use App\Models\Dataset;
use App\Models\ModelVersion;
use App\Models\User;
use App\Services\Bert\BertCsvValidator;
use App\Services\Bert\CuratedDatasetExporter;
use Filament\Facades\Filament;
use Filament\Infolists\Components\TextEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** T4.5: train a new version from verified Data Kurasi instead of an upload. */
class ModelVersionCurationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Http::preventStrayRequests();
        Storage::fake('datasets');
        config([
            'services.bert.max_train_csv_bytes' => 26214400,
            'curation.minimum_per_class' => 1,
            'curation.imbalance_ratio' => 0.7,
        ]);
    }

    public function test_exporter_writes_only_trainable_rows_as_a_valid_csv(): void
    {
        $admin = $this->admin();
        Dataset::factory()->create(['text' => 'Klaim valid yang sudah diverifikasi.', 'label' => 'valid', 'verified_by' => $admin->id]);
        Dataset::factory()->create(['text' => 'Klaim hoaks yang sudah diverifikasi.', 'label' => 'hoax', 'verified_by' => $admin->id]);
        // Excluded: unverified, abstention, and both at once.
        Dataset::factory()->create(['text' => 'Belum diverifikasi valid.', 'label' => 'valid', 'verified_by' => null]);
        Dataset::factory()->create(['text' => 'Sudah diverifikasi meragukan.', 'label' => 'meragukan', 'verified_by' => $admin->id]);

        $result = app(CuratedDatasetExporter::class)->export();

        $this->assertSame(2, $result['total_rows']);
        $this->assertSame(['hoax' => 1, 'valid' => 1], $result['label_counts']);
        $this->assertMatchesRegularExpression('/\A[0-9a-f]{64}\z/', $result['checksum']);
        $this->assertSame($result['checksum'], hash_file('sha256', Storage::disk('datasets')->path($result['path'])));
        $this->assertStringStartsWith('batches/curated-', $result['path']);
        $this->assertStringEndsWith('-'.substr($result['checksum'], 0, 8).'.csv', $result['path']);

        $csv = Storage::disk('datasets')->get($result['path']);
        $this->assertStringContainsString('Klaim valid yang sudah diverifikasi.', $csv);
        $this->assertStringContainsString('Klaim hoaks yang sudah diverifikasi.', $csv);
        $this->assertStringNotContainsString('Belum diverifikasi valid.', $csv);
        $this->assertStringNotContainsString('Sudah diverifikasi meragukan.', $csv);

        // The same validator the training path uses must accept it.
        $this->assertSame(
            ['total_rows' => 2, 'valid_rows' => 1, 'hoax_rows' => 1],
            app(BertCsvValidator::class)->validatePath(Storage::disk('datasets')->path($result['path'])),
        );
    }

    public function test_exporter_refuses_when_nothing_is_trainable(): void
    {
        $this->admin();
        Dataset::factory()->create(['label' => 'valid', 'verified_by' => null]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Belum ada data kurasi');

        app(CuratedDatasetExporter::class)->export();
    }

    public function test_exporter_snapshot_is_immutable_after_later_curation_changes(): void
    {
        $admin = $this->admin();
        $row = Dataset::factory()->create(['text' => 'Teks asli saat ekspor.', 'label' => 'valid', 'verified_by' => $admin->id]);

        $result = app(CuratedDatasetExporter::class)->export();
        $before = Storage::disk('datasets')->get($result['path']);

        $row->update(['text' => 'Teks yang diubah setelah ekspor.']);
        Dataset::factory()->create(['text' => 'Baris baru setelah ekspor.', 'label' => 'hoax', 'verified_by' => $admin->id]);

        $this->assertSame($before, Storage::disk('datasets')->get($result['path']), 'an exported file never changes');
        $this->assertStringNotContainsString('Baris baru setelah ekspor.', $before);
    }

    public function test_wizard_exports_from_curation_and_records_provenance(): void
    {
        $admin = $this->admin();
        Queue::fake();
        Dataset::factory()->count(2)->create(['label' => 'valid', 'verified_by' => $admin->id]);
        Dataset::factory()->create(['label' => 'hoax', 'verified_by' => $admin->id]);

        $page = Livewire::test(CreateModelVersion::class)
            ->fillForm(['version_name' => 'v1.7.0', 'dataset_source' => 'curated'])
            ->call('create')
            ->assertHasNoFormErrors();

        $version = ModelVersion::sole();
        $this->assertSame('curated', $version->dataset_source);
        $this->assertSame(3, $version->total_rows);
        $this->assertSame(['hoax' => 1, 'valid' => 2], $version->label_counts);
        $this->assertMatchesRegularExpression('/\A[0-9a-f]{64}\z/', (string) $version->dataset_checksum);
        $this->assertStringStartsWith('batches/curated-', (string) $version->dataset_path);
        Storage::disk('datasets')->assertExists((string) $version->dataset_path);

        Queue::assertPushedOn('default', StartBertTrainingJob::class);
        Http::assertNothingSent();

        $this->get(ModelVersionResource::getUrl('view', ['record' => $version]))->assertOk()
            ->assertSee('Data Kurasi')
            ->assertSee('2 valid')
            ->assertSee('1 hoaks')
            ->assertSee(substr((string) $version->dataset_checksum, 0, 12));
    }

    public function test_curated_path_is_blocked_when_no_row_is_trainable(): void
    {
        $this->admin();
        Queue::fake();
        Dataset::factory()->create(['label' => 'valid', 'verified_by' => null]);

        Livewire::test(CreateModelVersion::class)
            ->fillForm(['version_name' => 'v1.7.1', 'dataset_source' => 'curated'])
            ->call('create')
            ->assertHasFormErrors(['dataset_source']);

        $this->assertSame(0, ModelVersion::count());
        $this->assertSame([], Storage::disk('datasets')->allFiles('batches'));
        Queue::assertNothingPushed();
    }

    public function test_imbalance_requires_an_explicit_confirmation(): void
    {
        $admin = $this->admin();
        Queue::fake();
        Dataset::factory()->count(9)->create(['label' => 'valid', 'verified_by' => $admin->id]);
        Dataset::factory()->create(['label' => 'hoax', 'verified_by' => $admin->id]);

        Livewire::test(CreateModelVersion::class)
            ->fillForm(['version_name' => 'v1.7.2', 'dataset_source' => 'curated'])
            ->call('create')
            ->assertHasFormErrors(['confirm_imbalance']);

        $this->assertSame(0, ModelVersion::count());
        $this->assertSame([], Storage::disk('datasets')->allFiles('batches'));
        Queue::assertNothingPushed();
    }

    public function test_imbalance_proceeds_once_confirmed(): void
    {
        $admin = $this->admin();
        Queue::fake();
        Dataset::factory()->count(9)->create(['label' => 'valid', 'verified_by' => $admin->id]);
        Dataset::factory()->create(['label' => 'hoax', 'verified_by' => $admin->id]);

        Livewire::test(CreateModelVersion::class)
            ->fillForm([
                'version_name' => 'v1.7.3',
                'dataset_source' => 'curated',
                'confirm_imbalance' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(1, ModelVersion::count());
        Queue::assertPushedOn('default', StartBertTrainingJob::class);
    }

    public function test_below_minimum_also_requires_confirmation(): void
    {
        $admin = $this->admin();
        Queue::fake();
        config(['curation.minimum_per_class' => 5]);
        Dataset::factory()->count(2)->create(['label' => 'valid', 'verified_by' => $admin->id]);
        Dataset::factory()->count(2)->create(['label' => 'hoax', 'verified_by' => $admin->id]);

        Livewire::test(CreateModelVersion::class)
            ->fillForm(['version_name' => 'v1.7.4', 'dataset_source' => 'curated'])
            ->call('create')
            ->assertHasFormErrors(['confirm_imbalance']);

        Livewire::test(CreateModelVersion::class)
            ->fillForm(['version_name' => 'v1.7.5', 'dataset_source' => 'curated', 'confirm_imbalance' => true])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(1, ModelVersion::count());
    }

    public function test_upload_path_still_works_and_records_its_own_provenance(): void
    {
        $this->admin();
        Queue::fake();

        $file = UploadedFile::fake()->createWithContent(
            'batch.csv',
            "text,label\nInformasi resmi instansi terkait,valid\nKabar bohong berantai,hoax\n",
        );

        Livewire::test(CreateModelVersion::class)
            ->fillForm(['version_name' => 'v1.8.0', 'dataset_source' => 'upload', 'dataset_path' => $file])
            ->call('create')
            ->assertHasNoFormErrors();

        $version = ModelVersion::sole();
        $this->assertSame('upload', $version->dataset_source);
        $this->assertSame(2, $version->total_rows);
        $this->assertSame(['hoax' => 1, 'valid' => 1], $version->label_counts);
        $this->assertSame(
            hash_file('sha256', Storage::disk('datasets')->path((string) $version->dataset_path)),
            $version->dataset_checksum,
        );
        Queue::assertPushedOn('default', StartBertTrainingJob::class);
        Http::assertNothingSent();
    }

    public function test_upload_path_still_rejects_meragukan_and_keeps_its_error(): void
    {
        $this->admin();
        Queue::fake();

        $file = UploadedFile::fake()->createWithContent('batch.csv', "text,label\nKlaim belum pasti,meragukan\n");

        Livewire::test(CreateModelVersion::class)
            ->fillForm(['version_name' => 'v1.8.1', 'dataset_source' => 'upload', 'dataset_path' => $file])
            ->call('create')
            ->assertHasFormErrors(['dataset_path']);

        $this->assertSame(0, ModelVersion::count());
        Queue::assertNothingPushed();
    }

    public function test_wizard_explains_the_external_challenge_boundary(): void
    {
        $this->admin();

        // Only the current wizard step is rendered, so assert on the schema rather
        // than on the initial page HTML.
        $page = Livewire::test(CreateModelVersion::class)->fillForm(['dataset_source' => 'curated']);
        $schema = $page->instance()->form;
        $notice = $schema->getComponent(
            fn ($component): bool => $component instanceof TextEntry
                && str_contains((string) $component->getState(), 'external challenge'),
        );

        $this->assertNotNull($notice, 'the wizard must warn about the frozen external challenge');
        $this->assertStringContainsString('tidak boleh', (string) $notice->getState());
    }

    public function test_curation_pages_warn_about_the_external_challenge(): void
    {
        $this->admin();

        $this->get(DatasetResource::getUrl('index'))->assertOk()
            ->assertSee('external challenge');
    }

    public function test_exporter_never_calls_the_training_service(): void
    {
        $admin = $this->admin();
        Dataset::factory()->create(['label' => 'valid', 'verified_by' => $admin->id]);

        app(CuratedDatasetExporter::class)->export();

        Http::assertNothingSent();
    }

    private function admin(): User
    {
        $admin = User::factory()->unverified()->create(['is_admin' => true]);
        $this->actingAs($admin);

        return $admin;
    }
}
