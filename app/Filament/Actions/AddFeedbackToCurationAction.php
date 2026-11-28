<?php

namespace App\Filament\Actions;

use App\Filament\Resources\Datasets\DatasetResource;
use App\Models\Feedback;
use App\Services\Admin\FeedbackCuration;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Text;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * "Tambahkan ke Data Kurasi" on feedback, list and detail (T4.3).
 *
 * The text box is prefilled with the exact classifier input and stays editable:
 * removing personal data before it becomes training material is the admin's job,
 * not an automatic filter's. The label starts empty on purpose — copying the
 * prediction or the user's assessment would turn a human decision into a default.
 */
final class AddFeedbackToCurationAction
{
    public static function make(): Action
    {
        return Action::make('addToCuration')
            ->label('Tambahkan ke Data Kurasi')
            ->icon(Heroicon::OutlinedRectangleStack)
            ->color('gray')
            ->authorize(static fn (): bool => auth()->user()?->is_admin === true)
            ->visible(fn (?Feedback $record): bool => $record instanceof Feedback
                && app(FeedbackCuration::class)->isEligible($record))
            ->modalHeading('Tambahkan umpan balik ke Data Kurasi')
            ->modalDescription('Baris ini belum terverifikasi. Hapus data pribadi dari teks sebelum menyimpan; isi teks dan label sepenuhnya keputusan admin.')
            ->modalSubmitActionLabel('Tambahkan ke Data Kurasi')
            ->modalWidth('3xl')
            ->schema([
                Text::make(fn (Feedback $record): string => self::suggestion($record))
                    ->color('gray'),
                Textarea::make('text')
                    ->label('Teks untuk Data Kurasi')
                    ->helperText('Terisi dari teks yang dibaca model analisis. Dapat diedit untuk menghapus data pribadi.')
                    ->default(fn (Feedback $record): string => app(FeedbackCuration::class)->sourceText($record))
                    ->required()
                    ->minLength(FeedbackCuration::MIN_TEXT_LENGTH)
                    ->maxLength(fn (): int => max(
                        FeedbackCuration::MIN_TEXT_LENGTH,
                        (int) config('curation.max_text_length', 20000),
                    ))
                    ->rows(10)
                    ->rule(static function (Feedback $record): \Closure {
                        return static function (string $attribute, mixed $value, \Closure $fail) use ($record): void {
                            $problem = app(FeedbackCuration::class)->textProblem($record, (string) $value);

                            if ($problem !== null) {
                                $fail($problem);
                            }
                        };
                    })
                    ->validationMessages([
                        'required' => 'Masukkan teks yang akan dikurasi.',
                        'min' => 'Teks kurasi minimal '.FeedbackCuration::MIN_TEXT_LENGTH.' karakter.',
                    ])
                    ->columnSpanFull(),
                Select::make('label')
                    ->label('Label Data Kurasi')
                    ->options(DatasetResource::labelOptions())
                    ->required()
                    ->helperText('Pilih sendiri. Label tidak diambil otomatis dari prediksi model atau penilaian pengguna.')
                    ->validationMessages(['required' => 'Pilih label Data Kurasi.'])
                    ->columnSpanFull(),
            ])
            ->action(function (Feedback $record, array $data): void {
                try {
                    $result = app(FeedbackCuration::class)->promote(
                        $record,
                        (string) ($data['text'] ?? ''),
                        (string) ($data['label'] ?? ''),
                    );
                } catch (InvalidArgumentException $exception) {
                    // Field-level, not a toast: the admin needs the message next to
                    // the box to fix it (usually a duplicate or a missing label).
                    throw ValidationException::withMessages([
                        'data.text' => $exception->getMessage(),
                    ]);
                }

                $record->refresh();

                Notification::make()
                    ->title('Umpan balik ditambahkan ke Data Kurasi')
                    ->body('Baris tersimpan sebagai data kurasi yang perlu diverifikasi.')
                    ->success()
                    ->send();
            });
    }

    /**
     * Neutral context only: what the model said and what the user said, with no
     * hint about which label to choose.
     */
    private static function suggestion(Feedback $record): string
    {
        $label = $record->submission?->detectionResult?->label;
        $prediction = $label === null
            ? 'Prediksi model: belum tersedia'
            : 'Prediksi model: '.DatasetResource::labelText($label);

        $assessment = $record->is_correct
            ? 'penilaian pengguna: sesuai'
            : 'penilaian pengguna: tidak sesuai';

        return $prediction.'; '.$assessment.'.';
    }
}
