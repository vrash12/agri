@extends('layouts.app')

@section('title', 'Soil map')

@push('styles')
  @include('partials.operations-ui-styles')
  <style>
    .soil-layer-body { padding: 20px; }
    .soil-layer-facts { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px 20px; margin: 0; }
    .soil-layer-facts dt { font-size: 12px; color: var(--module-muted); font-weight: 700; }
    .soil-layer-facts dd { margin: 3px 0 0; overflow-wrap: anywhere; }
    .soil-layer-actions { display: flex; flex-wrap: wrap; gap: 8px; padding: 0 20px 20px; }
    .soil-layer-actions form { margin: 0; }
    .soil-layer-mapping .module-form-grid { padding: 20px; }
    @media (max-width: 600px) { .soil-layer-body, .soil-layer-mapping .module-form-grid { padding: 16px; } .soil-layer-actions { padding: 0 16px 16px; } .soil-layer-actions form, .soil-layer-actions .module-button { width: 100%; } }
  </style>
@endpush

@section('content')
<div class="module-page">
  <header class="module-header">
    <div>
      <div class="module-eyebrow">Soil &amp; suitability maps · {{ $layer->province?->name }}</div>
      <h1>{{ $layer->name }}</h1>
      <p>{{ $layer->kindLabel() }} · @if($layer->is_active)<span class="module-badge module-badge-green">Active</span>@else<span class="module-badge">Inactive</span>@endif</p>
    </div>
    <div class="module-actions"><a class="module-button" href="{{ route('soil-reference-layers.index') }}">Back to maps</a></div>
  </header>

  @if(session('success'))<div class="module-alert" role="status">{{ session('success') }}</div>@endif
  @if(session('error'))<div class="module-alert module-alert-error" role="alert">{{ session('error') }}</div>@endif
  @if($errors->any())
    <div class="module-alert module-alert-error" role="alert"><strong>The change was not saved.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
      @if($errors->has('_record_version'))<p><a href="{{ route('soil-reference-layers.show', $layer->id) }}">Reload the latest mapping</a></p>@endif
    </div>
  @endif

  <section class="module-panel" aria-labelledby="soilLayerSourceTitle">
    <div class="module-panel-head"><div><h2 id="soilLayerSourceTitle">Source and status</h2><p>Active maps are shown in parcel crop guidance for this province.</p></div></div>
    <div class="soil-layer-body">
      <dl class="soil-layer-facts">
        <div><dt>Source agency</dt><dd>{{ $layer->source_agency }}</dd></div>
        <div><dt>Source title</dt><dd>{{ $layer->source_title }}</dd></div>
        <div><dt>Source date</dt><dd>{{ $layer->source_date?->format('M j, Y') ?? 'Not given' }}</dd></div>
        <div><dt>Licence or use note</dt><dd>{{ $layer->license_note ?: 'None' }}</dd></div>
        <div><dt>Map areas</dt><dd>{{ number_format($layer->feature_count) }}@if($layer->skipped_count) ({{ number_format($layer->skipped_count) }} skipped at upload)@endif</dd></div>
        <div><dt>Uploaded</dt><dd>{{ \App\Support\LocalTime::fromUtc($layer->created_at)?->format('M j, Y g:i A') }} · {{ $layer->uploader?->name ?? 'Former account' }}</dd></div>
      </dl>
    </div>
    @if($canManage)
      <div class="soil-layer-actions">
        @if($layer->is_active)
          <form method="POST" action="{{ route('soil-reference-layers.deactivate', $layer->id) }}">@csrf<button class="module-button" type="submit">Deactivate</button></form>
        @else
          <form method="POST" action="{{ route('soil-reference-layers.activate', $layer->id) }}">@csrf<button class="module-button module-button-primary" type="submit">Activate</button></form>
        @endif
        <form method="POST" action="{{ route('soil-reference-layers.destroy', $layer->id) }}" onsubmit="return confirm('Delete this soil map and all of its map areas? This cannot be undone.');">@csrf @method('DELETE')<button class="module-button module-button-danger" type="submit">Delete map</button></form>
      </div>
    @endif
  </section>

  <section class="module-panel soil-layer-mapping" aria-labelledby="soilLayerMappingTitle">
    <div class="module-panel-head"><div><h2 id="soilLayerMappingTitle">Attribute mapping</h2><p>Choose which map property holds each value. Parcel guidance shows the value exactly as written in the map.</p></div></div>
    @if($canManage)
      <form method="POST" action="{{ route('soil-reference-layers.mapping', $layer->id) }}">
        @csrf @method('PUT')
        <input type="hidden" name="_record_version" value="{{ $recordVersion }}">
        <div class="module-form-grid">
          @foreach($fields as $field => $label)
            <x-module.field name="mapping.{{ $field }}" :id="'mapping_'.$field" :label="$label">
              <select class="module-input" id="mapping_{{ $field }}" name="mapping[{{ $field }}]">
                <option value="">Not mapped</option>
                @foreach($detected as $entry)
                  @php($key = (string) ($entry['key'] ?? ''))
                  <option value="{{ $key }}" @selected((string) old('mapping.'.$field, $mapping[$field] ?? '') === $key)>{{ $key }}</option>
                @endforeach
              </select>
            </x-module.field>
          @endforeach
        </div>
        <div class="module-form-actions"><button class="module-button module-button-primary" type="submit">Save mapping</button></div>
      </form>
    @endif
  </section>

  <section class="module-panel" aria-labelledby="soilLayerPropertiesTitle">
    <div class="module-panel-head"><div><h2 id="soilLayerPropertiesTitle">Detected properties</h2><p>Property names found in the uploaded map with up to three sample values.</p></div></div>
    @if(count($detected) === 0)
      <div class="module-empty"><span>The map has no readable properties.</span></div>
    @else
      <div class="module-table-scroll">
        <table class="module-table module-table-cards" role="table" aria-labelledby="soilLayerPropertiesTitle">
          <thead role="rowgroup"><tr role="row"><th scope="col" role="columnheader">Property</th><th scope="col" role="columnheader">Sample values</th><th scope="col" role="columnheader">Used for</th></tr></thead>
          <tbody role="rowgroup">
            @foreach($detected as $entry)
              @php($key = (string) ($entry['key'] ?? ''))
              @php($usedFor = collect($mapping)->filter(fn ($value) => (string) $value === $key)->keys()->map(fn ($field) => $fields[$field] ?? $field)->implode(', '))
              <tr role="row">
                <td role="cell"><strong class="module-mono">{{ $key }}</strong></td>
                <td role="cell"><span class="module-cell-label" aria-hidden="true">Sample values</span>{{ implode(' · ', array_map('strval', (array) ($entry['samples'] ?? []))) ?: '—' }}</td>
                <td role="cell"><span class="module-cell-label" aria-hidden="true">Used for</span>{{ $usedFor ?: '—' }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </section>
</div>
@endsection
