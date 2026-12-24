@extends('layouts.app')

@section('title', 'Water sources')

@push('styles')
  @include('partials.operations-ui-styles')
  @include('water_sources._styles')
@endpush

@php
  $filters = $filters ?? [];
  $statusBadge = fn ($status) => match ($status) {
      'functional' => 'module-badge-green',
      'needs_repair' => 'module-badge-amber',
      'not_functional' => 'module-badge-red',
      default => 'module-badge-blue',
  };
  $hasFilters = collect($filters)->except(['sort', 'per_page'])->filter(fn ($value) => filled($value))->isNotEmpty();
@endphp

@section('content')
<div class="module-page">
  <header class="module-header">
    <div>
      <div class="module-eyebrow">Irrigation and water access</div>
      <h1>Water sources</h1>
      <p>Small-scale irrigation facilities and water sources, their condition and the land they serve. Service areas show on the parcel map and on each parcel's crop checks.</p>
    </div>
    <div class="module-actions">
      <a class="module-button" href="{{ route('water-sources.export', request()->query()) }}">Export current view</a>
      @if($canManage)
        <a class="module-button module-button-primary" href="{{ route('water-sources.create', ['municipality_id' => $filters['municipality_id'] ?? null]) }}">Record water source</a>
      @else
        <span class="module-badge module-badge-green">Read-only oversight</span>
      @endif
    </div>
  </header>

  @if(session('success'))<div class="module-alert">{{ session('success') }}</div>@endif
  @if(session('error'))<div class="module-alert module-alert-error">{{ session('error') }}</div>@endif
  @if($errors->any())<div class="module-alert module-alert-error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

  <section class="module-kpis module-kpis-compact" aria-label="Water source summary">
    <article class="module-kpi"><div class="module-kpi-top"><span class="module-kpi-label">Recorded sources</span></div><strong>{{ number_format($summary['total']) }}</strong><small>Matching the current filters</small></article>
    <article class="module-kpi"><div class="module-kpi-top"><span class="module-kpi-label">Functional</span></div><strong>{{ number_format($summary['statuses']['functional']) }}</strong><small>{{ number_format($summary['statuses']['needs_repair']) }} need repair</small></article>
    <article class="module-kpi"><div class="module-kpi-top"><span class="module-kpi-label">Not serving</span></div><strong>{{ number_format($summary['statuses']['not_functional'] + $summary['statuses']['planned']) }}</strong><small>{{ number_format($summary['statuses']['not_functional']) }} not functional · {{ number_format($summary['statuses']['planned']) }} planned</small></article>
    <article class="module-kpi"><div class="module-kpi-top"><span class="module-kpi-label">Mapped service area</span></div><strong>{{ number_format($summary['area_ha'], 2) }} <small>ha</small></strong><small>{{ number_format($summary['mapped']) }} with a drawn service area</small></article>
  </section>

  @if(count($summary['types']))
    <section class="module-panel" aria-label="Water sources by type">
      <div class="water-type-summary">@foreach($summary['types'] as $type => $count)<span class="water-type-chip">{{ $types[$type] ?? ucfirst(str_replace('_', ' ', $type)) }}: {{ number_format($count) }}</span>@endforeach</div>
    </section>
  @endif

  <section class="module-panel">
    <div class="module-panel-head"><div><h2>Find water sources</h2><p>Filters also apply to the summary and the CSV export.</p></div>@if($hasFilters)<span class="module-panel-tag">Filtered view</span>@endif</div>
    <form class="module-filter" method="GET" action="{{ route('water-sources.index') }}" data-filter-collapse>
      <div class="water-filter-grid">
        <div class="module-field module-field-search"><label for="waterSearch">Search</label><input class="module-input" id="waterSearch" type="search" name="q" maxlength="100" value="{{ $filters['q'] ?? '' }}" placeholder="Name, barangay or manager"></div>
        @if($canChooseMunicipality)
          <div class="module-field"><label for="waterMunicipality">Municipality</label><select class="module-input" id="waterMunicipality" name="municipality_id"><option value="">All municipalities</option>@foreach($municipalities as $municipality)<option value="{{ $municipality->id }}" @selected((string) ($filters['municipality_id'] ?? '') === (string) $municipality->id)>{{ $municipality->name }}</option>@endforeach</select></div>
        @endif
        <div class="module-field"><label for="waterType">Type</label><select class="module-input" id="waterType" name="type"><option value="">All types</option>@foreach($types as $key => $label)<option value="{{ $key }}" @selected(($filters['type'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></div>
        <div class="module-field"><label for="waterStatus">Status</label><select class="module-input" id="waterStatus" name="status"><option value="">All statuses</option>@foreach($statuses as $key => $label)<option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></div>
        <div class="module-field"><label for="waterSort">Sort by</label><select class="module-input" id="waterSort" name="sort"><option value="name">Name</option><option value="newest" @selected(($filters['sort'] ?? '') === 'newest')>Recently recorded</option><option value="area" @selected(($filters['sort'] ?? '') === 'area')>Largest service area</option><option value="status" @selected(($filters['sort'] ?? '') === 'status')>Status</option></select></div>
        <div class="water-filter-actions">@if($hasFilters)<a class="module-button" href="{{ route('water-sources.index') }}">Clear</a>@endif<button class="module-button module-button-primary" type="submit">Search</button></div>
      </div>
    </form>
  </section>

  <section class="module-panel">
    <div class="module-table-tools"><div><strong>Water source register</strong><span>{{ number_format($records->total()) }} {{ Str::plural('record', $records->total()) }}</span></div></div>
    @if($records->isNotEmpty())
      <div class="module-table-scroll">
        <table class="module-table water-table">
          <thead><tr><th>Facility</th><th>Status</th><th>Location</th><th>Service area</th><th>Managed by</th><th><span class="sr-only">Actions</span></th></tr></thead>
          <tbody>
            @foreach($records as $record)
              <tr>
                <td data-label="Facility"><strong>{{ $record->name }}</strong><small>{{ $record->type_label }}</small>
                  <details class="water-details"><summary>More</summary><dl><dt>Information source</dt><dd>{{ $record->information_source ?: 'Not recorded' }}</dd><dt>Notes</dt><dd>{{ $record->notes ?: 'No notes' }}</dd></dl></details></td>
                <td data-label="Status"><span class="module-badge {{ $statusBadge($record->status) }}">{{ $record->status_label }}</span></td>
                <td data-label="Location"><strong>{{ $record->barangay ? 'Brgy. '.$record->barangay : 'Barangay not recorded' }}</strong><small>{{ $record->municipality?->name ?? 'Municipality unavailable' }}</small><span class="water-coordinates module-mono">{{ number_format((float) $record->latitude, 6) }}, {{ number_format((float) $record->longitude, 6) }}</span></td>
                <td data-label="Service area">{{ $record->service_area_ha !== null ? number_format((float) $record->service_area_ha, 2).' ha' : 'Not mapped' }}</td>
                <td data-label="Managed by">{{ $record->managed_by ?: 'Not recorded' }}@if($record->year_completed)<small>Completed {{ $record->year_completed }}</small>@endif</td>
                <td><div class="module-row-actions">@if($canManage)<a class="module-button module-button-primary module-button-small" href="{{ route('water-sources.edit', $record) }}">Edit</a><form method="POST" action="{{ route('water-sources.destroy', $record) }}" data-confirm="Remove {{ $record->name }} from the water source registry?" onsubmit="return confirm(this.dataset.confirm)">@csrf @method('DELETE')<button class="module-button module-button-small" type="submit">Delete</button></form>@else<span class="module-badge module-badge-green">Read-only</span>@endif</div></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @else
      <div class="module-empty"><strong>No water sources found</strong><span>{{ $hasFilters ? 'Try clearing or changing the filters.' : 'Record the first irrigation facility or water source for this office.' }}</span>@if(!$hasFilters && $canManage)<a class="module-button module-button-primary" href="{{ route('water-sources.create') }}">Record water source</a>@endif</div>
    @endif
    @include('partials.pagination', ['paginator' => $records, 'label' => 'water source'])
  </section>
</div>
@endsection
