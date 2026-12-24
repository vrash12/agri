{{-- Mapped soil reference for the already-authorized parcel. Renders nothing until installed or when the province has no active map. --}}
@inject('soilReferences', 'App\Modules\Land\Application\SoilReferenceLookup')
@php($soilReference = auth()->user() ? $soilReferences->forPlot(auth()->user(), $plot, $assessment ?? null) : null)
@if($soilReference !== null)
<style>
  .soil-ref-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:14px;padding:20px}
  .soil-ref-card{border:1px solid var(--ag-line,#dfe7e1);border-radius:9px;padding:16px;min-width:0}
  .soil-ref-card h3{margin:0 0 6px;font-size:17px;overflow-wrap:anywhere}.soil-ref-card h4{margin:14px 0 6px;font-size:13px}
  .soil-ref-values{display:grid;gap:10px;margin:12px 0 0}.soil-ref-values div{min-width:0}
  .soil-ref-values dt{font-size:12px;color:var(--ui-text-muted,#5d6d64);font-weight:600}
  .soil-ref-values dd{margin:3px 0 0;font-size:15px;font-weight:650;overflow-wrap:anywhere}
  .soil-ref-values .ag-status{margin-top:6px;font-size:11px}.soil-ref-card details{margin-top:12px}
  .soil-ref-card summary{cursor:pointer;min-height:44px;display:flex;align-items:center;font-size:13px;font-weight:600}
  .soil-ref-attributes{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.4fr);gap:4px 10px;font-size:12px;margin:0}
  .soil-ref-attributes dt{color:var(--ui-text-muted,#5d6d64);overflow-wrap:anywhere}.soil-ref-attributes dd{margin:0;overflow-wrap:anywhere}
  @media(max-width:600px){.soil-ref-grid{padding:16px;grid-template-columns:1fr}}
</style>
<section class="module-panel soil-ref" id="soilReference" aria-labelledby="soilReferenceTitle">
  <div class="module-panel-head"><div><h2 id="soilReferenceTitle">Mapped soil reference — not a field measurement</h2><p>What uploaded soil and land-suitability maps of this province show at this parcel’s location.</p></div></div>
  @if($soilReference['status'] === 'matched')
    <div class="soil-ref-grid">
      @foreach($soilReference['matches'] as $match)
        <article class="soil-ref-card">
          <h3>{{ $match['layer']['name'] }}</h3>
          <p class="ag-meta">{{ $match['layer']['kind'] }} · {{ $match['layer']['source_agency'] }} · {{ $match['layer']['source_title'] }}@if($match['layer']['source_date']) · {{ $match['layer']['source_date'] }}@endif</p>
          @if($match['layer']['license_note'])<p class="ag-meta">{{ $match['layer']['license_note'] }}</p>@endif
          @if(count($match['soil']) || count($match['suitability']))
            @if(count($match['soil']))
              <dl class="soil-ref-values">
                @foreach($match['soil'] as $row)
                  <div><dt>{{ $row['label'] }} (map)</dt><dd>{{ $row['value'] }}
                    @if($row['comparison'])<br><span class="ag-status" data-status="{{ $row['comparison']['status'] === 'matches' ? 'matches' : 'review' }}">{{ $row['comparison']['label'] }}</span>
                      <span class="ag-meta">Field reading: {{ $row['comparison']['field_value'] }}@if($row['comparison']['field_date']) · {{ $row['comparison']['field_date'] }}@endif</span>@endif
                  </dd></div>
                @endforeach
              </dl>
            @endif
            @if(count($match['suitability']))
              <h4>Suitability class as written in the source</h4>
              <dl class="soil-ref-values">
                @foreach($match['suitability'] as $row)<div><dt>{{ $row['label'] }}</dt><dd>{{ $row['value'] }}</dd></div>@endforeach
              </dl>
            @endif
          @else
            <p class="ag-note">This map’s attributes are not linked to soil fields yet. A System Owner or Super Administrator can set them on the map’s page.</p>
          @endif
          @if(count($match['attributes']))
            <details><summary>All map attributes at this location</summary>
              <dl class="soil-ref-attributes">@foreach($match['attributes'] as $key => $attribute)<dt>{{ $key }}</dt><dd>{{ $attribute }}</dd>@endforeach</dl>
            </details>
          @endif
        </article>
      @endforeach
    </div>
    <p class="ag-section-note">Soil and suitability maps are drawn at survey scale (often 1:50,000 or coarser), so one map area can include different soils, and a parcel is checked at a single point inside it. Field readings and laboratory tests take precedence. Values are shown as written in the source; this is not an official certification of the parcel unless the source says so. pH is compared within {{ \App\Modules\Land\Application\SoilReferenceLookup::PH_TOLERANCE }} units; texture and drainage only when the map class is clearly recognizable.</p>
  @elseif($soilReference['status'] === 'no_boundary')
    <div class="ag-body"><p>A saved parcel boundary is needed to look up soil maps.</p></div>
  @elseif($soilReference['status'] === 'unavailable')
    <div class="ag-body"><p>The soil map reference could not be read right now. Field readings above are unaffected.</p></div>
  @else
    <div class="ag-body"><p>No soil map covers this parcel yet.</p></div>
  @endif
</section>
@endif
