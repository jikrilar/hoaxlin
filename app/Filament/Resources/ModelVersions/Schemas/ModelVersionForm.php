<?php

namespace App\Filament\Resources\ModelVersions\Schemas;

use App\Models\ModelVersion;
use App\Services\Bert\BertCsvValidator;
use App\Services\Curation\CurationReadiness;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use InvalidArgumentException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * "Latih versi baru" as a three-step wizard (T4.5).
 *
 * Step 1 keeps every version-name rule that already existed. Step 2 is the only
 * new decision: an uploaded CSV, or the verified Data Kurasi. Step 3 is a review
 * that shows exactly what will be trained and requires an explicit checkbox when
 * the corpus is below the minimum or unbalanced.
 *
 * The upload branch is unchanged from before this task, including its validator
 * and its "meragukan is rejected" message.
 */
class ModelVersionForm
{
    public const EXTERNAL_CHALLENGE_NOTICE = 'Jangan memasukkan teks dari external challenge atau set evaluasi beku ke Data Kurasi. Set itu hanya untuk evaluasi eksternal dan tidak boleh dipakai untuk melatih, memvalidasi, atau menyetel ulang ambang model.';

    public const QUEUE_NOTICE = 'Menekan tombol di bawah memasukkan pelatihan ke antrean. Model aktif tidak berubah sampai Anda mengaktifkannya secara manual.';

    public static function configure(Schema $schema): Schema
    {
        $maxBytes = max(1024, (int) config('services.bert.max_train_csv_bytes', 26214400));
        $maxKilobytes = (int) floor($maxBytes / 1024);
        $maxMbLabel = $maxBytes % 1048576 === 0
            ? (string) ($maxBytes / 1048576).' MB'
            : number_format($maxBytes / 1048576, 1, '.', '').' MB';

        return $schema
            ->components([
                Wizard::make([
                    Step::make('Identitas versi')
                        ->afterValidation(static function ($livewire): void {
                            $livewire->wizardStepReached(2);
                        })
                        ->description('Nama versi menjadi identitas artefak baru dan tidak dapat menimpa baseline v1.0.0.')
                        ->schema([
                            TextInput::make('version_name')
                                ->label('Nama versi model')
                                ->placeholder('Contoh: v1.1.0 atau v1.1-202611')
                                ->trim()
                                ->required()
                                ->maxLength(64)
                                ->unique(ModelVersion::class, 'version_name')
                                ->regex('/\A[A-Za-z0-9][A-Za-z0-9._-]{0,63}\z/')
                                ->rule(static function (): Closure {
                                    return static function (string $attribute, mixed $value, Closure $fail): void {
                                        $cleaned = trim((string) $value);
                                        if ($cleaned === '') {
                                            return;
                                        }

                                        if (str_contains($cleaned, '..')) {
                                            $fail('Nama versi model tidak boleh mengandung "..".');

                                            return;
                                        }

                                        $lower = strtolower($cleaned);
                                        if ($lower === 'indobert-hoax') {
                                            $fail('Nama versi model "indobert-hoax" dicadangkan oleh sistem.');

                                            return;
                                        }

                                        if ($lower === 'v1.0.0') {
                                            $fail('Nama versi model "v1.0.0" tidak boleh menimpa baseline terverifikasi.');
                                        }
                                    };
                                })
                                ->helperText('Gunakan huruf, angka, titik, garis bawah, atau tanda hubung (maks. 64 karakter). Tidak boleh memuat ".." atau memakai "v1.0.0".')
                                ->validationMessages([
                                    'required' => 'Masukkan nama versi model.',
                                    'max' => 'Nama versi model maksimal 64 karakter.',
                                    'unique' => 'Nama versi model sudah digunakan. Pilih nama versi lain.',
                                    'regex' => 'Nama versi model harus diawali huruf/angka dan hanya memuat huruf, angka, titik, garis bawah, atau tanda hubung.',
                                ])
                                ->columnSpanFull(),
                        ])
                        ->columns(1),
                    Step::make('Sumber data')
                        ->afterValidation(static function ($livewire): void {
                            $livewire->wizardStepReached(3);
                        })
                        ->description('Pilih berkas yang diunggah atau Data Kurasi yang sudah diverifikasi admin.')
                        ->schema([
                            Radio::make('dataset_source')
                                ->label('Sumber data latih')
                                ->options([
                                    ModelVersion::SOURCE_UPLOAD => 'Unggah CSV (seperti sebelumnya)',
                                    ModelVersion::SOURCE_CURATED => 'Dari Data Kurasi terverifikasi',
                                ])
                                ->default(ModelVersion::SOURCE_UPLOAD)
                                ->required()
                                ->live()
                                ->validationMessages(['required' => 'Pilih sumber data latih.']),
                            FileUpload::make('dataset_path')
                                ->label('Berkas CSV pelatihan')
                                ->visible(fn (Get $get): bool => $get('dataset_source') === ModelVersion::SOURCE_UPLOAD)
                                ->disk('datasets')
                                ->directory('batches')
                                ->visibility('public')
                                ->required(fn (Get $get): bool => $get('dataset_source') === ModelVersion::SOURCE_UPLOAD)
                                ->acceptedFileTypes([
                                    'text/csv',
                                    'text/plain',
                                    'application/csv',
                                    'application/vnd.ms-excel',
                                ])
                                ->rules(['bail', 'extensions:csv'])
                                ->maxSize($maxKilobytes)
                                ->rule(static function (): Closure {
                                    return static function (string $attribute, mixed $value, Closure $fail): void {
                                        if (! $value instanceof TemporaryUploadedFile) {
                                            return;
                                        }

                                        if (strtolower((string) $value->getClientOriginalExtension()) !== 'csv') {
                                            return;
                                        }

                                        $validator = app(BertCsvValidator::class);

                                        try {
                                            $realPath = $value->getRealPath();
                                            if (is_string($realPath) && $realPath !== '' && is_file($realPath)) {
                                                $validator->validatePath($realPath);

                                                return;
                                            }

                                            $stream = $value->readStream();
                                            if (! is_resource($stream)) {
                                                $fail('Berkas CSV tidak dapat dibaca.');

                                                return;
                                            }

                                            try {
                                                $size = $value->getSize();
                                                $validator->validateStream($stream, is_int($size) ? $size : null);
                                            } finally {
                                                if (is_resource($stream)) {
                                                    fclose($stream);
                                                }
                                            }
                                        } catch (InvalidArgumentException $exception) {
                                            $fail($exception->getMessage());
                                        }
                                    };
                                })
                                ->helperText("Berkas CSV UTF-8 wajib memiliki kolom header `text` dan `label`, minimal 1 baris data valid/hoax, dan maksimal {$maxMbLabel}.")
                                ->hintAction(
                                    Action::make('downloadTemplate')
                                        ->label('Unduh templat CSV')
                                        ->icon(Heroicon::OutlinedArrowDownTray)
                                        ->color('gray')
                                        ->url(route('admin.model-versions.template'))
                                        ->openUrlInNewTab(),
                                )
                                ->validationMessages([
                                    'required' => 'Unggah berkas CSV pelatihan.',
                                    'mimetypes' => 'Berkas harus bertipe CSV yang valid.',
                                    'extensions' => 'Berkas harus berekstensi .csv.',
                                    'max' => 'Ukuran berkas CSV melebihi batas maksimal yang diizinkan.',
                                ])
                                ->columnSpanFull(),
                            Section::make('Dari Data Kurasi terverifikasi')
                                ->visible(fn (Get $get): bool => $get('dataset_source') === ModelVersion::SOURCE_CURATED)
                                ->schema([
                                    Textarea::make('curation_summary')
                                        ->label('Ringkasan data kurasi')
                                        ->disabled()
                                        ->dehydrated(false)
                                        ->rows(4)
                                        ->default(fn (): string => self::curationSummary())
                                        ->afterStateHydrated(static function (Textarea $component): void {
                                            $component->state(self::curationSummary());
                                        }),
                                    // Static text inside a form: TextEntry with state() is the
                                    // supported replacement for the deprecated Placeholder.
                                    TextEntry::make('external_challenge_notice')
                                        ->label('Batas data evaluasi')
                                        ->state(self::EXTERNAL_CHALLENGE_NOTICE)
                                        ->columnSpanFull(),
                                ]),
                        ])
                        ->columns(1),
                    Step::make('Tinjau dan kirim')
                        ->description('Periksa ringkasan sebelum memasukkan pelatihan ke antrean.')
                        ->schema([
                            // Reactive text: `state()` is re-evaluated on render, so the
                            // review always reflects the source chosen in step 2.
                            TextEntry::make('review_summary')
                                ->label('Ringkasan sumber data')
                                ->state(fn (Get $get): string => self::reviewText($get('dataset_source')))
                                ->columnSpanFull(),
                            Checkbox::make('confirm_imbalance')
                                ->label('Saya memahami peringatan sebaran dan tetap ingin melanjutkan')
                                ->visible(fn (Get $get): bool => $get('dataset_source') === ModelVersion::SOURCE_CURATED && self::needsConfirmation())
                                ->required(fn (Get $get): bool => $get('dataset_source') === ModelVersion::SOURCE_CURATED && self::needsConfirmation())
                                ->validationMessages(['required' => 'Centang konfirmasi karena data di bawah minimum atau tidak seimbang.']),
                            TextEntry::make('queue_notice')
                                ->label('Catatan antrean')
                                ->state(self::QUEUE_NOTICE)
                                ->columnSpanFull(),
                        ])
                        ->columns(1),
                ])
                    ->columnSpanFull(),
            ]);
    }

    public static function curationSummary(): string
    {
        $readiness = app(CurationReadiness::class)->summary();

        return implode("\n", [
            'Layak dilatih: '.$readiness['trainable_total'].' baris',
            'Valid: '.$readiness['valid'].' baris',
            'Hoaks: '.$readiness['hoax'].' baris',
            'Meragukan (tidak diekspor): '.$readiness['meragukan'].' baris',
        ]);
    }

    public static function curationWarning(): string
    {
        $readiness = app(CurationReadiness::class)->summary();

        if ($readiness['trainable_total'] === 0) {
            return 'Belum ada baris layak dilatih. Verifikasi baris berlabel valid atau hoax terlebih dahulu.';
        }

        return implode(' ', $readiness['warnings']);
    }

    /** Below the minimum or unbalanced: the admin must acknowledge it explicitly. */
    /** An empty corpus is blocked outright, so only a real corpus can be confirmed. */
    public static function needsConfirmation(): bool
    {
        $readiness = app(CurationReadiness::class)->summary();

        return $readiness['trainable_total'] > 0
            && (! $readiness['meets_minimum'] || ! $readiness['balanced']);
    }

    public static function reviewText(?string $source): string
    {
        if ($source === ModelVersion::SOURCE_CURATED) {
            $readiness = app(CurationReadiness::class)->summary();

            return 'Sumber: Data Kurasi terverifikasi · '
                .$readiness['valid'].' valid + '.$readiness['hoax'].' hoaks'
                .' ('.$readiness['trainable_total'].' baris).';
        }

        return 'Sumber: berkas CSV yang Anda unggah.';
    }
}
