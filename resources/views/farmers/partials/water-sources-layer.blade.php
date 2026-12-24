{{-- Water sources layer toggle for the parcel map (December 10, 2026).
     Renders nothing until the water_sources migration is applied and the account
     may view water sources. Nothing is requested until the toggle is switched on;
     the request carries the same workspace filters as the parcel request. --}}
@if(Route::has('water-sources.map') && \App\Modules\Agriculture\Application\WaterSources::installed() && auth()->user()?->can('viewAny', \App\Models\WaterSource::class))
  @php($waterSourcesScope = $workspaceParameters ?? array_filter(['municipality_id' => ($mapWorkspaceMunicipality ?? null)?->id]))
  <label class="map-toggle" title="Show recorded irrigation facilities and their service areas. Nothing loads until this is switched on.">
    <input type="checkbox" id="toggleWaterSources" aria-describedby="waterSourcesStatus"><span>Water sources</span>
  </label>
  <small class="water-sources-status" id="waterSourcesStatus" role="status" aria-live="polite" hidden></small>

  @push('styles')
  <style>
    #farmersMapModule .water-sources-status{display:block;flex-basis:100%;margin:2px 0 0;color:#4f6157;font-size:12px;line-height:1.4}
    #farmersMapModule .water-source-card{position:absolute;top:14px;right:14px;z-index:7;width:min(300px,calc(100% - 28px));padding:12px 14px;border:1px solid #d7e4da;border-radius:12px;background:#fff;box-shadow:0 10px 28px rgba(20,40,27,.18);color:#1b3023;font-size:13px}
    #farmersMapModule .water-source-card-head{display:flex;align-items:flex-start;justify-content:space-between;gap:8px}
    #farmersMapModule .water-source-card-head strong{font-size:14px;line-height:1.35;overflow-wrap:anywhere}
    #farmersMapModule .water-source-card-close{min-width:36px;min-height:36px;margin:-6px -8px 0 0;border:0;border-radius:8px;background:transparent;color:#3d4d43;font-size:22px;line-height:1;cursor:pointer}
    #farmersMapModule .water-source-card-close:focus-visible{outline:2px solid #17643a;outline-offset:1px}
    #farmersMapModule .water-source-card dl{display:grid;gap:6px;margin:10px 0 0}
    #farmersMapModule .water-source-card dl div{display:grid;grid-template-columns:96px minmax(0,1fr);gap:8px}
    #farmersMapModule .water-source-card dt{color:#5f6d65;font-size:12px;font-weight:700}
    #farmersMapModule .water-source-card dd{margin:0;overflow-wrap:anywhere}
    #farmersMapModule .water-source-card-note{margin:10px 0 0;padding:8px 10px;border-radius:8px;background:#fff6e6;color:#7a520f;font-size:12px;line-height:1.4}
  </style>
  @endpush

  @push('scripts')
  <script type="application/json" id="waterSourcesLayerConfig">{!! json_encode(['url' => route('water-sources.map', $waterSourcesScope)], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) !!}</script>
  <script src="{{ asset('js/water-sources-layer.js') }}?v={{ @filemtime(public_path('js/water-sources-layer.js')) ?: 1 }}"></script>
  @endpush
@endif
