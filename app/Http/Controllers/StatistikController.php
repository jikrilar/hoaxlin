<?php

namespace App\Http\Controllers;

use App\Models\Submission;
use App\Services\Models\ModelReleaseInfo;
use App\Support\NewsCategory;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StatistikController extends Controller
{
    public function index(ModelReleaseInfo $releaseInfo): View
    {
        $timezone = config('app.timezone');
        $generatedAt = now($timezone)->toImmutable();
        $monthStart = $generatedAt->startOfMonth();

        $trend = collect(range(11, 0))->map(function ($m) use ($monthStart) {
            $date = $monthStart->subMonths($m);
            $next = $date->addMonth();

            return [
                'label' => $date->format('M Y'),
                'month' => $date->format('Y-m'),
                'display_label' => $date->locale('id')->translatedFormat('F Y'),
                'total' => $this->submissionsInMonth($date, $next)->count(),
                'hoax' => $this->submissionsInMonth($date, $next)
                    ->whereHas('detectionResult', fn ($q) => $q->where('label', 'hoax'))
                    ->count(),
                'valid' => $this->submissionsInMonth($date, $next)
                    ->whereHas('detectionResult', fn ($q) => $q->where('label', 'valid'))
                    ->count(),
            ];
        });

        $byLabel = DB::table('submissions')
            ->join('detection_results', 'submissions.id', '=', 'detection_results.submission_id')
            ->select('detection_results.label', DB::raw('count(*) as c'))
            ->groupBy('detection_results.label')
            ->pluck('c', 'label')
            ->all();

        // One aggregate query: category x label. `category` is indexed and nullable;
        // null rows are reported separately so the totals always reconcile.
        $categoryRows = DB::table('detection_results')
            ->select('category', 'label', DB::raw('count(*) as c'))
            ->groupBy('category', 'label')
            ->get();

        $byCategory = $this->categoryBreakdown($categoryRows);

        $period = [
            'start' => $monthStart->subMonths(11),
            'end_exclusive' => $monthStart->addMonth(),
            'generated_at' => $generatedAt,
            'timezone' => $timezone,
        ];

        return view('statistik', [
            'trend' => $trend,
            'byLabel' => $byLabel,
            'byCategory' => $byCategory,
            'period' => $period,
            'activeModel' => $releaseInfo->active(),
        ]);
    }

    /**
     * Group `category x label` counts into one row per category, ordered by total.
     *
     * Null categories become the explicit "Belum dikategorikan" row so the sum of
     * all rows equals the label distribution. Slugs that are no longer declared in
     * config stay visible (labelled as unknown) rather than being folded away.
     *
     * @param  Collection<int, object{category: ?string, label: string, c: int|string}>  $rows
     * @return list<array{slug: string, label: string, counts: array{hoax: int, valid: int, meragukan: int, total: int}}>
     */
    private function categoryBreakdown(Collection $rows): array
    {
        $buckets = [];

        foreach ($rows as $row) {
            $slug = is_string($row->category) && trim($row->category) !== '' ? trim($row->category) : '';
            $count = (int) $row->c;
            $label = (string) $row->label;

            $buckets[$slug] ??= ['hoax' => 0, 'valid' => 0, 'meragukan' => 0, 'total' => 0];
            $buckets[$slug]['total'] += $count;

            if (in_array($label, ['hoax', 'valid', 'meragukan'], true)) {
                $buckets[$slug][$label] += $count;
            }
        }

        $breakdown = [];
        foreach ($buckets as $slug => $counts) {
            $breakdown[] = [
                'slug' => (string) $slug,
                'label' => $slug === '' ? 'Belum dikategorikan' : NewsCategory::label($slug),
                'counts' => $counts,
            ];
        }

        usort($breakdown, fn (array $a, array $b): int => [$b['counts']['total'], $a['label']] <=> [$a['counts']['total'], $b['label']]);

        return $breakdown;
    }

    /**
     * Build a half-open monthly range so the next month's first instant is
     * never counted in both buckets. Boundaries are calculated in the
     * application timezone configured for the deployment.
     */
    private function submissionsInMonth(CarbonImmutable $monthStart, CarbonImmutable $nextMonthStart): Builder
    {
        return Submission::query()
            ->where('created_at', '>=', $monthStart)
            ->where('created_at', '<', $nextMonthStart);
    }
}
