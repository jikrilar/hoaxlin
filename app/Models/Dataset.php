<?php

namespace App\Models;

use App\Rules\AdminUser;
use App\Support\CurationTextNormalizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Validator;

/**
 * One curated row in the admin "Data Kurasi" catalog.
 *
 * This model maps the `datasets` TABLE. It has nothing to do with the
 * `datasets` FILESYSTEM DISK (storage/app/datasets), which holds the CSV files
 * BERT training reads. Same word, two different things — do not conflate them.
 *
 * Trainability contract (PLAN Tahap 4): a row may be exported for training only
 * when its label is `valid` or `hoax` AND it has a verifier. `meragukan` is a
 * curation note, never a training label (BertCsvValidator rejects it too).
 */
class Dataset extends Model
{
    use HasFactory;

    public const ORIGINS = ['manual', 'import', 'feedback'];

    public const LABELS = ['valid', 'hoax', 'meragukan'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'text',
        'label',
        'source',
        'origin',
        'feedback_id',
        'submission_id',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Dataset $dataset): void {
            Validator::make(
                ['verified_by' => $dataset->verified_by],
                ['verified_by' => ['nullable', new AdminUser]],
            )->validate();

            // Hash is derived, never accepted from a form or an import file.
            $dataset->content_hash = CurationTextNormalizer::hash((string) $dataset->text);

            // The verification timestamp follows the verifier, so the two can
            // never disagree about whether a row was reviewed.
            if ($dataset->isDirty('verified_by')) {
                $dataset->verified_at = $dataset->verified_by === null ? null : now();
            }
        });
    }

    public function scopeWithLabel(Builder $query, string $label): void
    {
        $query->where('label', $label);
    }

    public function scopeVerified(Builder $query): void
    {
        $query->whereNotNull('verified_by');
    }

    public function scopeUnverified(Builder $query): void
    {
        $query->whereNull('verified_by');
    }

    /** Rows the training export may use: a trainable label and a verifier. */
    public function scopeTrainable(Builder $query): void
    {
        $query->whereIn('label', ['valid', 'hoax'])->whereNotNull('verified_by');
    }

    /** Rows still waiting for an admin to verify them. */
    public function scopeNeedsVerification(Builder $query): void
    {
        $query->whereNull('verified_by');
    }

    public function scopeFromSource(Builder $query, string $source): void
    {
        $query->where('source', $source);
    }

    public function isTrainable(): bool
    {
        return in_array($this->label, ['valid', 'hoax'], true) && $this->verified_by !== null;
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function feedback(): BelongsTo
    {
        return $this->belongsTo(Feedback::class);
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }
}
