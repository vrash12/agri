<?php

namespace App\Http\Controllers;

use App\Models\FarmPlot;
use App\Modules\Climate\Application\ParcelComparison;
use App\Support\LocalTime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class ParcelComparisonController extends Controller
{
    private const MAXIMUM_RESPONSE_BYTES = 65536;

    public function show(Request $request, FarmPlot $plot, ParcelComparison $comparison): JsonResponse
    {
        $this->authorize('view', $plot);
        $data = $request->validate([
            'compare_plot_id' => ['required', 'integer', 'min:1'],
            'year' => ['nullable', 'integer', 'between:1990,'.(LocalTime::now()->year + 1)],
            'season' => ['nullable', Rule::in(['dry', 'wet'])],
        ]);
        $other = FarmPlot::query()->findOrFail($data['compare_plot_id']);
        $response = response()->json($comparison->compare($request->user(), $plot, $other,
            (int) ($data['year'] ?? LocalTime::now()->year), $data['season'] ?? 'dry'))
            ->header('Cache-Control', 'private, no-store');
        // Never silently drop source evidence to fit a comparison card.
        abort_if(strlen($response->getContent()) > self::MAXIMUM_RESPONSE_BYTES, 503,
            'This comparison is too large for the map panel. Open each parcel’s Crop guidance and field checks instead.');

        return $response;
    }
}
