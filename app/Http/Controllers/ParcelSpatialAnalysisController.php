<?php

namespace App\Http\Controllers;

use App\Models\FarmPlot;
use App\Models\ParcelCropSeason;
use App\Modules\Farmers\Application\FarmerWorkspace;
use App\Modules\Land\Application\ParcelOverlapAudit;
use App\Modules\Land\Application\ParcelSeasonDiff;
use App\Support\LocalTime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Read-only local spatial analysis endpoints for the Farmers parcel map:
 * - Inter-parcel overlap / duplicate-claim audit (same-municipality geometry)
 * - Season-to-season crop change diff across two chosen crop periods
 *
 * Neither endpoint writes operational data or calls external providers.
 */
class ParcelSpatialAnalysisController extends Controller
{
    public function overlaps(Request $request, FarmerWorkspace $workspace, ParcelOverlapAudit $audit): JsonResponse
    {
        $this->authorize('viewAny', FarmPlot::class);
        $data = $request->validate($this->batchRules(ParcelOverlapAudit::BATCH) + [
            'min_percent' => ['nullable', 'numeric', 'between:0.1,100'],
        ]);
        $scope = $workspace->resolve($request, $request->user());
        $threshold = isset($data['min_percent'])
            ? (float) $data['min_percent']
            : ParcelOverlapAudit::MIN_OVERLAP_PERCENT;

        return $this->private(response()->json($audit->audit(
            $request->user(),
            $scope['workspaceMunicipalityIds'],
            $data['plot_ids'],
            $threshold
        )));
    }

    public function seasonDiff(Request $request, FarmerWorkspace $workspace, ParcelSeasonDiff $diff): JsonResponse
    {
        $this->authorize('viewAny', FarmPlot::class);
        $maxYear = LocalTime::now()->year + 1;
        $seasons = array_keys(ParcelCropSeason::SEASONS);
        $data = $request->validate($this->batchRules(ParcelSeasonDiff::BATCH) + [
            'from_year' => ['required', 'integer', 'between:1990,'.$maxYear],
            'from_season' => ['required', Rule::in($seasons)],
            'to_year' => ['required', 'integer', 'between:1990,'.$maxYear],
            'to_season' => ['required', Rule::in($seasons)],
        ]);

        if ((int) $data['from_year'] === (int) $data['to_year'] && $data['from_season'] === $data['to_season']) {
            return $this->private(response()->json([
                'message' => 'Choose two different crop periods to compare.',
            ], 422));
        }

        $scope = $workspace->resolve($request, $request->user());

        return $this->private(response()->json($diff->compare(
            $request->user(),
            $scope['workspaceMunicipalityIds'],
            $data['plot_ids'],
            (int) $data['from_year'],
            $data['from_season'],
            (int) $data['to_year'],
            $data['to_season']
        )));
    }

    private function batchRules(int $max): array
    {
        return [
            'plot_ids' => ['required', 'array', 'min:1', 'max:'.$max],
            'plot_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ];
    }

    private function private(JsonResponse $response): JsonResponse
    {
        return $response->header('Cache-Control', 'no-store, private');
    }
}
