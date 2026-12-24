<?php

namespace App\Http\Controllers;

use App\Models\MunicipalityBoundary;
use App\Models\WaterSource;
use App\Modules\Agriculture\Application\WaterSources;
use App\Modules\Farmers\Application\FarmerWorkspace;
use App\Support\AuditTrail;
use App\Support\CsvExport;
use App\Support\MunicipalityAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Water sources and irrigation registry (December 10, 2026). Same edit rights as
 * the machinery inventory; oversight roles view only. Writes, scoping and audit
 * live in App\Modules\Agriculture\Application\WaterSources.
 */
class WaterSourceController extends Controller
{
    /** Manual drawing limit in the form; imported service areas may use up to WaterSources::MAX_SERVICE_AREA_VERTICES. */
    private const FORM_DRAW_VERTICES = 200;

    public function __construct(
        private WaterSources $sources,
        private MunicipalityAccess $municipalityAccess
    ) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', WaterSource::class);

        $filters = $this->filters($request);
        $query = $this->sources->query($request->user(), $filters);
        $summary = $this->sources->summary($query);
        $perPage = max(10, min((int) ($filters['per_page'] ?? 15), 100));
        $records = $this->sources->sorted((clone $query)->with('municipality:id,name'), (string) ($filters['sort'] ?? 'name'))
            ->paginate($perPage, [
                'id', 'municipality_id', 'name', 'type', 'status', 'barangay', 'latitude', 'longitude',
                'service_area_ha', 'managed_by', 'year_completed', 'information_source', 'notes', 'created_at', 'updated_at',
            ])
            ->withQueryString();

        return view('water_sources.index', [
            'records' => $records,
            'summary' => $summary,
            'types' => WaterSource::TYPES,
            'statuses' => WaterSource::STATUSES,
            'municipalities' => $this->municipalityAccess->choices($request->user()),
            'canChooseMunicipality' => $request->user()->canAccessAllMunicipalities(),
            'canManage' => $request->user()->can('create', WaterSource::class),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request)
    {
        $this->authorize('create', WaterSource::class);

        return view('water_sources.create', $this->formData($request, null));
    }

    public function store(Request $request)
    {
        $this->authorize('create', WaterSource::class);

        $source = $this->sources->create(
            $request->user(),
            $request->input('municipality_id'),
            $this->validatedAttributes($request),
            $request->input('service_area')
        );

        return redirect()
            ->route('water-sources.index')
            ->with('success', "Water source {$source->name} was recorded.");
    }

    public function edit(Request $request, WaterSource $waterSource)
    {
        $this->authorize('update', $waterSource);

        return view('water_sources.edit', $this->formData($request, $waterSource));
    }

    public function update(Request $request, WaterSource $waterSource)
    {
        $this->authorize('update', $waterSource);

        $source = $this->sources->update(
            $request->user(),
            $waterSource,
            $request->input('_record_version'),
            $request->input('municipality_id'),
            $this->validatedAttributes($request),
            $request->input('service_area')
        );

        return redirect()
            ->route('water-sources.index')
            ->with('success', "Water source {$source->name} was updated.");
    }

    public function destroy(Request $request, WaterSource $waterSource)
    {
        $this->authorize('delete', $waterSource);

        $name = $waterSource->name;
        $this->sources->delete($request->user(), $waterSource);

        return redirect()
            ->route('water-sources.index')
            ->with('success', "Water source {$name} was removed.");
    }

    /**
     * Bounded parcel-map layer using the same region/province/municipality
     * workspace filters as the parcel request. Nothing loads until toggled on.
     */
    public function map(Request $request, FarmerWorkspace $workspace): JsonResponse
    {
        $this->authorize('viewAny', WaterSource::class);

        $filters = $request->validate([
            'type' => ['nullable', Rule::in(array_keys(WaterSource::TYPES))],
            'status' => ['nullable', Rule::in(array_keys(WaterSource::STATUSES))],
        ]);
        $scope = $workspace->resolve($request, $request->user());

        return response()
            ->json($this->sources->mapLayer($request->user(), $scope['workspaceMunicipalityIds'], $filters))
            ->header('Cache-Control', 'no-store, private');
    }

    public function export(Request $request)
    {
        $this->authorize('export', WaterSource::class);

        $filters = $this->filters($request);
        $query = $this->sources->sorted(
            $this->sources->query($request->user(), $filters)->with('municipality:id,name'),
            (string) ($filters['sort'] ?? 'name')
        );
        $maximumId = (int) ((clone $query)->reorder()->max('id') ?? 0);
        $rowCount = $maximumId === 0 ? 0 : (clone $query)->reorder()->where('id', '<=', $maximumId)->count();

        AuditTrail::record('exported', 'Water sources', $request->user()->name.' exported the water source registry.', [
            'metadata' => [
                'row_count' => $rowCount,
                'filters' => array_intersect_key($filters, array_flip(['municipality_id', 'type', 'status'])),
                'searched' => filled($filters['q'] ?? null),
            ],
        ]);

        $columns = [
            'id', 'municipality_id', 'name', 'type', 'status', 'barangay', 'latitude', 'longitude',
            'service_area_ha', 'managed_by', 'year_completed', 'information_source', 'notes',
        ];

        return response()->streamDownload(function () use ($query, $maximumId, $columns): void {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, [
                'Name', 'Type', 'Status', 'Municipality', 'Barangay', 'Latitude', 'Longitude',
                'Service area (ha)', 'Managed by', 'Year completed', 'Information source', 'Notes',
            ]);
            if ($maximumId > 0) {
                (clone $query)->reorder()->where('id', '<=', $maximumId)->select($columns)
                    ->chunkById(500, function ($records) use ($stream): void {
                        foreach ($records as $record) {
                            fputcsv($stream, CsvExport::row([
                                $record->name,
                                $record->type_label,
                                $record->status_label,
                                $record->municipality?->name,
                                $record->barangay,
                                $record->latitude,
                                $record->longitude,
                                $record->service_area_ha,
                                $record->managed_by,
                                $record->year_completed,
                                $record->information_source,
                                $record->notes,
                            ]));
                        }
                    });
            }
            fclose($stream);
        }, 'water_sources_'.now()->format('Ymd_His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array<string, mixed> */
    private function filters(Request $request): array
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'municipality_id' => ['nullable', 'integer', 'min:1'],
            'type' => ['nullable', 'string', 'max:40'],
            'status' => ['nullable', 'string', 'max:30'],
            'sort' => ['nullable', Rule::in(['name', 'newest', 'area', 'status'])],
            'per_page' => ['nullable', 'integer', 'min:10', 'max:100'],
        ]);

        return array_filter($filters, fn ($value) => $value !== null && $value !== '');
    }

    /** @return array<string, mixed> */
    private function formData(Request $request, ?WaterSource $source): array
    {
        $user = $request->user();
        $municipalities = $this->municipalityAccess->choices($user);
        // Centre an empty map on the selected municipality's active boundary when one exists.
        $centers = MunicipalityBoundary::query()
            ->where('status', MunicipalityBoundary::STATUS_ACTIVE)
            ->whereIn('municipality_id', $municipalities->modelKeys())
            ->whereNotNull('centroid_lat')->whereNotNull('centroid_lng')
            ->orderBy('id')
            ->get(['municipality_id', 'centroid_lat', 'centroid_lng'])
            ->mapWithKeys(fn (MunicipalityBoundary $boundary): array => [
                (string) $boundary->municipality_id => ['lat' => (float) $boundary->centroid_lat, 'lng' => (float) $boundary->centroid_lng],
            ]);

        return [
            'record' => $source,
            'municipalities' => $municipalities,
            'canChooseMunicipality' => $user->canAccessAllMunicipalities(),
            'selectedMunicipalityId' => old(
                'municipality_id',
                $source?->municipality_id ?? $request->query('municipality_id') ?? $user->municipality_id
            ),
            'types' => WaterSource::TYPES,
            'statuses' => WaterSource::STATUSES,
            'mapConfig' => [
                'key' => (string) config('services.google_maps.key', ''),
                'maxVertices' => self::FORM_DRAW_VERTICES,
                'bounds' => WaterSources::BOUNDS,
                'centers' => $centers,
            ],
        ];
    }

    /** @return array<string, mixed> fillable attributes only */
    private function validatedAttributes(Request $request): array
    {
        $data = $request->validate([
            'municipality_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(array_keys(WaterSource::TYPES))],
            'status' => ['required', Rule::in(array_keys(WaterSource::STATUSES))],
            'barangay' => ['nullable', 'string', 'max:150'],
            'latitude' => ['required', 'numeric', 'between:'.WaterSources::BOUNDS['min_lat'].','.WaterSources::BOUNDS['max_lat']],
            'longitude' => ['required', 'numeric', 'between:'.WaterSources::BOUNDS['min_lng'].','.WaterSources::BOUNDS['max_lng']],
            'service_area' => ['nullable', 'string', 'max:'.WaterSources::MAX_SERVICE_AREA_BYTES],
            'managed_by' => ['nullable', 'string', 'max:150'],
            'year_completed' => ['nullable', 'integer', 'min:1900', 'max:'.(now()->year + 10)],
            'information_source' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ], [
            'latitude.between' => 'The latitude must be inside the Philippines (4 to 21.5).',
            'longitude.between' => 'The longitude must be inside the Philippines (116 to 127).',
        ]);

        return array_intersect_key($data, array_flip((new WaterSource)->getFillable()));
    }
}
