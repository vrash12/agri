@extends('layouts.app')

@section('title', 'Record water source')

@push('styles')
  @include('partials.operations-ui-styles')
  @include('water_sources._styles')
@endpush

@section('content')
<div class="module-page">
  <header class="module-header">
    <div><div class="module-eyebrow">Irrigation and water access</div><h1>Record a water source</h1><p>Add the facility, its condition, its location and the land it irrigates.</p></div>
    <div class="module-actions"><a class="module-button" href="{{ route('water-sources.index') }}">Back to water sources</a></div>
  </header>
  <form method="POST" action="{{ route('water-sources.store') }}">@csrf @include('water_sources._form', ['buttonText' => 'Save water source'])</form>
</div>
@endsection
