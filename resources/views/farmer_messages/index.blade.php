@extends('layouts.app')
@use('App\Modules\Messaging\Application\FarmerMessaging')

@section('title', 'Farmer messages')

@push('styles')
  @include('partials.operations-ui-styles')
  <style>
    .inbox-tools{display:flex;flex-wrap:wrap;align-items:flex-end;gap:10px;padding:16px 18px;border-bottom:1px solid #e4eae6}
    .inbox-tools .module-field{flex:1 1 240px}
    .inbox-filters{display:inline-flex;gap:4px;padding:4px;border-radius:10px;background:#eef3ef}
    .inbox-filters a{padding:7px 12px;border-radius:8px;color:#2f4a3c;font-size:13px;font-weight:700;text-decoration:none}
    .inbox-filters a[aria-current="true"]{background:#fff;color:#17643a;box-shadow:0 1px 2px rgba(20,40,27,.12)}
    .inbox-list{list-style:none;margin:0;padding:0}
    .inbox-row{display:flex;align-items:center;gap:14px;padding:14px 18px;border-bottom:1px solid #edf1ee;color:inherit;text-decoration:none}
    .inbox-row:hover,.inbox-row:focus-visible{background:#f6faf7}
    .inbox-avatar{width:40px;height:40px;flex:0 0 auto;display:grid;place-items:center;border-radius:50%;background:#e7f2ea;color:#17643a;font-weight:800}
    .inbox-copy{display:grid;gap:2px;min-width:0;flex:1}
    .inbox-name{color:#20362c;font-weight:700}
    .inbox-id{color:#66756d;font-size:12px}
    .inbox-preview{overflow:hidden;color:#4f6158;font-size:13.5px;text-overflow:ellipsis;white-space:nowrap}
    .inbox-side{display:grid;justify-items:end;gap:6px;flex:0 0 auto;color:#66756d;font-size:12px}
    .inbox-dot{padding:2px 8px;border-radius:999px;background:#c2410c;color:#fff;font-size:11px;font-weight:800}
    .inbox-row.is-unread .inbox-name,.inbox-row.is-unread .inbox-preview{color:#14261d;font-weight:800}
    @media (max-width:560px){.inbox-row{padding:12px 14px;gap:10px}.inbox-avatar{width:34px;height:34px}}
  </style>
@endpush

@section('content')
<div class="module-page">
  <header class="module-header">
    <div>
      <div class="module-eyebrow">{{ $municipalityName ?: 'Your LGU' }} · Farmer messages</div>
      <h1>Farmer messages</h1>
      <p>Private conversations between registered farmers and your agriculture office. Only the Municipal Staff and Municipal Head of {{ $municipalityName ?: 'this LGU' }} can read and answer them.</p>
    </div>
    <div class="module-actions">
      <a class="module-button" href="{{ route('lgu-announcements.index') }}">Announcements</a>
    </div>
  </header>

  <section class="module-panel">
    <form class="inbox-tools" method="GET" action="{{ route('farmer-messages.index') }}" role="search">
      <div class="module-field">
        <label for="inboxSearch">Find a conversation</label>
        <input class="module-input" id="inboxSearch" name="q" type="search" maxlength="80" value="{{ $search }}" placeholder="Farmer name or AgriLGU ID">
      </div>
      <input type="hidden" name="filter" value="{{ $filter }}">
      <button class="module-button" type="submit">Search</button>
      <nav class="inbox-filters" aria-label="Show conversations">
        <a href="{{ route('farmer-messages.index', array_filter(['q' => $search])) }}" aria-current="{{ $filter === 'all' ? 'true' : 'false' }}">All</a>
        <a href="{{ route('farmer-messages.index', array_filter(['q' => $search, 'filter' => 'unread'])) }}" aria-current="{{ $filter === 'unread' ? 'true' : 'false' }}">Unread{{ $unread ? ' ('.number_format($unread).')' : '' }}</a>
      </nav>
    </form>

    @if($conversations->isEmpty())
      <div class="module-empty">
        <span class="module-empty-icon"><svg viewBox="0 0 24 24"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12Z"></path></svg></span>
        <strong>{{ $search !== '' || $filter === 'unread' ? 'No conversations match this view' : 'No farmer messages yet' }}</strong>
        <span>{{ $search !== '' || $filter === 'unread' ? 'Clear the search or show all conversations.' : 'Farmers can write from their portal or the mobile app. To contact a farmer first, open their record and choose Message farmer.' }}</span>
      </div>
    @else
      <ul class="inbox-list">
        @foreach($conversations as $conversation)
          <li>
            <a class="inbox-row {{ $conversation->unreadForStaff() ? 'is-unread' : '' }}" href="{{ route('farmer-messages.show', $conversation) }}">
              <span class="inbox-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(FarmerMessaging::farmerName($conversation->farmer), 0, 1)) }}</span>
              <span class="inbox-copy">
                <span class="inbox-name">{{ FarmerMessaging::farmerName($conversation->farmer) }}</span>
                <span class="inbox-id">{{ $conversation->farmer?->agri_gov_id ?: 'AgriLGU ID not recorded' }}</span>
                <span class="inbox-preview">{{ $conversation->last_sender === 'staff' ? 'Office: ' : '' }}{{ $conversation->last_message_preview }}</span>
              </span>
              <span class="inbox-side">
                <time datetime="{{ $conversation->last_message_at?->toIso8601String() }}">{{ FarmerMessaging::when($conversation->last_message_at) }}</time>
                @if($conversation->unreadForStaff())<span class="inbox-dot">New</span>@endif
              </span>
            </a>
          </li>
        @endforeach
      </ul>
      @include('partials.pagination', ['paginator' => $conversations, 'label' => 'conversation'])
    @endif
  </section>
</div>
@endsection
