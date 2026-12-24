{{-- resources/views/farmers/maps.blade.php --}}

@php
  $googleMapsApiKey = $googleMapsApiKey ?? config('services.google_maps.key') ?? '';
  $googleMapsMapId  = $googleMapsMapId ?? config('services.google_maps.map_id') ?? '';
  $farmersMapData   = $farmersMapData ?? [];
  $mapWorkspaceMunicipality = $mapWorkspaceMunicipality ?? null;
  // Neutral fallback: this partial has no way of knowing which province it is
  // being rendered for, so it must not name one.
  $mapWorkspaceName = $mapWorkspaceName ?? ($mapWorkspaceMunicipality?->name ?? 'All supervised municipalities');
  $mapWorkspaceShortName = $mapWorkspaceShortName ?? ($mapWorkspaceMunicipality?->name ?? 'Province overview');
  $mapFarmerCount = (int) ($mapFarmerCount ?? count($farmersMapData));
  $mapMappedFarmerCount = (int) ($mapMappedFarmerCount ?? 0);
  $mapPlotCount = (int) ($mapPlotCount ?? 0);
  $mapAreaHa = (float) ($mapAreaHa ?? 0);
  $mapMunicipalityBoundaries = collect($mapMunicipalityBoundaries ?? []);
@endphp

@push('styles')
<link rel="stylesheet" href="{{ asset('css/farmer-parcel-stats.css') }}?v={{ @filemtime(public_path('css/farmer-parcel-stats.css')) ?: 1 }}">
<link rel="stylesheet" href="{{ asset('css/parcel-satellite-modal.css') }}?v={{ @filemtime(public_path('css/parcel-satellite-modal.css')) ?: 1 }}">
<link rel="stylesheet" href="{{ asset('css/parcel-crop-modal.css') }}?v={{ @filemtime(public_path('css/parcel-crop-modal.css')) ?: 1 }}">
<link rel="stylesheet" href="{{ asset('css/parcel-map-insights.css') }}?v={{ @filemtime(public_path('css/parcel-map-insights.css')) ?: 1 }}">
<link rel="stylesheet" href="{{ asset('css/planted-area-editor.css') }}?v={{ @filemtime(public_path('css/planted-area-editor.css')) ?: 1 }}">
<style>
  /* Adjusted map height: shorter than before */
  #farmersMapModule .farmers-map-main{
    display:grid;
    grid-template-columns:minmax(0, 1fr) 500px;
    align-items:stretch;
    gap:0;
  }

  #farmersMapModule .farmers-map-stage{
    position:relative;
    min-height:720px !important;
    height:720px !important;
    overflow:hidden;
    border-radius:24px;
  }

  #farmersMapModule .farmers-map,
  #farmersMapModule #farmersMap{
    width:100%;
    height:100% !important;
    min-height:720px !important;
    display:block;
  }

  #farmersMapModule .map-panel{
    height:720px;
    overflow-y:auto;
  }

  @media (max-width: 1200px){
    #farmersMapModule .farmers-map-main{
      grid-template-columns:1fr;
    }

    #farmersMapModule .farmers-map-stage{
      min-height:600px !important;
      height:600px !important;
    }

    #farmersMapModule .farmers-map,
    #farmersMapModule #farmersMap{
      min-height:600px !important;
      height:600px !important;
    }

    #farmersMapModule .map-panel{
      height:auto;
      overflow:visible;
    }
  }

  /* =========================================================
   ENHANCED FARMER DETAILS PANEL
   ========================================================= */

#farmersMapModule .farmer-details-panel{
  --fd-text:#0f172a;
  --fd-muted:#64748b;
  --fd-border:#e2e8f0;
  --fd-green:#16a34a;
  --fd-green-dark:#166534;
  --fd-green-soft:#ecfdf5;
  --fd-blue:#2563eb;
  --fd-blue-soft:#eff6ff;
  --fd-amber:#d97706;
  --fd-amber-soft:#fffbeb;

  height:720px;
  overflow-y:auto;
  padding:0;
  background:#f8fafc;
  border-left:1px solid var(--fd-border);
  scrollbar-width:thin;
  scrollbar-color:#cbd5e1 transparent;
}

#farmersMapModule .farmer-details-panel::-webkit-scrollbar{
  width:8px;
}

#farmersMapModule .farmer-details-panel::-webkit-scrollbar-thumb{
  background:#cbd5e1;
  border-radius:999px;
}

#farmersMapModule .farmer-details-inner{
  min-height:100%;
  background:#f8fafc;
}

/* Sticky header */

#farmersMapModule .farmer-details-header{
  position:sticky;
  top:0;
  z-index:12;
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:12px;
  padding:16px 18px;
  border-bottom:1px solid var(--fd-border);
  background:rgba(255,255,255,.94);
  backdrop-filter:blur(14px);
}

#farmersMapModule .farmer-details-heading{
  display:flex;
  align-items:center;
  gap:10px;
}

#farmersMapModule .farmer-details-heading-icon{
  width:38px;
  height:38px;
  display:grid;
  place-items:center;
  flex:0 0 auto;
  border-radius:13px;
  color:var(--fd-green-dark);
  background:var(--fd-green-soft);
}

#farmersMapModule .farmer-details-heading-icon svg{
  width:19px;
  height:19px;
  fill:none;
  stroke:currentColor;
  stroke-width:2;
  stroke-linecap:round;
  stroke-linejoin:round;
}

#farmersMapModule .farmer-details-heading h3{
  margin:0;
  color:var(--fd-text);
  font-size:16px;
  font-weight:700;
}

#farmersMapModule .farmer-details-heading p{
  margin:3px 0 0;
  color:var(--fd-muted);
  font-size:12px;
}

#farmersMapModule .farmer-close-btn{
  min-width:42px;
  height:38px;
  padding:0 12px !important;
  border-radius:12px !important;
}

/* General body */

#farmersMapModule .farmer-details-body{
  display:flex;
  flex-direction:column;
  gap:14px;
  padding:14px;
}

#farmersMapModule .fd-card{
  overflow:hidden;
  border:1px solid var(--fd-border);
  border-radius:18px;
  background:#fff;
  box-shadow:0 8px 22px rgba(15,23,42,.045);
}

#farmersMapModule .fd-card-body{
  padding:14px;
}

#farmersMapModule .fd-section-head{
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:10px;
  margin-bottom:12px;
}

#farmersMapModule .fd-section-title-wrap{
  display:flex;
  align-items:center;
  gap:9px;
}

#farmersMapModule .fd-section-icon{
  width:32px;
  height:32px;
  display:grid;
  place-items:center;
  flex:0 0 auto;
  border-radius:11px;
  color:var(--fd-green-dark);
  background:var(--fd-green-soft);
}

#farmersMapModule .fd-section-icon.blue{
  color:var(--fd-blue);
  background:var(--fd-blue-soft);
}

#farmersMapModule .fd-section-icon.amber{
  color:var(--fd-amber);
  background:var(--fd-amber-soft);
}

#farmersMapModule .fd-section-icon svg{
  width:16px;
  height:16px;
  fill:none;
  stroke:currentColor;
  stroke-width:2;
  stroke-linecap:round;
  stroke-linejoin:round;
}

#farmersMapModule .fd-section-title{
  margin:0;
  color:var(--fd-text);
  font-size:13px;
  font-weight:700;
}

#farmersMapModule .fd-section-subtitle{
  margin:3px 0 0;
  color:var(--fd-muted);
  font-size:12px;
  line-height:1.4;
}

/* Farmer identity */

#farmersMapModule .fd-profile-card{
  position:relative;
  overflow:hidden;
  padding:16px;
  background:
    radial-gradient(
      circle at top right,
      rgba(250,204,21,.15),
      transparent 35%
    ),
    radial-gradient(
      circle at bottom left,
      rgba(34,197,94,.13),
      transparent 42%
    ),
    linear-gradient(145deg,#ffffff,#f6fff8);
}

#farmersMapModule .fd-profile-card::after{
  content:"";
  position:absolute;
  width:120px;
  height:120px;
  top:-68px;
  right:-48px;
  border-radius:999px;
  background:rgba(34,197,94,.08);
}

#farmersMapModule .fd-profile-main{
  position:relative;
  z-index:1;
  display:grid;
  grid-template-columns:56px minmax(0,1fr);
  gap:13px;
  align-items:start;
}

#farmersMapModule .fd-avatar{
  width:56px;
  height:56px;
  display:grid;
  place-items:center;
  border:1px solid rgba(34,197,94,.24);
  border-radius:18px;
  color:#fff;
  background:linear-gradient(135deg,#22c55e,#166534);
  box-shadow:0 12px 22px rgba(22,163,74,.20);
  font-size:18px;
  font-weight:700;
  overflow:hidden;
  background-position:center;
  background-size:cover;
}

#farmersMapModule .fd-profile-label{
  display:flex;
  align-items:center;
  gap:7px;
  margin-bottom:5px;
  color:var(--fd-green-dark);
  font-size:12px;
  font-weight:700;
  letter-spacing:.55px;
  text-transform:none;
}

#farmersMapModule .fd-profile-label-dot{
  width:7px;
  height:7px;
  border-radius:999px;
  background:#22c55e;
  box-shadow:0 0 0 4px rgba(34,197,94,.13);
}

#farmersMapModule .fd-profile-name{
  margin:0;
  color:var(--fd-text);
  font-size:18px;
  font-weight:700;
  line-height:1.22;
  word-break:break-word;
}

#farmersMapModule .fd-profile-ffrs{
  display:inline-flex;
  align-items:center;
  max-width:100%;
  margin-top:8px;
  padding:5px 9px;
  border:1px solid rgba(15,23,42,.10);
  border-radius:999px;
  color:#334155;
  background:rgba(255,255,255,.85);
  font-family:
    ui-monospace,
    SFMono-Regular,
    Menlo,
    Monaco,
    Consolas,
    monospace;
  font-size:12px;
  font-weight:700;
}

#farmersMapModule .fd-location{
  position:relative;
  z-index:1;
  display:grid;
  grid-template-columns:34px minmax(0,1fr);
  gap:10px;
  align-items:center;
  margin-top:14px;
  padding:10px 11px;
  border:1px solid rgba(37,99,235,.15);
  border-radius:14px;
  background:rgba(239,246,255,.80);
}

#farmersMapModule .fd-location-icon{
  width:34px;
  height:34px;
  display:grid;
  place-items:center;
  border-radius:11px;
  color:var(--fd-blue);
  background:#fff;
}

#farmersMapModule .fd-location-icon svg{
  width:17px;
  height:17px;
  fill:none;
  stroke:currentColor;
  stroke-width:2;
  stroke-linecap:round;
  stroke-linejoin:round;
}

#farmersMapModule .fd-location-label{
  color:var(--fd-muted);
  font-size:12px;
  font-weight:700;
  letter-spacing:.35px;
  text-transform:none;
}

#farmersMapModule .fd-location-value{
  margin-top:2px;
  color:var(--fd-text);
  font-size:12px;
  font-weight:700;
  line-height:1.4;
}

/* Information grid */

#farmersMapModule .fd-info-grid{
  display:grid;
  grid-template-columns:repeat(2,minmax(0,1fr));
  gap:9px;
}

#farmersMapModule .fd-info-item{
  min-width:0;
  padding:10px 11px;
  border:1px solid var(--fd-border);
  border-radius:13px;
  background:#f8fafc;
}

#farmersMapModule .fd-info-item.is-wide{
  grid-column:1 / -1;
}

#farmersMapModule .fd-info-label{
  color:var(--fd-muted);
  font-size:12px;
  font-weight:700;
  letter-spacing:.35px;
  text-transform:none;
}

#farmersMapModule .fd-info-value{
  margin-top:5px;
  overflow:hidden;
  color:var(--fd-text);
  font-size:12px;
  font-weight:700;
  line-height:1.4;
  text-overflow:ellipsis;
  word-break:break-word;
}

/* Actions */

#farmersMapModule .fd-profile-actions{
  display:grid;
  grid-template-columns:1fr auto;
  gap:8px;
  margin-top:12px;
}

#farmersMapModule .fd-view-btn{
  min-height:40px;
  color:#fff !important;
  border-color:#16a34a !important;
  background:linear-gradient(135deg,#22c55e,#15803d) !important;
  box-shadow:0 10px 20px rgba(22,163,74,.18) !important;
}

#farmersMapModule .fd-focus-btn{
  min-width:44px;
  min-height:40px;
  padding:0 12px !important;
}

#farmersMapModule .fd-action-icon{
  width:16px;
  height:16px;
  fill:none;
  stroke:currentColor;
  stroke-width:2;
  stroke-linecap:round;
  stroke-linejoin:round;
}

/* Metrics */

#farmersMapModule .fd-metrics{
  display:grid;
  grid-template-columns:repeat(2,minmax(0,1fr));
  gap:9px;
}

#farmersMapModule .fd-metric{
  position:relative;
  overflow:hidden;
  min-width:0;
  padding:12px;
  border:1px solid var(--fd-border);
  border-radius:15px;
  background:#fff;
}

#farmersMapModule .fd-metric::after{
  content:"";
  position:absolute;
  width:62px;
  height:62px;
  top:-30px;
  right:-28px;
  border-radius:999px;
  background:var(--metric-bg);
}

#farmersMapModule .fd-metric.green{
  --metric-colour:#15803d;
  --metric-bg:rgba(34,197,94,.13);
}

#farmersMapModule .fd-metric.blue{
  --metric-colour:#1d4ed8;
  --metric-bg:rgba(37,99,235,.12);
}

#farmersMapModule .fd-metric-label{
  position:relative;
  z-index:1;
  color:var(--fd-muted);
  font-size:12px;
  font-weight:700;
  letter-spacing:.35px;
  text-transform:none;
}

#farmersMapModule .fd-metric-value{
  position:relative;
  z-index:1;
  margin-top:7px;
  color:var(--metric-colour);
  font-size:19px;
  font-weight:700;
}

/* Plot summary */

#farmersMapModule .fd-plot-summary{
  display:grid;
  grid-template-columns:repeat(2,minmax(0,1fr));
  gap:9px;
}

#farmersMapModule .fd-plot-summary-item{
  padding:11px;
  border:1px solid var(--fd-border);
  border-radius:14px;
  background:#f8fafc;
}

#farmersMapModule .fd-plot-summary-label{
  color:var(--fd-muted);
  font-size:12px;
  font-weight:700;
  text-transform:none;
}

#farmersMapModule .fd-plot-summary-value{
  margin-top:5px;
  color:var(--fd-text);
  font-size:13px;
  font-weight:700;
}

/* Draft box */

#farmersMapModule .fd-draft-box{
  margin-top:10px;
  padding:11px 12px;
  border:1px dashed rgba(217,119,6,.40);
  border-radius:14px;
  color:#92400e;
  background:#fffbeb;
}

#farmersMapModule .fd-draft-title{
  font-size:12px;
  font-weight:700;
}

#farmersMapModule .fd-draft-grid{
  display:grid;
  grid-template-columns:repeat(2,minmax(0,1fr));
  gap:8px;
  margin-top:8px;
}

#farmersMapModule .fd-draft-stat{
  padding:8px;
  border-radius:10px;
  background:rgba(255,255,255,.66);
}

#farmersMapModule .fd-draft-stat span{
  display:block;
  color:#b45309;
  font-size:12px;
  font-weight:700;
  text-transform:none;
}

#farmersMapModule .fd-draft-stat strong{
  display:block;
  margin-top:3px;
  font-size:12px;
}

/* Inputs */

#farmersMapModule .fd-field + .fd-field{
  margin-top:12px;
}

#farmersMapModule .fd-label{
  display:block;
  margin:0 0 6px;
  color:var(--fd-text);
  font-size:12px;
  font-weight:700;
}

#farmersMapModule .fd-input{
  width:100%;
  min-height:42px;
  padding:10px 12px;
  border:1px solid var(--fd-border);
  border-radius:12px;
  outline:none;
  color:var(--fd-text);
  background:#fff;
  font-size:12px;
  font-weight:700;
}

#farmersMapModule .fd-input:focus{
  border-color:rgba(34,197,94,.65);
  box-shadow:0 0 0 4px rgba(34,197,94,.11);
}

#farmersMapModule .fd-help-text{
  margin-top:5px;
  color:var(--fd-muted);
  font-size:12px;
  line-height:1.4;
}

/* Colour picker */

#farmersMapModule .fd-colour-row{
  display:grid;
  grid-template-columns:46px minmax(0,1fr);
  gap:8px;
}

#farmersMapModule .fd-colour-input{
  width:46px;
  height:42px;
  padding:4px;
  border:1px solid var(--fd-border);
  border-radius:12px;
  background:#fff;
  cursor:pointer;
}

#farmersMapModule .fd-colour-hex{
  width:100%;
  min-height:42px;
  padding:10px 12px;
  border:1px solid var(--fd-border);
  border-radius:12px;
  outline:none;
  font-family:
    ui-monospace,
    SFMono-Regular,
    Menlo,
    Monaco,
    Consolas,
    monospace;
  font-size:12px;
  font-weight:700;
}

#farmersMapModule .fd-colour-presets{
  display:flex;
  align-items:center;
  flex-wrap:wrap;
  gap:8px;
  margin-top:9px;
}

#farmersMapModule .fd-colour-chip{
  width:27px;
  height:27px;
  padding:0;
  border:3px solid #fff;
  border-radius:999px;
  background:var(--colour);
  box-shadow:0 0 0 1px rgba(15,23,42,.12);
  cursor:pointer;
  transition:transform .14s ease,box-shadow .14s ease;
}

#farmersMapModule .fd-colour-chip:hover{
  transform:translateY(-2px) scale(1.04);
}

#farmersMapModule .fd-random-btn{
  margin-left:auto;
}

/* Advanced details */

#farmersMapModule .fd-advanced{
  margin-top:12px;
  overflow:hidden;
  border:1px solid var(--fd-border);
  border-radius:14px;
  background:#fff;
}

#farmersMapModule .fd-advanced summary{
  display:flex;
  align-items:center;
  gap:8px;
  padding:11px 12px;
  color:var(--fd-text);
  font-size:12px;
  font-weight:700;
  cursor:pointer;
  list-style:none;
}

#farmersMapModule .fd-advanced summary::-webkit-details-marker{
  display:none;
}

#farmersMapModule .fd-advanced summary::after{
  content:"+";
  margin-left:auto;
  color:var(--fd-muted);
  font-size:16px;
}

#farmersMapModule .fd-advanced[open] summary::after{
  content:"−";
}

#farmersMapModule .fd-advanced-body{
  padding:0 12px 12px;
}

/* Plot list */

#farmersMapModule .fd-plot-list{
  display:flex;
  flex-direction:column;
  gap:8px;
  margin-top:12px;
}

#farmersMapModule .fd-plot-list .map-plot-item{
  border-radius:14px;
}

#farmersMapModule .fd-empty{
  display:grid;
  place-items:center;
  min-height:110px;
  padding:17px;
  border:1px dashed #cbd5e1;
  border-radius:15px;
  color:var(--fd-muted);
  background:linear-gradient(145deg,#fff,#f8fafc);
  text-align:center;
  font-size:12px;
  font-weight:700;
  line-height:1.5;
}

#farmersMapModule .fd-empty-icon{
  width:38px;
  height:38px;
  display:grid;
  place-items:center;
  margin:0 auto 8px;
  border-radius:13px;
  color:var(--fd-green-dark);
  background:var(--fd-green-soft);
}

#farmersMapModule .fd-empty-icon svg{
  width:19px;
  height:19px;
  fill:none;
  stroke:currentColor;
  stroke-width:2;
  stroke-linecap:round;
  stroke-linejoin:round;
}

@media (max-width:1200px){
  #farmersMapModule .farmer-details-panel{
    height:auto;
    overflow:visible;
    border-left:0;
  }
}

@media (max-width:620px){
  #farmersMapModule .fd-info-grid,
  #farmersMapModule .fd-metrics,
  #farmersMapModule .fd-plot-summary{
    grid-template-columns:1fr;
  }

  #farmersMapModule .fd-info-item.is-wide{
    grid-column:auto;
  }

  #farmersMapModule .fd-profile-actions{
    grid-template-columns:1fr;
  }

  #farmersMapModule .fd-focus-btn{
    width:100%;
  }
}
</style>
@endpush

<div class="farmers-map-wrap {{ ($canManageOperations ?? auth()->user()->canManageOperationalData()) ? '' : 'is-readonly' }}" id="farmersMapModule">
  @if(($mapBoundaryTotal ?? 0) > $mapMunicipalityBoundaries->count())
    <p class="module-alert" role="status">Showing {{ number_format($mapMunicipalityBoundaries->count()) }} of {{ number_format($mapBoundaryTotal) }} municipality outlines to keep the map responsive. Use the location filters above to see an area's complete outlines. Farmer totals and parcel loading cover the selected area.</p>
  @endif
  <header class="parcel-workspace-header">
    <div>
      <div class="parcel-title-row">
        <span class="parcel-kicker">{{ $mapWorkspaceShortName }} · Land management</span>
        <span class="parcel-mode-badge" id="plotModeBadge" style="display:none;">Boundary drawing active</span>
      </div>
      <h2>{{ $mapWorkspaceShortName }} parcel map</h2>
      <p>
        @if($canManageOperations ?? auth()->user()->canManageOperationalData())
          {{ number_format($mapFarmerCount) }} farmers and {{ number_format($mapPlotCount) }} saved parcels in {{ $mapWorkspaceName }}. Select a farmer to review, draw, or import land.
        @else
          {{ number_format($mapFarmerCount) }} farmers and {{ number_format($mapPlotCount) }} saved parcels in {{ $mapWorkspaceName }}. Select a farmer to review and export parcel information.
        @endif
      </p>
    </div>

    <div class="parcel-load-status" aria-live="polite">
      <div class="parcel-load-copy">
        <strong id="mapStatus">Preparing map…</strong>
        <span id="mapStatusSmall">Parcel boundaries load when this workspace opens.</span>
        <button type="button" id="mapReloadBtn" class="module-button" hidden>Reload map</button>
        <a class="parcel-record-fallback" href="#farmerDirectory">Map unavailable? Open the farmer registry</a>
      </div>
      <div class="map-progress" aria-hidden="true">
        <div class="map-progress-bar" id="mapProgressBar" style="width:0%;"></div>
      </div>
      <span class="parcel-geocoded" id="mapGeocodedPill">Waiting for map</span>
    </div>
  </header>

  <div class="parcel-scope-strip" role="status">
    <span class="parcel-scope-dot" aria-hidden="true"></span>
    <div><strong>Map scope: {{ $mapWorkspaceName }}</strong><small>{{ number_format($mapMappedFarmerCount) }} mapped farmers · {{ number_format($mapPlotCount) }} parcel {{ Str::plural('boundary', $mapPlotCount) }} · {{ number_format($mapAreaHa, 2) }} ha mapped</small></div>
    <button type="button" class="parcel-expand-toggle" id="mapExpandBtn" aria-pressed="false" aria-controls="farmersMapModule" title="Show the map and parcel panel across the whole screen (Esc to exit)">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"></path></svg>
      <span data-expand-label>Expand map</span>
    </button>
    <a href="#farmerDirectory">Back to registry</a>
  </div>

  <nav class="parcel-workspace-shortcuts" aria-label="Parcel workspace sections">
    <a href="#mapFarmerSearch">1. Find a farmer</a>
    <a href="#farmerSavedParcels">2. Review saved parcels</a>
    <a href="#parcelCropControls">3. Choose crop year &amp; season</a>
    <a href="#mapAskPanel">4. Ask the map</a>
  </nav>

  <div class="parcel-command-bar">
    <div class="parcel-farmer-picker">
      <label for="mapFarmerSearch">Find farmer in {{ $mapWorkspaceShortName }}</label>
      <div class="parcel-search-row">
        <input
          class="parcel-search-input"
          id="mapFarmerSearch"
          type="search"
          list="mapFarmerOptions"
          placeholder="Name, AgriLGU ID, or FFRS"
          autocomplete="off"
          aria-describedby="mapPickerHelp"
        >
        {{-- Filled from farmers.lookup as the user types; never pre-loaded. --}}
        <datalist id="mapFarmerOptions"></datalist>
        <button type="button" class="btn btn-primary btn-sm" id="mapFarmerLocateBtn" disabled>Open farmer</button>
      </div>
      <small id="mapPickerHelp" role="status" aria-live="polite">Type at least two characters, choose a matching farmer, then open their parcels.</small>
    </div>

    <details class="parcel-tool-group parcel-map-tools">
      <summary class="parcel-tool-label">Map tools <span>View, weather, and downloads</span></summary>
      <div class="parcel-tool-actions">
        <button type="button" class="btn btn-soft btn-sm" id="recenterMapBtn" title="Fit the camera to this municipality's mapped farmers">Fit municipality</button>
        <button type="button" class="btn btn-soft btn-sm" id="resetMapBtn" title="Reset the map camera">Reset camera</button>
        <button type="button" class="btn btn-soft btn-sm" id="toggleFarmerMapLabels" aria-pressed="true" title="Show or hide Google place and road labels. AgriLGU parcels and municipality labels remain visible." disabled>Map labels: On</button>
        <button type="button" class="btn btn-sm map-weather-trigger" id="mapWeatherBtn" aria-controls="mapWeatherDrawer" aria-expanded="false" title="Show municipality weather and agricultural advisories">
          <svg viewBox="0 0 24 24"><path d="M7 18h10a5 5 0 0 0 0-10 7 7 0 0 0-13 3 4 4 0 0 0 3 7Z"></path><path d="m8 21-1 2m5-2-1 2m5-2-1 2"></path></svg>
          <span id="mapWeatherButtonLabel">Weather</span>
        </button>
        <label class="map-toggle" title="{{ $mapMunicipalityBoundaries->isEmpty() ? 'The Super Admin has not activated an official boundary for this map scope.' : 'Show or hide the official municipality geofence.' }}">
          <input type="checkbox" id="toggleMunicipalityGeofence" @checked($mapMunicipalityBoundaries->isNotEmpty()) @disabled($mapMunicipalityBoundaries->isEmpty())>
          <span>Municipality boundary</span>
        </label>
        <label class="map-toggle"><input type="checkbox" id="togglePlots" checked><span>Parcels</span></label>
        @include('farmers.partials.water-sources-layer')
        <button
          type="button"
          class="btn btn-soft btn-sm"
          id="downloadMunicipalityMapBtn"
          title="{{ !$mapWorkspaceMunicipality ? 'Select one municipality before downloading.' : ($mapMunicipalityBoundaries->isEmpty() ? 'The selected municipality has no active official boundary.' : 'Download this municipality geofence and its plotted parcels.') }}"
          @disabled(!$mapWorkspaceMunicipality || $mapMunicipalityBoundaries->isEmpty())
        >
          Download municipality map
        </button>
      </div>
    </details>

    <div class="parcel-tool-group parcel-tool-group-primary">
      <span class="parcel-tool-label">Selected farmer actions</span>
      <div class="parcel-tool-actions">
        <button type="button" class="btn btn-primary btn-sm parcel-requires-selection operational-write-control" id="plotModeBtn" title="Select a farmer before drawing" disabled>
          Draw boundary
        </button>
        <button type="button" class="btn btn-soft btn-sm parcel-requires-selection operational-write-control" id="importKmzBtn" title="Import KML or KMZ for the selected farmer" disabled>Import KML/KMZ</button>
        <input class="operational-write-control" type="file" id="kmzFileInput" accept=".kmz,.kml,.xml" hidden>
        <button type="button" class="btn btn-soft btn-sm parcel-requires-selection" id="downloadAllPlotsBtn" title="Download parcel maps for the selected farmer" disabled>Export parcels</button>
        <button type="button" class="btn btn-soft btn-sm operational-write-control" id="plotClearBtn" style="display:none;" title="Remove every point from this draft">Clear points</button>
        <button type="button" class="btn btn-soft btn-sm operational-write-control" id="plotDeleteCornerBtn" style="display:none;" title="Delete the selected boundary point">Delete point</button>
        <button type="button" class="btn btn-primary btn-sm operational-write-control" id="plotSaveBtn" style="display:none;" title="Save plot (Enter)">Save boundary</button>
        <button type="button" class="btn btn-danger btn-sm operational-write-control" id="plotCancelBtn" style="display:none;" title="Cancel plotting (Esc)">Cancel</button>
      </div>
    </div>
    @include('farmers.partials.crop-layer-controls')
    @include('farmers.partials.map-ask')
  </div>

  {{-- MAIN MAP STAGE --}}
  <div class="farmers-map-main">
    <div class="farmers-map-stage">
      <div id="farmersMap" class="farmers-map"></div>
      @include('farmers.partials.map-weather-drawer')
      <div id="plotCursor" class="plot-cursor" aria-hidden="true"></div>

      <button type="button" class="parcel-focus-reset" id="parcelFocusResetBtn" hidden>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
        <span>All parcels</span>
      </button>

      <div class="parcel-hover-card" id="parcelHoverCard" role="tooltip" aria-hidden="true"></div>
      
      <div class="map-hint" id="mapHint">
        <div class="map-hint-title">{{ $mapWorkspaceShortName }} land view</div>
        <div class="map-hint-text">Tap a parcel to see its farmer, or use Find farmer above. The parcel list provides the same record actions without selecting a boundary.</div>
      </div>

      <div class="parcel-map-legend" aria-label="Map legend">
        @if($mapMunicipalityBoundaries->isNotEmpty())
          <span><i class="parcel-legend-line parcel-legend-geofence"></i> Official municipality boundary</span>
        @endif
        <span><i class="parcel-legend-line parcel-legend-saved"></i> Saved parcel</span>
        <span><i class="parcel-legend-line parcel-legend-selected"></i> Selected parcel</span>
        <span><i class="parcel-legend-line parcel-legend-draft"></i> Draft</span>
      </div>

      <div class="map-toast" id="mapToast" role="status" aria-live="polite"></div>
    </div>

{{-- ENHANCED FARMER DETAILS SIDE PANEL --}}
<aside
  class="map-panel farmer-details-panel"
  id="mapPanel"
  aria-label="Selected farmer details"
>
  <div class="farmer-details-inner">

    {{-- Sticky header --}}
    <header class="farmer-details-header">
      <div class="farmer-details-heading">
        <div class="farmer-details-heading-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24">
            <circle cx="12" cy="8" r="4"></circle>
            <path d="M4 21a8 8 0 0 1 16 0"></path>
          </svg>
        </div>

        <div>
          <h3>Farmer &amp; parcels</h3>
          <p>Saved boundaries and seasonal crop records</p>
        </div>
      </div>

      <button
        type="button"
        class="btn btn-soft btn-sm farmer-close-btn parcel-requires-selection"
        id="clearSelectionBtn"
        title="Deselect farmer"
        disabled
      >
        Clear selection
      </button>
    </header>

    <div class="farmer-details-body">

      {{-- Farmer profile --}}
      <section class="fd-card fd-profile-card">
        <div class="fd-profile-main">
          <div
            class="fd-avatar"
            id="selAvatar"
            aria-hidden="true"
          >
            —
          </div>

          <div>
            <div class="fd-profile-label">
              <span class="fd-profile-label-dot"></span>
              Farmer selection
            </div>

            <h3
              class="fd-profile-name"
              id="selName"
              aria-live="polite"
            >
              No farmer selected
            </h3>

            <span
              class="fd-profile-ffrs"
              id="selFfrs"
            >
              —
            </span>
          </div>
        </div>

        <div class="fd-location">
          <div class="fd-location-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24">
              <path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"></path>
              <circle cx="12" cy="10" r="2.5"></circle>
            </svg>
          </div>

          <div>
            <div class="fd-location-label">Farm location</div>
            <div
              class="fd-location-value"
              id="selLocation"
            >
              Select a parcel boundary or farmer row
            </div>
          </div>
        </div>

        <div class="fd-profile-actions">
          <a
            href="#"
            class="btn btn-sm fd-view-btn parcel-requires-selection-link"
            id="viewRecordsBtn"
            style="text-decoration:none;"
            aria-disabled="true"
            tabindex="-1"
          >
            <svg
              class="fd-action-icon"
              viewBox="0 0 24 24"
              aria-hidden="true"
            >
              <path d="M4 5h16v14H4z"></path>
              <path d="M8 9h8"></path>
              <path d="M8 13h5"></path>
            </svg>

            Open farmer records
          </a>

          <button
            type="button"
            class="btn btn-soft btn-sm fd-focus-btn parcel-requires-selection"
            id="focusSelectedBtn"
            title="Centre map on selected farmer"
            disabled
          >
            <svg
              class="fd-action-icon"
              viewBox="0 0 24 24"
              aria-hidden="true"
            >
              <circle cx="12" cy="12" r="3"></circle>
              <path d="M12 2v3"></path>
              <path d="M12 19v3"></path>
              <path d="M2 12h3"></path>
              <path d="M19 12h3"></path>
            </svg>

            Show all their parcels
          </button>
        </div>
      </section>

      {{-- Land plot management --}}
      <section class="fd-card" id="farmerSavedParcels" tabindex="-1" aria-labelledby="farmerSavedParcelsTitle">
        <div class="fd-card-body">
          <div class="parcel-list-heading">
            <h4 class="fd-section-title" id="farmerSavedParcelsTitle">Saved parcels</h4>
            <span id="parcelListCount" class="parcel-list-count">Choose a farmer</span>
          </div>
          <p class="fd-help-text">Open a parcel below to view its map, update seasonal crops, or plan a field check.</p>
          <p class="parcel-list-period" id="parcelListPeriod">Crop period loads with the map.</p>
          <p class="fd-help-text">Saved area is approximate mapped land. A missing crop record does not mean the parcel is unplanted.</p>

          {{-- Draft status --}}
          <div
            class="map-plot-draft fd-draft-box operational-write-control"
            id="plotDraftInfo"
            style="display:none;"
          >
            <div class="fd-draft-title">
              Plotting in progress
            </div>

            <div class="fd-draft-grid">
              <div class="fd-draft-stat">
                <span>Estimated area</span>
                <strong>
                  <span id="plotDraftArea">0.00</span> ha
                </strong>
              </div>

              <div class="fd-draft-stat">
                <span>Boundary points</span>
                <strong id="plotDraftPoints">0</strong>
              </div>
            </div>

            <div class="fd-help-text" style="color:#92400e;">
              Click a corner to select it. Click the map to reposition it.
              Press Enter to save.
            </div>
          </div>

          {{-- Plot name --}}
          <div class="fd-field parcel-draft-field operational-write-control" style="margin-top:12px;">
            <label
              class="fd-label"
              for="plotNameInput"
            >
              Parcel name
            </label>

            <input
              id="plotNameInput"
              class="map-input fd-input"
              type="text"
              maxlength="120"
              placeholder="Example: North Field"
              autocomplete="off"
            >

            <div class="fd-help-text">
              Use a clear name that staff can easily recognise.
            </div>
          </div>

          {{-- Advanced plot appearance --}}
          <details class="fd-advanced parcel-draft-field operational-write-control">
            <summary>
              Boundary colour and appearance
            </summary>

            <div class="fd-advanced-body">
              <div class="fd-field">
                <label
                  class="fd-label"
                  for="plotColorInput"
                >
                  Boundary colour
                </label>

                <div class="fd-colour-row">
                  <input
                    id="plotColorInput"
                    class="map-color fd-colour-input"
                    type="color"
                    value="#3b82f6"
                    title="Choose plot colour"
                  >

                  <input
                    id="plotColorHex"
                    class="map-color-hex fd-colour-hex"
                    type="text"
                    value="#3b82f6"
                    maxlength="16"
                    spellcheck="false"
                  >
                </div>

                <div
                  class="map-color-presets fd-colour-presets"
                  id="plotColorPresets"
                >
                  <button
                    type="button"
                    class="fd-colour-chip"
                    data-color="#3b82f6"
                    style="--colour:#3b82f6;"
                    title="Blue"
                  ></button>

                  <button
                    type="button"
                    class="fd-colour-chip"
                    data-color="#22c55e"
                    style="--colour:#22c55e;"
                    title="Green"
                  ></button>

                  <button
                    type="button"
                    class="fd-colour-chip"
                    data-color="#f97316"
                    style="--colour:#f97316;"
                    title="Orange"
                  ></button>

                  <button
                    type="button"
                    class="fd-colour-chip"
                    data-color="#e11d48"
                    style="--colour:#e11d48;"
                    title="Red"
                  ></button>

                  <button
                    type="button"
                    class="btn btn-soft btn-sm fd-random-btn"
                    id="plotColorRandomBtn"
                  >
                    Random colour
                  </button>
                </div>
              </div>
            </div>
          </details>

          {{-- Saved plot list --}}
          <div
            class="map-plot-list fd-plot-list"
            id="plotList"
            aria-label="Saved parcel list"
            aria-busy="false"
          >
            <div class="map-empty fd-empty">
              <div>
                <div class="fd-empty-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24">
                    <path d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3V6Z"></path>
                    <path d="M9 3v15"></path>
                    <path d="M15 6v15"></path>
                  </svg>
                </div>

                <strong>Choose a farmer to see their parcels</strong><br>
                Search by name or registry ID above, then choose <b>Open farmer</b>.
              </div>
            </div>
          </div>
          <details class="parcel-record-details parcel-land-report">
            <summary>Land &amp; crop statistics <span>Areas, crop coverage and parcel comparisons</span></summary>
            @include('farmers._parcel_statistics')
          </details>
        </div>
      </section>

      {{-- Owner and farm details --}}
      <details class="fd-card parcel-record-details">
        <summary>Registry &amp; farm details</summary>
        <div class="fd-card-body">
          <div class="fd-section-head">
            <div class="fd-section-title-wrap">
              <div class="fd-section-icon">
                <svg viewBox="0 0 24 24">
                  <circle cx="12" cy="8" r="4"></circle>
                  <path d="M4 21a8 8 0 0 1 16 0"></path>
                </svg>
              </div>

              <div>
                <h4 class="fd-section-title">Owner and Farm Information</h4>
                <p class="fd-section-subtitle">
                  Information declared in the farmer registry
                </p>
              </div>
            </div>
          </div>

          <div class="fd-info-grid">
            <div class="fd-info-item is-wide">
              <div class="fd-info-label">Owner</div>
              <div class="fd-info-value" id="selOwnerName">—</div>
            </div>

            <div class="fd-info-item">
              <div class="fd-info-label">FFRS</div>
              <div class="fd-info-value" id="selOwnerFfrs">—</div>
            </div>

            <div class="fd-info-item">
              <div class="fd-info-label">Declared farm area</div>
              <div class="fd-info-value" id="selOwnerFarmArea">—</div>
            </div>

            <div class="fd-info-item">
              <div class="fd-info-label">Barangay</div>
              <div class="fd-info-value" id="selOwnerBarangay">—</div>
            </div>

            <div class="fd-info-item">
              <div class="fd-info-label">Municipality</div>
              <div class="fd-info-value" id="selOwnerMunicipality">—</div>
            </div>

            <div class="fd-info-item is-wide">
              <div class="fd-info-label">Province</div>
              <div class="fd-info-value" id="selOwnerProvince">—</div>
            </div>
          </div>
        </div>
      </details>

      {{-- Distribution metrics --}}
      <details class="fd-card parcel-record-details">
        <summary>Rice seed assistance</summary>
        <div class="fd-card-body">
          <div class="fd-section-head">
            <div class="fd-section-title-wrap">
              <div class="fd-section-icon blue">
                <svg viewBox="0 0 24 24">
                  <path d="M4 19V9"></path>
                  <path d="M10 19V5"></path>
                  <path d="M16 19v-7"></path>
                  <path d="M22 19H2"></path>
                </svg>
              </div>

              <div>
                <h4 class="fd-section-title">Distribution Summary</h4>
                <p class="fd-section-subtitle">
                  Rice seed records linked to this farmer
                </p>
              </div>
            </div>
          </div>

          <div class="fd-metrics">
            <article class="fd-metric green">
              <div class="fd-metric-label">Distribution Records</div>
              <div class="fd-metric-value" id="selRecords">0</div>
            </article>

            <article class="fd-metric blue">
              <div class="fd-metric-label">Total Seed Received</div>
              <div class="fd-metric-value">
                <span id="selKgs">0.00</span>
                <span style="font-size:12px;">kg</span>
              </div>
            </article>
          </div>
        </div>
      </details>


    </div>
  </div>
</aside>


  </div>
</div>

@include('farm_plots._satellite_dialog')
@include('farm_plots._crop_modal')
@include('farmers.partials.map-insights')

<script>
  window.__municipalityGeofenceData = @json($mapMunicipalityBoundaries->values());
  window.__municipalitySnapshotDataUrl = @json(
    $mapWorkspaceMunicipality
      ? route('municipality-boundaries.data', ['municipality_id' => $mapWorkspaceMunicipality->id])
      : null
  );
  window.__csrfToken = @json(csrf_token());
  window.__gmapsApiKey = window.__gmapsApiKey || @json($googleMapsApiKey);
  window.__gmapsMapId = window.__gmapsMapId || @json($googleMapsMapId);
  window.__farmersRecordsBaseUrl = window.__farmersRecordsBaseUrl || "/farmers";
  window.__allFarmPlotsUrl = @json(route('farm-plots.all', $workspaceParameters ?? array_filter([
    'municipality_id' => $mapWorkspaceMunicipality?->id,
  ])));
  window.__farmPlotStaticMapUrlTemplate = @json(route(
    'farm-plots.static-map',
    ['plot' => '__PLOT__']
  ));
  window.__farmerMapCardUrlTemplate = "{{ url('/farmers/__ID__/map-card') }}";
  window.__parcelSatelliteUrl = @json(route('farm-plots.satellite.show', ['plot' => '__ID__']));
  window.__farmerGeocodeUrl = "{{ route('geocode') }}";
  window.__canManageOperationalData = @json($canManageOperations ?? auth()->user()->canManageOperationalData());
  {{-- Letterhead images for the printable parcel sheet, previously inlined in the script. --}}
  window.__printLeftLogo = @json(asset('images/mao-logo.jpg'));
  window.__printRightLogo = @json(asset('images/ramos-logo.jpg'));
</script>
@include('farmers.partials.maps-styles')
<script src="{{ asset('js/municipality-snapshot-export.js') }}?v=1"></script>
<script src="{{ asset('js/geofence-style.js') }}?v={{ @filemtime(public_path('js/geofence-style.js')) ?: 1 }}"></script>
@include('farmers.partials.maps-scripts')

@push('styles')
<style>
  #farmersMapModule.is-readonly .operational-write-control{display:none!important}
  #farmersMapModule {
    --parcel-ink: #17211b;
    --parcel-muted: #66736b;
    --parcel-border: #dfe6e1;
    --parcel-green: #17643a;
    overflow: hidden;
    border: 1px solid var(--parcel-border);
    border-radius: 12px;
    background: #ffffff;
    box-shadow: 0 2px 8px rgba(20, 40, 27, .035);
  }

  #farmersMapModule .parcel-workspace-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 24px;
    padding: 18px 20px 16px;
    border-bottom: 1px solid var(--parcel-border);
    background: #ffffff;
  }

  #farmersMapModule .parcel-title-row {
    display: flex;
    align-items: center;
    gap: 8px;
    min-height: 22px;
  }

  #farmersMapModule .parcel-kicker {
    color: var(--parcel-green);
    font-size:12px;
    font-weight:700;
    letter-spacing: .06em;
    text-transform: none;
  }

  #farmersMapModule .parcel-mode-badge {
    padding: 4px 7px;
    border-radius: 5px;
    color: #8a5707;
    background: #faf1dc;
    font-size:12px;
    font-weight:700;
    letter-spacing: .03em;
    text-transform: none;
  }

  #farmersMapModule .parcel-workspace-header h2 {
    margin: 5px 0 4px;
    color: var(--parcel-ink);
    font-size: 20px;
    font-weight:700;
    letter-spacing: -.025em;
  }

  #farmersMapModule .parcel-workspace-header p {
    margin: 0;
    color: var(--parcel-muted);
    font-size: 12px;
    line-height: 1.45;
  }

  #farmersMapModule .parcel-scope-strip {
    display: flex;
    align-items: center;
    gap: 9px;
    padding: 9px 20px;
    border-bottom: 1px solid #dbe7de;
    color: #506159;
    background: #eff7f1;
  }

  #farmersMapModule .parcel-scope-dot {
    width: 8px;
    height: 8px;
    flex: 0 0 auto;
    border-radius: 50%;
    background: #35a35d;
    box-shadow: 0 0 0 4px rgba(53, 163, 93, .12);
  }

  #farmersMapModule .parcel-scope-strip div { min-width: 0; flex: 1; }
  #farmersMapModule .parcel-scope-strip strong,
  #farmersMapModule .parcel-scope-strip small { display: block; }
  #farmersMapModule .parcel-scope-strip strong { color: #1b4e2d; font-size:12px; font-weight:700; }
  #farmersMapModule .parcel-scope-strip small { margin-top: 2px; color: #708078; font-size:12px; }
  #farmersMapModule .parcel-scope-strip a { padding: 6px 8px; border: 1px solid #c8dacd; border-radius: 7px; color: #17643a; background: #fff; font-size:12px; font-weight:700; text-decoration: none; white-space: nowrap; }

  #farmersMapModule .parcel-load-status {
    width: min(310px, 100%);
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 7px 10px;
    align-items: center;
  }

  #farmersMapModule .parcel-load-copy {
    min-width: 0;
  }

  #farmersMapModule .parcel-load-copy strong,
  #farmersMapModule .parcel-load-copy span {
    display: block;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  #farmersMapModule .parcel-load-copy strong {
    color: var(--parcel-ink) !important;
    background: none !important;
    border: 0 !important;
    box-shadow: none !important;
    font-size:12px;
    font-weight:700;
  }

  #farmersMapModule .parcel-load-copy span {
    margin-top: 2px;
    color: var(--parcel-muted) !important;
    text-shadow: none !important;
    font-size:12px !important;
    font-weight: 650 !important;
  }

  #farmersMapModule .parcel-geocoded {
    grid-column: 2;
    grid-row: 1 / 3;
    padding: 6px 8px;
    border: 1px solid var(--parcel-border) !important;
    border-radius: 6px;
    color: #405047 !important;
    background: #f5f7f5 !important;
    box-shadow: none !important;
    font-size:12px;
    font-weight:700;
    white-space: nowrap;
  }

  #farmersMapModule .parcel-load-status .map-progress {
    width: 100%;
    height: 4px;
    overflow: hidden;
    border: 0;
    border-radius: 999px;
    background: #e8ede9;
  }

  #farmersMapModule .parcel-load-status .map-progress-bar {
    height: 100%;
    border-radius: inherit;
    background: var(--parcel-green);
    transition: width .2s ease;
  }

  #farmersMapModule .parcel-command-bar {
    display: grid;
    grid-template-columns: minmax(260px, 1.15fr) minmax(250px, auto) minmax(360px, 1.4fr);
    align-items: stretch;
    border-bottom: 1px solid var(--parcel-border);
    background: #f7f9f7;
  }

  #farmersMapModule .parcel-farmer-picker,
  #farmersMapModule .parcel-tool-group {
    min-width: 0;
    padding: 12px 14px;
    border-right: 1px solid var(--parcel-border);
  }

  #farmersMapModule .parcel-tool-group:last-child {
    border-right: 0;
  }

  #farmersMapModule .parcel-farmer-picker label,
  #farmersMapModule .parcel-tool-label {
    display: block;
    margin-bottom: 6px;
    color: #4f5e55;
    font-size:12px;
    font-weight:700;
    letter-spacing: .055em;
    text-transform: none;
  }

  #farmersMapModule .parcel-search-row,
  #farmersMapModule .parcel-tool-actions {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
  }

  #farmersMapModule .parcel-search-row {
    flex-wrap: nowrap;
  }

  #farmersMapModule .parcel-search-input {
    width: 100%;
    min-width: 0;
    height: 34px;
    padding: 7px 10px;
    border: 1px solid #cfd8d2;
    border-radius: 7px;
    outline: none;
    color: var(--parcel-ink);
    background: #ffffff;
    font-size:12px;
    font-weight: 650;
  }

  #farmersMapModule .parcel-search-input:focus {
    border-color: #669277;
    box-shadow: 0 0 0 3px rgba(23, 100, 58, .09);
  }

  #farmersMapModule .parcel-farmer-picker small {
    display: block;
    margin-top: 5px;
    color: var(--parcel-muted);
    font-size:12px;
    line-height: 1.35;
  }

  #farmersMapModule .parcel-command-bar .btn {
    min-height: 34px;
    padding: 7px 10px;
    border-radius: 7px;
    box-shadow: none;
    font-size:12px;
    font-weight:700;
  }

  #farmersMapModule .parcel-command-bar .btn-primary {
    border-color: var(--parcel-green) !important;
    background: var(--parcel-green) !important;
    color: #ffffff !important;
  }

  #farmersMapModule .parcel-command-bar .btn:disabled {
    cursor: not-allowed;
    opacity: .48;
    filter: grayscale(.15);
  }

  #farmersMapModule .parcel-requires-selection:disabled {
    cursor: not-allowed;
    pointer-events: none;
    opacity: .48;
    filter: grayscale(.15);
  }

  #farmersMapModule .map-toggle {
    min-height: 34px;
    padding: 6px 9px;
    border-color: #cfd8d2;
    border-radius: 7px;
    background: #ffffff;
    font-size:12px;
    font-weight:700;
  }

  #farmersMapModule .map-toggle input {
    accent-color: var(--parcel-green);
  }

  #farmersMapModule .farmers-map-main {
    grid-template-columns: minmax(0, 1fr) 405px;
    min-height: 640px;
  }

  #farmersMapModule .farmers-map-stage,
  #farmersMapModule .farmers-map {
    min-height: 640px;
    height: 640px;
  }

  #farmersMapModule .farmers-map-stage {
    border-right: 1px solid var(--parcel-border);
  }

  #farmersMapModule .farmer-details-panel {
    height: 640px;
    min-height: 0;
    padding: 0;
    overflow-y: auto;
    background: #f7f9f7;
  }

  #farmersMapModule .farmer-details-header {
    top: 0;
    z-index: 5;
    border-bottom-color: var(--parcel-border);
    background: rgba(255, 255, 255, .97);
    backdrop-filter: blur(8px);
  }

  #farmersMapModule .farmer-details-body {
    gap: 10px;
    padding: 10px;
  }

  #farmersMapModule .fd-card {
    border-color: var(--parcel-border);
    border-radius: 9px;
    box-shadow: none;
  }

  #farmersMapModule .fd-card-body,
  #farmersMapModule .fd-profile-card {
    padding: 13px;
  }

  #farmersMapModule:not(.has-farmer-selection) .fd-profile-card {
    background: #ffffff;
  }

  #farmersMapModule:not(.has-farmer-selection) .fd-avatar {
    color: #66736b;
    background: #edf1ee;
  }

  #farmersMapModule .parcel-requires-selection-link[aria-disabled="true"] {
    pointer-events: none;
    opacity: .48;
    filter: grayscale(.15);
  }

  #farmersMapModule .map-hint {
    top: 14px;
    left: 14px;
    width: 285px;
    max-width: calc(100% - 28px);
    padding: 11px 13px;
    border-radius: 8px;
    background: rgba(24, 34, 28, .92);
    box-shadow: 0 5px 18px rgba(14, 24, 17, .18);
  }

  #farmersMapModule .map-hint-title {
    font-size: 12px;
    font-weight:700;
  }

  #farmersMapModule .map-hint-text {
    font-size:12px;
    font-weight: 600;
  }

  #farmersMapModule .parcel-focus-reset {
    position: absolute;
    top: 14px;
    right: 14px;
    z-index: 42;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    min-height: 34px;
    padding: 7px 11px;
    border: 1px solid rgba(23, 100, 58, .22);
    border-radius: 8px;
    color: #14532d;
    background: rgba(255, 255, 255, .96);
    box-shadow: 0 6px 20px rgba(14, 40, 24, .15);
    backdrop-filter: blur(8px);
    cursor: pointer;
    font-size:12px;
    font-weight:700;
  }

  #farmersMapModule .parcel-focus-reset[hidden] {
    display: none !important;
  }

  #farmersMapModule.is-plot-mode .parcel-focus-reset {
    display: none !important;
  }

  #farmersMapModule .parcel-focus-reset:hover {
    border-color: rgba(23, 100, 58, .42);
    background: #f0fdf4;
  }

  #farmersMapModule .parcel-focus-reset svg {
    width: 15px;
    height: 15px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2.2;
    stroke-linecap: round;
    stroke-linejoin: round;
  }

  #farmersMapModule .parcel-hover-card {
    position: absolute;
    z-index: 44;
    width: min(250px, calc(100% - 28px));
    padding: 11px 12px;
    border: 1px solid rgba(22, 101, 52, .18);
    border-radius: 9px;
    color: #14251b;
    background: rgba(255, 255, 255, .97);
    box-shadow: 0 12px 30px rgba(12, 36, 21, .22);
    pointer-events: none;
    opacity: 0;
    transform: translateY(5px);
    transition: opacity .12s ease, transform .12s ease;
  }

  #farmersMapModule .parcel-hover-card.is-visible {
    opacity: 1;
    transform: translateY(0);
  }

  #farmersMapModule .parcel-hover-card-label {
    display: block;
    margin-bottom: 3px;
    color: #15803d;
    font-size:12px;
    font-weight:700;
    letter-spacing: .08em;
    text-transform: none;
  }

  #farmersMapModule .parcel-hover-card strong {
    display: block;
    overflow: hidden;
    color: #14251b;
    font-size: 12px;
    font-weight:700;
    line-height: 1.3;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  #farmersMapModule .parcel-hover-card-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 4px 8px;
    margin-top: 5px;
    color: #526259;
    font-size:12px;
    font-weight: 700;
    line-height: 1.35;
  }

  #farmersMapModule .parcel-hover-card-action {
    display: block;
    margin-top: 7px;
    padding-top: 7px;
    border-top: 1px solid #e3e9e5;
    color: #17643a;
    font-size:12px;
    font-weight:700;
  }

  #farmersMapModule .parcel-map-legend {
    position: absolute;
    right: 14px;
    bottom: 14px;
    z-index: 25;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 8px 10px;
    border: 1px solid rgba(23, 33, 27, .14);
    border-radius: 7px;
    color: #405047;
    background: rgba(255, 255, 255, .94);
    box-shadow: 0 4px 14px rgba(23, 33, 27, .09);
    backdrop-filter: blur(6px);
    font-size:12px;
    font-weight:700;
  }

  #farmersMapModule .parcel-map-legend span {
    display: inline-flex;
    align-items: center;
    gap: 5px;
  }

  #farmersMapModule .parcel-legend-line {
    width: 16px;
    height: 3px;
    border-radius: 999px;
    background: #22c55e;
  }

  #farmersMapModule .parcel-legend-geofence {
    height: 0;
    border-top: 3px dashed #15803d;
    background: transparent;
  }

  #farmersMapModule .parcel-legend-saved {
    background: #FFFFFF;
    box-shadow: 0 0 0 1px var(--ui-control-border);
  }

  #farmersMapModule .parcel-legend-draft {
    background: #2563eb;
  }

  #farmersMapModule .parcel-legend-selected {
    background: #ef4444;
    box-shadow: 0 0 3px 1px rgba(15, 23, 42, .5);
  }

  @media (max-width: 1250px) {
    #farmersMapModule .parcel-command-bar {
      grid-template-columns: 1fr 1fr;
    }

    #farmersMapModule .parcel-farmer-picker {
      grid-column: 1 / -1;
      border-bottom: 1px solid var(--parcel-border);
    }
  }

  @media (max-width: 1080px) {
    #farmersMapModule .farmers-map-main {
      grid-template-columns: 1fr;
    }

    #farmersMapModule .farmers-map-stage,
    #farmersMapModule .farmers-map {
      min-height: 500px;
      height: 500px;
    }

    #farmersMapModule .farmer-details-panel {
      height: auto;
      max-height: none;
    }
  }

  @media (max-width: 720px) {
    #farmersMapModule .parcel-workspace-header {
      flex-direction: column;
      padding: 15px;
    }

    #farmersMapModule .parcel-load-status {
      width: 100%;
    }

    #farmersMapModule .parcel-command-bar {
      grid-template-columns: 1fr;
    }

    #farmersMapModule .parcel-farmer-picker,
    #farmersMapModule .parcel-tool-group {
      grid-column: auto;
      border-right: 0;
      border-bottom: 1px solid var(--parcel-border);
    }

    #farmersMapModule .parcel-tool-actions .btn,
    #farmersMapModule .parcel-tool-actions .map-toggle {
      flex: 1 1 auto;
    }

    #farmersMapModule .farmers-map-stage,
    #farmersMapModule .farmers-map {
      min-height: 410px;
      height: 410px;
    }

    #farmersMapModule .parcel-map-legend {
      display: none;
    }
  }
  #farmersMapModule {border-radius:var(--ui-radius-panel,12px);box-shadow:none}
  #farmersMapModule .parcel-map-tools {display:block;align-self:start}
  #farmersMapModule .parcel-map-tools>summary {min-height:44px;padding:12px;cursor:pointer;border:1px solid var(--ui-control-border,#7a9182);border-radius:8px;font-size:14px}
  #farmersMapModule .parcel-map-tools>summary span {display:block;font-size:12px;font-weight:400}
  #farmersMapModule .parcel-map-tools .parcel-tool-actions {margin-top:12px}
  #farmersMapModule:not(.has-farmer-selection) .parcel-tool-group-primary {display:none}
  #farmersMapModule .parcel-search-input,#farmersMapModule .fd-input {min-height:44px;font-size:16px;border-color:var(--ui-control-border,#7a9182)}
  #farmersMapModule .parcel-command-bar .btn,#farmersMapModule .map-toggle {min-height:44px;font-size:14px}
  #farmersMapModule .parcel-farmer-picker label,#farmersMapModule .fd-label {font-size:14px;font-weight:500}
  #farmersMapModule .parcel-scope-dot,#farmersMapModule .fd-profile-label-dot {display:none}
  #farmersMapModule .parcel-workspace-header p {font-size:14px}
  #farmersMapModule .farmers-map-stage {border-radius:0}
  #farmersMapModule :is(button,input,a,summary):focus-visible {outline:3px solid var(--ui-focus,#236344);outline-offset:3px}
  #farmersMapModule #mapReloadBtn[hidden] {display:none}
  #farmersMapModule .parcel-workspace-shortcuts {display:flex;flex-wrap:wrap;gap:8px 20px;padding:12px 18px;border-bottom:1px solid var(--ui-border);background:var(--ui-surface-subtle)}
  #farmersMapModule .parcel-workspace-shortcuts a {display:inline-flex;align-items:center;min-height:32px;color:var(--ui-primary);font-size:13px;font-weight:600;text-underline-offset:3px}
  #farmersMapModule .parcel-record-fallback {margin-top:6px;color:var(--ui-primary);font-size:12px;text-underline-offset:3px}
  #farmersMapModule .parcel-list-heading {display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px}
  #farmersMapModule .parcel-list-count {font-size:12px;font-weight:600;color:var(--ui-text-muted)}
  #farmersMapModule .parcel-list-period {margin:10px 0 6px;padding:8px 10px;border-left:3px solid var(--ui-primary);background:var(--ui-surface-subtle);font-size:13px;font-weight:600;color:var(--ui-text)}
  #farmersMapModule .parcel-record-details > summary {min-height:44px;padding:12px 14px;cursor:pointer;color:var(--ui-text);font-size:14px;font-weight:600}
  #farmersMapModule .parcel-record-details > summary span {display:block;padding-top:4px;font-size:12px;font-weight:400;color:var(--ui-text-muted)}
  #farmersMapModule .parcel-land-report {margin-top:16px;border-top:1px solid var(--ui-border)}
  #farmersMapModule:not(.is-plot-mode) .parcel-draft-field {display:none}
  #farmersMapModule .map-plot-crop {display:block;margin-top:6px;font-size:12px;line-height:1.5;color:var(--ui-text)}
  #farmersMapModule .map-plot-selected {display:inline-block;width:fit-content;margin-top:5px;padding:3px 7px;border:1px solid var(--ui-primary);border-radius:4px;font-size:12px;color:var(--ui-primary);background:var(--ui-primary-soft)}
  #farmersMapModule .map-plot-selected[hidden] {display:none}
  #farmersMapModule .fd-plot-list .map-plot-card.is-selected {border-color:var(--ui-primary)}
  #farmersMapModule .map-plot-actions {gap:8px;padding:12px}
  #farmersMapModule .map-plot-actions .btn {min-height:44px;font-size:13px}
  #farmersMapModule .map-plot-action-group {display:grid;grid-template-columns:repeat(2,minmax(0,1fr));grid-column:1 / -1;gap:8px;min-width:0}
  #farmersMapModule .map-plot-action-group + .map-plot-action-group {padding-top:10px;border-top:1px solid var(--ui-border)}
  #farmersMapModule .map-plot-action-group > small {grid-column:1 / -1;font-size:12px;font-weight:600;color:var(--ui-text-muted)}
  #farmersMapModule .map-plot-state {padding:18px 12px;line-height:1.6;color:var(--ui-text-muted)}
  #farmersMapModule .map-plot-state strong {display:block;color:var(--ui-text);font-size:14px}
  #farmersMapModule .map-plot-state button {margin-top:10px}
  #farmersMapModule .map-plot-sub {white-space:normal;line-height:1.5}
  @media(max-width:1080px) {
    #farmersMapModule .farmers-map-stage, #farmersMapModule #farmersMap {height:480px !important;min-height:480px !important}
    #farmersMapModule .farmer-details-header {position:static}
  }
  @media(max-width:720px) {
    #farmersMapModule .farmers-map-stage, #farmersMapModule #farmersMap {height:360px !important;min-height:360px !important}
    #farmersMapModule .parcel-workspace-shortcuts {gap:4px 16px;padding:10px 14px}
    #farmersMapModule .parcel-workspace-shortcuts a {min-height:44px}
    #farmersMapModule .farmer-details-header {align-items:flex-start}
    #farmersMapModule .farmer-close-btn {height:auto;min-height:44px;white-space:normal}
    /* Phone: keep every control reachable without horizontal page scroll. */
    #farmersMapModule .parcel-map-legend {left:8px;right:8px;bottom:8px;flex-wrap:wrap;gap:4px 10px;font-size:11px}
    #farmersMapModule .parcel-search-row {flex-wrap:wrap}
    #farmersMapModule .parcel-search-row .parcel-search-input {flex:1 1 100%;min-width:0;font-size:16px}
    #farmersMapModule .parcel-search-row .btn, #farmersMapModule .parcel-tool-actions .btn,
    #farmersMapModule .parcel-tool-actions .map-toggle {min-height:44px}
    #farmersMapModule .parcel-search-row .btn {flex:1 1 100%}
    #farmersMapModule .map-hint {display:none}
    #farmersMapModule .parcel-scope-strip {flex-wrap:wrap}
    #farmersMapModule .parcel-scope-strip > div {min-width:0;overflow-wrap:anywhere}
  }

  /* Expanded map: the workspace fills the screen; the scope bar stays on top with the exit control. */
  #farmersMapModule .parcel-expand-toggle {
    display: inline-flex; align-items: center; gap: 6px; min-height: 32px; padding: 6px 10px;
    border: 1px solid #1b6b3f; border-radius: 7px; color: #fff; background: #1f6f43;
    font: inherit; font-size: 12px; font-weight: 700; white-space: nowrap; cursor: pointer;
  }
  #farmersMapModule .parcel-expand-toggle svg { width: 15px; height: 15px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
  #farmersMapModule .parcel-expand-toggle:hover { background: #18583a; }
  #farmersMapModule .parcel-expand-toggle:focus-visible { outline: 3px solid #f2c94c; outline-offset: 2px; }
  #farmersMapModule.is-map-expanded {
    position: fixed; inset: 0; z-index: 1300; margin: 0; max-width: none; border-radius: 0;
    overflow: auto; overscroll-behavior: contain; background: #fff;
  }
  #farmersMapModule.is-map-expanded .parcel-workspace-header,
  #farmersMapModule.is-map-expanded .parcel-workspace-shortcuts { display: none; }
  #farmersMapModule.is-map-expanded .parcel-scope-strip { position: sticky; top: 0; z-index: 30; min-height: 52px; }
  #farmersMapModule.is-map-expanded .farmers-map-main { scroll-margin-top: 52px; min-height: calc(100vh - 52px); min-height: calc(100dvh - 52px); }
  /* The fixed 720/600 px heights above are !important, so the expanded size must be too. */
  #farmersMapModule.is-map-expanded .farmers-map-stage,
  #farmersMapModule.is-map-expanded .farmers-map,
  #farmersMapModule.is-map-expanded #farmersMap { height: calc(100dvh - 52px) !important; min-height: 360px !important; }
  #farmersMapModule.is-map-expanded .farmer-details-panel { height: calc(100dvh - 52px); max-height: none; overflow: auto; }
  body.has-expanded-map { overflow: hidden; }
  @media (max-width: 1200px) {
    /* The panel follows the map; the map still fills the first screen. */
    #farmersMapModule.is-map-expanded .farmers-map-stage,
    #farmersMapModule.is-map-expanded .farmers-map,
    #farmersMapModule.is-map-expanded #farmersMap { height: calc(100dvh - 96px) !important; }
    #farmersMapModule.is-map-expanded .farmer-details-panel { height: auto; }
  }
  @media (max-width: 700px) {
    /* One compact bar on phones so the map starts near the top. */
    #farmersMapModule.is-map-expanded .parcel-scope-strip { flex-wrap: nowrap; padding: 6px 10px; }
    #farmersMapModule.is-map-expanded .parcel-scope-strip small,
    #farmersMapModule.is-map-expanded .parcel-scope-dot { display: none; }
    #farmersMapModule.is-map-expanded .parcel-scope-strip strong { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    #farmersMapModule.is-map-expanded .parcel-scope-strip a { display: none; }
    #farmersMapModule.is-map-expanded .farmers-map-stage,
    #farmersMapModule.is-map-expanded .farmers-map,
    #farmersMapModule.is-map-expanded #farmersMap { height: calc(100dvh - 60px) !important; }
  }
  @media (prefers-reduced-motion: no-preference) {
    #farmersMapModule .parcel-expand-toggle { transition: background-color .15s ease; }
  }
</style>
@endpush

{{-- The farmer finder runs from public/js/farmer-finder.js. Server values reach it
     through these globals so that file holds no template syntax. --}}
<script>
  window.__farmerLookupUrl = @json(route('farmers.lookup', $workspaceParameters ?? []));
  window.__mapFarmerCount = @json((int) $mapFarmerCount);
  window.__mapWorkspaceLabel = @json($mapWorkspaceShortName);
</script>
@php($farmerFinderScriptVersion = @filemtime(public_path('js/farmer-finder.js')) ?: 1)
<script src="{{ asset('js/farmer-finder.js') }}?v={{ $farmerFinderScriptVersion }}" defer></script>
@push('scripts')
@php($parcelSatelliteModalScriptVersion = @filemtime(public_path('js/parcel-satellite-modal.js')) ?: 1)
<script src="{{ asset('js/parcel-satellite-modal.js') }}?v={{ $parcelSatelliteModalScriptVersion }}"></script>
@endpush
