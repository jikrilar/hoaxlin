<?php

namespace App\Filament\Support;

use App\Enums\DetectionLabel;
use App\Enums\EventOutcome;
use App\Enums\InputType;
use App\Enums\ProcessingStage;
use App\Enums\SubmissionStatus;
use App\Models\AdminLog;
use App\Models\Dataset;
use App\Models\ModelVersion;
use App\Models\Submission;
use App\Models\SubmissionProcessingEvent;
use App\Models\User;
use App\Services\Pipeline\PipelineFailureReporter;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

/** An explicit projection of operational data, never a dump of log payloads. */
final class MonitoringPresentation
{
    public const EVENTS_NOTICE = 'Catatan tahap, hasil operasi, dan waktu pemeriksaan. Status operasi bukan penilaian benar atau palsu atas informasi.';

    public const LOGS_NOTICE = 'Catatan tindakan administrasi yang tersimpan, beserta target dan waktu operasi.';

    public const METADATA_NOTICE = 'Hanya metadata operasional yang dikenali ditampilkan. Nilai teks bebas, data sensitif, dan payload provider disembunyikan; data tersimpan tidak diubah.';

    private const HIDDEN = '[nilai disembunyikan]';

    public static function stage(?string $state): string
    {
        return ProcessingStage::tryFrom($state ?? '')?->label() ?? 'Tahap tidak dikenali';
    }

    public static function outcome(?string $state): string
    {
        return EventOutcome::tryFrom($state ?? '')?->label() ?? 'Hasil operasi tidak dikenali';
    }

    public static function action(?string $state): string
    {
        return match ($state) {
            'create' => 'Buat', 'update' => 'Ubah', 'delete' => 'Hapus',
            'login' => 'Masuk', 'dataset_updated' => 'Pembaruan dataset', 'user_updated' => 'Pembaruan pengguna',
            'system_configuration_updated' => 'Pembaruan konfigurasi',
            'submission_retried' => 'Pemeriksaan dicoba ulang',
            'feedback_reviewed' => 'Umpan balik ditinjau',
            'table_exported' => 'Tabel diekspor',
            'curation_imported' => 'Impor Data Kurasi',
            'feedback_curated' => 'Umpan balik dikurasi',
            'curation_verified' => 'Data kurasi diverifikasi',
            'curation_label_changed' => 'Label data kurasi diubah',
            default => 'Tindakan tidak dikenali',
        };
    }

    public static function actionColor(?string $state): string
    {
        return match ($state) {
            'delete' => 'danger',
            'update', 'dataset_updated', 'user_updated', 'system_configuration_updated', 'submission_retried', 'feedback_reviewed', 'curation_imported', 'feedback_curated', 'curation_verified', 'curation_label_changed' => 'warning',
            'create', 'login' => 'success',
            default => 'gray',
        };
    }

    public static function actionIcon(?string $state): BackedEnum
    {
        return match ($state) {
            'create' => Heroicon::OutlinedPlusCircle,
            'update', 'dataset_updated', 'user_updated', 'system_configuration_updated' => Heroicon::OutlinedPencilSquare,
            'submission_retried' => Heroicon::OutlinedArrowPath,
            'feedback_reviewed' => Heroicon::OutlinedCheckCircle,
            'table_exported' => Heroicon::OutlinedArrowDownTray,
            'curation_imported' => Heroicon::OutlinedArrowUpTray,
            'feedback_curated' => Heroicon::OutlinedRectangleStack,
            'curation_verified' => Heroicon::OutlinedCheckBadge,
            'curation_label_changed' => Heroicon::OutlinedTag,
            'delete' => Heroicon::OutlinedTrash,
            'login' => Heroicon::OutlinedShieldCheck,
            default => Heroicon::OutlinedQuestionMarkCircle,
        };
    }

    public static function target(?string $state): string
    {
        return in_array($state, ['users', 'datasets', 'submissions', 'model_versions', 'feedback', 'system'], true) ? $state : 'Target tidak dikenali';
    }

    public static function service(?string $state): string
    {
        return in_array($state, ['laravel', 'stored', 'article-parser', 'article', 'bert', 'openai', 'rag', 'watchdog', 'database', 'filesystem', 'pipeline', 'provider'], true)
            ? $state : 'Layanan tidak dikenali';
    }

    public static function errorCode(?string $state): string
    {
        return in_array($state, [
            PipelineFailureReporter::DEPENDENCY_UNAVAILABLE, PipelineFailureReporter::PROVIDER_REQUEST_REJECTED,
            PipelineFailureReporter::PERSISTENCE_ERROR, PipelineFailureReporter::MEDIA_IO_ERROR,
            PipelineFailureReporter::PIPELINE_CONFIGURATION_ERROR, PipelineFailureReporter::UNKNOWN_ERROR,
            'STALE_PROCESSING', 'STALE_RECOVERY_UNSAFE',
        ], true) ? $state : 'Kode tidak dikenali';
    }

    public static function duration(mixed $state): ?string
    {
        $value = self::unsignedInteger($state);

        return $value === null ? null : number_format($value, 0, ',', '.').' ms';
    }

    public static function eventMetadata(SubmissionProcessingEvent $record): string
    {
        $metadata = $record->metadata;
        $safe = [];
        foreach (['cached', 'translated', 'result_count', 'stale_after_minutes', 'error_reference', 'source_language', 'model', 'model_version', 'recovery_job', 'queue'] as $key) {
            if (! is_array($metadata) || ! array_key_exists($key, $metadata)) {
                continue;
            }
            $value = $metadata[$key];
            $safe[$key] = match ($key) {
                'cached', 'translated' => is_bool($value) ? $value : self::HIDDEN,
                'result_count', 'stale_after_minutes' => self::unsignedInteger($value) ?? self::HIDDEN,
                'error_reference' => is_string($value) && preg_match('/\A[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}\z/i', $value) ? $value : self::HIDDEN,
                'source_language' => is_string($value) && preg_match('/\A[a-z]{2,3}(?:-[A-Z]{2})?\z/', $value) ? $value : self::HIDDEN,
                'recovery_job' => in_array($value, ['ProcessSubmission', 'ClassifySubmission'], true) ? $value : self::HIDDEN,
                'queue' => in_array($value, ['default', 'extraction', 'inference', 'retrieval', 'explanation'], true) ? $value : self::HIDDEN,
                default => self::HIDDEN,
            };
        }

        return self::metadataText($metadata, $safe);
    }

    public static function logMetadata(AdminLog $record): string
    {
        $metadata = $record->metadata;
        $safe = [];
        if (is_array($metadata) && array_key_exists('model', $metadata)) {
            $safe['model'] = in_array($metadata['model'], [User::class, Dataset::class, Submission::class, ModelVersion::class], true) ? $metadata['model'] : self::HIDDEN;
        }
        if (is_array($metadata) && array_key_exists('source', $metadata)) {
            $safe['source'] = $metadata['source'] === 'seeder' ? 'seeder' : self::HIDDEN;
        }
        if (is_array($metadata) && array_key_exists('changes', $metadata)) {
            $safe['changes'] = self::changes($record->target_table, $metadata['changes']);
        }
        if (is_array($metadata) && array_key_exists('rows', $metadata)) {
            $safe['rows'] = self::unsignedInteger($metadata['rows']) ?? self::HIDDEN;
        }
        if (is_array($metadata) && array_key_exists('count', $metadata)) {
            $safe['count'] = self::unsignedInteger($metadata['count']) ?? self::HIDDEN;
        }
        if (is_array($metadata) && array_key_exists('submission_ids', $metadata)) {
            $ids = $metadata['submission_ids'];
            $safe['submission_ids'] = is_array($ids) && $ids !== [] && array_is_list($ids)
                ? array_values(array_filter(array_map(fn ($id): ?int => self::unsignedInteger($id), $ids), fn (?int $id): bool => $id !== null))
                : self::HIDDEN;
        }
        if (is_array($metadata) && array_key_exists('feedback_ids', $metadata)) {
            $ids = $metadata['feedback_ids'];
            $safe['feedback_ids'] = is_array($ids) && $ids !== [] && array_is_list($ids)
                ? array_values(array_filter(array_map(fn ($id): ?int => self::unsignedInteger($id), $ids), fn (?int $id): bool => $id !== null))
                : self::HIDDEN;
        }

        return self::metadataText($metadata, $safe);
    }

    private static function changes(?string $table, mixed $changes): mixed
    {
        if ($changes === null) {
            return null;
        }
        if (! is_array($changes)) {
            return self::HIDDEN;
        }
        $fields = match ($table) {
            'users' => ['id', 'name', 'email', 'is_admin', 'email_verified_at', 'created_at', 'updated_at'],
            'datasets' => ['id', 'label', 'origin', 'feedback_id', 'submission_id', 'verified_by', 'verified_at', 'created_at', 'updated_at'],
            'submissions' => ['id', 'user_id', 'input_type', 'raw_input', 'extracted_text', 'source_language', 'translated_text', 'translation_provider', 'translation_model', 'translation_cached', 'translation_input_tokens', 'translation_output_tokens', 'translation_estimated_cost_usd', 'media_path', 'source_url', 'status', 'failure_reason', 'processing_stage', 'processing_started_at', 'processing_completed_at', 'last_error_service', 'last_error_code', 'attempt_count', 'pipeline_version', 'created_at', 'updated_at'],
            'model_versions' => ['id', 'version_name', 'dataset_path', 'total_rows', 'status', 'accuracy', 'f1_score', 'baseline_accuracy', 'baseline_f1_score', 'training_duration', 'error_message', 'is_active', 'created_at', 'updated_at'],
            default => [],
        };
        $safe = [];
        foreach ($fields as $field) {
            if (! array_key_exists($field, $changes)) {
                continue;
            }
            $value = $changes[$field];
            $safe[$field] = match ($field) {
                'id', 'user_id', 'verified_by', 'feedback_id', 'submission_id', 'attempt_count', 'translation_input_tokens', 'translation_output_tokens', 'total_rows', 'training_duration' => $value === null ? null : (self::unsignedInteger($value) ?? self::HIDDEN),
                'origin' => is_string($value) && in_array($value, Dataset::ORIGINS, true) ? $value : self::HIDDEN,
                'is_admin', 'translation_cached', 'is_active' => in_array($value, [true, false, 0, 1, '0', '1'], true) ? (bool) $value : self::HIDDEN,
                'label' => is_string($value) ? (DetectionLabel::tryFrom($value)?->value ?? self::HIDDEN) : self::HIDDEN,
                'input_type' => is_string($value) ? (InputType::tryFrom($value)?->value ?? self::HIDDEN) : self::HIDDEN,
                'status' => $table === 'model_versions'
                    ? (is_string($value) && in_array($value, ModelVersion::STATUSES, true) ? $value : self::HIDDEN)
                    : (is_string($value) ? (SubmissionStatus::tryFrom($value)?->value ?? self::HIDDEN) : self::HIDDEN),
                'processing_stage' => is_string($value) ? (ProcessingStage::tryFrom($value)?->value ?? self::HIDDEN) : self::HIDDEN,
                'version_name' => is_string($value) && ! str_contains($value, '..') && preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]{0,63}\z/', $value) ? $value : self::HIDDEN,
                'accuracy', 'f1_score', 'baseline_accuracy', 'baseline_f1_score' => $value === null ? null : (self::unitFloat($value) ?? self::HIDDEN),
                default => self::HIDDEN,
            };
        }

        return $safe ?: self::HIDDEN;
    }

    private static function unsignedInteger(mixed $value): ?int
    {
        if (! is_int($value) && ! is_string($value)) {
            return null;
        }
        $integer = filter_var($value, FILTER_VALIDATE_INT);

        return $integer !== false && $integer >= 0 ? $integer : null;
    }

    private static function unitFloat(mixed $value): ?float
    {
        if (is_bool($value) || (! is_int($value) && ! is_float($value) && ! is_string($value))) {
            return null;
        }
        $float = filter_var($value, FILTER_VALIDATE_FLOAT);
        if ($float === false || ! is_finite($float) || $float < 0.0 || $float > 1.0) {
            return null;
        }

        return round($float, 6);
    }

    private static function metadataText(mixed $metadata, array $safe): string
    {
        if ($metadata === null || $metadata === []) {
            return 'Metadata tidak tersedia.';
        }

        return $safe === [] ? 'Tidak ada metadata operasional yang dapat ditampilkan.'
            : json_encode($safe, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
