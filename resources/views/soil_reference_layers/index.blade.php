@extends('layouts.app')

@section('title', 'Soil & suitability maps')

@push('styles')
  @include('partials.operations-ui-styles')
@endpush

@section('content')
<div class="module-page">
  <header class="module-header">
    <div>
      <div class="module-eyebrow">Administration</div>
      <h1>Soil &amp; suitability maps</h1>
      <p>Soil and land-suitability maps (for example from BSWM) for each province. Active maps appear in every parcel’s crop guidance in that province, labelled as a map reference next to staff field readings. Up to {{ $maxActive }} maps can be active per province.</p>
    </div>
    @if($canUpload)
      <div class="module-actions">
        <a class="module-button module-button-primary" href="{{ route('soil-reference-layers.create') }}">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"></path></svg>
          Upload a map
        </a>
      </div>
    @endif
  </header>

  @if(session('success'))<div class="module-alert" role="status">{{ session('success') }}</div>@endif

  <section class="module-panel" aria-labelledby="soilLayersTitle">
    <div class="module-panel-head">
      <div>
        <h2 id="soilLayersTitle">Uploaded maps</h2>
        <p>{{ number_format($layers->total()) }} {{ \Illuminate\Support\Str::plural('map', $layers->total()) }} you manage.</p>
      </div>
    </div>
    @if($layers->isEmpty())
      <div class="module-empty">
        <strong>No soil maps yet</strong>
        <span>Upload a GeoJSON, KML or KMZ soil or land-suitability map to show it in parcel crop guidance.</span>
      </div>
    @else
      <div class="module-table-scroll">
        <table class="module-table module-table-cards" role="table" aria-labelledby="soilLayersTitle">
          <thead role="rowgroup">
            <tr role="row">
              <th scope="col" role="columnheader">Map</th>
              <th scope="col" role="columnheader">Province</th>
              <th scope="col" role="columnheader">Status</th>
              <th scope="col" role="columnheader">Map areas</th>
              <th scope="col" role="columnheader">Source</th>
              <th scope="col" role="columnheader">Uploaded</th>
            </tr>
          </thead>
          <tbody role="rowgroup">
            @foreach($layers as $layer)
              <tr role="row">
                <td role="cell"><a href="{{ route('soil-reference-layers.show', $layer->id) }}"><strong>{{ $layer->name }}</strong></a><br><small class="module-hint">{{ $layer->kindLabel() }}</small></td>
                <td role="cell" class="module-cell-half"><span class="module-cell-label" aria-hidden="true">Province</span>{{ $layer->province?->name ?? 'Unknown province' }}</td>
                <td role="cell" class="module-cell-half"><span class="module-cell-label" aria-hidden="true">Status</span>@if($layer->is_active)<span class="module-badge module-badge-green">Active</span>@else<span class="module-badge">Inactive</span>@endif</td>
                <td role="cell" class="module-cell-half module-numeric"><span class="module-cell-label" aria-hidden="true">Map areas</span>{{ number_format($layer->feature_count) }}</td>
                <td role="cell"><span class="module-cell-label" aria-hidden="true">Source</span>{{ $layer->source_agency }} · {{ $layer->source_title }}@if($layer->source_date)<br><small class="module-hint">{{ $layer->source_date->format('M j, Y') }}</small>@endif</td>
                <td role="cell" class="module-cell-half"><span class="module-cell-label" aria-hidden="true">Uploaded</span>{{ \App\Support\LocalTime::fromUtc($layer->created_at)?->format('M j, Y') }}<br><small class="module-hint">{{ $layer->uploader?->name ?? 'Former account' }}</small></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      @include('partials.pagination', ['paginator' => $layers, 'label' => 'map'])
    @endif
  </section>
</div>
@endsection
