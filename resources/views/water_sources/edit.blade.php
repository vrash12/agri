@extends('layouts.app')

@section('title', 'Edit water source')

@push('styles')
  @include('partials.operations-ui-styles')
  @include('water_sources._styles')
@endpush

@section('content')
<div class="module-page">
  <header class="module-header">
    <div><div class="module-eyebrow">Irrigation and water access</div><h1>Edit {{ $record->name }}</h1><p>Update the facility's condition, location and service area.</p></div>
    <div class="module-actions"><a class="module-button" href="{{ route('water-sources.index') }}">Back to water sources</a></div>
  </header>
  <form method="POST" action="{{ route('water-sources.update', $record) }}">@csrf @method('PUT') @include('water_sources._form', ['buttonText' => 'Save changes'])</form>
</div>
@endsection
