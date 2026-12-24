{{-- "Ask the map" and the field-visit priority layer. Behaviour lives in
     public/js/parcel-map-assistant.js; this partial holds no server data. --}}
<section class="parcel-tool-group map-ask-panel" id="mapAskPanel" aria-labelledby="mapAskTitle">
  <div class="map-ask-head">
    <h3 class="parcel-tool-label" id="mapAskTitle">Ask the map</h3>
    <small>Find parcels using saved LGU records. These local checks do not use AI or change records.</small>
  </div>
  <p class="map-ask-context" id="mapAskContext">Scope follows the map’s LGU filters. The applied crop period appears when the map loads.</p>
  <div class="map-ask-examples" role="group" aria-label="Start a map question">
    <button type="button" class="btn btn-soft btn-sm" data-map-ask-example="rice parcels">Find a crop</button>
    <button type="button" class="btn btn-soft btn-sm" data-map-ask-example="parcels with no harvest">Check harvest records</button>
    <button type="button" class="btn btn-soft btn-sm" data-map-ask-example="parcels without a boundary">Find missing boundaries</button>
    <button type="button" class="btn btn-soft btn-sm" data-map-ask-example="parcels needing a field visit">Plan field visits</button>
  </div>
  <form class="map-ask-form" id="mapAskForm" novalidate>
    <label class="map-ask-sr" for="mapAskInput">Question about parcels or farmers</label>
    <input class="parcel-search-input" id="mapAskInput" name="question" type="text" maxlength="200" autocomplete="off"
      placeholder="e.g. corn parcels with no harvest this wet season" aria-describedby="mapAskHelp mapAskContext mapAskDraftStatus">
    <button type="submit" class="btn btn-primary btn-sm" id="mapAskSubmit">Ask</button>
    <button type="button" class="btn btn-soft btn-sm" id="mapAskStop" hidden>Stop checking</button>
  </form>
  <small id="mapAskHelp">Choose an example, edit the question, then select Ask. A named location matches the farmer’s recorded farm location; it is not a geographic boundary search.</small>
  <small id="mapAskDraftStatus" role="status" aria-live="polite"></small>
  <div class="map-ask-answer" id="mapAskAnswer" role="status" aria-live="polite" hidden></div>
  <button type="button" class="btn btn-soft btn-sm" id="mapAskRetry" hidden>Retry question</button>

  <div class="map-highlight-controls">
    <label class="map-toggle" title="Outline parcels that most need a visit, from saved records only">
      <input type="checkbox" id="mapPriorityToggle" disabled><span>Field-visit priority</span>
    </label>
    <label class="map-toggle" title="Outline saved parcels whose boundaries overlap another parcel in the same municipality">
      <input type="checkbox" id="mapOverlapToggle" disabled><span>Overlapping parcels</span>
    </label>
    <label class="map-toggle"><input type="checkbox" id="mapHighlightOnly" disabled><span>Show only highlighted</span></label>
    <button type="button" class="btn btn-soft btn-sm" id="mapHighlightClear" hidden>Clear highlight</button>
    <button type="button" class="btn btn-soft btn-sm" id="mapHighlightRetry" hidden>Retry highlight</button>
  </div>
  <details class="map-diff-panel" id="mapSeasonDiffPanel">
    <summary>Compare two crop seasons <span>Highlight crop changes across saved periods</span></summary>
    <div class="map-diff-body">
      <div class="map-diff-fields">
        <label for="mapDiffFromYear">Earlier year
          <input id="mapDiffFromYear" type="number" min="1990" max="{{ \App\Support\LocalTime::now()->year + 1 }}" value="{{ max(1990, \App\Support\LocalTime::now()->year - 1) }}">
        </label>
        <label for="mapDiffFromSeason">Earlier season
          <select id="mapDiffFromSeason"><option value="dry">Dry season</option><option value="wet">Wet season</option></select>
        </label>
        <label for="mapDiffToYear">Target year
          <input id="mapDiffToYear" type="number" min="1990" max="{{ \App\Support\LocalTime::now()->year + 1 }}" value="{{ \App\Support\LocalTime::now()->year }}">
        </label>
        <label for="mapDiffToSeason">Target season
          <select id="mapDiffToSeason"><option value="dry">Dry season</option><option value="wet">Wet season</option></select>
        </label>
        <button type="button" class="btn btn-primary btn-sm" id="mapDiffApply" disabled>Compare seasons</button>
      </div>
      <div class="map-diff-options">
        <label class="map-toggle"><input type="checkbox" id="mapDiffIncludeUnchanged" disabled><span>Also outline unchanged crops</span></label>
        <small>Compares saved seasonal classifications only. Missing records do not confirm fallow land.</small>
      </div>
    </div>
  </details>
  <p class="map-highlight-status" id="mapHighlightStatus" role="status" aria-live="polite">Highlights become available when the parcel map loads.</p>
  <div class="map-highlight-legend" id="mapHighlightLegend" aria-label="Highlight legend" hidden></div>
</section>
<style>
  #farmersMapModule .map-ask-sr { position:absolute; width:1px; height:1px; overflow:hidden; clip:rect(0 0 0 0); white-space:nowrap; }
  #farmersMapModule .map-ask-panel { grid-column:1 / -1; border-right:0; border-top:1px solid var(--parcel-border); display:flex; flex-direction:column; gap:8px; min-width:0; }
  #farmersMapModule .map-ask-head { display:flex; flex-wrap:wrap; align-items:baseline; gap:4px 12px; }
  #farmersMapModule .map-ask-head h3 { margin:0; }
  #farmersMapModule .map-ask-head small, #farmersMapModule #mapAskHelp { color:var(--parcel-muted); font-size:12px; line-height:1.45; }
  #farmersMapModule .map-ask-form { display:flex; gap:8px; min-width:0; }
  #farmersMapModule .map-ask-form input { flex:1 1 auto; min-width:0; min-height:44px; font-size:16px; }
  #farmersMapModule .map-ask-form button { min-height:44px; min-width:72px; }
  #farmersMapModule .map-ask-form [hidden], #farmersMapModule #mapAskRetry[hidden] { display:none; }
  #farmersMapModule .map-ask-context { margin:0; padding:8px 10px; border-left:3px solid var(--ui-accent, #FACC15); background:var(--ui-accent-soft, #FFF8D6); color:var(--ui-text, #20362C); font-size:12px; line-height:1.5; }
  #farmersMapModule #mapAskDraftStatus { color:var(--parcel-muted); font-size:12px; }
  #farmersMapModule #mapAskDraftStatus:empty { display:none; }
  #farmersMapModule .map-ask-answer { display:flex; flex-direction:column; gap:6px; padding:10px 12px; border:1px solid var(--parcel-border); border-left:4px solid var(--parcel-green); border-radius:8px; background:#f6fbf7; font-size:13px; line-height:1.5; overflow-wrap:anywhere; }
  #farmersMapModule .map-ask-answer[hidden] { display:none; }
  #farmersMapModule .map-ask-answer.is-clarify { border-left-color:#d4a017; background:#fffbeb; }
  #farmersMapModule .map-ask-answer.is-error { border-left-color:#b42318; background:#fef3f2; }
  #farmersMapModule .map-ask-answer small { color:var(--parcel-muted); }
  #farmersMapModule .map-ask-examples { display:flex; flex-wrap:wrap; gap:6px; align-items:center; }
  #farmersMapModule .map-ask-examples .btn { min-height:44px; white-space:normal; text-align:left; }
  #farmersMapModule .map-ask-panel button:focus-visible, #farmersMapModule .map-diff-panel summary:focus-visible, #farmersMapModule .map-diff-fields :focus-visible { outline:3px solid var(--ui-focus, #236344); outline-offset:3px; }
  #farmersMapModule .map-ask-link { font-weight:600; color:var(--parcel-green); }
  #farmersMapModule .map-highlight-controls { display:flex; flex-wrap:wrap; gap:8px; align-items:center; }
  #farmersMapModule .map-highlight-controls [hidden] { display:none; }
  #farmersMapModule .map-diff-panel { border:1px solid var(--parcel-border); border-radius:8px; background:#fafcfa; }
  #farmersMapModule .map-diff-panel > summary { display:flex; flex-wrap:wrap; align-items:baseline; gap:4px 10px; min-height:44px; padding:10px 12px; cursor:pointer; font-size:13px; font-weight:700; color:var(--ui-text, #20362C); }
  #farmersMapModule .map-diff-panel > summary span { font-size:12px; font-weight:400; color:var(--parcel-muted); }
  #farmersMapModule .map-diff-body { padding:0 12px 12px; display:flex; flex-direction:column; gap:10px; border-top:1px solid var(--parcel-border); }
  #farmersMapModule .map-diff-fields { display:flex; flex-wrap:wrap; gap:10px; align-items:end; padding-top:10px; }
  #farmersMapModule .map-diff-fields label { display:flex; flex-direction:column; gap:4px; flex:1 1 120px; min-width:0; font-size:12px; font-weight:600; color:var(--ui-text, #20362C); }
  #farmersMapModule .map-diff-fields input, #farmersMapModule .map-diff-fields select { box-sizing:border-box; width:100%; min-height:44px; padding:8px; font:inherit; font-size:15px; border:1px solid var(--ui-control-border, #cbd5e1); border-radius:8px; background:var(--ui-surface, #fff); color:var(--ui-text, #20362C); }
  #farmersMapModule .map-diff-fields .btn { min-height:44px; flex:0 0 auto; }
  #farmersMapModule .map-diff-options { display:flex; flex-wrap:wrap; gap:8px 14px; align-items:center; }
  #farmersMapModule .map-diff-options small { color:var(--parcel-muted); font-size:12px; }
  #farmersMapModule .map-highlight-status { margin:0; font-size:13px; color:var(--parcel-muted); }
  #farmersMapModule .map-highlight-status.is-error { color:#b42318; }
  #farmersMapModule .map-highlight-legend { display:flex; flex-wrap:wrap; gap:6px 14px; align-items:center; font-size:13px; }
  #farmersMapModule .map-highlight-legend[hidden] { display:none; }
  #farmersMapModule .map-highlight-legend > span:not(.parcel-flag-chip) { display:inline-flex; gap:6px; align-items:center; }
  #farmersMapModule .map-highlight-legend i { width:16px; height:12px; border:3px solid; border-radius:3px; background:#fff; }
  #farmersMapModule .map-highlight-legend small { flex-basis:100%; color:var(--parcel-muted); }
  #farmersMapModule .parcel-flag-chips { display:flex; flex-wrap:wrap; gap:4px; margin-top:4px; }
  #farmersMapModule .parcel-flag-chip { display:inline-flex; align-items:center; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:700; line-height:1.5; background:#fff7ed; color:#9a3412; border:1px solid #fed7aa; }
  #farmersMapModule .parcel-flag-chip.is-satellite-decline { background:#eff6ff; color:#1e40af; border-color:#bfdbfe; }
  #farmersMapModule .parcel-flag-chip.is-no-harvest { background:#fefce8; color:#854d0e; border-color:#fde68a; }
  #farmersMapModule .parcel-flag-chip.is-question { background:#fefce8; color:#713f12; border-color:#facc15; }
  #farmersMapModule .parcel-flag-chip.is-overlap-other { background:#fdf2f8; color:#9d174d; border-color:#fbcfe8; }
  #farmersMapModule .parcel-flag-chip.is-overlap-same { background:#f5f3ff; color:#5b21b6; border-color:#ddd6fe; }
  #farmersMapModule .parcel-flag-chip.is-diff-switched { background:#f0f9ff; color:#075985; border-color:#bae6fd; }
  #farmersMapModule .parcel-flag-chip.is-diff-newly-recorded { background:#f0fdf4; color:#166534; border-color:#bbf7d0; }
  #farmersMapModule .parcel-flag-chip.is-diff-no-longer-recorded { background:#fffbeb; color:#92400e; border-color:#fde68a; }
  #farmersMapModule .parcel-flag-chip.is-diff-unchanged { background:#f8fafc; color:#475569; border-color:#cbd5e1; }
  #farmersMapModule .map-plot-flags[hidden] { display:none; }
  @media (max-width:520px) {
    #farmersMapModule .map-ask-form { flex-direction:column; }
    #farmersMapModule .map-ask-form button { width:100%; }
    #farmersMapModule .map-highlight-controls > * { flex:1 1 100%; }
    #farmersMapModule .map-diff-fields .btn { width:100%; }
  }
</style>
