<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AgriculturalMachineryController;
use App\Http\Controllers\AntiRabiesVaccinationController;
use App\Http\Controllers\AssistanceCoverageController;
use App\Http\Controllers\AssistantController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\BarangayBoundaryController;
use App\Http\Controllers\ClimateRiskController;
use App\Http\Controllers\DashboardComparisonExportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EvaluatorPasswordController;
use App\Http\Controllers\EvidenceMethodsController;
use App\Http\Controllers\FarmerController;
use App\Http\Controllers\FarmerMessagesController;
use App\Http\Controllers\FarmerPortalAccountController;
use App\Http\Controllers\FarmerPortalAuthController;
use App\Http\Controllers\FarmerPortalController;
use App\Http\Controllers\FarmerPortalMessagesController;
use App\Http\Controllers\FarmerRegistrySourceController;
use App\Http\Controllers\FarmersCooperativeController;
use App\Http\Controllers\FarmPlotController;
use App\Http\Controllers\GeneratedReportController;
use App\Http\Controllers\HarvestRecordController;
use App\Http\Controllers\LguAnnouncementController;
use App\Http\Controllers\LguLoginController;
use App\Http\Controllers\MapUsageController;
use App\Http\Controllers\MunicipalityBoundaryController;
use App\Http\Controllers\MunicipalityProfileController;
use App\Http\Controllers\MunicipalityWebsiteController;
use App\Http\Controllers\ParcelAgronomyController;
use App\Http\Controllers\ParcelComparisonController;
use App\Http\Controllers\ParcelCropSeasonController;
use App\Http\Controllers\ParcelMapQuestionController;
use App\Http\Controllers\ParcelSatelliteController;
use App\Http\Controllers\ParcelSpatialAnalysisController;
use App\Http\Controllers\PublicLguWebsiteController;
use App\Http\Controllers\RiceDistributionBatchController;
use App\Http\Controllers\RiceSeedDistributionController;
use App\Http\Controllers\SoilReferenceLayerController;
use App\Http\Controllers\WaterSourceController;
use App\Http\Controllers\WeatherAdvisoryController;
use App\Http\Middleware\EnsureFarmerMessagingInstalled;
use App\Http\Middleware\EnsureFarmerPortalSession;
use App\Http\Middleware\EnsureSoilReferencesInstalled;
use App\Http\Middleware\EnsureWaterSourcesInstalled;
use App\Http\Middleware\SynchronizeAssistantRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| ROOT
|--------------------------------------------------------------------------
*/
Route::get('/', function (Request $request) {
    if ($request->attributes->has('lgu_website_slug')) {
        return app(PublicLguWebsiteController::class)->subdomain($request);
    }
    if (! auth()->check()) {
        return view('welcome');
    }

    if (auth()->user()->isProvincialVeterinaryOffice()) {
        return redirect()->route('anti-rabies-vaccinations.index');
    }

    return auth()->user()->isGisEvaluator()
        ? redirect()->route('municipality-boundaries.index')
        : redirect()->route('dashboard');
})->middleware('throttle:120,1')->name('welcome');

Route::middleware('throttle:120,1')->group(function () {
    Route::get('/lgus', [PublicLguWebsiteController::class, 'index'])->name('lgu.index');
    Route::get('/lgus/{slug}', [PublicLguWebsiteController::class, 'show'])->where('slug', '[a-z0-9-]{3,63}')->name('lgu.show');
    Route::get('/lgus/{slug}/media/{kind}', [PublicLguWebsiteController::class, 'media'])->where(['slug' => '[a-z0-9-]{3,63}', 'kind' => 'logo|cover'])->name('lgu.media');
    Route::get('/lgu-media/{kind}', [PublicLguWebsiteController::class, 'subdomainMedia'])->where('kind', 'logo|cover')->name('lgu.subdomain-media');
});

/*
|--------------------------------------------------------------------------
| GUEST ROUTES
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/lgus/{slug}/login', [LguLoginController::class, 'show'])
        ->where('slug', '[a-z0-9-]{3,63}')->middleware('throttle:120,1')->name('lgu.login');
    Route::post('/lgus/{slug}/login', [LguLoginController::class, 'login'])
        ->where('slug', '[a-z0-9-]{3,63}')->middleware('throttle:30,1')->name('lgu.login.attempt');

    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    // Per-address guessing is stopped in AuthController; this caps one host's overall
    // sign-in traffic while staying generous enough for a whole office behind one IP.
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:30,1')
        ->name('login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware(['auth', 'idle'])
    ->name('logout');

Route::post('/session/heartbeat', function () {
    return response()->noContent();
})
    ->middleware(['auth', 'idle', 'throttle:12,1'])
    ->name('session.heartbeat');

Route::post('/session/timeout', [AuthController::class, 'timeout'])
    ->middleware('auth')
    ->name('session.timeout');

/*
|--------------------------------------------------------------------------
| PUBLIC FARMER LAND VERIFICATION
|--------------------------------------------------------------------------
|
| The unguessable token is printed as a QR code on the farmer ID. The page
| intentionally exposes only a registry summary and read-only parcel map.
|
*/
Route::get('/land/{token}', [FarmerController::class, 'publicLand'])
    ->where('token', '[A-Za-z0-9]{40}')
    ->middleware('throttle:60,1')
    ->name('farmers.public-land');

// Farmer identities use an independent session guard and never enter office routes.
Route::prefix('farmer-portal')->name('farmer-portal.')->group(function () {
    Route::get('/login', [FarmerPortalAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [FarmerPortalAuthController::class, 'login'])->middleware('throttle:30,1')->name('login.attempt');
    Route::get('/activate', [FarmerPortalAuthController::class, 'showActivation'])->name('activate');
    Route::post('/activate', [FarmerPortalAuthController::class, 'activate'])->middleware('throttle:20,1')->name('activate.submit');
    Route::post('/logout', [FarmerPortalAuthController::class, 'logout'])->name('logout');
    Route::middleware(EnsureFarmerPortalSession::class)->group(function () {
        Route::get('/', [FarmerPortalController::class, 'home'])->name('home');
        Route::get('/profile', [FarmerPortalController::class, 'profile'])->name('profile');
        Route::get('/parcels', [FarmerPortalController::class, 'parcels'])->name('parcels');
        Route::get('/parcels/geometry', [FarmerPortalController::class, 'mapParcels'])->middleware('throttle:30,1')->name('parcels.geometries');
        Route::get('/parcels/{plot}', [FarmerPortalController::class, 'map'])->whereNumber('plot')->name('parcels.map');
        Route::get('/parcels/{plot}/geometry', [FarmerPortalController::class, 'geometry'])->whereNumber('plot')->middleware('throttle:30,1')->name('parcels.geometry');
        Route::get('/assistance', [FarmerPortalController::class, 'assistance'])->name('assistance');
        Route::get('/harvests', [FarmerPortalController::class, 'harvests'])->name('harvests');
        Route::post('/heartbeat', fn () => response()->noContent())->middleware('throttle:12,1')->name('heartbeat');
        // Messages with the farmer's own LGU office and its announcements.
        Route::middleware(EnsureFarmerMessagingInstalled::class)->group(function () {
            Route::get('/messages', [FarmerPortalMessagesController::class, 'messages'])->name('messages');
            Route::post('/messages', [FarmerPortalMessagesController::class, 'send'])->middleware('throttle:farmer-message-send')->name('messages.send');
            Route::get('/messages/updates', [FarmerPortalMessagesController::class, 'updates'])->middleware('throttle:farmer-message-poll')->name('messages.updates');
            Route::post('/messages/read', [FarmerPortalMessagesController::class, 'read'])->middleware('throttle:farmer-message-poll')->name('messages.read');
            Route::get('/announcements', [FarmerPortalMessagesController::class, 'announcements'])->name('announcements');
        });
    });
});

/*
|--------------------------------------------------------------------------
| AUTHENTICATED ROUTES
|--------------------------------------------------------------------------
*/
Route::middleware([
    'auth',
    'idle',
    'account-scope',
    'provincial-vet-scope',
    'gis-evaluator-scope',
    'visitor-scope',
    'synchronized',
])->group(function () {
    Route::post('/usage/map-events', MapUsageController::class)
        ->withoutMiddleware('synchronized')->middleware('throttle:map-usage')->name('usage.map-events');
    Route::post('/assistant/message', AssistantController::class)
        ->withoutMiddleware('synchronized')
        ->middleware(['throttle:5,1', SynchronizeAssistantRequests::class])->name('assistant.message');
    Route::get('/evaluation/password', [EvaluatorPasswordController::class, 'edit'])->name('evaluation.password');
    Route::post('/evaluation/password', [EvaluatorPasswordController::class, 'update'])->middleware('throttle:5,1')->name('evaluation.password.update');
    Route::get('/farmers/{farmer}/portal-account', [FarmerPortalAccountController::class, 'show'])->name('farmers.portal-account.show');
    Route::post('/farmers/{farmer}/portal-account/activation', [FarmerPortalAccountController::class, 'issue'])->middleware('throttle:10,1')->name('farmers.portal-account.issue');
    Route::post('/farmers/{farmer}/portal-account/disable', [FarmerPortalAccountController::class, 'disable'])->middleware('throttle:10,1')->name('farmers.portal-account.disable');
    /*
    |--------------------------------------------------------------------------
    | DASHBOARD
    |--------------------------------------------------------------------------
    */
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');
    Route::get('/dashboard/comparison/export', DashboardComparisonExportController::class)
        ->middleware('throttle:20,1')->name('dashboard.comparison.export');

    /*
    | Period reports: generated on demand or by the monthly scheduler, kept in a
    | scoped in-app archive. Aggregates only; nothing is emailed.
    */
    Route::get('/reports', [GeneratedReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/create', [GeneratedReportController::class, 'create'])->name('reports.create');
    Route::post('/reports', [GeneratedReportController::class, 'store'])->middleware('throttle:6,1')->name('reports.store');
    Route::get('/reports/{generatedReport}', [GeneratedReportController::class, 'show'])->whereNumber('generatedReport')->name('reports.show');
    Route::get('/reports/{generatedReport}/download', [GeneratedReportController::class, 'download'])->whereNumber('generatedReport')->middleware('throttle:20,1')->name('reports.download');

    Route::get('/settings/lgu', [MunicipalityProfileController::class, 'index'])->name('settings.lgu.index');
    Route::get('/settings/lgu/{municipality}', [MunicipalityProfileController::class, 'edit'])->name('settings.lgu.edit');
    Route::put('/settings/lgu/{municipality}', [MunicipalityProfileController::class, 'update'])->name('settings.lgu.update');
    Route::get('/settings/lgu/{municipality}/logo', [MunicipalityProfileController::class, 'logo'])->name('settings.lgu.logo');
    Route::get('/settings/lgu/{municipality}/signature', [MunicipalityProfileController::class, 'signature'])->name('settings.lgu.signature');
    Route::get('/settings/lgu/{municipality}/website', [MunicipalityWebsiteController::class, 'edit'])->name('settings.lgu.website.edit');
    Route::put('/settings/lgu/{municipality}/website', [MunicipalityWebsiteController::class, 'update'])->name('settings.lgu.website.update');
    Route::get('/settings/lgu/{municipality}/website/preview', [MunicipalityWebsiteController::class, 'preview'])->name('settings.lgu.website.preview');
    Route::get('/settings/lgu/{municipality}/website/media/{kind}', [MunicipalityWebsiteController::class, 'media'])->where('kind', 'logo|cover')->name('settings.lgu.website.media');

    Route::get('/assistance-coverage', [AssistanceCoverageController::class, 'index'])
        ->name('assistance-coverage.index');
    Route::get('/assistance-coverage/boundaries', [AssistanceCoverageController::class, 'boundaries'])
        ->middleware('throttle:60,1')->name('assistance-coverage.boundaries');

    Route::get('/municipality-boundaries', [MunicipalityBoundaryController::class, 'index'])
        ->name('municipality-boundaries.index');
    Route::get('/municipality-boundaries/data', [MunicipalityBoundaryController::class, 'data'])
        ->middleware('throttle:30,1')
        ->name('municipality-boundaries.data');
    Route::get('/municipality-boundaries/barangays', BarangayBoundaryController::class)
        ->middleware('throttle:30,1')
        ->name('municipality-boundaries.barangays');
    Route::get('/municipality-boundaries/{boundary}/snapshot-base', [MunicipalityBoundaryController::class, 'snapshotBase'])
        ->middleware('throttle:12,1')
        ->name('municipality-boundaries.snapshot-base');
    Route::post('/municipality-boundaries/{boundary}/snapshot-exported', [MunicipalityBoundaryController::class, 'snapshotExported'])
        ->middleware('throttle:12,1')
        ->name('municipality-boundaries.snapshot-exported');
    Route::post('/municipality-boundaries', [MunicipalityBoundaryController::class, 'store'])
        ->name('municipality-boundaries.store');
    Route::post('/municipality-boundaries/import', [MunicipalityBoundaryController::class, 'import'])
        ->middleware('throttle:6,1')
        ->name('municipality-boundaries.import');
    Route::put('/municipality-boundaries/{boundary}', [MunicipalityBoundaryController::class, 'update'])
        ->name('municipality-boundaries.update');
    Route::patch('/municipality-boundaries/{boundary}/style', [MunicipalityBoundaryController::class, 'style'])
        ->name('municipality-boundaries.style');
    Route::post('/municipality-boundaries/{boundary}/activate', [MunicipalityBoundaryController::class, 'activate'])
        ->name('municipality-boundaries.activate');
    Route::post('/municipality-boundaries/{boundary}/archive', [MunicipalityBoundaryController::class, 'archive'])
        ->name('municipality-boundaries.archive');

    // Soil and land-suitability reference maps (BSWM-ready); 404 until the additive migration runs.
    Route::middleware(EnsureSoilReferencesInstalled::class)->group(function () {
        Route::get('/soil-reference-layers', [SoilReferenceLayerController::class, 'index'])->name('soil-reference-layers.index');
        Route::get('/soil-reference-layers/create', [SoilReferenceLayerController::class, 'create'])->name('soil-reference-layers.create');
        Route::post('/soil-reference-layers', [SoilReferenceLayerController::class, 'store'])->middleware('throttle:6,1')->name('soil-reference-layers.store');
        Route::get('/soil-reference-layers/{soilLayer}', [SoilReferenceLayerController::class, 'show'])->whereNumber('soilLayer')->name('soil-reference-layers.show');
        Route::put('/soil-reference-layers/{soilLayer}/mapping', [SoilReferenceLayerController::class, 'updateMapping'])->whereNumber('soilLayer')->name('soil-reference-layers.mapping');
        Route::post('/soil-reference-layers/{soilLayer}/activate', [SoilReferenceLayerController::class, 'activate'])->whereNumber('soilLayer')->name('soil-reference-layers.activate');
        Route::post('/soil-reference-layers/{soilLayer}/deactivate', [SoilReferenceLayerController::class, 'deactivate'])->whereNumber('soilLayer')->name('soil-reference-layers.deactivate');
        Route::delete('/soil-reference-layers/{soilLayer}', [SoilReferenceLayerController::class, 'destroy'])->whereNumber('soilLayer')->name('soil-reference-layers.destroy');
    });

    Route::get('/weather-advisories', [WeatherAdvisoryController::class, 'index'])
        ->name('weather.index');

    Route::get('/climate-risk', [ClimateRiskController::class, 'index'])->name('climate-risk.index');
    Route::get('/climate-risk/map', [ClimateRiskController::class, 'mapData'])->middleware('throttle:climate-risk-data')->name('climate-risk.map');
    Route::get('/climate-risk/rainfall', [ClimateRiskController::class, 'rainfall'])->middleware('throttle:climate-risk-forecast')->name('climate-risk.rainfall');
    Route::get('/climate-risk/parcels', [ClimateRiskController::class, 'plotLookup'])->middleware('throttle:climate-risk-data')->name('climate-risk.parcels');
    Route::get('/climate-risk/create', [ClimateRiskController::class, 'create'])->name('climate-risk.create');
    Route::post('/climate-risk', [ClimateRiskController::class, 'store'])->name('climate-risk.store');
    Route::get('/climate-risk/{assessment}/edit', [ClimateRiskController::class, 'edit'])->whereNumber('assessment')->name('climate-risk.edit');
    Route::put('/climate-risk/{assessment}', [ClimateRiskController::class, 'update'])->whereNumber('assessment')->name('climate-risk.update');
    Route::delete('/climate-risk/{assessment}', [ClimateRiskController::class, 'destroy'])->whereNumber('assessment')->name('climate-risk.destroy');
    // Read-only review page for experts: live rules and thresholds plus scoped warning counts.
    Route::get('/methods-and-thresholds', [EvidenceMethodsController::class, 'show'])
        ->middleware('throttle:30,1')->name('evidence-methods.show');

    Route::post('/weather-advisories/refresh', [WeatherAdvisoryController::class, 'refresh'])
        ->middleware('throttle:6,1')
        ->name('weather.refresh');

    Route::get('/farmers/weather-summary', [WeatherAdvisoryController::class, 'summary'])
        ->middleware('throttle:30,1')
        ->name('farmers.weather-summary');

    Route::post('/farmers/weather-summary/refresh', [WeatherAdvisoryController::class, 'refreshSummary'])
        ->middleware('throttle:6,1')
        ->name('farmers.weather-refresh');

    /*
    |--------------------------------------------------------------------------
    | GEOCODING API
    |--------------------------------------------------------------------------
    */
    Route::get('/api/geocode', function (Request $request) {
        $query = trim((string) $request->query('q', ''));

        if ($query === '') {
            return response()->json([
                'error' => 'Missing q',
            ], 422);
        }

        $cacheKey = 'geocode:'.sha1($query);

        return Cache::remember(
            $cacheKey,
            now()->addHours(12),
            function () use ($query) {
                $response = Http::withHeaders([
                    'User-Agent' => 'eAgriLGU/1.0',
                    'Accept' => 'application/json',
                ])
                    ->timeout(10)
                    ->get('https://nominatim.openstreetmap.org/search', [
                        'format' => 'json',
                        'limit' => 1,
                        'q' => $query,
                    ]);

                if (! $response->ok()) {
                    return response()->json([
                        'error' => 'Geocode failed',
                        'status' => $response->status(),
                    ], 502);
                }

                $results = $response->json();

                if (! is_array($results) || count($results) < 1) {
                    return response()->json([
                        'lat' => null,
                        'lng' => null,
                    ]);
                }

                return response()->json([
                    'lat' => isset($results[0]['lat'])
                        ? (float) $results[0]['lat']
                        : null,
                    'lng' => isset($results[0]['lon'])
                        ? (float) $results[0]['lon']
                        : null,
                ]);
            }
        );
    })
        ->middleware('throttle:30,1')
        ->name('geocode');

    /*
    |--------------------------------------------------------------------------
    | FARM PLOTS AND MAP ENDPOINTS
    |--------------------------------------------------------------------------
    */
    Route::get(
        '/farm-plots/import-kml',
        [FarmPlotController::class, 'importKmlForm']
    )->name('farm-plots.import.form');

    Route::post(
        '/farm-plots/import-kml',
        [FarmPlotController::class, 'importKml']
    )->middleware('throttle:6,1')->name('farm-plots.import');

    Route::get(
        '/farm-plots/all',
        [FarmPlotController::class, 'all']
    )->name('farm-plots.all');

    // Ask the map and the field-visit priority layer: read-only, scoped to the
    // map workspace, at most 200 loaded parcel IDs per batch, no provider calls.
    Route::post('/farm-plots/map-questions', [ParcelMapQuestionController::class, 'ask'])
        ->withoutMiddleware('synchronized')->middleware('throttle:map-questions')->name('farm-plots.map-questions');
    Route::get('/farm-plots/map-matches', [ParcelMapQuestionController::class, 'matches'])
        ->middleware('throttle:map-layer-batches')->name('farm-plots.map-matches');
    Route::get('/farm-plots/visit-priority', [ParcelMapQuestionController::class, 'priority'])
        ->middleware('throttle:map-layer-batches')->name('farm-plots.visit-priority');
    Route::get('/farm-plots/overlaps', [ParcelSpatialAnalysisController::class, 'overlaps'])
        ->middleware('throttle:map-layer-batches')->name('farm-plots.overlaps');
    Route::get('/farm-plots/season-diff', [ParcelSpatialAnalysisController::class, 'seasonDiff'])
        ->middleware('throttle:map-layer-batches')->name('farm-plots.season-diff');
    Route::get('/farm-plots/crop-layer', [ParcelCropSeasonController::class, 'layer'])
        ->name('farm-plots.crop-layer');
    Route::get('/farm-plots/planted-area-layer', [ParcelCropSeasonController::class, 'plantedLayer'])
        ->middleware('throttle:planted-crop-layer')->name('farm-plots.planted-area-layer');
    Route::get('/farm-plots/{plot}/agronomy', [ParcelAgronomyController::class, 'show'])
        ->whereNumber('plot')->name('farm-plots.agronomy.show');
    Route::get('/farm-plots/{plot}/agronomy/briefing', [ParcelAgronomyController::class, 'briefing'])
        ->whereNumber('plot')->middleware('throttle:30,1,parcel-map-briefing')->name('farm-plots.agronomy.briefing');
    Route::get('/farm-plots/{plot}/agronomy/comparison', [ParcelComparisonController::class, 'show'])
        ->whereNumber('plot')->middleware('throttle:30,1,parcel-map-comparison')->name('farm-plots.agronomy.comparison');
    Route::post('/farm-plots/{plot}/agronomy', [ParcelAgronomyController::class, 'store'])
        ->whereNumber('plot')->name('farm-plots.agronomy.store');
    // Read-only, explicit provider request: Assistant-only coordination instead of
    // operational write locks; a prefixed throttle isolates it from numeric limits.
    Route::post('/farm-plots/{plot}/agronomy/advice', [ParcelAgronomyController::class, 'advice'])
        ->whereNumber('plot')->withoutMiddleware('synchronized')
        ->middleware(['throttle:4,1,parcel-crop-advice', SynchronizeAssistantRequests::class])->name('farm-plots.agronomy.advice');
    Route::get('/farm-plots/{plot}/satellite', [ParcelSatelliteController::class, 'show'])
        ->whereNumber('plot')->name('farm-plots.satellite.show');
    Route::post('/farm-plots/{plot}/satellite/observations', [ParcelSatelliteController::class, 'analyse'])
        ->whereNumber('plot')->middleware('throttle:satellite-observations')->name('farm-plots.satellite.analyse');
    Route::get('/farm-plots/{plot}/satellite/image', [ParcelSatelliteController::class, 'image'])
        ->whereNumber('plot')->middleware('throttle:satellite-images')->name('farm-plots.satellite.image');
    Route::get('/farm-plots/{plot}/seasonal-crops', [ParcelCropSeasonController::class, 'edit'])
        ->name('farm-plots.seasonal-crops.edit');
    Route::post('/farm-plots/{plot}/seasonal-crops', [ParcelCropSeasonController::class, 'store'])
        ->name('farm-plots.seasonal-crops.store');

    Route::get(
        '/farm-plots/{plot}/static-map',
        [FarmPlotController::class, 'staticMap']
    )
        ->middleware('throttle:30,1')
        ->name('farm-plots.static-map');

    Route::get(
        '/farmers/{farmer}/plots',
        [FarmPlotController::class, 'index']
    )->name('farmers.plots.index');

    Route::post(
        '/farmers/{farmer}/plots',
        [FarmPlotController::class, 'store']
    )->name('farmers.plots.store');

    Route::get(
        '/farmers/{farmer}/map-card',
        [FarmerController::class, 'mapCard']
    )->name('farmers.map-card');

    Route::put(
        '/farm-plots/{plot}',
        [FarmPlotController::class, 'update']
    )->name('farm-plots.update');

    Route::delete(
        '/farm-plots/{plot}',
        [FarmPlotController::class, 'destroy']
    )->name('farm-plots.destroy');

    /*
    |--------------------------------------------------------------------------
    | FARMERS
    |--------------------------------------------------------------------------
    */
    Route::get('/farmers', [FarmerController::class, 'index'])
        ->name('farmers.index');

    Route::get('/farmers/registry-sources/{status}', [FarmerRegistrySourceController::class, 'index'])
        ->whereIn('status', ['outside_lgu', 'delisted'])
        ->name('farmers.registry-sources.index');

    // Declared before /farmers/{farmer} so the wildcard does not swallow it.
    Route::get('/farmers/lookup', [FarmerController::class, 'lookup'])
        ->name('farmers.lookup');

    // The beneficiary picker used by the assistance and harvest forms. Separate
    // from the map's lookup above because the two need different farmer fields.
    Route::get('/farmers/picker', [FarmerController::class, 'picker'])
        ->name('farmers.picker');

    Route::get('/farmers/create', [FarmerController::class, 'create'])
        ->name('farmers.create');

    Route::post('/farmers', [FarmerController::class, 'store'])
        ->name('farmers.store');

    Route::get('/farmers/import', [FarmerController::class, 'showImport'])
        ->name('farmers.import.form');

    Route::post('/farmers/import', [FarmerController::class, 'import'])
        ->middleware('throttle:6,1')
        ->name('farmers.import');

    Route::get(
        '/farmers/{farmer}/records',
        [FarmerController::class, 'records']
    )->name('farmers.records');

    Route::get(
        '/farmers/{farmer}/id-card',
        [FarmerController::class, 'idCard']
    )->name('farmers.id-card');

    Route::get(
        '/farmers/{farmer}/photo',
        [FarmerController::class, 'photo']
    )->name('farmers.photo');

    Route::get('/farmers/{farmer}/edit', [FarmerController::class, 'edit'])
        ->name('farmers.edit');

    Route::put('/farmers/{farmer}', [FarmerController::class, 'update'])
        ->name('farmers.update');

    Route::delete('/farmers/{farmer}', [FarmerController::class, 'destroy'])
        ->name('farmers.destroy');

    /*
    |--------------------------------------------------------------------------
    | FARMERS COOPERATIVES
    |--------------------------------------------------------------------------
    */
    Route::get(
        '/farmers-cooperatives/{farmersCooperative}/export-excel',
        [FarmersCooperativeController::class, 'exportExcel']
    )->name('farmers-cooperatives.export-excel');

    Route::get(
        '/farmers-cooperatives/{farmersCooperative}/assign-farmers',
        [FarmersCooperativeController::class, 'assignFarmers']
    )->name('farmers-cooperatives.assign-farmers');

    Route::put(
        '/farmers-cooperatives/{farmersCooperative}/assign-farmers',
        [FarmersCooperativeController::class, 'saveAssignedFarmers']
    )->name('farmers-cooperatives.save-assigned-farmers');

    Route::resource(
        'farmers-cooperatives',
        FarmersCooperativeController::class
    )->except(['show'])->parameters([
        'farmers-cooperatives' => 'farmersCooperative',
    ]);

    /*
    |--------------------------------------------------------------------------
    | ANTI-RABIES VACCINATIONS
    |--------------------------------------------------------------------------
    */
    Route::get(
        '/anti-rabies-vaccinations/owner-lookup',
        [AntiRabiesVaccinationController::class, 'ownerLookup']
    )->name('anti-rabies-vaccinations.owner-lookup');

    Route::resource(
        'anti-rabies-vaccinations',
        AntiRabiesVaccinationController::class
    )->except(['show'])->parameters([
        'anti-rabies-vaccinations' => 'antiRabiesVaccination',
    ]);

    /*
    |--------------------------------------------------------------------------
    | RICE SEED DISTRIBUTIONS
    |--------------------------------------------------------------------------
    */
    Route::get(
        '/rice-seed-distributions/import',
        [RiceSeedDistributionController::class, 'importForm']
    )->name('rice-seed-distributions.import.form');

    Route::post(
        '/rice-seed-distributions/import',
        [RiceSeedDistributionController::class, 'import']
    )->middleware('throttle:6,1')->name('rice-seed-distributions.import');

    Route::get(
        '/rice-seed-distributions/export',
        [RiceSeedDistributionController::class, 'export']
    )->name('rice-seed-distributions.export');

    Route::resource(
        'rice-seed-distributions',
        RiceSeedDistributionController::class
    )->except(['show'])->parameters([
        'rice-seed-distributions' => 'riceSeedDistribution',
    ]);

    /*
    |--------------------------------------------------------------------------
    | RICE SEED DISTRIBUTION SHEETS
    |--------------------------------------------------------------------------
    |
    | Sheets group existing assistance releases for printing and signature. They
    | keep their own URL prefix so the release resource's {riceSeedDistribution}
    | parameter can never swallow a sheet path.
    |
    */
    Route::get(
        '/rice-distribution-batches/{riceDistributionBatch}/sheet',
        [RiceDistributionBatchController::class, 'sheet']
    )->name('rice-distribution-batches.sheet');

    Route::get(
        '/rice-distribution-batches/{riceDistributionBatch}/sheet/export',
        [RiceDistributionBatchController::class, 'export']
    )->name('rice-distribution-batches.export');

    Route::resource(
        'rice-distribution-batches',
        RiceDistributionBatchController::class
    )->except(['show'])->parameters([
        'rice-distribution-batches' => 'riceDistributionBatch',
    ]);

    /*
    |--------------------------------------------------------------------------
    | FARMER MESSAGES AND LGU ANNOUNCEMENTS (Municipal Staff and Head of the farmer's LGU)
    |--------------------------------------------------------------------------
    */
    Route::middleware(EnsureFarmerMessagingInstalled::class)->group(function () {
        Route::get('/farmer-messages', [FarmerMessagesController::class, 'index'])->name('farmer-messages.index');
        Route::get('/farmer-messages/unread', [FarmerMessagesController::class, 'unread'])->middleware('throttle:30,1,farmer-message-alerts')->name('farmer-messages.unread');
        Route::get('/farmer-messages/{conversation}', [FarmerMessagesController::class, 'show'])->whereNumber('conversation')->name('farmer-messages.show');
        Route::get('/farmer-messages/{conversation}/updates', [FarmerMessagesController::class, 'updates'])->whereNumber('conversation')->middleware('throttle:40,1,farmer-message-updates')->name('farmer-messages.updates');
        Route::post('/farmer-messages/{conversation}', [FarmerMessagesController::class, 'reply'])->whereNumber('conversation')->middleware('throttle:30,1,farmer-message-replies')->name('farmer-messages.reply');
        Route::post('/farmer-messages/{conversation}/read', [FarmerMessagesController::class, 'read'])->whereNumber('conversation')->middleware('throttle:60,1,farmer-message-reads')->name('farmer-messages.read');
        Route::post('/farmers/{farmer}/messages', [FarmerMessagesController::class, 'start'])->whereNumber('farmer')->name('farmer-messages.start');
        Route::get('/lgu-announcements', [LguAnnouncementController::class, 'index'])->name('lgu-announcements.index');
        Route::post('/lgu-announcements', [LguAnnouncementController::class, 'store'])->middleware('throttle:10,1,lgu-announcements')->name('lgu-announcements.store');
        Route::delete('/lgu-announcements/{announcement}', [LguAnnouncementController::class, 'destroy'])->whereNumber('announcement')->name('lgu-announcements.destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | AGRICULTURAL MACHINERY INVENTORY
    |--------------------------------------------------------------------------
    */
    Route::get(
        '/machinery-inventory/export',
        [AgriculturalMachineryController::class, 'export']
    )->name('machinery-inventory.export');

    Route::get(
        '/machinery-inventory/holders',
        [AgriculturalMachineryController::class, 'holders']
    )->name('machinery-inventory.holders');

    Route::resource(
        'machinery-inventory',
        AgriculturalMachineryController::class
    )->except(['show'])->parameters([
        'machinery-inventory' => 'machinery',
    ]);

    /*
    |--------------------------------------------------------------------------
    | WATER SOURCES AND IRRIGATION (December 10, 2026)
    |--------------------------------------------------------------------------
    |
    | Same edit rights as the machinery inventory. Every route answers 404
    | until the additive water_sources migration has been applied.
    |
    */
    Route::middleware(EnsureWaterSourcesInstalled::class)->group(function () {
        Route::get('/water-sources/map', [WaterSourceController::class, 'map'])
            ->middleware('throttle:map-layer-batches')->name('water-sources.map');
        Route::get('/water-sources/export', [WaterSourceController::class, 'export'])
            ->name('water-sources.export');
        Route::resource('water-sources', WaterSourceController::class)->except(['show']);
    });

    /*
    |--------------------------------------------------------------------------
    | HARVEST RECORDS
    |--------------------------------------------------------------------------
    |
    | What was actually harvested. Rice arrives on its own from the assistance
    | sheet's production section; every other commodity is entered here.
    |
    | No show route: the list already carries every field a harvest has, so a
    | detail page would be the same row again on its own page.
    */
    Route::get(
        '/harvest-records/export',
        [HarvestRecordController::class, 'export']
    )->name('harvest-records.export');

    Route::get(
        '/harvest-records/import',
        [HarvestRecordController::class, 'importForm']
    )->name('harvest-records.import.form');

    Route::get(
        '/harvest-records/import/template',
        [HarvestRecordController::class, 'template']
    )->name('harvest-records.import.template');

    Route::post(
        '/harvest-records/import',
        [HarvestRecordController::class, 'import']
    )->middleware('throttle:6,1')->name('harvest-records.import');

    Route::resource(
        'harvest-records',
        HarvestRecordController::class
    )->except(['show']);

    /*
    |--------------------------------------------------------------------------
    | BACKUPS
    |--------------------------------------------------------------------------
    */
    Route::get('/backups', [BackupController::class, 'index'])
        ->name('backups.index');

    Route::post('/backups', [BackupController::class, 'store'])
        ->name('backups.store');

    Route::delete('/backups/{backup}', [BackupController::class, 'destroy'])
        ->name('backups.destroy');

    Route::get(
        '/backups/{backup}/download',
        [BackupController::class, 'download']
    )->name('backups.download');

    Route::get(
        '/backups/{backup}/preview',
        [BackupController::class, 'preview']
    )->name('backups.preview');

    Route::get(
        '/backups/{backup}/stream',
        [BackupController::class, 'stream']
    )->name('backups.stream');

    Route::post(
        '/backups/{backup}/save',
        [BackupController::class, 'save']
    )->name('backups.save');

    /*
    |--------------------------------------------------------------------------
    | SUPER ADMIN AUDIT TRAIL
    |--------------------------------------------------------------------------
    */
    Route::get('/audit-trail/export', [AuditLogController::class, 'export'])
        ->name('audit-logs.export');

    Route::get('/audit-trail', [AuditLogController::class, 'index'])
        ->name('audit-logs.index');

    Route::get('/audit-trail/{auditLog}', [AuditLogController::class, 'show'])
        ->whereNumber('auditLog')
        ->name('audit-logs.show');

    /*
    |--------------------------------------------------------------------------
    | USER MANAGEMENT
    |--------------------------------------------------------------------------
    |
    | Super admins manage all accounts. Municipal heads manage only staff
    | accounts assigned to their own municipality.
    |
    */
    Route::prefix('admins')
        ->name('admins.')
        ->group(function () {
            Route::get('/', [AdminController::class, 'index'])
                ->name('index');

            Route::get('/create', [AdminController::class, 'create'])
                ->name('create');

            Route::post('/', [AdminController::class, 'store'])
                ->name('store');

            Route::get('/{admin}/edit', [AdminController::class, 'edit'])
                ->name('edit');

            Route::put('/{admin}', [AdminController::class, 'update'])
                ->name('update');

            Route::delete('/{admin}', [AdminController::class, 'destroy'])
                ->name('destroy');
        });
});
