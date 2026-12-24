<?php

namespace App\Modules\Climate\Application;

use App\Models\FarmPlot;
use App\Models\ParcelFieldAssessment;
use App\Models\User;
use App\Support\MunicipalityAccess;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Counts how often saved satellite decline warnings agreed with a later field check.
 *
 * Reads only saved satellite history (a cache read, never a provider request) and
 * recorded field checks inside the account's municipality scope. Saved boundaries
 * are read server-side solely to locate each parcel's history (it is keyed by the
 * boundary) and are never returned. Output is aggregate counts and definitions.
 */
final class SatelliteWarningConfirmations
{
    /** A field check counts only when its visit date is within this many days after the warning. */
    public const CONFIRMATION_WINDOW_DAYS = 30;

    /** Below this many field-checked warnings no agreement share is shown ("too few to judge"). */
    public const MINIMUM_CHECKED_WARNINGS = 20;

    /** Most recently added mapped parcels examined per page view. */
    public const MAX_PARCELS = 2000;

    /** Field checks read per batch of parcels with warnings. */
    public const MAX_FIELD_CHECKS_PER_BATCH = 5000;

    /** Indices that drive decline warnings, as in ParcelVisitPriority. */
    public const DECLINE_INDICES = ['ndvi', 'ndmi'];

    public function __construct(private MunicipalityAccess $access, private ParcelSatelliteHistory $history) {}

    /** @return array<string, mixed> */
    public function summarize(User $user): array
    {
        $today = CarbonImmutable::now('UTC')->startOfDay();
        $mapped = $this->scopedParcels($user);
        $total = (clone $mapped)->count();
        $ids = (clone $mapped)->orderByDesc('farm_plots.id')->limit(self::MAX_PARCELS)
            ->pluck('farm_plots.id')->map(fn ($id): int => (int) $id)->all();
        $installed = Schema::hasTable('parcel_field_assessments');
        $counts = ['confirmed' => 0, 'not_confirmed' => 0, 'no_field_check' => 0];
        $withHistory = 0;

        foreach (array_chunk($ids, ParcelVisitPriority::BATCH) as $chunk) {
            // Re-apply the scope: a parcel moved to another office since the ID read is skipped.
            $plots = $this->scopedParcels($user)->whereIn('farm_plots.id', $chunk)
                ->with('farmer:id,municipality_id')->get(['farm_plots.id', 'farm_plots.farmer_id', 'farm_plots.polygon_json'])
                ->keyBy('id');
            $warnings = [];
            foreach ($this->history->forPlots($plots) as $plotId => $history) {
                if (array_filter(array_intersect_key($history, array_flip(self::DECLINE_INDICES))) !== []) {
                    $withHistory++;
                }
                $dates = $this->warningDates($history);
                if ($dates !== []) {
                    $warnings[$plotId] = $dates;
                }
            }
            if ($warnings === []) {
                continue;
            }
            $checks = $installed ? $this->fieldChecks($user, $warnings) : collect();
            foreach ($warnings as $plotId => $dates) {
                foreach ($dates as $date) {
                    $counts[$this->outcome($plots->get($plotId), $date, $checks->get($plotId, collect()))]++;
                }
            }
        }

        $warningsTotal = array_sum($counts);
        $checked = $counts['confirmed'] + $counts['not_confirmed'];
        $judgeable = $checked >= self::MINIMUM_CHECKED_WARNINGS;

        return [
            'period' => ['from' => $today->subDays(ParcelSatelliteHistory::KEEP_DAYS)->toDateString(), 'to' => $today->toDateString()],
            'parcels' => ['mapped' => $total, 'examined' => count($ids), 'with_history' => $withHistory],
            'truncated' => $total > count($ids),
            'field_checks_installed' => $installed,
            'warnings' => $warningsTotal, 'counts' => $counts, 'checked' => $checked,
            'judgeable' => $judgeable,
            'confirmed_percent' => $judgeable ? (int) round(100 * $counts['confirmed'] / $checked) : null,
            'window_days' => self::CONFIRMATION_WINDOW_DAYS, 'minimum' => self::MINIMUM_CHECKED_WARNINGS,
            'definitions' => $this->definitions(),
        ];
    }

    /** Parcels with a saved boundary whose current farmer is inside the account's scope. */
    private function scopedParcels(User $user): Builder
    {
        return FarmPlot::query()->whereNotNull('farm_plots.polygon_json')
            ->whereHas('farmer', function (Builder $query) use ($user): void {
                $this->access->scope($query, $user, 'farmers.municipality_id');
            });
    }

    /**
     * Warning dates for one parcel's saved history.
     *
     * Applies the parcel-page comparison to every saved NDVI/NDMI picture: the previous
     * picture is the nearest earlier one of the same series at least the minimum gap
     * away, and it must be within the maximum gap. A fall of at least the visit-priority
     * threshold is a decline. Declines on one parcel within the confirmation window
     * of a counted warning merge into it, so one field visit is not counted twice.
     *
     * @param  array<string, list<array<string, mixed>>>  $history
     * @return list<string>
     */
    private function warningDates(array $history): array
    {
        $minimum = (int) config('agronomy.satellite_minimum_gap_days', 3);
        $maximum = (int) config('agronomy.satellite_maximum_gap_days', 45);
        $declines = [];
        foreach (self::DECLINE_INDICES as $index) {
            $series = [];
            foreach ($history[$index] ?? [] as $row) {
                $series[$row['series_key']][] = $row;
            }
            foreach ($series as $rows) {
                usort($rows, fn (array $a, array $b): int => strcmp($a['date'], $b['date']));
                foreach ($rows as $position => $row) {
                    $date = ParcelSuitability::date($row['date']);
                    for ($earlier = $position - 1; $earlier >= 0; $earlier--) {
                        $gap = ParcelSuitability::date($rows[$earlier]['date'])->diffInDays($date);
                        if ($gap < $minimum) {
                            continue;
                        }
                        $delta = round($row['mean'] - $rows[$earlier]['mean'], 6);
                        if ($gap <= $maximum && is_finite($delta) && $delta <= -ParcelVisitPriority::DECLINE_THRESHOLD) {
                            $declines[$row['date']] = true;
                        }
                        break;
                    }
                }
            }
        }
        ksort($declines);
        $warnings = [];
        $open = null;
        foreach (array_keys($declines) as $date) {
            $parsed = ParcelSuitability::date($date);
            if ($open === null || $open->diffInDays($parsed) > self::CONFIRMATION_WINDOW_DAYS) {
                $warnings[] = $date;
                $open = $parsed;
            }
        }

        return $warnings;
    }

    /**
     * Bounded, scoped field checks for the parcels that have warnings, ordered by visit date.
     *
     * @param  array<int, list<string>>  $warnings
     * @return Collection<int, Collection<int, ParcelFieldAssessment>>
     */
    private function fieldChecks(User $user, array $warnings): Collection
    {
        $dates = array_merge(...array_values($warnings));
        $from = min($dates);
        $to = ParcelSuitability::date(max($dates))->addDays(self::CONFIRMATION_WINDOW_DAYS)->toDateString();

        return $this->access->scope(ParcelFieldAssessment::query(), $user)
            ->whereIn('farm_plot_id', array_keys($warnings))
            ->whereDate('observed_on', '>=', $from)->whereDate('observed_on', '<=', $to)
            ->orderBy('observed_on')->orderBy('id')->limit(self::MAX_FIELD_CHECKS_PER_BATCH)
            ->get(['id', 'farm_plot_id', 'farmer_id', 'municipality_id', 'observed_on', 'context_fingerprint', 'evidence'])
            ->groupBy('farm_plot_id');
    }

    /** The first field check with a recorded crop condition decides the outcome. */
    private function outcome(FarmPlot $plot, string $warning, Collection $checks): string
    {
        $end = ParcelSuitability::date($warning)->addDays(self::CONFIRMATION_WINDOW_DAYS)->toDateString();
        $context = ClimateEvidenceContext::plot($plot);
        $municipalityId = (int) $plot->farmer?->municipality_id;
        foreach ($checks as $check) {
            $observed = $check->observed_on->toDateString();
            // Old ownership or boundary context never describes the parcel the pictures measured.
            if ($observed < $warning || $observed > $end || (int) $check->farmer_id !== (int) $plot->farmer_id
                || (int) $check->municipality_id !== $municipalityId || ! hash_equals($context, (string) $check->context_fingerprint)) {
                continue;
            }
            $condition = ParcelSuitability::choice($check->evidence['field_condition'] ?? null,
                ['normal', ...ParcelStressMonitor::STRESS_CONDITIONS]);
            if ($condition !== null) {
                return $condition === 'normal' ? 'not_confirmed' : 'confirmed';
            }
        }

        return 'no_field_check';
    }

    /** @return array<string, string> */
    private function definitions(): array
    {
        $conditions = array_map(fn (string $key): string => ParcelFieldAssessment::CONDITIONS[$key] ?? $key,
            ParcelStressMonitor::STRESS_CONDITIONS);

        return [
            'warning' => 'A saved NDVI or NDMI picture whose average fell by at least '
                .EvidenceMethods::number(ParcelVisitPriority::DECLINE_THRESHOLD).' from the previous comparable picture of the same parcel and series, taken '
                .(int) config('agronomy.satellite_minimum_gap_days', 3).'–'.(int) config('agronomy.satellite_maximum_gap_days', 45)
                .' days earlier (the map’s visit-priority rule, applied to every saved picture). The warning date is the later picture’s date. Further declines on the same parcel within '
                .self::CONFIRMATION_WINDOW_DAYS.' days of a counted warning are part of that warning.',
            'confirmed' => 'The first field check for that parcel dated on or within '.self::CONFIRMATION_WINDOW_DAYS
                .' days after the warning, and recorded for the parcel’s current boundary and owner, reports '
                .self::sentenceList($conditions).'.',
            'not_confirmed' => 'That first field check reports “'.ParcelFieldAssessment::CONDITIONS['normal'].'”.',
            'no_field_check' => 'No field check with a recorded crop condition was dated within '.self::CONFIRMATION_WINDOW_DAYS
                .' days after the warning. Checks marked “'.ParcelFieldAssessment::CONDITIONS['unknown'].'” are skipped. Recent warnings may still be waiting for a visit.',
            'share' => 'Agreement share = confirmed ÷ (confirmed + not confirmed). It is shown only when at least '
                .self::MINIMUM_CHECKED_WARNINGS.' warnings have a field check.',
            'coverage' => 'Satellite history is kept for '.ParcelSatelliteHistory::KEEP_DAYS.' days, so only warnings from pictures dated in that period can be counted. Up to '
                .number_format(self::MAX_PARCELS).' of the most recently added mapped parcels in your scope are examined. Crop stage and planting date are not used.',
        ];
    }

    /** @param  list<string>  $items */
    private static function sentenceList(array $items): string
    {
        $quoted = array_map(fn (string $item): string => '“'.$item.'”', $items);
        $last = array_pop($quoted);

        return $quoted === [] ? (string) $last : implode(', ', $quoted).' or '.$last;
    }
}
