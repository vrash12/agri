<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSoilReferenceLayerRequest;
use App\Models\Province;
use App\Models\SoilReferenceLayer;
use App\Modules\Land\Application\SoilReferenceImporter;
use App\Modules\Land\Application\SoilReferenceLayers;
use App\Support\ConcurrentWrite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

/** Upload and management of soil and land-suitability reference maps (System Owner / Super Administrator). */
class SoilReferenceLayerController extends Controller
{
    public function __construct(private SoilReferenceLayers $layers, private SoilReferenceImporter $importer) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', SoilReferenceLayer::class);
        $user = $request->user();
        $layers = SoilReferenceLayer::query()
            ->when(! $user->isSystemOwner(), fn ($query) => $query->where('province_id', (int) $user->province_id))
            ->with(['province:id,name', 'uploader:id,name'])
            ->orderBy('province_id')->orderByDesc('is_active')->orderByDesc('id')
            ->paginate(25, ['id', 'province_id', 'name', 'kind', 'source_agency', 'source_title', 'source_date',
                'feature_count', 'is_active', 'uploaded_by', 'created_at']);

        return view('soil_reference_layers.index', [
            'layers' => $layers,
            'canUpload' => $user->can('create', SoilReferenceLayer::class),
            'maxActive' => SoilReferenceLayers::MAX_ACTIVE_PER_PROVINCE,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', SoilReferenceLayer::class);
        $user = $request->user();

        return view('soil_reference_layers.create', [
            'provinces' => $user->isSystemOwner() ? Province::query()->active()->orderBy('name')->get(['id', 'name']) : collect(),
            'assignedProvince' => $user->isSystemOwner() ? null : Province::query()->whereKey($user->province_id)->value('name'),
            'fields' => SoilReferenceLayers::FIELDS,
            'kinds' => SoilReferenceLayer::KINDS,
        ]);
    }

    public function store(StoreSoilReferenceLayerRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $provinceId = $user->isSystemOwner() ? (int) $validated['province_id'] : (int) $user->province_id;
        $this->authorize('createForProvince', [SoilReferenceLayer::class, $provinceId]);

        try {
            $import = $this->importer->import($request->file('file'));
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['file' => $exception->getMessage()]);
        }

        $layer = $this->layers->store($user, $provinceId, $validated, $import, $validated['mapping'] ?? []);
        $message = 'Map uploaded with '.number_format($layer->feature_count).' '.str('map area')->plural($layer->feature_count).'.';
        if ($import['skipped_count'] > 0) {
            $message .= ' Skipped '.number_format($import['skipped_count']).': '.SoilReferenceImporter::describeSkipped($import['skipped']).'.';
        }

        return redirect()->route('soil-reference-layers.show', $layer->id)
            ->with('success', $message.' Review the attribute mapping below.');
    }

    public function show(Request $request, int $soilLayer): View
    {
        $layer = $this->layer($soilLayer);
        $this->authorize('view', $layer);
        $layer->load(['province:id,name', 'uploader:id,name']);

        return view('soil_reference_layers.show', [
            'layer' => $layer,
            'fields' => SoilReferenceLayers::FIELDS,
            'detected' => is_array($layer->detected_properties) ? $layer->detected_properties : [],
            'mapping' => is_array($layer->mapping) ? $layer->mapping : [],
            'recordVersion' => ConcurrentWrite::version($layer),
            'canManage' => $request->user()->can('update', $layer),
        ]);
    }

    public function updateMapping(Request $request, int $soilLayer): RedirectResponse
    {
        $layer = $this->layer($soilLayer);
        $this->authorize('update', $layer);
        $validated = $request->validate([
            '_record_version' => ['required', 'string'],
            'mapping' => ['nullable', 'array:'.implode(',', array_keys(SoilReferenceLayers::FIELDS))],
            'mapping.*' => ['nullable', 'string', 'max:64', Rule::in(SoilReferenceLayers::detectedKeys($layer))],
        ]);
        $this->layers->updateMapping($request->user(), $layer, $validated['_record_version'], $validated['mapping'] ?? []);

        return redirect()->route('soil-reference-layers.show', $layer->id)->with('success', 'Attribute mapping saved.');
    }

    public function activate(Request $request, int $soilLayer): RedirectResponse
    {
        $layer = $this->layer($soilLayer);
        $this->authorize('activate', $layer);
        $this->layers->activate($request->user(), $layer);

        return redirect()->route('soil-reference-layers.show', $layer->id)->with('success', 'The map is active. Parcel crop guidance in this province now shows it.');
    }

    public function deactivate(Request $request, int $soilLayer): RedirectResponse
    {
        $layer = $this->layer($soilLayer);
        $this->authorize('deactivate', $layer);
        $this->layers->deactivate($request->user(), $layer);

        return redirect()->route('soil-reference-layers.show', $layer->id)->with('success', 'The map is inactive. Parcel crop guidance no longer shows it.');
    }

    public function destroy(Request $request, int $soilLayer): RedirectResponse
    {
        $layer = $this->layer($soilLayer);
        $this->authorize('delete', $layer);
        $this->layers->delete($request->user(), $layer);

        return redirect()->route('soil-reference-layers.index')->with('success', 'The soil map and its map areas were deleted.');
    }

    /** Resolved after the installation middleware, so a missing table never reaches route binding. */
    private function layer(int $id): SoilReferenceLayer
    {
        return SoilReferenceLayer::query()->findOrFail($id);
    }
}
