@extends('layouts.app')

@section('title', 'Upload soil map')

@push('styles')
  @include('partials.operations-ui-styles')
  <style>
    [data-soil-upload] { display: grid; gap: 16px; }
    [data-soil-upload] .module-form-grid { padding: 20px; }
    [data-soil-upload] details > summary { cursor: pointer; min-height: 44px; display: flex; align-items: center; padding: 0 20px; font-weight: 600; }
    @media (max-width: 600px) { [data-soil-upload] .module-form-grid { padding: 16px; } [data-soil-upload] .module-form-actions .module-button { width: 100%; } }
  </style>
@endpush

@section('content')
<div class="module-page">
  <header class="module-header">
    <div>
      <div class="module-eyebrow">Soil &amp; suitability maps</div>
      <h1>Upload a soil or suitability map</h1>
      <p>GeoJSON (.geojson, .json), KML or KMZ in WGS 84 longitude/latitude, up to 20 MB and {{ number_format(\App\Modules\Land\Application\SoilReferenceImporter::MAX_FEATURES) }} polygons. Only polygons and their attributes are kept; the file itself is not stored.</p>
    </div>
    <div class="module-actions">
      <a class="module-button" href="{{ route('soil-reference-layers.index') }}">Back to maps</a>
    </div>
  </header>

  @include('partials.form-feedback')
  @if($errors->any())
    <div class="module-alert module-alert-error" role="alert"><strong>The map was not uploaded.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
  @endif

  <form method="POST" action="{{ route('soil-reference-layers.store') }}" enctype="multipart/form-data" data-soil-upload>
    @csrf
    <div class="module-panel">
      <div class="module-panel-head"><div><h2>Map file</h2><p>Polygons outside the Philippines, points, lines and invalid shapes are skipped and counted.</p></div></div>
      <div class="module-form-grid">
        <x-module.field name="file" label="Map file" :required="true" :full="true" hint="Accepted: .geojson, .json, .kml, .kmz">
          <input class="module-input" id="file" name="file" type="file" accept=".geojson,.json,.kml,.kmz" required aria-describedby="file_hint file_error">
        </x-module.field>
        @if($provinces->isNotEmpty())
          <x-module.field name="province_id" label="Province" :required="true" :full="true">
            <select class="module-input" id="province_id" name="province_id" required aria-describedby="province_id_error">
              <option value="">Choose a province</option>
              @foreach($provinces as $province)<option value="{{ $province->id }}" @selected((int) old('province_id') === (int) $province->id)>{{ $province->name }}</option>@endforeach
            </select>
          </x-module.field>
        @else
          <div class="module-form-field module-form-field-full"><label>Province</label><p class="module-hint">{{ $assignedProvince ?? 'Your assigned province' }} (your assigned province)</p></div>
        @endif
      </div>
    </div>

    <div class="module-panel">
      <div class="module-panel-head"><div><h2>About this map</h2><p>Shown with every parcel reference so staff know where the values come from.</p></div></div>
      <div class="module-form-grid">
        <x-module.field name="name" label="Map name" :required="true" :full="true">
          <input class="module-input" id="name" name="name" type="text" maxlength="150" value="{{ old('name') }}" required placeholder="e.g. Tarlac soil map">
        </x-module.field>
        <x-module.field name="kind" label="Kind of map" :required="true" :full="true">
          <select class="module-input" id="kind" name="kind" required>
            @foreach($kinds as $key => $label)<option value="{{ $key }}" @selected(old('kind', 'soil_map') === $key)>{{ $label }}</option>@endforeach
          </select>
        </x-module.field>
        <x-module.field name="source_agency" label="Source agency" :required="true" :full="true">
          <input class="module-input" id="source_agency" name="source_agency" type="text" maxlength="150" value="{{ old('source_agency') }}" required placeholder="e.g. BSWM">
        </x-module.field>
        <x-module.field name="source_title" label="Source title" :required="true" :full="true">
          <input class="module-input" id="source_title" name="source_title" type="text" maxlength="255" value="{{ old('source_title') }}" required>
        </x-module.field>
        <x-module.field name="source_date" label="Source date" :full="true">
          <input class="module-input" id="source_date" name="source_date" type="date" value="{{ old('source_date') }}" max="{{ \App\Support\LocalTime::now()->toDateString() }}">
        </x-module.field>
        <x-module.field name="license_note" label="Licence or use note" :full="true">
          <input class="module-input" id="license_note" name="license_note" type="text" maxlength="255" value="{{ old('license_note') }}">
        </x-module.field>
      </div>
    </div>

    <div class="module-panel">
      <details @if($errors->has('mapping.*')) open @endif>
        <summary>Property names (optional)</summary>
        <p class="module-hint" style="padding:0 20px">Common names such as SOIL_SERIES, TEXTURE, PH, DRAINAGE or SUIT_RICE are detected automatically. Enter a name only to override detection; you can also correct it after uploading.</p>
        <div class="module-form-grid">
          @foreach($fields as $field => $label)
            <x-module.field name="mapping.{{ $field }}" :id="'mapping_'.$field" :label="$label">
              <input class="module-input" id="mapping_{{ $field }}" name="mapping[{{ $field }}]" type="text" maxlength="64" value="{{ old('mapping.'.$field) }}" autocomplete="off">
            </x-module.field>
          @endforeach
        </div>
      </details>
    </div>

    <div class="module-form-actions">
      <button class="module-button module-button-primary" type="submit" data-soil-submit>Upload and check map</button>
    </div>
  </form>
</div>
@endsection

@push('scripts')
  <script>
    (() => {
      const form = document.querySelector('[data-soil-upload]');
      form?.addEventListener('submit', () => {
        const button = form.querySelector('[data-soil-submit]');
        if (button) { button.disabled = true; button.textContent = 'Checking map…'; }
      });
    })();
  </script>
@endpush
