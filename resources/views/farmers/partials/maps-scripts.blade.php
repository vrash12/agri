{{-- The plotting workspace runs from public/js/farmers-maps.js. Server values
     reach it through the window.__* config block in farmers/maps.blade.php. --}}
@push('scripts')
<script>
window.__parcelCropLayerUrl = @json(route('farm-plots.crop-layer'));
window.__plantedAreaLayerUrl = @json(route('farm-plots.planted-area-layer'));
window.__parcelCropEditUrl = @json(route('farm-plots.seasonal-crops.edit', ['plot' => '__ID__']));
window.__parcelAgronomyUrl = @json(route('farm-plots.agronomy.show', ['plot' => '__ID__']));
@php
    $parcelMapInsightConfig = [
        'briefingUrl' => route('farm-plots.agronomy.briefing', ['plot' => '__ID__']),
        'adviceUrl' => route('farm-plots.agronomy.advice', ['plot' => '__ID__']),
        'comparisonUrl' => route('farm-plots.agronomy.comparison', ['plot' => '__ID__']),
        'guidanceUrl' => route('farm-plots.agronomy.show', ['plot' => '__ID__']),
    ];
@endphp
window.__parcelMapInsights = @json($parcelMapInsightConfig);
window.__parcelCropModalUrl = @json(route('farm-plots.seasonal-crops.edit', ['plot' => '__ID__']));
@php
  // Same workspace filters as the parcel request: answers can only narrow this view.
  $mapAskScope = $workspaceParameters ?? array_filter(['municipality_id' => ($mapWorkspaceMunicipality ?? null)?->id]);
  $mapAskConfig = [
      'askUrl' => route('farm-plots.map-questions', $mapAskScope),
      'matchUrl' => route('farm-plots.map-matches', $mapAskScope),
      'priorityUrl' => route('farm-plots.visit-priority', $mapAskScope),
      'overlapUrl' => route('farm-plots.overlaps', $mapAskScope),
      'seasonDiffUrl' => route('farm-plots.season-diff', $mapAskScope),
  ];
@endphp
window.__parcelMapAssistant = @json($mapAskConfig);
window.__mapUsage = @json(['url' => route('usage.map-events'), 'token' => csrf_token()]);
</script>
<script src="{{ asset('js/reusable-google-map.js') }}?v={{ @filemtime(public_path('js/reusable-google-map.js')) ?: 1 }}"></script>
<script src="{{ asset('js/parcel-map-assistant.js') }}?v={{ @filemtime(public_path('js/parcel-map-assistant.js')) ?: 1 }}"></script>
<script src="{{ asset('js/parcel-map-insights.js') }}?v={{ @filemtime(public_path('js/parcel-map-insights.js')) ?: 1 }}"></script>
<script src="{{ asset('js/parcel-crop-layer.js') }}?v={{ @filemtime(public_path('js/parcel-crop-layer.js')) ?: 1 }}"></script>
<script src="{{ asset('js/planted-area-layer.js') }}?v={{ @filemtime(public_path('js/planted-area-layer.js')) ?: 1 }}"></script>
<script src="{{ asset('js/crop-area-badges.js') }}?v={{ @filemtime(public_path('js/crop-area-badges.js')) ?: 1 }}"></script>
<script src="{{ asset('js/farmer-parcel-stats.js') }}?v={{ @filemtime(public_path('js/farmer-parcel-stats.js')) ?: 1 }}"></script>
<script src="{{ asset('js/map-drawing-guide.js') }}?v={{ @filemtime(public_path('js/map-drawing-guide.js')) ?: 1 }}"></script>
<script src="{{ asset('js/parcel-map-expand.js') }}?v={{ @filemtime(public_path('js/parcel-map-expand.js')) ?: 1 }}"></script>
<script src="{{ asset('js/planted-area-editor.js') }}?v={{ @filemtime(public_path('js/planted-area-editor.js')) ?: 1 }}"></script>
@php($parcelDisplayScriptVersion = @filemtime(public_path('js/parcel-display-geometry.js')) ?: 1)
<script src="{{ asset('js/parcel-display-geometry.js') }}?v={{ $parcelDisplayScriptVersion }}"></script>
{{-- KMZ import unzips in the browser, so JSZip is fetched only when a KMZ is
     actually chosen. The pin travels with it. --}}
<script>window.__cdnJszip = @json(\App\Support\Cdn::asset('jszip_js'));</script>
@php($farmersMapsScriptVersion = @filemtime(public_path('js/farmers-maps.js')) ?: 1)
<script src="{{ asset('js/farmers-maps.js') }}?v={{ $farmersMapsScriptVersion }}"></script>
@endpush
