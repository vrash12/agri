@extends('farmer_portal.layout')
@section('title', 'Messages')
@section('content')
@include('partials.message-thread-styles')
<header class="fp-page-heading">
    <p class="fp-eyebrow">{{ $officeName }}</p>
    <h1>Messages</h1>
    <p>Write to your agriculture office about your records, assistance or farm. Office staff reply during office hours.</p>
</header>
<section class="fp-panel">
    @include('partials.message-thread', [
        'messages' => $messages, 'older' => $older,
        'olderUrl' => route('farmer-portal.messages', ['before' => $older]),
        'sendUrl' => route('farmer-portal.messages.send'),
        'updatesUrl' => route('farmer-portal.messages.updates'),
        'readUrl' => route('farmer-portal.messages.read'),
        'label' => 'Message to '.$officeName,
        'placeholder' => 'Write your message…',
        'emptyText' => 'No messages yet. Ask your agriculture office a question below.',
        'composerHint' => 'Only your own LGU agriculture office can read this. Never send your password. For emergencies, call or visit the office.',
    ])
</section>
<p class="fp-small">Looking for notices from the office? See <a href="{{ route('farmer-portal.announcements') }}">Announcements</a>.</p>
@endsection
@push('scripts')
<script src="{{ asset('js/message-thread.js') }}?v={{ @filemtime(public_path('js/message-thread.js')) ?: 1 }}" defer></script>
@endpush
