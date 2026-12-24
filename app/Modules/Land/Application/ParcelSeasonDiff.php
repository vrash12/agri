<?php

namespace App\Modules\Land\Application;

use App\Models\FarmPlot;
use App\Models\ParcelCropSeason;
use App\Models\User;
use App\Support\MunicipalityAccess;
use Illuminate\Support\Facades\Gate;

/**
 * Compares saved seasonal crop records across two periods for a bounded batch
 * of loaded parcels inside the user's authorized map workspace.
 *
 * Strictly distinguishes missing records ("not_recorded") from fallow land or
 * crop loss: an unrecorded period stays unrecorded, never inferred as unplanted.
 */
final class ParcelSeasonDiff
{
    public const BATCH = 200;

    public const STATUSES = [
        'switched' => 'Crop changed',
        'newly_recorded' => 'Newly recorded in target period',
        'no_longer_recorded' => 'Not recorded in target period',
        'unchanged' => 'Same saved crop',
    ];

    private const MAX_TRANSITIONS = 8;

    public function __construct(private MunicipalityAccess $access) {}

    /**
     * @param  list<int>  $municipalityIds  validated workspace municipalities
     * @param  list<int>  $plotIds
     * @return array<string, mixed>
     */
    public function compare(
        User $user,
        array $municipalityIds,
        array $plotIds,
        int $fromYear,
        string $fromSeason,
        int $toYear,
        string $toSeason
    ): array {
        Gate::forUser($user)->authorize('viewAny', FarmPlot::class);
        $plotIds = array_slice(array_values(array_unique(array_map('intval', $plotIds))), 0, self::BATCH);

        $counts = [
            'switched' => 0,
            'newly_recorded' => 0,
            'no_longer_recorded' => 0,
            'unchanged' => 0,
            'both_unrecorded' => 0,
        ];

        $meta = [
            'from' => [
                'year' => $fromYear,
                'season' => $fromSeason,
                'label' => $fromYear.' '.(ParcelCropSeason::SEASONS[$fromSeason] ?? ucfirst($fromSeason)),
            ],
            'to' => [
                'year' => $toYear,
                'season' => $toSeason,
                'label' => $toYear.' '.(ParcelCropSeason::SEASONS[$toSeason] ?? ucfirst($toSeason)),
            ],
        ];

        if ($plotIds === [] || $municipalityIds === []) {
            return $meta + [
                'checked' => 0,
                'changes' => [],
                'counts' => $counts,
                'transitions' => [],
                'limits' => 'Compares saved seasonal crop classifications only. A missing record in either period does not confirm fallow land, crop loss or live growth.',
            ];
        }

        $plots = FarmPlot::query()->whereIn('id', $plotIds)
            ->whereHas('farmer', function ($query) use ($user, $municipalityIds): void {
                $this->access->scope($query, $user, 'farmers.municipality_id');
                $query->whereIn('farmers.municipality_id', $municipalityIds);
            })
            ->with('farmer:id,municipality_id')
            ->orderBy('id')
            ->get(['id', 'farmer_id']);

        $ids = $plots->modelKeys();
        if ($ids === []) {
            return $meta + [
                'checked' => 0,
                'changes' => [],
                'counts' => $counts,
                'transitions' => [],
                'limits' => 'Compares saved seasonal crop classifications only. A missing record in either period does not confirm fallow land, crop loss or live growth.',
            ];
        }

        $fromRows = ParcelCropSeason::query()
            ->whereIn('farm_plot_id', $ids)
            ->where('crop_year', $fromYear)
            ->where('season', $fromSeason)
            ->get(['farm_plot_id', 'municipality_id', 'crop'])
            ->keyBy('farm_plot_id');

        $toRows = ParcelCropSeason::query()
            ->whereIn('farm_plot_id', $ids)
            ->where('crop_year', $toYear)
            ->where('season', $toSeason)
            ->get(['farm_plot_id', 'municipality_id', 'crop'])
            ->keyBy('farm_plot_id');

        $changes = [];
        $transitionCounts = [];

        foreach ($plots as $plot) {
            $municipalityId = (int) $plot->farmer->municipality_id;
            $fromCrop = $this->resolvedCrop($fromRows->get($plot->id), $municipalityId);
            $toCrop = $this->resolvedCrop($toRows->get($plot->id), $municipalityId);

            if ($fromCrop === 'not_recorded' && $toCrop === 'not_recorded') {
                $counts['both_unrecorded']++;

                continue;
            }

            if ($fromCrop === 'not_recorded') {
                $status = 'newly_recorded';
            } elseif ($toCrop === 'not_recorded') {
                $status = 'no_longer_recorded';
            } elseif ($fromCrop !== $toCrop) {
                $status = 'switched';
                $pairKey = $fromCrop.'->'.$toCrop;
                $transitionCounts[$pairKey] = ($transitionCounts[$pairKey] ?? 0) + 1;
            } else {
                $status = 'unchanged';
            }

            $counts[$status]++;
            $changes[] = [
                'plot_id' => (int) $plot->id,
                'status' => $status,
                'from_crop' => $fromCrop,
                'from_label' => ParcelCropSeason::CROPS[$fromCrop],
                'to_crop' => $toCrop,
                'to_label' => ParcelCropSeason::CROPS[$toCrop],
            ];
        }

        $transitions = [];
        foreach ($transitionCounts as $pairKey => $count) {
            [$fromCode, $toCode] = explode('->', $pairKey, 2);
            $transitions[] = [
                'from_crop' => $fromCode,
                'from_label' => ParcelCropSeason::CROPS[$fromCode],
                'to_crop' => $toCode,
                'to_label' => ParcelCropSeason::CROPS[$toCode],
                'count' => $count,
            ];
        }
        usort($transitions, static fn (array $a, array $b): int => $b['count'] <=> $a['count']
            ?: strcmp($a['from_crop'].':'.$a['to_crop'], $b['from_crop'].':'.$b['to_crop']));

        return $meta + [
            'checked' => count($ids),
            'changes' => $changes,
            'counts' => $counts,
            'transitions' => array_slice($transitions, 0, self::MAX_TRANSITIONS),
            'limits' => 'Compares saved seasonal crop classifications only. A missing record in either period does not confirm fallow land, crop loss or live growth.',
        ];
    }

    private function resolvedCrop(?ParcelCropSeason $record, int $municipalityId): string
    {
        if (! $record || (int) $record->municipality_id !== $municipalityId) {
            return 'not_recorded';
        }

        return isset(ParcelCropSeason::CROPS[$record->crop]) ? $record->crop : 'not_recorded';
    }
}
