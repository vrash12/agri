@extends('farmer_portal.layout')
@section('title', 'Announcements')
@section('content')
<header class="fp-page-heading">
    <p class="fp-eyebrow">{{ $account->municipality?->name ?: 'Agriculture office' }}</p>
    <h1>Announcements</h1>
    <p>Notices from your agriculture office, such as distribution schedules and advisories. Newest first.</p>
</header>
@forelse($announcements as $announcement)
    <article class="fp-panel">
        <header class="fp-section-heading">
            <div>
                <span class="fp-eyebrow">{{ \App\Modules\Messaging\Application\FarmerMessaging::when($announcement->published_at) }}</span>
                <h2>{{ $announcement->title }}</h2>
            </div>
        </header>
        <p style="margin:0;white-space:pre-wrap;overflow-wrap:anywhere;line-height:1.6">{{ $announcement->body }}</p>
        @if($announcement->expires_at)
            <p class="fp-small">Shown until {{ \App\Support\LocalTime::fromUtc($announcement->expires_at)?->format('F j, Y') }}</p>
        @endif
    </article>
@empty
    <section class="fp-empty"><h2>No announcements right now</h2><p>When your agriculture office posts a notice, it appears here and on your overview.</p></section>
@endforelse
@if($announcements->hasPages())
    <nav class="fp-section-heading" aria-label="Announcement pages">
        @if($announcements->previousPageUrl())<a href="{{ $announcements->previousPageUrl() }}">Newer announcements</a>@else<span></span>@endif
        @if($announcements->nextPageUrl())<a href="{{ $announcements->nextPageUrl() }}">Older announcements</a>@endif
    </nav>
@endif
<p class="fp-small">Questions about an announcement? <a href="{{ route('farmer-portal.messages') }}">Message your agriculture office</a>.</p>
@endsection
