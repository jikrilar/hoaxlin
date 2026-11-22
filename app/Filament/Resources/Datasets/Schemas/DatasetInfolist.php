<?php

namespace App\Filament\Resources\Datasets\Schemas;

use App\Filament\Resources\Datasets\DatasetResource;
use App\Filament\Resources\Feedback\FeedbackResource;
use App\Filament\Resources\Submissions\SubmissionResource;
use App\Models\Dataset;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DatasetInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Teks kurasi')->schema([
                    TextEntry::make('text')->label('Teks lengkap')->extraAttributes(['class' => 'whitespace-pre-line'])->columnSpanFull(),
                ])->columnSpanFull(),
                Section::make('Label, sumber, dan verifier')
                    ->description('Label Data Kurasi adalah catatan kurasi. Meragukan pada Data Kurasi bukan kelas training aktif BERT.')
                    ->schema([
                        TextEntry::make('label')->label('Label Data Kurasi')->formatStateUsing(DatasetResource::labelText(...)),
                        TextEntry::make('source')->label('Sumber')->placeholder('Sumber belum tercatat'),
                        TextEntry::make('verifier.name')->label('Diverifikasi oleh')->placeholder('Belum diverifikasi'),
                        TextEntry::make('verified_at')->label('Diverifikasi pada')->dateTime('d/m/Y H:i')->placeholder('Belum diverifikasi'),
                        TextEntry::make('created_at')->label('Dibuat')->dateTime('d/m/Y H:i'),
                        TextEntry::make('updated_at')->label('Diperbarui')->dateTime('d/m/Y H:i'),
                    ])->columns(2)->columnSpanFull(),
                Section::make('Asal data')
                    ->description('Dari mana baris ini berasal. Tautan membuka pemeriksaan atau umpan balik sumbernya; keduanya memerlukan izin admin.')
                    ->schema([
                        TextEntry::make('origin')
                            ->label('Asal')
                            ->badge()
                            ->formatStateUsing(fn (?string $state): string => match ($state) {
                                'manual' => 'Ditambahkan manual',
                                'import' => 'Impor CSV',
                                'feedback' => 'Umpan balik pengguna',
                                default => 'Asal tidak tercatat',
                            }),
                        TextEntry::make('feedback_link')
                            ->label('Umpan balik sumber')
                            ->state(fn (Dataset $record): string => self::feedbackLabel($record))
                            ->url(fn (Dataset $record): ?string => self::feedbackUrl($record))
                            ->placeholder('Tidak terkait umpan balik'),
                        TextEntry::make('submission_link')
                            ->label('Pemeriksaan sumber')
                            ->state(fn (Dataset $record): string => $record->submission_id === null
                                ? 'Tidak terkait pemeriksaan'
                                : 'Pemeriksaan #'.$record->submission_id)
                            ->url(fn (Dataset $record): ?string => $record->submission === null
                                ? null
                                : SubmissionResource::getUrl('view', ['record' => $record->submission]))
                            ->placeholder('Tidak terkait pemeriksaan'),
                    ])->columns(2)->columnSpanFull(),
            ]);
    }

    /**
     * Deleting a feedback row nulls `feedback_id` (nullOnDelete), so a curated row
     * can outlive its source. Say that plainly instead of showing a dead link.
     */
    private static function feedbackLabel(Dataset $record): string
    {
        if ($record->feedback_id === null) {
            // `nullOnDelete` clears the link when the feedback is deleted, so an
            // origin=feedback row without an id lost its source rather than never
            // having one.
            return $record->origin === 'feedback'
                ? 'Sumber umpan balik tidak tersedia'
                : 'Tidak terkait umpan balik';
        }

        if ($record->feedback === null) {
            return 'Sumber umpan balik tidak tersedia';
        }

        return 'Umpan balik #'.$record->feedback_id;
    }

    private static function feedbackUrl(Dataset $record): ?string
    {
        if ($record->feedback_id === null || $record->feedback === null) {
            return null;
        }

        return FeedbackResource::getUrl('view', ['record' => $record->feedback]);
    }
}
