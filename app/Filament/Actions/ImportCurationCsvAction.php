<?php

namespace App\Filament\Actions;

use App\Services\Bert\CurationCsvImporter;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\UnorderedList;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use InvalidArgumentException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * "Impor CSV" on the Data Kurasi list (T4.2).
 *
 * One modal, two clicks: choosing a file runs the dry run and shows the summary;
 * pressing "Impor" re-reads the same file and writes it. The uploaded file is never
 * persisted on any disk — `storeFiles(false)` keeps it in Livewire's temporary
 * directory, and it is deleted when the modal closes either way.
 */
final class ImportCurationCsvAction
{
    public static function make(): Action
    {
        $maxBytes = max(1024, (int) config('curation.max_csv_bytes', 26214400));

        return Action::make('importCsv')
            ->label('Impor CSV')
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->color('gray')
            ->authorize(static fn (): bool => auth()->user()?->is_admin === true)
            ->modalHeading('Impor CSV ke Data Kurasi')
            ->modalDescription('Baris yang diimpor belum terverifikasi. Pratinjau dihitung dari berkas yang sama sebelum ada data disimpan.')
            ->modalSubmitActionLabel('Impor')
            ->modalWidth('2xl')
            ->schema([
                FileUpload::make('file')
                    ->label('Berkas CSV')
                    ->helperText('Kolom wajib `text` dan `label`; kolom `source` opsional. Maksimal '.self::megabytes($maxBytes).'.')
                    ->storeFiles(false)
                    ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'])
                    ->rules(['bail', 'extensions:csv'])
                    ->maxSize((int) floor($maxBytes / 1024))
                    ->required()
                    ->live()
                    ->validationMessages([
                        'required' => 'Pilih berkas CSV yang akan diimpor.',
                        'extensions' => 'Berkas harus berekstensi .csv.',
                        'max' => 'Ukuran berkas CSV melebihi batas maksimal yang diizinkan.',
                    ]),
                Text::make(fn (Get $get): string => self::summary($get('file')))
                    ->visible(fn (Get $get): bool => $get('file') instanceof TemporaryUploadedFile),
                UnorderedList::make(fn (Get $get): array => self::rejections($get('file')))
                    ->visible(fn (Get $get): bool => self::rejections($get('file')) !== []),
            ])
            ->action(function (Action $action, array $data): void {
                $file = $data['file'] ?? null;

                if (! $file instanceof TemporaryUploadedFile) {
                    Notification::make()
                        ->title('Pilih berkas CSV terlebih dahulu')
                        ->warning()
                        ->send();
                    $action->halt();
                }

                try {
                    $result = app(CurationCsvImporter::class)->import($file);
                } catch (InvalidArgumentException $exception) {
                    Notification::make()
                        ->title('Impor dibatalkan')
                        ->body($exception->getMessage())
                        ->danger()
                        ->send();
                    $action->halt();
                } finally {
                    self::forgetTemporaryFile($file);
                }

                Notification::make()
                    ->title($result['imported'] === 0
                        ? 'Tidak ada baris baru yang diimpor'
                        : $result['imported'].' baris diimpor ke Data Kurasi')
                    ->body(self::resultBody($result))
                    ->{$result['imported'] === 0 ? 'warning' : 'success'}()
                    ->send();
            });
    }

    /** Dry run rendered inside the modal; it must never throw at the user. */
    private static function summary(mixed $file): string
    {
        if (! $file instanceof TemporaryUploadedFile) {
            return '';
        }

        try {
            $preview = app(CurationCsvImporter::class)->preview($file);
        } catch (InvalidArgumentException $exception) {
            return 'Berkas tidak dapat dibaca: '.$exception->getMessage();
        }

        $parts = ["{$preview['accepted']} baris siap diimpor"];

        if ($preview['duplicates'] > 0) {
            $parts[] = "{$preview['duplicates']} duplikat dilewati";
        }

        if ($preview['rejected'] > 0) {
            $parts[] = "{$preview['rejected']} baris ditolak";
        }

        $labels = [];
        foreach ($preview['by_label'] as $label => $count) {
            $labels[] = "{$label}: {$count}";
        }

        $summary = implode(', ', $parts).'.';

        if ($labels !== []) {
            $summary .= ' Per label — '.implode(', ', $labels).'.';
        }

        return $summary;
    }

    /**
     * @return list<string>
     */
    private static function rejections(mixed $file): array
    {
        if (! $file instanceof TemporaryUploadedFile) {
            return [];
        }

        try {
            return app(CurationCsvImporter::class)->preview($file)['rejections'];
        } catch (InvalidArgumentException) {
            return [];
        }
    }

    /**
     * @param  array{imported: int, duplicates: int, rejected: int}  $result
     */
    private static function resultBody(array $result): string
    {
        $parts = ["{$result['imported']} baris disimpan sebagai data kurasi yang perlu diverifikasi."];

        if ($result['duplicates'] > 0) {
            $parts[] = "{$result['duplicates']} duplikat dilewati karena teksnya sudah ada.";
        }

        if ($result['rejected'] > 0) {
            $parts[] = "{$result['rejected']} baris ditolak dan tidak disimpan.";
        }

        return implode(' ', $parts);
    }

    /**
     * The temporary upload is ours to clean up: nothing else references it.
     *
     * Livewire stores the payload next to a `<hash>.csv.json` sidecar holding the
     * original filename, size, and type, so both files must go; deleting only the
     * CSV would leave the user's filename on disk.
     */
    private static function forgetTemporaryFile(TemporaryUploadedFile $file): void
    {
        try {
            $path = $file->getRealPath();

            if (is_string($path) && is_file($path)) {
                @unlink($path);
                @unlink($path.'.json');
            }

            $file->delete();
        } catch (\Throwable) {
            // A failed cleanup must not turn a successful import into an error.
        }
    }

    private static function megabytes(int $bytes): string
    {
        return $bytes % 1048576 === 0
            ? (string) ($bytes / 1048576).' MB'
            : number_format($bytes / 1048576, 1, '.', '').' MB';
    }
}
