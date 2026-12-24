@extends('layouts.app')

@section('title', $farmerName.' · Farmer messages')

@push('styles')
  @include('partials.operations-ui-styles')
  @include('partials.message-thread-styles')
@endpush

@section('content')
<div class="module-page">
  <header class="module-header">
    <div>
      <div class="module-eyebrow">Farmer messages · {{ $officeName }}</div>
      <h1>{{ $farmerName }}</h1>
      <p>{{ $conversation->farmer?->agri_gov_id ?: 'AgriLGU ID not recorded' }} · Private conversation between this farmer and your office.</p>
    </div>
    <div class="module-actions">
      @if($conversation->farmer)<a class="module-button" href="{{ route('farmers.records', $conversation->farmer) }}">Farmer record</a>@endif
      <a class="module-button" href="{{ route('farmer-messages.index') }}">All conversations</a>
    </div>
  </header>

  @if(! $canReply)
    <div class="module-alert" role="note">This farmer is now registered with another municipality. You can read this conversation, but new messages would not reach them.</div>
  @elseif(! $portalActive)
    <div class="module-alert" role="note">This farmer has no active farmer portal account yet. They will see your messages after your office activates their portal access.</div>
  @endif

  <section class="module-panel" style="padding:18px">
    @include('partials.message-thread', [
      'messages' => $messages, 'older' => $older,
      'olderUrl' => route('farmer-messages.show', ['conversation' => $conversation, 'before' => $older]),
      'sendUrl' => route('farmer-messages.reply', $conversation), 'canSend' => $canReply,
      'updatesUrl' => route('farmer-messages.updates', $conversation),
      'readUrl' => route('farmer-messages.read', $conversation),
      'label' => 'Reply to '.$farmerName,
      'placeholder' => 'Write a reply…',
      'emptyText' => 'No messages yet. Write the first message to this farmer.',
      'composerHint' => 'The farmer sees your office name, not your personal name. Never ask for or share passwords.',
    ])
  </section>
</div>
@endsection

@push('scripts')
  <script src="{{ asset('js/message-thread.js') }}?v={{ @filemtime(public_path('js/message-thread.js')) ?: 1 }}" defer></script>
@endpush
