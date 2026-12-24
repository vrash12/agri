@extends('layouts.app')
@section('title', 'Methods & thresholds')
@push('styles')
  @include('partials.operations-ui-styles')
  <style>
    .methods-page{display:grid;gap:16px}
    .methods-meta{display:flex;flex-wrap:wrap;gap:8px 20px;margin:12px 0 0;font-size:13px}
    .methods-meta div{min-width:0}.methods-meta dt{color:var(--module-muted);font-size:12px}.methods-meta dd{margin:2px 0 0;color:var(--module-ink);font-weight:500;overflow-wrap:anywhere}
    .methods-contents ol{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:6px 28px;margin:0;padding:14px 16px 14px 36px;font-size:14px}
    .methods-contents li{padding-left:2px}
    .methods-contents a{color:var(--module-green,#236344);font-weight:600;text-decoration:none}
    .methods-contents a:hover,.methods-contents a:focus-visible{text-decoration:underline}
    .methods-body{display:grid;gap:12px;padding:14px 16px}
    .methods-body h3{margin:6px 0 0;color:var(--module-ink);font-size:16px}
    .methods-body p,.methods-body li{margin:0;color:#435047;font-size:14px;line-height:1.55}
    .methods-note{padding:10px 12px;border:1px solid var(--module-border);border-radius:8px;background:#f8faf8}
    .methods-table{min-width:880px}.methods-table td{vertical-align:top}.methods-table td strong{font-weight:600}
    .methods-small-table{min-width:620px}
    .methods-print-url{display:none}
    .methods-sources li{overflow-wrap:anywhere}
    .methods-definitions{margin:0;display:grid;gap:8px}.methods-definitions dt{font-weight:600;color:var(--module-ink);font-size:14px}.methods-definitions dd{margin:2px 0 0;font-size:14px;color:#435047}
    .methods-caveat{padding:10px 12px;border:1px solid #e7d3a6;border-radius:8px;color:#5f4110;background:#fbf2df;font-size:14px}
    @media print {
      @page{size:A4 portrait;margin:12mm}
      .sidebar,.mobilebar,.overlay,.skip-link,.idle-session-warning,.office-assistant,.module-actions,.methods-contents,.flash-success,.flash-error{display:none!important}
      .main,.container{margin:0!important;padding:0!important;width:100%!important;max-width:none!important}
      .methods-page{gap:10px}.module-header,.module-panel{box-shadow:none!important;break-inside:auto}
      .module-panel-head{break-after:avoid}
      .methods-page .module-table-scroll{overflow:visible!important}
      .methods-page .module-table.module-table-cards,.methods-page .module-table{display:table!important;min-width:0!important;width:100%!important;font-size:10.5px}
      .methods-page .module-table.module-table-cards>thead{position:static!important;width:auto!important;height:auto!important;margin:0!important;overflow:visible!important;clip-path:none!important;white-space:normal!important;display:table-header-group!important}
      .methods-page .module-table.module-table-cards>tbody{display:table-row-group!important}
      .methods-page .module-table.module-table-cards>tbody>tr{display:table-row!important;break-inside:avoid}
      .methods-page .module-table.module-table-cards>tbody>tr>td,.methods-page .module-table th{display:table-cell!important;padding:5px 6px!important;border-bottom:1px solid #ccc!important;font-size:10.5px!important;white-space:normal!important}
      .methods-page .module-cell-label{display:none!important}
      .methods-print-url{display:block;font-size:9px;color:#333;word-break:break-all}
      .methods-page a{color:#000;text-decoration:none}
    }
  </style>
@endpush
@push('scripts')
  <script src="{{ asset('js/print-page.js') }}?v={{ filemtime(public_path('js/print-page.js')) }}" defer></script>
@endpush
@php
  $suitability = $page['suitability'];
  $confirmation = $page['confirmation'];
  $counts = $confirmation['counts'];
  $definitions = $confirmation['definitions'];
@endphp
@section('content')
<div class="module-page methods-page">
  <header class="module-header">
    <div>
      <div class="module-eyebrow">{{ $page['scope'] }} · Review guide</div>
      <h1>Methods &amp; thresholds</h1>
      <p>Every rule, threshold and source behind crop suitability, satellite checks and El Niño readiness, read from the running system. These are screening and inspection aids for expert review, not diagnoses.</p>
      <dl class="methods-meta">
        <div><dt>Generated</dt><dd>{{ $page['generated_at']->format('F j, Y g:i A') }}</dd></div>
        <div><dt>Crop profile version</dt><dd>{{ $page['profile_version'] }}</dd></div>
        <div><dt>Account scope</dt><dd>{{ $page['scope'] }}</dd></div>
      </dl>
    </div>
    <div class="module-actions">
      @can('viewAny', \App\Models\ClimateRiskAssessment::class)
        <a class="module-button" href="{{ route('climate-risk.index') }}">El Niño readiness</a>
      @endcan
      <button type="button" class="module-button module-button-primary" data-print-page>Print or save as PDF</button>
    </div>
  </header>

  <nav class="module-panel methods-contents" aria-label="Page sections">
    <ol>
      <li><a href="#crop-suitability">Crop suitability</a></li>
      <li><a href="#satellite-checks">Satellite checks</a></li>
      <li><a href="#rainfall-readiness">Rainfall and El Niño readiness</a></li>
      <li><a href="#visit-priority">Field-visit priority</a></li>
      <li><a href="#satellite-confirmation">Warnings checked in the field</a></li>
      <li><a href="#data-sources">Data sources</a></li>
      <li><a href="#not-meaning">What these checks do not mean</a></li>
    </ol>
  </nav>

  <section class="module-panel" id="crop-suitability" aria-labelledby="suitabilityTitle">
    <div class="module-panel-head"><div><h2 id="suitabilityTitle">1. Crop suitability screening</h2>
      <p>Compares a parcel’s dated field evidence with broad FAO Ecocrop ranges. Profile version {{ $page['profile_version'] }}.</p></div></div>
    <div class="methods-body">
      <h3>Crop reference profiles</h3>
    </div>
    <div class="module-table-scroll">
      <table class="module-table module-table-cards methods-small-table" role="table" aria-label="Crop reference profiles">
        <thead role="rowgroup"><tr role="row"><th role="columnheader" scope="col">Crop</th><th role="columnheader" scope="col">Soil pH</th><th role="columnheader" scope="col">Growing temperature</th><th role="columnheader" scope="col">Soil texture</th><th role="columnheader" scope="col">Drainage</th><th role="columnheader" scope="col">Source</th></tr></thead>
        <tbody role="rowgroup">
          @forelse($suitability['profiles'] as $profile)
            <tr role="row">
              <td role="cell"><span class="module-cell-label" aria-hidden="true">Crop</span><strong>{{ $profile['crop'] }}</strong></td>
              <td role="cell" class="module-cell-half"><span class="module-cell-label" aria-hidden="true">Soil pH</span>{{ $profile['ph'] }}</td>
              <td role="cell" class="module-cell-half"><span class="module-cell-label" aria-hidden="true">Growing temperature</span>{{ $profile['temperature'] }}</td>
              <td role="cell" class="module-cell-half"><span class="module-cell-label" aria-hidden="true">Soil texture</span>{{ $profile['textures'] }}</td>
              <td role="cell" class="module-cell-half"><span class="module-cell-label" aria-hidden="true">Drainage</span>{{ $profile['drainage'] }}</td>
              <td role="cell"><span class="module-cell-label" aria-hidden="true">Source</span>@if($profile['source'])<a href="{{ $profile['source'] }}" target="_blank" rel="noopener noreferrer">FAO Ecocrop</a>@else Not set @endif</td>
            </tr>
          @empty
            <tr role="row"><td role="cell" colspan="6">No crop profile is configured.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="methods-body"><h3>Rules</h3></div>
    @include('evidence_methods._rules', ['rules' => $suitability['rules'], 'caption' => 'Crop suitability rules'])
    <div class="methods-body"><h3>How recent evidence must be</h3><p>Evidence older than its window counts as missing. It must also be dated on or before the assessment.</p></div>
    <div class="module-table-scroll">
      <table class="module-table module-table-cards methods-small-table" role="table" aria-label="Evidence freshness windows">
        <thead role="rowgroup"><tr role="row"><th role="columnheader" scope="col">Evidence</th><th role="columnheader" scope="col">Accepted for</th><th role="columnheader" scope="col">Applies to</th></tr></thead>
        <tbody role="rowgroup">
          @foreach($suitability['freshness'] as $row)
            <tr role="row">
              <td role="cell" class="module-cell-half"><span class="module-cell-label" aria-hidden="true">Evidence</span><strong>{{ $row['group'] }}</strong></td>
              <td role="cell" class="module-cell-half"><span class="module-cell-label" aria-hidden="true">Accepted for</span>{{ number_format($row['days']) }} days</td>
              <td role="cell"><span class="module-cell-label" aria-hidden="true">Applies to</span>{{ $row['applies'] }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div class="methods-body"><h3>Result meanings</h3></div>
    <div class="module-table-scroll">
      <table class="module-table module-table-cards methods-small-table" role="table" aria-label="Suitability result meanings">
        <thead role="rowgroup"><tr role="row"><th role="columnheader" scope="col">Result</th><th role="columnheader" scope="col">When</th><th role="columnheader" scope="col">What it tells the user</th></tr></thead>
        <tbody role="rowgroup">
          @foreach($suitability['statuses'] as $status)
            <tr role="row">
              <td role="cell"><span class="module-cell-label" aria-hidden="true">Result</span><strong>{{ $status['label'] }}</strong></td>
              <td role="cell"><span class="module-cell-label" aria-hidden="true">When</span>{{ $status['rule'] }}</td>
              <td role="cell"><span class="module-cell-label" aria-hidden="true">What it tells the user</span>{{ $status['meaning'] }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div class="methods-body"><p class="methods-note"><strong>Limit:</strong> {{ $suitability['limits'] }}</p></div>
  </section>

  <section class="module-panel" id="satellite-checks" aria-labelledby="satelliteTitle">
    <div class="module-panel-head"><div><h2 id="satelliteTitle">2. Satellite vegetation (NDVI) and moisture (NDMI) checks</h2>
      <p>How parcel pictures are read, filtered, saved and compared.</p></div></div>
    @include('evidence_methods._rules', ['rules' => $page['satellite']['rules'], 'caption' => 'Satellite check rules'])
  </section>

  <section class="module-panel" id="rainfall-readiness" aria-labelledby="rainfallTitle">
    <div class="module-panel-head"><div><h2 id="rainfallTitle">3. Rainfall and El Niño readiness</h2>
      <p>Automatic inspection prompts on the El Niño readiness page, and how office levels are set.</p></div></div>
    @include('evidence_methods._rules', ['rules' => $page['rainfall']['rules'], 'caption' => 'Rainfall and readiness rules'])
  </section>

  <section class="module-panel" id="visit-priority" aria-labelledby="priorityTitle">
    <div class="module-panel-head"><div><h2 id="priorityTitle">4. Field-visit priority rules</h2>
      <p>Reasons the parcel map can suggest a field visit.</p></div></div>
    @include('evidence_methods._rules', ['rules' => $page['visit_priority']['rules'], 'caption' => 'Field-visit priority rules'])
    <div class="methods-body"><p class="methods-note">{{ $page['visit_priority']['level'] }}</p></div>
  </section>

  <section class="module-panel" id="satellite-confirmation" aria-labelledby="confirmationTitle">
    <div class="module-panel-head"><div><h2 id="confirmationTitle">5. Satellite warnings checked in the field</h2>
      <p>Saved pictures dated {{ $confirmation['period']['from'] }} to {{ $confirmation['period']['to'] }} · {{ $page['scope'] }}. Counts only; no parcel or farmer is listed.</p></div></div>
    <div class="methods-body">
      <section class="module-kpis module-kpis-compact" aria-label="Satellite warning outcomes">
        <article class="module-kpi"><div class="module-kpi-top"><span class="module-kpi-label">Warnings counted</span></div><strong>{{ number_format($confirmation['warnings']) }}</strong><small>Satellite decline warnings</small></article>
        <article class="module-kpi"><div class="module-kpi-top"><span class="module-kpi-label">Confirmed</span></div><strong>{{ number_format($counts['confirmed']) }}</strong><small>Field check found a crop problem</small></article>
        <article class="module-kpi"><div class="module-kpi-top"><span class="module-kpi-label">Not confirmed</span></div><strong>{{ number_format($counts['not_confirmed']) }}</strong><small>Field check found no visible problem</small></article>
        <article class="module-kpi"><div class="module-kpi-top"><span class="module-kpi-label">No field check yet</span></div><strong>{{ number_format($counts['no_field_check']) }}</strong><small>Within {{ $confirmation['window_days'] }} days of the warning</small></article>
      </section>
      @if($confirmation['judgeable'])
        <p class="methods-note"><strong>Agreement share: {{ $confirmation['confirmed_percent'] }}%</strong> of {{ number_format($confirmation['checked']) }} field-checked warnings were confirmed.</p>
      @else
        <p class="methods-caveat" role="note"><strong>Too few to judge.</strong> Only {{ number_format($confirmation['checked']) }} warning(s) have a field check; at least {{ $confirmation['minimum'] }} are needed before an agreement share is shown.</p>
      @endif
      <p>Parcels examined: {{ number_format($confirmation['parcels']['examined']) }} of {{ number_format($confirmation['parcels']['mapped']) }} mapped parcels in your scope; {{ number_format($confirmation['parcels']['with_history']) }} have saved NDVI or NDMI pictures.@if($confirmation['truncated']) Older parcels beyond this limit were not examined.@endif</p>
      @unless($confirmation['field_checks_installed'])
        <p class="methods-caveat" role="note">Field checks are not installed on this system, so no warning can be confirmed yet.</p>
      @endunless
      <h3>Definitions</h3>
      <dl class="methods-definitions">
        <div><dt>Warning</dt><dd>{{ $definitions['warning'] }}</dd></div>
        <div><dt>Confirmed</dt><dd>{{ $definitions['confirmed'] }}</dd></div>
        <div><dt>Not confirmed</dt><dd>{{ $definitions['not_confirmed'] }}</dd></div>
        <div><dt>No field check yet</dt><dd>{{ $definitions['no_field_check'] }}</dd></div>
        <div><dt>Agreement share</dt><dd>{{ $definitions['share'] }}</dd></div>
        <div><dt>Coverage</dt><dd>{{ $definitions['coverage'] }}</dd></div>
      </dl>
    </div>
  </section>

  <section class="module-panel" id="data-sources" aria-labelledby="sourcesTitle">
    <div class="module-panel-head"><div><h2 id="sourcesTitle">6. Data sources</h2><p>External references and services used by these checks.</p></div></div>
    <div class="methods-body">
      <ul class="methods-sources">
        @foreach($page['sources'] as $source)
          <li><a href="{{ $source['url'] }}" target="_blank" rel="noopener noreferrer">{{ $source['label'] }}</a> — {{ $source['used_for'] }}<span class="methods-print-url">{{ $source['url'] }}</span></li>
        @endforeach
      </ul>
    </div>
  </section>

  <section class="module-panel" id="not-meaning" aria-labelledby="notMeaningTitle">
    <div class="module-panel-head"><div><h2 id="notMeaningTitle">7. What these checks do not mean</h2><p>They support screening and field inspection; they do not diagnose or certify.</p></div></div>
    <div class="methods-body"><ul>
      @foreach($page['not_meaning'] as $statement)<li>{{ $statement }}</li>@endforeach
    </ul></div>
  </section>
</div>
@endsection
