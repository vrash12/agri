{{-- Irrigation access for an already-authorized parcel (December 10, 2026).
     Renders nothing until the water_sources migration is applied. Facilities in
     municipalities the viewer cannot access are only counted, never described. --}}
@inject('waterAccess', 'App\Modules\Agriculture\Application\WaterAccessLookup')
@php($irrigationAccess = auth()->user() ? $waterAccess->forPlot(auth()->user(), $plot) : null)
@if($irrigationAccess !== null)
  <section class="module-panel irrigation-access" aria-labelledby="irrigationAccessTitle">
    <style>
      .irrigation-access-list{display:grid;gap:8px;margin:8px 0 0;padding:0;list-style:none}
      .irrigation-access-item{padding:10px 12px;border:1px solid #d9e6f0;border-radius:10px;background:#f6fafd}
      .irrigation-access-item strong{overflow-wrap:anywhere}
      .irrigation-access-meta{display:flex;flex-wrap:wrap;gap:6px;margin-top:4px;color:#4f6157;font-size:13px}
      .irrigation-access-status{display:inline-flex;padding:2px 8px;border-radius:999px;font-size:12px;font-weight:700;color:#17643a;background:#e7f3eb}
      .irrigation-access-status[data-serving="false"]{color:#8a3b37;background:#fdeceb}
      .irrigation-access-status[data-status="needs_repair"]{color:#835912;background:#fff4df}
      .irrigation-access-warning{margin:6px 0 0;color:#835912;font-size:13px}
    </style>
    <div class="module-panel-head">
      <div><h2 id="irrigationAccessTitle">Irrigation access</h2><p>Recorded irrigation service areas that cover this parcel.</p></div>
      @if(Route::has('water-sources.index'))<a class="module-button module-button-small" href="{{ route('water-sources.index') }}">Water sources</a>@endif
    </div>
    <div class="ag-body">
      @if($irrigationAccess['point'] === null)
        <p>This parcel has no usable saved boundary, so irrigation coverage cannot be checked yet.</p>
      @elseif(count($irrigationAccess['covering']) > 0 || $irrigationAccess['neighbouring'] > 0)
        @if(count($irrigationAccess['covering']) > 0)
          <p><strong>Within the service area of:</strong></p>
          <ul class="irrigation-access-list">
            @foreach($irrigationAccess['covering'] as $waterSource)
              <li class="irrigation-access-item">
                <strong>{{ $waterSource['name'] }}</strong>
                <div class="irrigation-access-meta">
                  <span>{{ $waterSource['type_label'] }}</span>
                  <span class="irrigation-access-status" data-status="{{ $waterSource['status'] }}" data-serving="{{ $waterSource['serving'] ? 'true' : 'false' }}">{{ $waterSource['status_label'] }}</span>
                  @if(filled($waterSource['barangay']))<span>Brgy. {{ $waterSource['barangay'] }}</span>@endif
                  @if(filled($waterSource['municipality']))<span>{{ $waterSource['municipality'] }}</span>@endif
                  @if($waterSource['service_area_ha'] !== null)<span>{{ number_format((float) $waterSource['service_area_ha'], 2) }} ha service area</span>@endif
                </div>
                @if(! $waterSource['serving'])
                  <p class="irrigation-access-warning">Recorded as {{ mb_strtolower($waterSource['status_label']) }}: this facility may not deliver water to the parcel now.</p>
                @elseif($waterSource['status'] === 'needs_repair')
                  <p class="irrigation-access-warning">Recorded as needing repair: water delivery may be limited.</p>
                @endif
              </li>
            @endforeach
          </ul>
        @endif
        @if($irrigationAccess['neighbouring'] > 0)
          <p>{{ count($irrigationAccess['covering']) > 0 ? 'Also served' : 'Served' }} by {{ $irrigationAccess['neighbouring'] === 1 ? 'a recorded facility' : $irrigationAccess['neighbouring'].' recorded facilities' }} in a neighbouring LGU. Details are kept by that LGU's agriculture office.</p>
        @endif
      @else
        <p><strong>No recorded irrigation service area covers this parcel.</strong></p>
        <p class="ag-note">Water source records may be incomplete, so this does not confirm that the parcel lacks irrigation. Verify water availability during the field check.</p>
        @if($irrigationAccess['can_create'] && Route::has('water-sources.create'))
          <p><a href="{{ route('water-sources.create', ['municipality_id' => $plot->farmer?->municipality_id]) }}">Record a water source and its service area</a></p>
        @endif
      @endif
      <p class="ag-note">Coverage is checked at one point inside the parcel. A parcel that crosses the edge of a service area may be only partly served.</p>
    </div>
  </section>
@endif
