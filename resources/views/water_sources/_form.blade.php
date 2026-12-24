@php
  $record = $record ?? null;
  $value = fn ($key, $default = '') => old($key, data_get($record, $key, $default));
  $serviceAreaValue = old('service_area', $record?->service_area ? json_encode($record->service_area, JSON_UNESCAPED_SLASHES) : '');
  $fieldError = fn ($key) => $errors->has($key) ? ' aria-invalid="true" aria-describedby="'.$key.'_error"' : '';
@endphp

@include('partials.record-version', ['record' => $record])

@if($errors->any())
  <div class="module-alert module-alert-error" role="alert"><strong>Please review the highlighted water source information.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

<div class="module-form-shell" style="margin-top:13px">
  <div class="module-form-main">
    <section class="module-form-section">
      <div class="module-form-section-head"><span class="module-step">1</span><div><h2>Facility</h2><p>Fields marked <span class="module-required">*</span> are required.</p></div></div>
      <div class="module-form-body"><div class="module-form-grid">
        @if($canChooseMunicipality ?? false)
          <div class="module-form-field module-form-field-full"><label for="municipality_id">Municipality <span class="module-required">*</span></label><select class="module-input" id="municipality_id" name="municipality_id" required{!! $fieldError('municipality_id') !!}><option value="">Select municipality</option>@foreach($municipalities as $municipality)<option value="{{ $municipality->id }}" @selected((string) $selectedMunicipalityId === (string) $municipality->id)>{{ $municipality->name }}{{ $municipality->province ? ', '.$municipality->province : '' }}</option>@endforeach</select>@error('municipality_id')<div class="module-hint module-required" id="municipality_id_error">{{ $message }}</div>@enderror</div>
        @endif
        <div class="module-form-field module-form-field-full"><label for="name">Name <span class="module-required">*</span></label><input class="module-input" id="name" name="name" type="text" maxlength="150" required value="{{ $value('name') }}" placeholder="e.g. Barangay San Isidro SWIP"{!! $fieldError('name') !!}>@error('name')<div class="module-hint module-required" id="name_error">{{ $message }}</div>@enderror</div>
        <div class="module-form-field module-form-field-third"><label for="type">Type <span class="module-required">*</span></label><select class="module-input" id="type" name="type" required{!! $fieldError('type') !!}><option value="">Select type</option>@foreach($types as $key => $label)<option value="{{ $key }}" @selected($value('type') === $key)>{{ $label }}</option>@endforeach</select>@error('type')<div class="module-hint module-required" id="type_error">{{ $message }}</div>@enderror</div>
        <div class="module-form-field module-form-field-third"><label for="status">Status <span class="module-required">*</span></label><select class="module-input" id="status" name="status" required{!! $fieldError('status') !!}>@foreach($statuses as $key => $label)<option value="{{ $key }}" @selected($value('status', 'functional') === $key)>{{ $label }}</option>@endforeach</select>@error('status')<div class="module-hint module-required" id="status_error">{{ $message }}</div>@enderror</div>
        <div class="module-form-field module-form-field-third"><label for="year_completed">Year completed</label><input class="module-input" id="year_completed" name="year_completed" type="number" min="1900" max="{{ now()->year + 10 }}" value="{{ $value('year_completed') }}"{!! $fieldError('year_completed') !!}>@error('year_completed')<div class="module-hint module-required" id="year_completed_error">{{ $message }}</div>@enderror</div>
        <div class="module-form-field module-form-field-full"><label for="managed_by">Managed by</label><input class="module-input" id="managed_by" name="managed_by" type="text" maxlength="150" value="{{ $value('managed_by') }}" placeholder="e.g. LGU, irrigators' association, NIA, BSWM"{!! $fieldError('managed_by') !!}>@error('managed_by')<div class="module-hint module-required" id="managed_by_error">{{ $message }}</div>@enderror</div>
      </div></div>
    </section>

    <section class="module-form-section">
      <div class="module-form-section-head"><span class="module-step">2</span><div><h2>Location and service area</h2><p>Click the map to set the location, or type the coordinates. Draw the service area to show which parcels it irrigates.</p></div></div>
      <div class="module-form-body"><div class="module-form-grid">
        <div class="module-form-field module-form-field-third"><label for="barangay">Barangay</label><input class="module-input" id="barangay" name="barangay" type="text" maxlength="150" value="{{ $value('barangay') }}"{!! $fieldError('barangay') !!}>@error('barangay')<div class="module-hint module-required" id="barangay_error">{{ $message }}</div>@enderror</div>
        <div class="module-form-field module-form-field-third"><label for="latitude">Latitude <span class="module-required">*</span></label><input class="module-input module-mono" id="latitude" name="latitude" type="number" step="0.0000001" min="4" max="21.5" required value="{{ $value('latitude') }}" placeholder="e.g. 15.4827"{!! $fieldError('latitude') !!}>@error('latitude')<div class="module-hint module-required" id="latitude_error">{{ $message }}</div>@enderror</div>
        <div class="module-form-field module-form-field-third"><label for="longitude">Longitude <span class="module-required">*</span></label><input class="module-input module-mono" id="longitude" name="longitude" type="number" step="0.0000001" min="116" max="127" required value="{{ $value('longitude') }}" placeholder="e.g. 120.5911"{!! $fieldError('longitude') !!}>@error('longitude')<div class="module-hint module-required" id="longitude_error">{{ $message }}</div>@enderror</div>
        <div class="module-form-field module-form-field-full">
          <input type="hidden" name="service_area" id="service_area" value="{{ $serviceAreaValue }}">
          <div class="water-map-panel">
            <div class="water-map-toolbar" role="group" aria-label="Service area drawing">
              <button type="button" class="module-button module-button-small" id="waterAreaDraw" disabled>Draw service area</button>
              <button type="button" class="module-button module-button-small" id="waterAreaRemove" disabled>Remove service area</button>
              <button type="button" class="module-button module-button-small" id="waterAreaUndo" hidden>Undo point</button>
              <button type="button" class="module-button module-button-small" id="waterAreaClear" hidden>Clear points</button>
              <button type="button" class="module-button module-button-primary module-button-small" id="waterAreaFinish" hidden>Finish area</button>
              <button type="button" class="module-button module-button-small" id="waterAreaCancel" hidden>Cancel drawing</button>
            </div>
            <div id="waterSourceMap" class="water-map-canvas" aria-label="Map for the water source location and service area" aria-describedby="waterSourceMapStatus"></div>
            <p id="waterSourceMapStatus" class="module-hint" role="status" aria-live="polite">Loading the map… You can also type the latitude and longitude.</p>
            <p id="waterAreaSummary" class="water-area-summary"></p>
            @error('service_area')<div class="module-hint module-required" id="service_area_error" role="alert">{{ $message }}</div>@enderror
            <noscript><p class="module-hint">Drawing a service area needs the map, which requires JavaScript. The location can still be saved with the latitude and longitude fields; an existing service area is kept.</p></noscript>
          </div>
        </div>
      </div></div>
    </section>

    <section class="module-form-section">
      <div class="module-form-section-head"><span class="module-step">3</span><div><h2>Source and notes</h2><p>Where this information came from, for later checks against BSWM or NIA records.</p></div></div>
      <div class="module-form-body"><div class="module-form-grid">
        <div class="module-form-field module-form-field-full"><label for="information_source">Information source</label><input class="module-input" id="information_source" name="information_source" type="text" maxlength="255" value="{{ $value('information_source') }}" placeholder="e.g. Field validation, BSWM inventory, NIA list"{!! $fieldError('information_source') !!}>@error('information_source')<div class="module-hint module-required" id="information_source_error">{{ $message }}</div>@enderror</div>
        <div class="module-form-field module-form-field-full"><label for="notes">Notes</label><textarea class="module-input" id="notes" name="notes" rows="4" maxlength="3000"{!! $fieldError('notes') !!}>{{ $value('notes') }}</textarea><div class="module-hint">Do not place personal information in notes.</div>@error('notes')<div class="module-hint module-required" id="notes_error">{{ $message }}</div>@enderror</div>
      </div></div>
      <div class="module-form-actions"><a class="module-button" href="{{ route('water-sources.index') }}">Cancel</a><button class="module-button module-button-primary" type="submit">{{ $buttonText ?? 'Save water source' }}</button></div>
    </section>
  </div>

  <aside class="module-form-aside">
    <section class="module-aside-card"><h3>How service areas are used</h3><p>Parcels inside a drawn service area show the facility on their crop checks page, and the area appears on the parcel map's Water sources layer. Facilities recorded as not functional or planned are flagged as not currently serving.</p></section>
    <section class="module-aside-card"><h3>Office ownership</h3><p>@if($canChooseMunicipality ?? false)Choose the municipal office accountable for this facility.@else This record will be saved under <strong>{{ auth()->user()->municipality?->name ?? 'your municipal office' }}</strong>.@endif</p></section>
  </aside>
</div>

<script type="application/json" id="waterSourceMapConfig">{!! json_encode($mapConfig + ['defaultMunicipality' => (string) $selectedMunicipalityId], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@push('scripts')
<script src="{{ asset('js/water-source-form.js') }}?v={{ @filemtime(public_path('js/water-source-form.js')) ?: 1 }}" defer></script>
@endpush
