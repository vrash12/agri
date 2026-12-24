@extends('layouts.app')

@section('title', 'Animal Health Services')

@push('styles')
  @include('partials.operations-ui-styles')
  <style>
    .animal-service-badge-vaccination{color:var(--ui-primary);background:var(--ui-primary-soft)}
    .animal-service-badge-deworming{color:var(--ui-warning);background:var(--ui-warning-soft)}
    .animal-service-badge-vitamins{color:var(--ui-info);background:var(--ui-info-soft)}
    .animal-service-badge-treatment{color:var(--ui-danger);background:var(--ui-danger-soft)}
    .animal-health-register td{overflow-wrap:anywhere}
    @media(max-width:1180px){
      .animal-health-register{min-width:0}
      .animal-health-register thead{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap}
      .animal-health-register tbody{display:block;padding:0 16px}
      .animal-health-register tr{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;padding:20px 0;border-bottom:1px solid var(--module-border)}
      .animal-health-register tr:last-child{border-bottom:0}
      .animal-health-register td{display:block;min-width:0;padding:0;border:0}
      .animal-health-register td::before{content:attr(data-label);display:block;margin-bottom:4px;color:var(--module-muted);font-size:12px;font-weight:500}
      .animal-health-register .animal-record-actions{grid-column:1/-1;padding-top:12px;border-top:1px solid var(--module-border)}
      .animal-health-register .animal-record-actions::before{display:none}
      .animal-health-register .module-row-actions{justify-content:flex-end}
      .animal-health-register .module-row-actions .module-button{min-height:44px}
    }
    @media(max-width:520px){
      .animal-health-register tr{gap:12px;padding:16px 0}
      .animal-health-register .module-row-actions{justify-content:flex-start}
    }
  </style>
@endpush

@php
  $selectedMunicipality = collect($municipalities ?? [])->firstWhere('id', $selectedMunicipalityId ?? null);
  $scopeName = ($canChooseMunicipality ?? false)
      ? ($selectedMunicipality?->name ?? auth()->user()->scopeLabel())
      : (auth()->user()->municipality?->name ?? 'Your assigned municipality');
  $activeFilters = collect([
      'q' => ['label' => 'Search', 'value' => $q ?? ''],
      'service_type' => ['label' => 'Service', 'value' => $serviceType ?? '', 'display' => ($serviceTypeOptions ?? [])[$serviceType ?? ''] ?? null],
      'pet_type' => ['label' => 'Species', 'value' => $petType ?? '', 'display' => ($petTypeOptions ?? [])[$petType ?? ''] ?? null],
      'barangay' => ['label' => 'Barangay', 'value' => $barangay ?? ''],
      'year' => ['label' => 'Year', 'value' => $year ?? ''],
      'per_page' => ['label' => 'Rows per page', 'value' => (int) ($perPage ?? 20) !== 20 ? $perPage : ''],
  ])->filter(fn ($filter) => filled($filter['value']));
  $scopeQuery = ($canChooseMunicipality ?? false) && $selectedMunicipality
      ? ['municipality_id' => $selectedMunicipality->id] : [];
  $filterQuery = $scopeQuery + $activeFilters->map(fn ($filter) => $filter['value'])->all();
  $clearFiltersUrl = route('anti-rabies-vaccinations.index', $scopeQuery);
  $hasFilters = $activeFilters->isNotEmpty();
  $fmtDate = function ($value, $format = 'M d, Y') {
      if (blank($value)) return 'Not recorded';
      try { return \Illuminate\Support\Carbon::parse($value)->format($format); }
      catch (\Throwable $e) { return 'Not recorded'; }
  };
  $canManageOperations = auth()->user()->can(
      'create',
      \App\Models\AntiRabiesVaccination::class
  );
@endphp

@section('content')
<div class="module-page">
  <header class="module-header">
    <div>
      <div class="module-eyebrow">Animal health services</div>
      <h1>Animal health services</h1>
      <p>Record vaccination, deworming, vitamins, and treatment for pets, livestock, poultry, and other farm animals.</p>
    </div>
    <div class="module-actions">
      @if($canManageOperations)<a class="module-button module-button-primary" href="{{ route('anti-rabies-vaccinations.create', ['municipality_id' => $selectedMunicipalityId ?? null, 'service_type' => $serviceType ?: null]) }}"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"></path></svg>Record service</a>@else<span class="module-badge module-badge-green">Read-only oversight</span>@endif
    </div>
  </header>

  <p class="module-scope-note">Viewing: <strong>{{ $scopeName }}</strong> · Totals and records below use the same filters.</p>

  @if(session('success'))<div class="module-alert">{{ session('success') }}</div>@endif
  @if(session('error'))<div class="module-alert module-alert-error">{{ session('error') }}</div>@endif

  <section class="module-kpis module-kpis-compact" aria-label="Animal health summary">
    <article class="module-kpi">
      <div class="module-kpi-top"><span class="module-kpi-label">Services recorded</span><span class="module-kpi-icon module-kpi-icon-red"><svg viewBox="0 0 24 24"><path d="M8 4h8l2 4v10a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V8l2-4Z"></path><path d="M9 11h6M12 8v6"></path></svg></span></div>
      <strong>{{ number_format((int) ($totalServices ?? 0)) }}</strong><small>Records matching the current filters</small>
    </article>
    <article class="module-kpi">
      <div class="module-kpi-top"><span class="module-kpi-label">Animals served</span><span class="module-kpi-icon module-kpi-icon-amber"><svg viewBox="0 0 24 24"><circle cx="8" cy="8" r="2"></circle><circle cx="16" cy="8" r="2"></circle><circle cx="5" cy="13" r="2"></circle><circle cx="19" cy="13" r="2"></circle><path d="M8 19c0-3 2-5 4-5s4 2 4 5c-2 2-6 2-8 0Z"></path></svg></span></div>
      <strong>{{ number_format((int) ($animalsServed ?? 0)) }}</strong><small>Animals counted across matching services</small>
    </article>
    <article class="module-kpi">
      <div class="module-kpi-top"><span class="module-kpi-label">This month</span><span class="module-kpi-icon"><svg viewBox="0 0 24 24"><path d="M4 6h16v14H4zM8 3v6M16 3v6M4 10h16"></path></svg></span></div>
      <strong>{{ number_format((int) ($currentMonthServices ?? 0)) }}</strong>
      <small>{{ \App\Support\LocalTime::now()->format('F Y') }} service activity</small>
    </article>
    <article class="module-kpi">
      <div class="module-kpi-top"><span class="module-kpi-label">Owners served</span><span class="module-kpi-icon module-kpi-icon-blue"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg></span></div>
      <strong>{{ number_format((int) ($uniqueOwners ?? 0)) }}</strong>
      <small>Distinct owner names</small>
    </article>
</section>

  <section class="module-panel">
    <div class="module-panel-head"><div><h2>Find animal-health records</h2><p>Search owners, animals, products, or diagnoses and narrow by service, species, location, and year.</p></div>@if($hasFilters)<span class="module-panel-tag">Filtered view</span>@endif</div>
    <form class="module-filter" method="GET" action="{{ route('anti-rabies-vaccinations.index') }}" data-filter-collapse>
      <div class="module-filter-grid">
        <div class="module-field module-field-search"><label for="vaccinationSearch">Search</label><div class="module-search-wrap"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path></svg><input class="module-input" id="vaccinationSearch" type="search" name="q" value="{{ $q ?? '' }}" placeholder="Owner, animal, product, diagnosis, or notes"></div></div>
        @if($canChooseMunicipality ?? false)
          <div class="module-field"><label for="vaccinationMunicipality">Municipality</label><select class="module-input" id="vaccinationMunicipality" name="municipality_id"><option value="">All municipalities</option>@foreach(($municipalities ?? []) as $municipality)<option value="{{ $municipality->id }}" @selected((string) ($selectedMunicipalityId ?? '') === (string) $municipality->id)>{{ $municipality->name }}</option>@endforeach</select></div>
        @endif
        <div class="module-field"><label for="animalServiceType">Service type</label><select class="module-input" id="animalServiceType" name="service_type"><option value="">All services</option>@foreach(($serviceTypeOptions ?? []) as $type => $label)<option value="{{ $type }}" @selected(($serviceType ?? '') === $type)>{{ $label }}</option>@endforeach</select></div>
        <div class="module-field"><label for="vaccinationPetType">Animal species</label><select class="module-input" id="vaccinationPetType" name="pet_type"><option value="">All animal species</option>@foreach(($petTypeOptions ?? []) as $type => $label)<option value="{{ $type }}" @selected(($petType ?? '') === $type)>{{ $label }}</option>@endforeach</select></div>
      </div>
      <details class="module-more" @if(filled($barangay ?? '') || filled($year ?? '') || (int) $perPage !== 20) open @endif>
        <summary>More filters @if(filled($barangay ?? '') || filled($year ?? '') || (int) $perPage !== 20)<span class="module-badge">Active filters</span>@endif</summary>
        <div class="module-more-content"><div class="module-filter-grid">
        <div class="module-field"><label for="vaccinationBarangay">Barangay</label><select class="module-input" id="vaccinationBarangay" name="barangay"><option value="">All barangays</option>@foreach(($barangayOptions ?? []) as $option)<option value="{{ $option }}" @selected(($barangay ?? '') === $option)>{{ $option }}</option>@endforeach</select></div>
        <div class="module-field"><label for="vaccinationYear">Year</label><select class="module-input" id="vaccinationYear" name="year"><option value="">All years</option>@foreach(($yearOptions ?? []) as $option)<option value="{{ $option }}" @selected((string) ($year ?? '') === (string) $option)>{{ $option }}</option>@endforeach</select></div>
        <div class="module-field"><label for="vaccinationPerPage">Rows per page</label><select class="module-input" id="vaccinationPerPage" name="per_page">@foreach([10,20,50,100] as $n)<option value="{{ $n }}" @selected((int) $perPage === $n)>{{ $n }} rows</option>@endforeach</select></div>
      </div>
        </div>
      </details>
      <div class="module-filter-actions"><span>@if($hasFilters)<span class="module-active-filter">Summary and charts reflect these filters</span>@else Showing all animal-health records for {{ $scopeName }} @endif</span><div class="module-filter-buttons">@if($hasFilters)<a class="module-button" href="{{ $clearFiltersUrl }}">Clear filters</a>@endif<button class="module-button module-button-primary" type="submit">Apply filters</button></div></div>
      @if($hasFilters)
        <div class="module-filter-summary" aria-label="Applied filters">
          @foreach($activeFilters as $key => $filter)
            <a class="module-filter-chip" href="{{ route('anti-rabies-vaccinations.index', \Illuminate\Support\Arr::except($filterQuery, [$key])) }}" aria-label="Remove {{ $filter['label'] }} filter: {{ $filter['display'] ?? $filter['value'] }}"><span>{{ $filter['label'] }}: {{ $filter['display'] ?? $filter['value'] }}</span><span aria-hidden="true">×</span></a>
          @endforeach
        </div>
      @endif
    </form>
  </section>

  <section class="module-panel">
    <div class="module-table-tools"><div><strong id="animalRegisterTitle">Animal-health register</strong><span>{{ number_format($records->total()) }} {{ Str::plural('record', $records->total()) }} · newest services first</span></div></div>
    @if($records->isNotEmpty())
      <div class="module-table-scroll">
        <table class="module-table animal-health-register" role="table" aria-labelledby="animalRegisterTitle">
          <thead role="rowgroup"><tr role="row"><th scope="col" role="columnheader">Service</th><th scope="col" role="columnheader">Animal coverage</th><th scope="col" role="columnheader">Owner / raiser</th><th scope="col" role="columnheader">Details</th><th scope="col" role="columnheader">Service date</th><th scope="col" role="columnheader"><span class="sr-only">Actions</span></th></tr></thead>
          <tbody role="rowgroup">
            @foreach($records as $record)
              @php $initials = mb_strtoupper(mb_substr($record->pet_name ?: $record->pet_type ?: 'A', 0, 2)); $serviceTypeValue = $record->service_type ?: 'vaccination'; @endphp
              <tr role="row">
                <td role="cell" data-label="Service"><strong>{{ $record->service_name ?: 'Anti-rabies vaccination' }}</strong><small><span class="module-badge animal-service-badge-{{ $serviceTypeValue }}">{{ $record->serviceTypeLabel() }}</span></small></td>
                <td role="cell" data-label="Animal coverage"><div class="module-person"><span class="module-avatar" aria-hidden="true">{{ $initials }}</span><span class="module-person-copy"><strong>{{ number_format($record->animalsServed()) }} {{ $record->animalTypeLabel() }}</strong><small>{{ $record->pet_name ?: 'Group / name not specified' }}{{ $record->pet_breed ? ' · '.$record->pet_breed : '' }}</small></span></div></td>
                <td role="cell" data-label="Owner / raiser"><strong>{{ $record->owner_name }}</strong><small>{{ $record->barangay ?: 'Barangay not recorded' }}</small></td>
                <td role="cell" data-label="Details"><strong>{{ $record->dosage ?: 'Dosage not recorded' }}</strong><small>{{ $record->administration_route ?: 'Route not recorded' }}{{ $record->diagnosis ? ' · '.$record->diagnosis : '' }}</small></td>
                <td role="cell" data-label="Service date"><strong>{{ $fmtDate($record->vaccination_date) }}</strong><small>{{ $record->next_service_date ? 'Follow-up '.$fmtDate($record->next_service_date, 'M d, Y') : 'No follow-up scheduled' }}</small></td>
                <td role="cell" class="animal-record-actions">@if($canManageOperations)<div class="module-row-actions"><a class="module-button module-button-small" href="{{ route('anti-rabies-vaccinations.edit', $record) }}" aria-label="Edit service for {{ $record->owner_name }}">Edit</a><form method="POST" action="{{ route('anti-rabies-vaccinations.destroy', $record) }}" onsubmit="return confirm('Delete this animal-health record?')">@csrf @method('DELETE')<button class="module-button module-button-danger module-button-small" type="submit" aria-label="Delete service for {{ $record->owner_name }}">Delete</button></form></div>@else<span class="module-badge module-badge-green">Read only</span>@endif</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @else
      <div class="module-empty"><span class="module-empty-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 4h8l2 4v10a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V8l2-4Z"></path><path d="M9 11h6M12 8v6"></path></svg></span><strong>{{ $hasFilters ? 'No services match these filters' : 'No animal-health services recorded yet' }}</strong><span>{{ $hasFilters ? 'Try a different name, service, or year, or clear the filters to see more records.' : ($canManageOperations ? 'Record the first vaccination, deworming, vitamin, or treatment service for this office.' : 'Services will appear here when staff record them for this office.') }}</span>@if($hasFilters)<a class="module-button" href="{{ $clearFiltersUrl }}">Clear filters</a>@elseif($canManageOperations)<a class="module-button module-button-primary" href="{{ route('anti-rabies-vaccinations.create', $scopeQuery) }}">Record service</a>@endif</div>
    @endif
    @include('partials.pagination', ['paginator' => $records, 'label' => 'animal-health record'])
  </section>
  <details class="module-more" id="animalHealthReports">
    <summary>Reports — services and animal coverage</summary>
    <div class="module-more-content">
      <p class="module-hint" data-report-status role="status">Charts load when you open Reports. Figures are also available in tables.</p>
      <p class="module-hint">Animal profiles / groups: {{ number_format((int) ($uniquePets ?? 0)) }}. Latest service: {{ $fmtDate($latestServiceDate ?? null) }}.</p>
      <div class="module-analytics-grid">
        <article class="module-chart">
          <div class="module-chart-head"><h3>Monthly service trend</h3></div>
          <div class="module-chart-body"><canvas id="vaccinationMonthlyChart" aria-hidden="true"></canvas></div>
          @include('partials.operational-report-figures', ['reportTitle' => 'Monthly service trend', 'reportLabels' => $monthlyChartLabels ?? [], 'reportValues' => $monthlyChartData ?? [], 'reportUnit' => 'Services in '.($chartYear ?? \App\Support\LocalTime::now()->year)])
        </article>
        <article class="module-chart">
          <div class="module-chart-head"><h3>Service mix</h3></div>
          <div class="module-chart-body"><canvas id="animalServiceTypeChart" aria-hidden="true"></canvas></div>
          @include('partials.operational-report-figures', ['reportTitle' => 'Service mix', 'reportLabels' => $serviceTypeChartLabels ?? [], 'reportValues' => $serviceTypeChartData ?? [], 'reportUnit' => 'Services'])
        </article>
        <article class="module-chart">
          <div class="module-chart-head"><h3>Animals served by species</h3></div>
          <div class="module-chart-body"><canvas id="vaccinationPetChart" aria-hidden="true"></canvas></div>
          @include('partials.operational-report-figures', ['reportTitle' => 'Animals served by species', 'reportLabels' => $petTypeChartLabels ?? [], 'reportValues' => $petTypeChartData ?? [], 'reportUnit' => 'Animals served'])
        </article>
        <article class="module-chart">
          <div class="module-chart-head"><h3>Services by year</h3></div>
          <div class="module-chart-body"><canvas id="vaccinationYearChart" aria-hidden="true"></canvas></div>
          @include('partials.operational-report-figures', ['reportTitle' => 'Services by year', 'reportLabels' => $yearChartLabels ?? [], 'reportValues' => $yearChartData ?? [], 'reportUnit' => 'Services'])
        </article>
        <article class="module-chart">
          <div class="module-chart-head"><h3>Leading barangays</h3></div>
          <div class="module-chart-body"><canvas id="vaccinationBarangayChart" aria-hidden="true"></canvas></div>
          @include('partials.operational-report-figures', ['reportTitle' => 'Leading barangays', 'reportLabels' => $barangayChartLabels ?? [], 'reportValues' => $barangayChartData ?? [], 'reportUnit' => 'Services'])
        </article>
        <article class="module-chart">
          <div class="module-chart-head"><h3>Common breeds</h3></div>
          <div class="module-chart-body"><canvas id="vaccinationBreedChart" aria-hidden="true"></canvas></div>
          @include('partials.operational-report-figures', ['reportTitle' => 'Common breeds', 'reportLabels' => $breedChartLabels ?? [], 'reportValues' => $breedChartData ?? [], 'reportUnit' => 'Service records'])
        </article>
        <article class="module-chart">
          <div class="module-chart-head"><h3>Owner age groups</h3></div>
          <div class="module-chart-body"><canvas id="vaccinationAgeChart" aria-hidden="true"></canvas></div>
          @include('partials.operational-report-figures', ['reportTitle' => 'Owner age groups', 'reportLabels' => $ageChartLabels ?? [], 'reportValues' => $ageChartData ?? [], 'reportUnit' => 'Service records'])
        </article>
      </div>
    </div>
  </details>

</div>
@endsection

@push('scripts')
<script>
(() => {
  document.getElementById('animalHealthReports').renderOperationalCharts = () => {
  const grid = 'rgba(23,33,27,.07)';
  const ticks = { color:'#68756d', font:{ size:12, weight:'600' } };
  const cartesian = { responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false},tooltip:{backgroundColor:'#17211b',padding:9,cornerRadius:6}},scales:{x:{grid:{display:false},ticks},y:{beginAtZero:true,grid:{color:grid},ticks}} };
  const make = (id,type,labels,data,color='#17643a',options=cartesian) => { const canvas=document.getElementById(id); if(!canvas)return; new Chart(canvas,{type,data:{labels,datasets:[{data,backgroundColor:type==='line'?'rgba(23,100,58,.09)':color,borderColor:color,borderWidth:type==='line'?2:0,pointRadius:3,tension:.28,fill:type==='line'}]},options}); };
  make('vaccinationMonthlyChart','line',@json($monthlyChartLabels ?? []),@json($monthlyChartData ?? []));
  make('animalServiceTypeChart','doughnut',@json($serviceTypeChartLabels ?? []),@json($serviceTypeChartData ?? []),['#247246','#b67b22','#3978b5','#a64d49'],{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom',labels:{boxWidth:10,font:{size:12}}}}});
  make('vaccinationPetChart','doughnut',@json($petTypeChartLabels ?? []),@json($petTypeChartData ?? []),['#3978b5','#d3a03a','#4c8b63','#7a6da8','#b45d54','#4b91aa','#9b7245','#749353','#b67b22','#5b79a6','#8e6c9e','#7d8b83','#a85f75'],{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom',labels:{boxWidth:10,font:{size:12}}}}});
  make('vaccinationYearChart','bar',@json($yearChartLabels ?? []),@json($yearChartData ?? []),'#4c8b63');
  make('vaccinationBarangayChart','bar',@json($barangayChartLabels ?? []),@json($barangayChartData ?? []),'#3978b5',{...cartesian,indexAxis:'y'});
  make('vaccinationBreedChart','bar',@json($breedChartLabels ?? []),@json($breedChartData ?? []),'#b67b22',{...cartesian,indexAxis:'y'});
  make('vaccinationAgeChart','bar',@json($ageChartLabels ?? []),@json($ageChartData ?? []),'#7a6da8');
  };
})();
</script>
@include('partials.operational-report-loader', ['reportId' => 'animalHealthReports'])
@endpush
