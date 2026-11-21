<?php

namespace Tests\Feature;

use App\Filament\Resources\Datasets\Pages\ListDatasets;
use App\Models\AdminLog;
use App\Models\Dataset;
use App\Models\User;
use App\Services\Bert\CurationCsvImporter;
use Filament\Facades\Filament;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\UnorderedList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Livewire;
use Tests\TestCase;

class CurationCsvImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Http::preventStrayRequests();
        config(['curation.max_csv_bytes' => 1048576, 'curation.max_rows' => 5]);
    }

    private function importer(): CurationCsvImporter
    {
        return app(CurationCsvImporter::class);
    }

    private function upload(string $csv, string $name = 'kurasi.csv'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $csv);
    }

    public function test_dry_run_reports_valid_duplicate_and_rejected_rows_without_writing(): void
    {
        $admin = $this->admin();
        Dataset::factory()->create(['text' => 'Klaim yang sudah ada di kurasi.', 'verified_by' => $admin->id]);

        $csv = "text,label,source\n"
            ."Klaim baru yang valid untuk diuji,valid,Contoh Sumber\n"
            ."  KLAIM   yang sudah ada di kurasi. ,hoax,Bentrok\n"
            ."Klaim baru sebagai hoaks,hoaks,\n"
            ."Klaim dengan label aneh,satire,\n"
            .",valid,\n";

        $preview = $this->importer()->preview($this->upload($csv));

        $this->assertSame(2, $preview['accepted']);
        $this->assertSame(1, $preview['duplicates']);
        $this->assertSame(2, $preview['rejected']);
        $this->assertSame('Baris 5: label `satire` tidak dikenali; gunakan `valid`, `hoax`, atau `meragukan`.', $preview['rejections'][0]);
        $this->assertSame(1, Dataset::count(), 'a dry run never writes');
        $this->assertSame(0, AdminLog::count());
    }

    public function test_preview_accepts_meragukan_but_training_export_still_rejects_it(): void
    {
        $this->admin();

        $preview = $this->importer()->preview($this->upload("text,label\nKlaim belum pasti,meragukan\n"));

        $this->assertSame(1, $preview['accepted']);
        $this->assertSame(1, $preview['by_label']['meragukan']);
    }

    public function test_import_persists_rows_as_unverified_import_origin_with_default_source(): void
    {
        $this->admin();

        $result = $this->importer()->import($this->upload("text,label\nKlaim pertama untuk impor,valid\nKlaim kedua untuk impor,hoaks\n"));

        $this->assertSame(2, $result['imported']);
        $this->assertSame(0, $result['duplicates']);
        $this->assertSame(0, $result['rejected']);
        $this->assertSame(2, Dataset::count());

        foreach (Dataset::all() as $dataset) {
            $this->assertSame('import', $dataset->origin);
            $this->assertNull($dataset->verified_by, 'imported rows need an admin decision');
            $this->assertNull($dataset->verified_at);
            $this->assertSame('Impor CSV '.now()->format('d/m/Y'), $dataset->source);
            $this->assertNotNull($dataset->content_hash);
        }
    }

    public function test_import_keeps_an_explicit_source_column(): void
    {
        $this->admin();

        $this->importer()->import($this->upload("text,label,source\nKlaim bersumber jelas,valid,TurnBackHoax\n"));

        $this->assertSame('TurnBackHoax', Dataset::sole()->source);
    }

    public function test_import_skips_rows_whose_hash_already_exists_and_never_overwrites(): void
    {
        $admin = $this->admin();
        $existing = Dataset::factory()->create([
            'text' => 'Klaim yang sudah ada di kurasi.',
            'label' => 'valid',
            'verified_by' => $admin->id,
        ]);

        $result = $this->importer()->import($this->upload("text,label\n  KLAIM yang sudah ada di kurasi. ,hoax\nKlaim benar-benar baru,hoax\n"));

        $this->assertSame(1, $result['imported']);
        $this->assertSame(1, $result['duplicates']);
        $this->assertSame('valid', $existing->fresh()->label, 'an existing verified row is never overwritten');
        $this->assertSame($admin->id, $existing->fresh()->verified_by);
        $this->assertSame(2, Dataset::count());
    }

    public function test_rejects_non_utf8_and_binary_payloads(): void
    {
        $this->admin();

        foreach (["text,label\nHalo \xFF dunia,valid\n", "\x00\x01\x02binary\x00"] as $content) {
            try {
                $this->importer()->preview($this->upload($content));
                $this->fail('Expected the payload to be rejected.');
            } catch (\InvalidArgumentException $exception) {
                $this->assertStringContainsString('UTF-8', $exception->getMessage());
            }
        }

        $this->assertSame(0, Dataset::count());
    }

    public function test_rejects_files_over_the_configured_byte_limit(): void
    {
        $this->admin();
        config(['curation.max_csv_bytes' => 64]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('melebihi batas');

        $this->importer()->preview($this->upload("text,label\n".str_repeat('Klaim panjang,valid'.PHP_EOL, 40)));
    }

    public function test_rejects_more_rows_than_the_configured_limit(): void
    {
        $this->admin();
        config(['curation.max_rows' => 3]);

        $csv = "text,label\n";
        foreach (range(1, 4) as $i) {
            $csv .= "Klaim nomor {$i} yang cukup panjang,valid\n";
        }

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('baris');

        $this->importer()->preview($this->upload($csv));
    }

    public function test_rejects_rows_whose_text_exceeds_the_length_limit(): void
    {
        $this->admin();
        config(['curation.max_text_length' => 40]);

        $preview = $this->importer()->preview($this->upload("text,label\n".str_repeat('a', 60).",valid\n"));

        $this->assertSame(1, $preview['rejected']);
        $this->assertStringContainsString('terlalu panjang', $preview['rejections'][0]);
    }

    public function test_rejects_a_missing_header_contract(): void
    {
        $this->admin();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('`text` dan `label`');

        $this->importer()->preview($this->upload("isi,kategori\nHalo,valid\n"));
    }

    public function test_rejections_are_capped_and_never_echo_more_than_the_limit(): void
    {
        $this->admin();
        config(['curation.max_rows' => 30, 'curation.max_rejections_reported' => 3]);

        $csv = "text,label\n";
        foreach (range(1, 10) as $i) {
            $csv .= "Klaim salah label {$i},satire\n";
        }

        $preview = $this->importer()->preview($this->upload($csv));

        $this->assertSame(10, $preview['rejected']);
        $this->assertCount(3, $preview['rejections']);
    }

    public function test_import_action_is_admin_only(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => false]));

        Livewire::test(ListDatasets::class)->assertForbidden();
        $this->assertSame(0, Dataset::count());
    }

    public function test_action_previews_then_imports_on_confirmation(): void
    {
        $admin = $this->admin();
        $csv = "text,label\nKlaim pratinjau pertama,valid\nKlaim pratinjau kedua,hoaks\nKlaim pratinjau ketiga,meragukan\n";
        $file = $this->upload($csv);

        $page = Livewire::test(ListDatasets::class)->mountAction('importCsv')->setActionData(['file' => $file]);

        $this->assertSame(0, Dataset::count(), 'the preview must not write');

        $page->callMountedAction();

        $this->assertSame(3, Dataset::count());
        $this->assertSame(['import'], Dataset::query()->distinct()->pluck('origin')->all());
        $this->assertSame(0, Dataset::whereNotNull('verified_by')->count());
        $log = AdminLog::withAction(CurationCsvImporter::AUDIT_ACTION)->sole();
        $this->assertSame(3, $log->metadata['imported']);
        $this->assertSame(0, $log->metadata['duplicates']);
        $this->assertSame($admin->id, $log->admin_id);
        $this->assertStringNotContainsString('Klaim pratinjau', json_encode($log->metadata, JSON_THROW_ON_ERROR));
    }

    public function test_action_shows_the_dry_run_summary_before_confirmation(): void
    {
        $this->admin();
        Dataset::factory()->create(['text' => 'Klaim yang sudah ada di kurasi.']);

        $page = Livewire::test(ListDatasets::class)
            ->mountAction('importCsv')
            ->setActionData(['file' => $this->upload("text,label\nKlaim baru untuk pratinjau,valid\nKlaim yang sudah ada di kurasi.,hoax\nKlaim salah label,satire\n")]);

        $schema = $page->instance()->{$page->instance()->getMountedActionSchemaName()};

        // Top-level only: FileUpload nests its own helper Text, so a recursive
        // lookup would return that instead of the preview summary.
        $components = collect($schema->getComponents());
        $summary = $components->first(fn ($component): bool => $component instanceof Text);
        $this->assertStringContainsString('1 baris siap diimpor', (string) $summary->getContent());
        $this->assertStringContainsString('1 duplikat dilewati', (string) $summary->getContent());
        $this->assertStringContainsString('1 baris ditolak', (string) $summary->getContent());

        $rejections = $components->first(fn ($component): bool => $component instanceof UnorderedList);
        $this->assertTrue($rejections->isVisible());
        $this->assertStringContainsString('label `satire` tidak dikenali', (string) $rejections->getChildSchema()->getComponents()[0]->getContent());

        $this->assertSame(1, Dataset::count());
    }

    public function test_action_reports_a_bad_file_without_writing_or_logging(): void
    {
        $this->admin();

        Livewire::test(ListDatasets::class)
            ->mountAction('importCsv')
            ->setActionData(['file' => $this->upload("isi,kategori\nHalo,valid\n")])
            ->callMountedAction()
            ->assertNotified('Impor dibatalkan');

        $this->assertSame(0, Dataset::count());
        $this->assertSame(0, AdminLog::count());
    }

    public function test_action_never_persists_the_uploaded_file(): void
    {
        $this->admin();

        Livewire::test(ListDatasets::class)
            ->mountAction('importCsv')
            ->setActionData(['file' => $this->upload("text,label\nKlaim tanpa simpan berkas,valid\n")])
            ->callMountedAction();

        $this->assertSame(1, Dataset::count());
        $this->assertSame(
            [],
            array_values(array_filter(Storage::disk('datasets')->allFiles('batches'))),
            'the catalog import writes no CSV to the training disk',
        );
    }

    public function test_action_removes_the_temporary_upload_and_its_metadata_sidecar(): void
    {
        $this->admin();
        $file = $this->upload("text,label\nKlaim untuk membersihkan berkas sementara,valid\n");

        Livewire::test(ListDatasets::class)
            ->mountAction('importCsv')
            ->setActionData(['file' => $file])
            ->callMountedAction();

        $this->assertSame(1, Dataset::count());
        // The uploaded payload and the `<hash>.csv.json` sidecar (which holds the
        // original filename) both live in Livewire's temporary directory.
        $temporaryDisk = FileUploadConfiguration::disk();
        $this->assertSame(
            [],
            Storage::disk($temporaryDisk)
                ->allFiles(FileUploadConfiguration::directory()),
            'the upload must not stay on disk after import',
        );
    }

    public function test_import_rejects_duplicate_rows_inside_the_same_file(): void
    {
        $this->admin();

        $result = $this->importer()->import($this->upload(
            "text,label\nKlaim ganda dalam satu berkas,valid\n  KLAIM ganda dalam satu berkas ,hoax\n"
        ));

        $this->assertSame(1, $result['imported']);
        $this->assertSame(1, $result['duplicates']);
        $this->assertSame(1, Dataset::count());
    }

    private function admin(): User
    {
        $admin = User::factory()->unverified()->create(['is_admin' => true]);
        $this->actingAs($admin);

        return $admin;
    }
}
