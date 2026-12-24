<?php

namespace App\Http\Controllers;

use App\Models\ClimateRiskAssessment;
use App\Models\FarmPlot;
use App\Modules\Climate\Application\EvidenceMethods;
use Illuminate\Http\Request;

/** Printable list of the rules, thresholds and sources behind the climate and crop checks. */
class EvidenceMethodsController extends Controller
{
    public function __construct(private EvidenceMethods $methods) {}

    public function show(Request $request)
    {
        $user = $request->user();
        // The same accounts that can open parcel crop guidance or El Niño readiness.
        abort_unless($user->can('viewAny', FarmPlot::class) || $user->can('viewAny', ClimateRiskAssessment::class), 403);

        return response()->view('evidence_methods.show', ['page' => $this->methods->page($user)])
            ->header('Cache-Control', 'private, no-store');
    }
}
