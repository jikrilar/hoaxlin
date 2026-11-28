<?php

namespace App\Filament\Resources\Submissions\Pages;

use App\Filament\Actions\RetrySubmissionAction;
use App\Filament\Resources\Submissions\SubmissionResource;
use Filament\Resources\Pages\ViewRecord;

class ViewSubmission extends ViewRecord
{
    protected static string $resource = SubmissionResource::class;

    protected ?string $subheading = 'Catatan input dan tahap pemeriksaan. Hasil model yang belum final tidak ditampilkan sebagai hasil pemeriksaan.';

    protected function getHeaderActions(): array
    {
        return [
            RetrySubmissionAction::make(),
        ];
    }
}
