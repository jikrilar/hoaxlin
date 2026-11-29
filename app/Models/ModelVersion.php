<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use LogicException;

class ModelVersion extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_TRAINING = 'training';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    public const SOURCE_UPLOAD = 'upload';

    public const SOURCE_CURATED = 'curated';

    /**
     * @var list<string>
     */
    public const SOURCES = [self::SOURCE_UPLOAD, self::SOURCE_CURATED];

    /**
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_TRAINING,
        self::STATUS_COMPLETED,
        self::STATUS_FAILED,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'version_name',
        'dataset_path',
        'dataset_source',
        'dataset_checksum',
        'label_counts',
        'total_rows',
        'status',
        'released_at',
        'accuracy',
        'f1_score',
        'baseline_accuracy',
        'baseline_f1_score',
        'training_duration',
        'error_message',
        'is_active',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'dataset_source' => self::SOURCE_UPLOAD,
        'total_rows' => 0,
        'status' => self::STATUS_PENDING,
        'is_active' => false,
    ];

    protected bool $activatingExplicitly = false;

    protected bool $pendingSoleActiveEnforcement = false;

    protected bool $forceReleaseDateChange = false;

    protected function casts(): array
    {
        return [
            'total_rows' => 'integer',
            'accuracy' => 'float',
            'f1_score' => 'float',
            'baseline_accuracy' => 'float',
            'baseline_f1_score' => 'float',
            'training_duration' => 'integer',
            'released_at' => 'datetime',
            'is_active' => 'boolean',
            'label_counts' => 'array',
        ];
    }

    public function setAttribute($key, $value): mixed
    {
        if ($key === 'is_active') {
            $this->activatingExplicitly = filter_var($value, FILTER_VALIDATE_BOOL);
        }

        return parent::setAttribute($key, $value);
    }

    protected static function booted(): void
    {
        static::saving(function (ModelVersion $modelVersion): void {
            $modelVersion->guardReleasedAtIsWriteOnce();

            $modelVersion->pendingSoleActiveEnforcement = $modelVersion->is_active && (
                ! $modelVersion->exists
                || $modelVersion->isDirty('is_active')
                || $modelVersion->activatingExplicitly
            );

            $modelVersion->activatingExplicitly = false;
        });

        static::saved(function (ModelVersion $modelVersion): void {
            $shouldEnforce = $modelVersion->pendingSoleActiveEnforcement;
            $modelVersion->pendingSoleActiveEnforcement = false;

            if (! $shouldEnforce || ! $modelVersion->is_active) {
                return;
            }

            DB::transaction(function () use ($modelVersion): void {
                static::query()
                    ->whereKeyNot($modelVersion->getKey())
                    ->where('is_active', true)
                    ->update(['is_active' => false]);

                static::query()
                    ->whereKey($modelVersion->getKey())
                    ->where('is_active', false)
                    ->update([
                        'is_active' => true,
                        'updated_at' => $modelVersion->freshTimestampString(),
                    ]);
            });
        });
    }

    /**
     * A release date records when a version shipped. It may be filled once and
     * is then immutable through normal Eloquent writes; activation, callback
     * updates and other attribute changes must never move it.
     */
    private function guardReleasedAtIsWriteOnce(): void
    {
        if ($this->forceReleaseDateChange) {
            return;
        }

        if (! $this->exists || ! $this->isDirty('released_at')) {
            return;
        }

        $stored = $this->getOriginal('released_at');
        $incoming = $this->getAttribute('released_at');

        // Unset -> set is the one allowed transition.
        if ($stored === null) {
            return;
        }

        if ($incoming !== null) {
            $storedAt = $stored instanceof \DateTimeInterface ? $stored : Carbon::parse($stored);
            $incomingAt = $incoming instanceof \DateTimeInterface ? $incoming : Carbon::parse($incoming);

            if ($storedAt->getTimestamp() === $incomingAt->getTimestamp()) {
                return;
            }
        }

        throw new LogicException('released_at bersifat write-once dan tidak dapat diubah setelah terisi.');
    }

    /**
     * Replace an already-set release date. Reserved for the explicit,
     * audited `model-versions:set-release-date --force` correction path; normal
     * writes stay write-once.
     */
    public function forceReleaseDate(\DateTimeInterface $date): self
    {
        $this->forceReleaseDateChange = true;

        try {
            $this->forceFill(['released_at' => $date])->save();
        } finally {
            $this->forceReleaseDateChange = false;
        }

        return $this;
    }

    /**
     * Atomically mark this model version as the sole active version.
     */
    public function activate(): self
    {
        return DB::transaction(function (): self {
            if (! $this->exists) {
                $this->is_active = true;
                $this->save();

                return $this->refresh();
            }

            static::query()
                ->whereKeyNot($this->getKey())
                ->where('is_active', true)
                ->update(['is_active' => false]);

            $this->refresh();

            if (! $this->is_active) {
                $this->forceFill(['is_active' => true])->save();
            }

            return $this->refresh();
        });
    }

    /**
     * Activate a version by model instance or primary key and deactivate all others.
     */
    public static function activateVersion(self|int $version): self
    {
        $record = $version instanceof self
            ? $version
            : static::query()->findOrFail($version);

        return $record->activate();
    }

    public static function currentActive(): ?self
    {
        return static::query()->where('is_active', true)->first();
    }

    /** Versions trained from verified Data Kurasi rather than an uploaded file. */
    public function scopeFromCuration(Builder $query): void
    {
        $query->where('dataset_source', self::SOURCE_CURATED);
    }

    public function isFromCuration(): bool
    {
        return $this->dataset_source === self::SOURCE_CURATED;
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeWithStatus(Builder $query, string $status): void
    {
        $query->where('status', $status);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isTraining(): bool
    {
        return $this->status === self::STATUS_TRAINING;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }
}
