@extends('layouts.app')
@use('App\Modules\Messaging\Application\FarmerMessaging')

@section('title', 'Announcements to farmers')

@push('styles')
  @include('partials.operations-ui-styles')
  <style>
    .ann-form{display:grid;gap:14px;padding:18px}
    .ann-form textarea{min-height:120px;resize:vertical}
    .ann-list{list-style:none;margin:0;padding:0}
    .ann-item{display:grid;gap:8px;padding:16px 18px;border-bottom:1px solid #edf1ee}
    .ann-head{display:flex;flex-wrap:wrap;align-items:center;gap:8px 12px}
    .ann-head h3{margin:0;color:#20362c;font-size:16px}
    .ann-body{margin:0;white-space:pre-wrap;overflow-wrap:anywhere;color:#33483d;line-height:1.55}
    .ann-meta{color:#66756d;font-size:12.5px}
    .ann-item form{justify-self:start}
  </style>
@endpush

@section('content')
<div class="module-page">
  <header class="module-header">
    <div>
      <div class="module-eyebrow">{{ $municipalityName ?: 'Your LGU' }} · Announcements</div>
      <h1>Announcements to farmers</h1>
      <p>Short notices, such as distribution schedules or office advisories, shown to every farmer registered in {{ $municipalityName ?: 'your LGU' }} in their portal and mobile app.</p>
    </div>
    <div class="module-actions"><a class="module-button" href="{{ route('farmer-messages.index') }}">Farmer messages</a></div>
  </header>

  <section class="module-panel">
    <div class="module-panel-head"><div><h2>New announcement</h2><p>Farmers see the title, the text and the date. Do not include personal information.</p></div></div>
    <form class="ann-form" method="POST" action="{{ route('lgu-announcements.store') }}" data-portal-submit data-submitting-label="Publishing…">
      @csrf
      <div class="module-field">
        <label for="annTitle">Title <span class="module-required">*</span></label>
        <input class="module-input" id="annTitle" name="title" type="text" maxlength="{{ FarmerMessaging::MAX_TITLE }}" required value="{{ old('title') }}" placeholder="e.g. Certified rice seed release on Friday">
        @error('title')<span class="module-hint" role="alert">{{ $message }}</span>@enderror
      </div>
      <div class="module-field">
        <label for="annBody">Announcement <span class="module-required">*</span></label>
        <textarea class="module-input" id="annBody" name="body" maxlength="{{ FarmerMessaging::MAX_BODY }}" required placeholder="When, where and what farmers should bring.">{{ old('body') }}</textarea>
        @error('body')<span class="module-hint" role="alert">{{ $message }}</span>@enderror
      </div>
      <div class="module-field">
        <label for="annExpires">Show until (optional)</label>
        <input class="module-input" id="annExpires" name="expires_on" type="date" min="{{ $today }}" max="{{ $latestDay }}" value="{{ old('expires_on') }}">
        <span class="module-hint">After this date farmers no longer see it. Leave blank to show it until you withdraw it.</span>
        @error('expires_on')<span class="module-hint" role="alert">{{ $message }}</span>@enderror
      </div>
      <div><button class="module-button module-button-primary" type="submit">Publish to farmers</button></div>
    </form>
  </section>

  <section class="module-panel">
    <div class="module-panel-head"><div><h2>Published announcements</h2><p>{{ number_format($announcements->total()) }} for {{ $municipalityName ?: 'your LGU' }}, newest first.</p></div></div>
    @if($announcements->isEmpty())
      <div class="module-empty"><strong>No announcements yet</strong><span>Your first announcement will appear here and in every farmer's portal.</span></div>
    @else
      <ul class="ann-list">
        @foreach($announcements as $announcement)
          <li class="ann-item">
            <div class="ann-head">
              <h3>{{ $announcement->title }}</h3>
              @if($announcement->withdrawn_at)
                <span class="module-badge">Withdrawn</span>
              @elseif($announcement->expires_at && $announcement->expires_at->isPast())
                <span class="module-badge module-badge-amber">Expired</span>
              @else
                <span class="module-badge module-badge-green">Visible to farmers</span>
              @endif
            </div>
            <p class="ann-body">{{ $announcement->body }}</p>
            <div class="ann-meta">
              Published {{ FarmerMessaging::when($announcement->published_at) }}{{ $announcement->author ? ' by '.$announcement->author->name : '' }}
              @if($announcement->expires_at) · Shown until {{ \App\Support\LocalTime::fromUtc($announcement->expires_at)?->format('M j, Y') }}@endif
              @if($announcement->withdrawn_at) · Withdrawn {{ FarmerMessaging::when($announcement->withdrawn_at) }}@endif
            </div>
            @if(! $announcement->withdrawn_at && ! ($announcement->expires_at && $announcement->expires_at->isPast()))
              <form method="POST" action="{{ route('lgu-announcements.destroy', $announcement) }}" onsubmit="return confirm('Withdraw this announcement? Farmers will no longer see it.')">
                @csrf
                @method('DELETE')
                <button class="module-button module-button-small" type="submit">Withdraw</button>
              </form>
            @endif
          </li>
        @endforeach
      </ul>
      @include('partials.pagination', ['paginator' => $announcements, 'label' => 'announcement'])
    @endif
  </section>
</div>
@endsection
