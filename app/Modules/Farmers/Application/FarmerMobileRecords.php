<?php

namespace App\Modules\Farmers\Application;

use App\Models\FarmerPortalAccount;
use App\Models\HarvestRecord;
use App\Models\ParcelCropSeason;
use App\Models\RiceSeedDistribution;
use App\Support\LocalTime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/** Explicit mobile DTOs; never serialize a farmer model or relationship graph. */
final class FarmerMobileRecords
{
    public function __construct(private FarmerPortalRecords $records) {}

    public function dashboard(FarmerPortalAccount $account): array
    {
        $profile = $this->profile($account);
        $recent = $this->records->recentActivity($account, 3);

        return ['profile' => $profile, 'totals' => $this->records->overview($account),
            'recent_assistance' => $recent['assistance']->map(fn ($row) => $this->assistance($row))->values()->all(),
            'recent_harvests' => $recent['harvests']->map(fn ($row) => $this->harvest($row))->values()->all(),
            'as_of' => now()->utc()->toIso8601String(), 'period_label' => 'All recorded years',
        ];
    }

    public function profile(FarmerPortalAccount $account): array
    {
        Gate::forUser($account)->authorize('view', $account);
        $farmer = $this->records->farmer($account);

        return [
            'name' => trim(implode(' ', array_filter([$farmer->first_name, $farmer->middle_name, $farmer->last_name, $farmer->ext_name]))) ?: 'Name not recorded',
            'registry_id' => $farmer->agri_gov_id,
            'municipality' => $farmer->municipality?->name ?? 'Office not recorded',
            'farm_location' => $farmer->farm_location ?: null,
            'declared_area_ha' => $farmer->farm_area_ha === null ? null : (float) $farmer->farm_area_ha,
            'ecosystem' => $farmer->ecosystem ?: null,
        ];
    }

    public function page(FarmerPortalAccount $account, string $kind, int $page): array
    {
        Gate::forUser($account)->authorize('view', $account);
        $query = match ($kind) {
            'parcels' => $this->records->plots($account)->select(['id', 'name', 'area_ha'])->orderBy('id'),
            'assistance' => $this->records->releases($account)->select(['id', 'date_received', 'input_category', 'seed_variety_claimed', 'kgs_received', 'quantity_unit'])
                ->orderByDesc('date_received')->orderByDesc('id'),
            'harvests' => $this->records->harvestDetails($account)->orderByDesc('date_harvested')->orderByDesc('id'),
        };

        return $this->presentPage($account, $query, $kind, $page);
    }

    private function presentPage(FarmerPortalAccount $account, Builder $query, string $kind, int $page): array
    {
        $rows = $query->simplePaginate(15, ['*'], 'page', $page);
        $year = LocalTime::now()->year;
        $crops = $kind === 'parcels' ? $this->records->seasonalCrops($account, $rows->pluck('id')->all(), $year) : collect();
        $data = $rows->getCollection()->map(function ($row) use ($kind, $crops): array {
            return match ($kind) {
                'assistance' => $this->assistance($row),
                'harvests' => $this->harvest($row),
                'parcels' => ['id' => (int) $row->id, 'name' => $row->name ?: 'Unnamed parcel',
                    'area_ha' => $row->area_ha === null ? null : (float) $row->area_ha,
                    'crops' => $crops->get($row->id, collect())->map(fn ($crop) => [
                        'crop' => ParcelCropSeason::CROPS[$crop->crop] ?? 'Not recorded',
                        'season' => ParcelCropSeason::SEASONS[$crop->season] ?? 'Not recorded',
                    ])->values()->all()],
            };
        })->all();

        return ['data' => $data, 'page' => $page, 'next_page' => $rows->hasMorePages() ? $page + 1 : null,
            'crop_year' => $kind === 'parcels' ? $year : null, 'as_of' => now()->utc()->toIso8601String()];
    }

    private function assistance($row): array
    {
        return ['id' => (int) $row->id, 'date' => $row->date_received?->format('Y-m-d'),
            'category' => RiceSeedDistribution::INPUT_CATEGORY_LABELS[$row->input_category] ?? ($row->input_category ?: 'Input not recorded'), 'item' => $row->seed_variety_claimed ?: null,
            'quantity' => $row->kgs_received === null ? null : (float) $row->kgs_received, 'unit' => $row->quantity_unit ?: null];
    }

    private function harvest($row): array
    {
        return ['id' => (int) $row->id, 'date' => $row->date_harvested?->format('Y-m-d'),
            'commodity' => HarvestRecord::COMMODITY_LABELS[$row->commodity] ?? 'Commodity not recorded',
            'season' => HarvestRecord::SEASON_LABELS[$row->season] ?? 'Season not recorded', 'year' => $row->harvest_year === null ? null : (int) $row->harvest_year,
            'quantity' => $row->quantity === null ? null : (float) $row->quantity, 'unit' => $row->quantity_unit ?: null,
            'parcel' => $row->farmPlot?->name ?: null];
    }
}
