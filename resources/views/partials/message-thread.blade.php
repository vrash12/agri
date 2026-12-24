{{--
  One conversation, shared by the office thread and the farmer portal.
  Expects presented messages (FarmerMessaging::present), the composer action and the
  polling/read URLs. Bodies are rendered as escaped text with preserved line breaks.
--}}
<section class="msg-thread" data-message-thread data-updates-url="{{ $updatesUrl }}" data-read-url="{{ $readUrl }}" data-last-id="{{ (int) ($messages->last()['id'] ?? 0) }}" aria-label="Conversation">
  @if($older)
    <a class="msg-older" href="{{ $olderUrl }}">Show earlier messages</a>
  @endif
  <div class="msg-scroll" data-message-scroll tabindex="0" aria-label="Messages, newest at the bottom">
    <p class="msg-empty" data-message-empty @if($messages->isNotEmpty()) hidden @endif>{{ $emptyText }}</p>
    <ol class="msg-list" data-message-list>
      @foreach($messages as $message)
        <li class="msg {{ $message['mine'] ? 'msg-mine' : 'msg-theirs' }}" data-message-id="{{ $message['id'] }}">
          <div class="msg-meta"><strong>{{ $message['author'] }}</strong><time datetime="{{ $message['sent_at'] }}">{{ $message['sent_label'] }}</time></div>
          <p class="msg-body">{{ $message['body'] }}</p>
        </li>
      @endforeach
    </ol>
  </div>
  <p class="msg-sr" data-message-live role="status" aria-live="polite"></p>
  @if($canSend ?? true)
  <form class="msg-composer" method="POST" action="{{ $sendUrl }}" data-portal-submit data-submitting-label="Sending…">
    @csrf
    <label class="msg-label" for="messageBody">{{ $label }}</label>
    <textarea id="messageBody" name="body" rows="3" maxlength="{{ \App\Modules\Messaging\Application\FarmerMessaging::MAX_BODY }}" required data-message-input placeholder="{{ $placeholder }}" aria-describedby="messageHint">{{ old('body') }}</textarea>
    <div class="msg-composer-foot">
      <span class="msg-hint" id="messageHint">{{ $composerHint }}</span>
      <span class="msg-count" data-message-count aria-hidden="true"></span>
      <button class="module-button module-button-primary" type="submit">Send message</button>
    </div>
  </form>
  @endif
</section>
