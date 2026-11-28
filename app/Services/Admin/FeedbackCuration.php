<?php

namespace App\Services\Admin;

use App\Models\AdminLog;
use App\Models\Dataset;
use App\Models\Feedback;
use App\Models\Submission;
use App\Support\CurationTextNormalizer;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * "Tambahkan ke Data Kurasi" for feedback (T4.3).
 *
 * Nothing here runs on a model event. A feedback row, a completed submission, or
 * a new detection result never promotes itself into training data; only an admin
 * pressing the action in the panel creates a curated row.
 *
 * The suggested text is the exact classifier input, not the raw submission:
 * `Submission::analysis_text` (translation first, extraction fallback) truncated
 * to `services.bert.max_text_length` — the same expression `ClassifySubmission`
 * feeds the model. The admin may edit it before saving, which is how personal
 * data is removed.
 */
final class FeedbackCuration
{
    public const AUDIT_ACTION = 'feedback_curated';

    /** Minimum text length, matching the manual Data Kurasi form. */
    public const MIN_TEXT_LENGTH = 10;

    /**
     * The text the classifier actually read for this feedback's submission.
     *
     * Returns an empty string when the submission has no analysable text, so the
     * admin sees an empty box instead of a misleading prefill.
     */
    public function sourceText(Feedback $feedback): string
    {
        $submission = $feedback->submission;

        if (! $submission instanceof Submission) {
            return '';
        }

        $analysis = (string) $submission->analysis_text;
        $limit = (int) config('services.bert.max_text_length', 20000);

        if ($limit < 1) {
            return '';
        }

        return mb_strlen($analysis) > $limit
            ? mb_substr(trim($analysis), 0, $limit)
            : $analysis;
    }

    /** A row may only be promoted from feedback on a finished check. */
    public function isEligible(Feedback $feedback): bool
    {
        $submission = $feedback->submission;

        return $submission instanceof Submission
            && $submission->isCompleted()
            && ! $this->alreadyCurated($feedback);
    }

    public function alreadyCurated(Feedback $feedback): bool
    {
        return Dataset::query()->where('feedback_id', $feedback->getKey())->exists();
    }

    /**
     * Field-level reason the text cannot be saved, or null when it can.
     *
     * Kept next to `promote()` so the form rule and the write path agree; the
     * write path still enforces it, because a rule is a UX affordance and the
     * unique index is the actual guarantee.
     */
    public function textProblem(Feedback $feedback, string $text): ?string
    {
        $text = trim($text);

        if (mb_strlen($text) < self::MIN_TEXT_LENGTH) {
            return 'Teks kurasi minimal '.self::MIN_TEXT_LENGTH.' karakter.';
        }

        $maxLength = max(self::MIN_TEXT_LENGTH, (int) config('curation.max_text_length', 20000));

        if (mb_strlen($text) > $maxLength) {
            return "Teks kurasi maksimal {$maxLength} karakter.";
        }

        if ($this->alreadyCurated($feedback)) {
            return 'Umpan balik ini sudah ditambahkan ke Data Kurasi.';
        }

        $hash = CurationTextNormalizer::hash($text);

        if (Dataset::query()->where('content_hash', $hash)->exists()) {
            return 'Teks ini sudah ada di Data Kurasi.';
        }

        return null;
    }

    /**
     * Persist one curated row from this feedback.
     *
     * @return array{dataset: Dataset, reviewed: bool}
     *
     * @throws InvalidArgumentException when the text is unusable or duplicates an existing row
     */
    public function promote(Feedback $feedback, string $text, string $label): array
    {
        $admin = auth()->user();

        if ($admin === null || ! $admin->is_admin) {
            throw new InvalidArgumentException('Hanya admin yang dapat menambahkan data kurasi.');
        }

        $text = trim($text);

        $maxLength = max(self::MIN_TEXT_LENGTH, (int) config('curation.max_text_length', 20000));

        if (mb_strlen($text) < self::MIN_TEXT_LENGTH) {
            throw new InvalidArgumentException('Teks kurasi minimal '.self::MIN_TEXT_LENGTH.' karakter.');
        }

        if (mb_strlen($text) > $maxLength) {
            throw new InvalidArgumentException("Teks kurasi maksimal {$maxLength} karakter.");
        }

        if (! in_array($label, ['valid', 'hoax', 'meragukan'], true)) {
            throw new InvalidArgumentException('Pilih label Data Kurasi yang tersedia.');
        }

        $submission = $feedback->submission;

        if (! $submission instanceof Submission || ! $submission->isCompleted()) {
            throw new InvalidArgumentException('Data kurasi hanya dapat diambil dari pemeriksaan yang sudah selesai.');
        }

        if ($this->alreadyCurated($feedback)) {
            throw new InvalidArgumentException('Umpan balik ini sudah ditambahkan ke Data Kurasi.');
        }

        try {
            return DB::transaction(function () use ($feedback, $submission, $text, $label, $admin): array {
                $dataset = Dataset::create([
                    'text' => $text,
                    'label' => $label,
                    'source' => 'Umpan balik pengguna #'.$feedback->getKey(),
                    'origin' => 'feedback',
                    'feedback_id' => $feedback->getKey(),
                    'submission_id' => $submission->getKey(),
                    'verified_by' => null,
                ]);

                // Promotion implies the admin has now read this feedback, so the
                // review columns are claimed with the same conditional UPDATE the
                // review action uses — without a second audit line.
                $reviewed = app(FeedbackReview::class)->claim($feedback);

                $this->recordAudit($dataset, $feedback, $admin->getKey());

                return ['dataset' => $dataset, 'reviewed' => $reviewed];
            });
        } catch (UniqueConstraintViolationException) {
            // The unique content_hash index is the real guard; a racing insert
            // loses here and is reported as a duplicate instead of a server error.
            throw new InvalidArgumentException('Teks ini sudah ada di Data Kurasi.');
        }
    }

    /**
     * Allowlist only: the dataset and feedback identities. The curated text, the
     * user's comment, and the submission content are never copied into the log.
     */
    private function recordAudit(Dataset $dataset, Feedback $feedback, int $adminId): void
    {
        AdminLog::create([
            'admin_id' => $adminId,
            'action' => self::AUDIT_ACTION,
            'target_table' => 'datasets',
            'target_id' => $dataset->getKey(),
            'metadata' => [
                'dataset_id' => (int) $dataset->getKey(),
                'feedback_id' => (int) $feedback->getKey(),
                'submission_id' => (int) $feedback->submission_id,
                'origin' => 'feedback',
            ],
        ]);
    }
}
