<?php

namespace App\Filament\Actions;

use App\Filament\Resources\Datasets\DatasetResource;
use App\Models\AdminLog;
use App\Models\Dataset;
use App\Services\Admin\DashboardMetrics;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * Bulk verification and label edits for Data Kurasi (T4.4).
 *
 * Verification sets `verified_by` to the acting admin and lets the model's own
 * `saving` hook stamp `verified_at`, so the two can never disagree. Rows that
 * already have a verifier are skipped, never reassigned: overwriting would erase
 * who reviewed the row first, the same reason feedback review keeps its first
 * reviewer.
 *
 * Nothing here trains, activates, or touches the pipeline.
 */
final class VerifyCurationBulkAction
{
    public const VERIFY_ACTION = 'curation_verified';

    public const LABEL_ACTION = 'curation_label_changed';

    public static function verify(): BulkAction
    {
        return BulkAction::make('verifySelected')
            ->label('Verifikasi')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->authorize(static fn (): bool => auth()->user()?->is_admin === true)
            ->accessSelectedRecords()
            ->deselectRecordsAfterCompletion()
            ->requiresConfirmation()
            ->modalHeading('Verifikasi data kurasi terpilih?')
            ->modalDescription('Verifikasi mencatat Anda sebagai pemeriksa baris ini. Hanya baris yang belum diverifikasi yang berubah; baris yang sudah diverifikasi admin lain dilewati. Tindakan ini tidak melatih ulang atau mengganti model BERT aktif.')
            ->modalSubmitActionLabel('Verifikasi terpilih')
            ->action(function (Action $action): void {
                $admin = auth()->user();

                if ($admin === null || ! $admin->is_admin) {
                    return;
                }

                // Conditional UPDATE on verified_by IS NULL: a second click, or a row
                // verified in another tab, is skipped instead of reassigned. The
                // selection query is used directly so the action never depends on a
                // pre-resolved collection that may already be stale.
                $query = $action->getSelectedRecordsQuery();

                $skipped = (clone $query)->whereNotNull('verified_by')->count();
                $verified = (clone $query)->whereNull('verified_by')->pluck('id')->map(fn ($id): int => (int) $id)->all();

                if ($verified !== []) {
                    Dataset::query()
                        ->whereIn('id', $verified)
                        ->whereNull('verified_by')
                        ->update([
                            'verified_by' => $admin->getKey(),
                            'verified_at' => now(),
                        ]);

                    self::recordAudit(self::VERIFY_ACTION, $verified, [
                        'count' => count($verified),
                        'dataset_ids' => $verified,
                    ]);
                    DashboardMetrics::forget(['curation']);
                }

                Notification::make()
                    ->title($verified === []
                        ? 'Tidak ada data kurasi yang diverifikasi'
                        : count($verified).' data kurasi ditandai terverifikasi')
                    ->body($skipped === 0
                        ? 'Baris kini dihitung pada ringkasan kesiapan data latih.'
                        : "{$skipped} baris dilewati karena sudah diverifikasi admin lain.")
                    ->{$verified === [] ? 'warning' : 'success'}()
                    ->send();
            });
    }

    public static function changeLabel(): BulkAction
    {
        return BulkAction::make('changeLabel')
            ->label('Ubah label')
            ->icon(Heroicon::OutlinedTag)
            ->color('gray')
            ->authorize(static fn (): bool => auth()->user()?->is_admin === true)
            ->accessSelectedRecords()
            ->deselectRecordsAfterCompletion()
            ->schema([
                Select::make('label')
                    ->label('Label baru')
                    ->options(DatasetResource::labelOptions())
                    ->required()
                    ->helperText('Verifier dan waktu verifikasi tidak berubah. Meragukan tetap tidak diekspor untuk pelatihan.')
                    ->validationMessages(['required' => 'Pilih label baru.']),
            ])
            ->modalHeading('Ubah label data kurasi terpilih?')
            ->modalDescription('Label diubah untuk seluruh baris yang dipilih. Tindakan ini tidak melatih ulang atau mengganti model BERT aktif.')
            ->modalSubmitActionLabel('Ubah label')
            ->action(function (Action $action, array $data): void {
                $label = (string) ($data['label'] ?? '');

                if (! in_array($label, Dataset::LABELS, true)) {
                    return;
                }

                // Only rows whose label actually differs are rewritten and audited;
                // the rest would produce a pointless write and log line.
                $changed = (clone $action->getSelectedRecordsQuery())
                    ->where('label', '!=', $label)
                    ->pluck('id')
                    ->map(fn ($id): int => (int) $id)
                    ->all();

                if ($changed !== []) {
                    // A per-row `update()` would fire the model hook per record; this
                    // is a plain column change, so one query is correct and keeps
                    // `verified_by` / `verified_at` untouched.
                    Dataset::query()->whereIn('id', $changed)->update(['label' => $label]);
                }

                if ($changed !== []) {
                    self::recordAudit(self::LABEL_ACTION, $changed, [
                        'count' => count($changed),
                        'dataset_ids' => $changed,
                        'label' => $label,
                    ]);
                    DashboardMetrics::forget(['curation']);
                }

                Notification::make()
                    ->title($changed === []
                        ? 'Label tidak berubah'
                        : count($changed).' data kurasi memakai label baru')
                    ->body('Verifier dan waktu verifikasi tidak diubah.')
                    ->{$changed === [] ? 'warning' : 'success'}()
                    ->send();
            });
    }

    /**
     * Allowlist only: action, dataset IDs, count, and (for a label change) the new
     * label. Curation text and sources never reach the log.
     *
     * @param  list<int>  $datasetIds
     * @param  array<string, mixed>  $metadata
     */
    private static function recordAudit(string $action, array $datasetIds, array $metadata): void
    {
        $admin = auth()->user();

        if ($admin === null || ! $admin->is_admin) {
            return;
        }

        AdminLog::create([
            'admin_id' => $admin->getKey(),
            'action' => $action,
            'target_table' => 'datasets',
            'target_id' => $datasetIds[0] ?? null,
            'metadata' => $metadata,
        ]);
    }
}
