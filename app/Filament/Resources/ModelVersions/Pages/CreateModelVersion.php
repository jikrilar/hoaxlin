<?php

namespace App\Filament\Resources\ModelVersions\Pages;

use App\Filament\Resources\ModelVersions\ModelVersionResource;
use App\Filament\Resources\ModelVersions\Schemas\ModelVersionForm;
use App\Jobs\StartBertTrainingJob;
use App\Models\ModelVersion;
use App\Services\Bert\BertCsvValidator;
use App\Services\Bert\CuratedDatasetExporter;
use App\Services\Curation\CurationReadiness;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

/**
 * Creates a model version from an uploaded CSV or from verified Data Kurasi (T4.5).
 *
 * Both branches end in the same place: a CSV on the `datasets` disk, validated by
 * `BertCsvValidator`, plus a `ModelVersion` row carrying its provenance. The
 * training contract itself is untouched — `afterCreate` still dispatches the same
 * job, and nothing here calls the BERT service.
 */
class CreateModelVersion extends CreateRecord
{
    protected static string $resource = ModelVersionResource::class;

    protected static bool $canCreateAnother = false;

    protected ?string $subheading = ModelVersionResource::TRAINING_NOTICE;

    /**
     * Step the wizard has actually reached, written by the wizard itself.
     *
     * `nextStep()` on the schema component calls this page's `wizardStepReached()`,
     * so the value cannot be set by a crafted request that skips the review.
     */
    public int $currentStep = 1;

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Pelatihan versi model dimasukkan ke antrean.';
    }

    /**
     * One submit button, shown only on the wizard's last step.
     *
     * The wizard's own `submitAction` slot cannot carry a working button: its view
     * prints the slot through `e()`, so any markup is escaped and rendered as text.
     * The page-level action is therefore kept and gated with the wizard's Alpine
     * state, which is what makes "review before training" enforceable.
     *
     * @return array<int, Action>
     */
    protected function getFormActions(): array
    {
        // The wizard cannot own the button: Filament prints its submit slot through
        // `e()`, so any markup is escaped. The page action runs `create` directly.
        //
        // Visibility is the server's decision, not a client-side hide: `$currentStep`
        // is written by the wizard's own "Next" call, so the button only exists once
        // the admin has actually reached the review step.
        return [
            $this->getCreateFormAction()
                ->label('Masukkan ke antrean pelatihan')
                ->submit(null)
                ->action('create')
                ->visible(fn (): bool => $this->currentStep >= 3),
            $this->getCancelFormAction(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $source = (string) ($data['dataset_source'] ?? ModelVersion::SOURCE_UPLOAD);

        if (! in_array($source, ModelVersion::SOURCES, true)) {
            throw ValidationException::withMessages([
                'data.dataset_source' => 'Pilih sumber data latih yang tersedia.',
            ]);
        }

        $data['version_name'] = trim((string) ($data['version_name'] ?? ''));

        $provenance = $source === ModelVersion::SOURCE_CURATED
            ? $this->exportFromCuration($data)
            : $this->validateUpload($data);

        unset($data['curation_summary'], $data['confirm_imbalance']);

        return [
            ...$data,
            ...$provenance,
            'dataset_source' => $source,
            'status' => ModelVersion::STATUS_PENDING,
            'is_active' => false,
        ];
    }

    /**
     * Export verified Data Kurasi and use the resulting snapshot.
     *
     * @param  array<string, mixed>  $data
     * @return array{dataset_path: string, dataset_checksum: string, label_counts: array<string, int>, total_rows: int}
     */
    private function exportFromCuration(array $data): array
    {
        // Nothing to train is a block, not a confirmation prompt: a checkbox cannot
        // turn an empty corpus into a trainable one.
        if (app(CurationReadiness::class)->summary()['trainable_total'] === 0) {
            throw ValidationException::withMessages([
                'data.dataset_source' => 'Belum ada data kurasi yang layak dilatih. Verifikasi baris berlabel valid atau hoax terlebih dahulu.',
            ]);
        }

        // Below the minimum or unbalanced: the admin must have acknowledged it.
        if (ModelVersionForm::needsConfirmation() && ($data['confirm_imbalance'] ?? false) !== true) {
            throw ValidationException::withMessages([
                'data.confirm_imbalance' => 'Centang konfirmasi karena data di bawah minimum atau tidak seimbang.',
            ]);
        }

        try {
            $result = app(CuratedDatasetExporter::class)->export();
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages([
                'data.dataset_source' => $exception->getMessage(),
            ]);
        }

        return [
            'dataset_path' => $result['path'],
            'dataset_checksum' => $result['checksum'],
            'label_counts' => $result['label_counts'],
            'total_rows' => $result['total_rows'],
        ];
    }

    /**
     * The upload branch: unchanged validation, plus its own checksum and counts.
     *
     * @param  array<string, mixed>  $data
     * @return array{dataset_path: string, dataset_checksum: string, label_counts: array<string, int>, total_rows: int}
     */
    private function validateUpload(array $data): array
    {
        $relativePath = trim((string) ($data['dataset_path'] ?? ''));
        $disk = Storage::disk('datasets');

        if ($relativePath === '' || ! $disk->exists($relativePath)) {
            throw ValidationException::withMessages([
                'data.dataset_path' => 'Berkas CSV pelatihan tidak ditemukan pada penyimpanan dataset.',
            ]);
        }

        $stream = $disk->readStream($relativePath);
        if (! is_resource($stream)) {
            throw ValidationException::withMessages([
                'data.dataset_path' => 'Berkas CSV pelatihan tidak dapat dibuka.',
            ]);
        }

        try {
            $stats = app(BertCsvValidator::class)->validateStream(
                $stream,
                $disk->size($relativePath),
            );
        } catch (InvalidArgumentException $exception) {
            if (is_resource($stream)) {
                fclose($stream);
            }
            $disk->delete($relativePath);

            throw ValidationException::withMessages([
                'data.dataset_path' => $exception->getMessage(),
            ]);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        return [
            'dataset_path' => $relativePath,
            'dataset_checksum' => (string) hash_file('sha256', $disk->path($relativePath)),
            'label_counts' => array_filter(
                ['hoax' => $stats['hoax_rows'], 'valid' => $stats['valid_rows']],
                static fn (int $count): bool => $count > 0,
            ),
            'total_rows' => $stats['total_rows'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            return parent::handleRecordCreation($data);
        } catch (Throwable $exception) {
            $path = $data['dataset_path'] ?? null;
            if (is_string($path) && $path !== '') {
                Storage::disk('datasets')->delete($path);
            }

            throw $exception;
        }
    }

    /** Called by the wizard when a step validates and the admin advances. */
    public function wizardStepReached(int $step): void
    {
        $this->currentStep = max(1, min(3, $step));
    }

    protected function afterCreate(): void
    {
        StartBertTrainingJob::dispatch((int) $this->getRecord()->getKey())
            ->onQueue('default')
            ->afterCommit();
    }
}
