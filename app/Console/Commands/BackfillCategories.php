<?php

namespace App\Console\Commands;

use App\Contracts\CategoryClassifier;
use App\Models\DetectionResult;
use Illuminate\Console\Command;

/**
 * Fill `detection_results.category` for results produced before RB.4.
 *
 * Only rows with `category IS NULL` that still have analysis text are touched.
 * Nothing user-authored is printed or logged: the summary contains counts only.
 * The command is safe to re-run because categorized rows are never selected
 * again, and it never changes labels, confidence, or explanations.
 */
class BackfillCategories extends Command
{
    protected $signature = 'categories:backfill
                            {--dry-run : Report what would be categorized without writing}
                            {--limit= : Stop after this many submissions}
                            {--chunk=100 : Rows fetched per database chunk}';

    protected $description = 'Fill the automatic news category for older detection results';

    private const MAX_TEXT_LENGTH = 4000;

    public function handle(CategoryClassifier $classifier): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $limit = $this->option('limit');
        $limit = $limit === null || $limit === '' ? null : max(0, (int) $limit);
        $chunk = max(1, (int) ($this->option('chunk') ?? 100));

        if ($limit === 0) {
            $this->info('Tidak ada yang diproses (--limit=0).');

            return self::SUCCESS;
        }

        $processed = 0;
        $skipped = 0;
        $failed = 0;
        $remaining = $limit;

        $query = DetectionResult::query()
            ->whereNull('category')
            ->with('submission:id,extracted_text,translated_text')
            ->orderBy('id');

        $query->chunkById($chunk, function ($results) use (
            $classifier,
            $dryRun,
            $limit,
            &$processed,
            &$skipped,
            &$failed,
            &$remaining,
        ): bool {
            foreach ($results as $result) {
                if ($limit !== null && $remaining <= 0) {
                    return false;
                }

                $text = mb_substr(trim((string) $result->submission?->analysis_text), 0, self::MAX_TEXT_LENGTH);

                if ($text === '') {
                    // No analysis text survives for this row; it cannot be categorized.
                    $skipped++;
                    $remaining = $limit === null ? null : $remaining - 1;

                    continue;
                }

                if ($dryRun) {
                    $processed++;
                    $remaining = $limit === null ? null : $remaining - 1;

                    continue;
                }

                try {
                    $category = $classifier->classify($text);

                    if ($category !== null) {
                        $result->forceFill([
                            'category' => $category->category,
                            'category_score' => round($category->score, 4),
                            'category_version' => $category->version,
                        ])->save();
                        $processed++;
                    } else {
                        $skipped++;
                    }
                } catch (\Throwable) {
                    // Count only: provider messages and text never reach output or logs.
                    $failed++;
                }

                $remaining = $limit === null ? null : $remaining - 1;

                // Throttle politely; tests use the fake classifier and stay fast.
                if ($processed % 50 === 0 && $processed > 0) {
                    usleep(50_000);
                }
            }

            return true;
        });

        $this->info("Diproses: {$processed}");
        $this->info("Dilewati: {$skipped}");
        $this->info("Gagal: {$failed}");

        if ($dryRun) {
            $this->info('Dry run — tidak ada data yang ditulis.');
        }

        return self::SUCCESS;
    }
}
