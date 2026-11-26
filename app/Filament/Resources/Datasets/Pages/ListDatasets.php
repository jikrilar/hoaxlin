<?php

namespace App\Filament\Resources\Datasets\Pages;

use App\Filament\Actions\ImportCurationCsvAction;
use App\Filament\Resources\Datasets\DatasetResource;
use App\Models\Dataset;
use App\Services\Curation\CurationReadiness;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\UnorderedList;
use Filament\Schemas\Schema;

/**
 * Data Kurasi list, led by the rows that still need a decision (T4.4).
 *
 * The readiness block lives in the page schema, not in a widget: everything under
 * App\Filament\Widgets is auto-discovered into the dashboard, and a curation
 * counter has no business there.
 *
 * The block is advisory. It reports whether the verified corpus could support
 * training and says plainly that the thresholds are placeholders; it never
 * enables or blocks anything.
 */
class ListDatasets extends ListRecords
{
    protected static string $resource = DatasetResource::class;

    protected ?string $subheading = DatasetResource::CURATION_NOTICE;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            ImportCurationCsvAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'pending' => Tab::make('Perlu verifikasi')
                ->badge(fn (): int => Dataset::query()->needsVerification()->count())
                ->query(fn ($query) => $query->whereNull('verified_by')),

            'verified' => Tab::make('Terverifikasi')
                ->badge(fn (): int => Dataset::query()->verified()->count())
                ->query(fn ($query) => $query->whereNotNull('verified_by')),

            'all' => Tab::make('Semua')
                ->badge(fn (): int => Dataset::query()->count()),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            $this->readinessSection(),
            $this->challengeNoticeSection(),
            ...parent::content($schema)->getComponents(),
        ]);
    }

    /**
     * Text-only warning: the frozen challenge manifest is not part of the
     * application image, so there is no checksum list to compare against (E-7).
     */
    private function challengeNoticeSection(): Section
    {
        return Section::make('Batas data evaluasi')
            ->description(DatasetResource::EXTERNAL_CHALLENGE_NOTICE)
            ->schema([
                UnorderedList::make([
                    Text::make('Pemeriksaan otomatis tidak tersedia karena daftar checksum external challenge tidak disertakan ke aplikasi.'),
                    Text::make('Tanggung jawab admin memastikan teks tidak berasal dari set evaluasi beku sebelum menyimpan.'),
                ])->columns(1),
            ])
            ->columnSpanFull();
    }

    private function readinessSection(): Section
    {
        $readiness = app(CurationReadiness::class)->summary();
        $number = fn (int $value): string => number_format($value, 0, ',', '.');

        $facts = [
            "Layak dilatih: {$number($readiness['trainable_total'])} baris (valid {$number($readiness['valid'])}, hoaks {$number($readiness['hoax'])}).",
            "Meragukan (tidak dipakai): {$number($readiness['meragukan'])} baris.",
            'Ambang minimum per kelas: '.$number($readiness['minimum_per_class']).' baris — '
                .($readiness['meets_minimum'] ? 'terpenuhi untuk valid dan hoaks.' : 'belum terpenuhi untuk kedua kelas.'),
        ];

        $notes = $readiness['warnings'] === []
            ? ['Sebaran kelas berada dalam ambang yang ditetapkan. Ambang ini placeholder, bukan rekomendasi statistik.']
            : $readiness['warnings'];

        return Section::make('Kesiapan data latih')
            ->description('Dihitung dari baris Data Kurasi yang sudah diverifikasi. Angka ini belum berarti model sudah dilatih ulang.')
            ->schema([
                // One column: a two-column list interleaves the facts and reads out
                // of order at narrow widths and with a screen reader.
                UnorderedList::make(array_map(fn (string $line): Text => Text::make($line), $facts))
                    ->columns(1)
                    ->extraAttributes(['data-curation-readiness' => true]),
                UnorderedList::make(array_map(fn (string $note): Text => Text::make($note), $notes))
                    ->columns(1),
            ])
            ->columnSpanFull();
    }
}
