<?php

namespace Database\Seeders;

use App\Models\ModelVersion;
use App\Services\Bert\BertTrainingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class ModelVersionSeeder extends Seeder
{
    public const BASELINE_TOTAL_ROWS = 7816;

    public const BASELINE_EVALUATION_SAMPLES = 781;

    public function run(): void
    {
        $otherActiveExists = ModelVersion::query()
            ->where('version_name', '!=', BertTrainingService::BASELINE_VERSION)
            ->where('is_active', true)
            ->exists();

        $baseline = ModelVersion::query()->firstOrNew(
            ['version_name' => BertTrainingService::BASELINE_VERSION],
        );

        // The baseline release date comes only from owner-supplied config. It is
        // filled once and never moved afterwards; an empty config leaves it null.
        if ($baseline->released_at === null) {
            $releasedAt = $this->configuredReleaseDate();

            if ($releasedAt !== null) {
                $baseline->released_at = $releasedAt;
            }
        }

        $baseline->fill([
            'dataset_path' => null,
            'total_rows' => self::BASELINE_TOTAL_ROWS,
            'status' => ModelVersion::STATUS_COMPLETED,
            'accuracy' => 1.0,
            'f1_score' => 1.0,
            'baseline_accuracy' => 1.0,
            'baseline_f1_score' => 1.0,
            'training_duration' => null,
            'error_message' => null,
            'is_active' => ! $otherActiveExists,
        ])->save();
    }

    private function configuredReleaseDate(): ?Carbon
    {
        $value = config('services.bert.baseline_released_at');

        if (! is_string($value) || ! preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $value)) {
            return null;
        }

        $date = Carbon::createFromFormat('!Y-m-d', $value, config('app.timezone'));

        return $date !== false && $date->format('Y-m-d') === $value ? $date : null;
    }
}
