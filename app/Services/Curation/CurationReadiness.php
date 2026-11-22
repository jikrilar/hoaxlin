<?php

namespace App\Services\Curation;

use App\Models\Dataset;

/**
 * Training-readiness summary for Data Kurasi (T4.4).
 *
 * Counts only rows the training export would actually use: a trainable label
 * (valid/hoax) plus a verifier. `meragukan` is reported separately because it is
 * a curation note, not a training class.
 *
 * The minimum and imbalance numbers come from `config/curation.php` and are the
 * plan's E-5 placeholders. They produce a warning for the admin, never a block:
 * this class has no authority over training and does not claim statistical
 * validity.
 */
final class CurationReadiness
{
    /**
     * @return array{
     *     valid: int,
     *     hoax: int,
     *     meragukan: int,
     *     trainable_total: int,
     *     minimum_per_class: int,
     *     imbalance_ratio: float,
     *     meets_minimum: bool,
     *     balanced: bool,
     *     warnings: list<string>
     * }
     */
    public function summary(): array
    {
        // The contract lives in one place: `Dataset::trainable()`. Re-deriving it
        // here is how a summary starts disagreeing with the export.
        $counts = Dataset::query()
            ->trainable()
            ->selectRaw('label, COUNT(*) as total')
            ->groupBy('label')
            ->pluck('total', 'label')
            ->map(fn ($value): int => (int) $value);

        $valid = $counts['valid'] ?? 0;
        $hoax = $counts['hoax'] ?? 0;
        $trainableTotal = $valid + $hoax;

        // `meragukan` is never trainable, so it is counted separately and on purpose.
        $meragukan = Dataset::query()
            ->where('label', 'meragukan')
            ->whereNotNull('verified_by')
            ->count();

        $minimum = max(0, (int) config('curation.minimum_per_class', 50));
        $ratio = (float) config('curation.imbalance_ratio', 0.7);
        $ratio = ($ratio > 0.0 && $ratio < 1.0) ? $ratio : 0.7;

        $meetsMinimum = $trainableTotal > 0 && $valid >= $minimum && $hoax >= $minimum;
        $balanced = $this->isBalanced($valid, $hoax, $ratio);

        return [
            'valid' => $valid,
            'hoax' => $hoax,
            'meragukan' => $meragukan,
            'trainable_total' => $trainableTotal,
            'minimum_per_class' => $minimum,
            'imbalance_ratio' => $ratio,
            'meets_minimum' => $meetsMinimum,
            'balanced' => $balanced,
            'warnings' => $this->warnings($valid, $hoax, $minimum, $ratio, $meetsMinimum, $balanced),
        ];
    }

    /** Exactly at the ratio is the boundary, not a violation. */
    private function isBalanced(int $valid, int $hoax, float $ratio): bool
    {
        $total = $valid + $hoax;

        if ($total === 0) {
            return true;
        }

        return max($valid, $hoax) / $total <= $ratio;
    }

    /**
     * @return list<string>
     */
    private function warnings(
        int $valid,
        int $hoax,
        int $minimum,
        float $ratio,
        bool $meetsMinimum,
        bool $balanced,
    ): array {
        $warnings = [];

        if ($valid + $hoax === 0) {
            $warnings[] = 'Belum ada baris terverifikasi berlabel valid atau hoax. Data Kurasi belum dapat dipakai melatih model.';

            return $warnings;
        }

        if (! $meetsMinimum) {
            $warnings[] = "Jumlah minimum per kelas belum terpenuhi: {$valid} valid dan {$hoax} hoax, minimal {$minimum} per kelas. Angka ini placeholder dari plan (E-5), bukan rekomendasi statistik.";
        }

        if (! $balanced) {
            $share = (int) round($ratio * 100);
            $complement = 100 - $share;
            $warnings[] = "Sebaran kelas tidak seimbang (ambang {$share}:{$complement}). Pelatihan dengan sebaran ini dapat memiringkan prediksi ke kelas terbanyak.";
        }

        return $warnings;
    }
}
